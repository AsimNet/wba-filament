<?php

namespace Asimnet\WbaFilament\Tests\Unit\Jobs;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Jobs\ProcessWbaWebhookJob;
use Asimnet\WbaFilament\Models\WbaCampaign;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Event;

/**
 * The gate for the incremental {@see WbaCampaign::applyStatusCountDelta()} hot
 * path: drives status webhooks (including duplicates and stale/out-of-order
 * arrivals across multiple messages in one campaign) through the real
 * {@see ProcessWbaWebhookJob} and asserts the incrementally-maintained
 * `status_counts` stay EXACTLY equal to an independent
 * {@see WbaCampaign::recomputeStatusCounts()} aggregate at every step.
 *
 * If the incremental path can drift from the aggregate under duplicates or
 * reordering, these assertions fail — that is the ship/no-ship signal.
 */
class IncrementalCampaignCountsTest extends TestCase
{
    protected WbaTemplate $template;

    protected WbaConnection $connection;

    protected WbaCampaign $campaign;

    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();

        $this->template = WbaTemplate::create([
            'name' => 'Test Template',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Positional,
        ]);

        $this->connection = WbaConnection::query()->create([
            'name' => 'Meta Primary',
            'provider' => 'meta',
            'credentials' => [
                'access_token' => 'tok',
                'phone_number_id' => 'phone',
                'business_account_id' => 'biz',
            ],
        ]);

        $this->campaign = WbaCampaign::query()->create([
            'name' => 'Eid blast',
            'connection_id' => $this->connection->getKey(),
            'template_id' => $this->template->id,
            'status_counts' => [],
        ]);
    }

    /**
     * Seed a campaign message in the given status.
     */
    protected function seedMessage(string $wamid, MessageStatus $status): WbaMessage
    {
        return WbaMessage::create([
            'template_id' => $this->template->id,
            'connection_id' => $this->connection->getKey(),
            'campaign_id' => $this->campaign->getKey(),
            'recipient_phone' => '966500000000',
            'status' => $status,
            'waba_message_id' => $wamid,
        ]);
    }

    /**
     * Drive a single status webhook for one wamid through the real job.
     */
    protected function deliverStatus(string $wamid, string $status, array $errors = []): void
    {
        $statusEntry = array_filter([
            'id' => $wamid,
            'status' => $status,
            'errors' => $errors ?: null,
        ], fn ($value) => $value !== null);

        $payload = [
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => ['statuses' => [$statusEntry]],
                ]],
            ]],
        ];

        (new ProcessWbaWebhookJob($payload, null, $this->connection->getKey()))
            ->handle(app(WbaProviderManager::class));
    }

    /**
     * Compute a fresh aggregate WITHOUT mutating the campaign under test, so the
     * comparison reflects the persisted incremental state vs the source of truth.
     *
     * @return array<string, int>
     */
    protected function freshAggregate(): array
    {
        $counts = WbaMessage::query()
            ->where('campaign_id', $this->campaign->getKey())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($value) => (int) $value)
            ->all();

        $counts['total'] = array_sum($counts);

        return $counts;
    }

    /**
     * Assert the persisted incremental counts equal a fresh aggregate exactly.
     */
    protected function assertCountsMatchAggregate(): void
    {
        $incremental = $this->campaign->fresh()->status_counts ?? [];
        $aggregate = $this->freshAggregate();

        ksort($incremental);
        ksort($aggregate);

        $this->assertSame(
            $aggregate,
            $incremental,
            'Incremental status_counts drifted from the aggregate: '
                .json_encode(['incremental' => $incremental, 'aggregate' => $aggregate]),
        );
    }

    public function test_incremental_counts_equal_aggregate_under_duplicates_and_reordering(): void
    {
        // Establish a correct baseline from the real messages (mirrors what the
        // bulk send does before any webhook lands).
        $this->seedMessage('wamid.a', MessageStatus::Sent);
        $this->seedMessage('wamid.b', MessageStatus::Sent);
        $this->seedMessage('wamid.c', MessageStatus::Sent);

        $this->campaign->recomputeStatusCounts();
        $this->assertCountsMatchAggregate();
        $this->assertSame(3, $this->campaign->fresh()->status_counts['sent']);

        // Normal progression for A: sent -> delivered -> read.
        $this->deliverStatus('wamid.a', 'delivered');
        $this->assertCountsMatchAggregate();

        $this->deliverStatus('wamid.a', 'read');
        $this->assertCountsMatchAggregate();

        // DUPLICATE delivered for B, then the real delivered, then a duplicate
        // again — counts must not double-count.
        $this->deliverStatus('wamid.b', 'delivered');
        $this->assertCountsMatchAggregate();

        $this->deliverStatus('wamid.b', 'delivered');
        $this->assertCountsMatchAggregate();

        // OUT-OF-ORDER: A is already read; a stale delivered arrives late. The
        // delta must mirror whatever the message field actually does and stay in
        // lockstep with the aggregate.
        $this->deliverStatus('wamid.a', 'delivered');
        $this->assertCountsMatchAggregate();

        // Re-send the read for A (duplicate of a now-final-ish state).
        $this->deliverStatus('wamid.a', 'read');
        $this->assertCountsMatchAggregate();

        // C fails with a code/reason.
        $this->deliverStatus('wamid.c', 'failed', [[
            'code' => 131049,
            'title' => 'Undeliverable',
        ]]);
        $this->assertCountsMatchAggregate();

        // DUPLICATE failed for C.
        $this->deliverStatus('wamid.c', 'failed', [[
            'code' => 131049,
            'title' => 'Undeliverable',
        ]]);
        $this->assertCountsMatchAggregate();

        // Unknown wamid: no message, no delta, still in parity.
        $this->deliverStatus('wamid.ghost', 'delivered');
        $this->assertCountsMatchAggregate();

        // Final shape sanity check: total never drifts from the message count.
        $final = $this->campaign->fresh()->status_counts;
        $this->assertSame(3, $final['total']);
        $this->assertCountsMatchAggregate();
    }

    public function test_delta_is_noop_when_status_unchanged(): void
    {
        $this->seedMessage('wamid.x', MessageStatus::Delivered);
        $this->campaign->recomputeStatusCounts();

        $before = $this->campaign->fresh()->status_counts;

        // A duplicate delivered for an already-delivered message: the job's guard
        // makes applyStatus a no-op, so no delta is applied at all.
        $this->deliverStatus('wamid.x', 'delivered');

        $this->assertSame($before, $this->campaign->fresh()->status_counts);
        $this->assertCountsMatchAggregate();
    }
}
