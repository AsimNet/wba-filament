<?php

namespace Asimnet\WbaFilament\Tests\Unit\Jobs;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Events\MessageDelivered;
use Asimnet\WbaFilament\Events\MessageFailed;
use Asimnet\WbaFilament\Events\MessageRead;
use Asimnet\WbaFilament\Events\MessageSent;
use Asimnet\WbaFilament\Jobs\ProcessWbaWebhookJob;
use Asimnet\WbaFilament\Models\WbaCampaign;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaReaction;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Event;

/**
 * Proves {@see ProcessWbaWebhookJob} is provider-agnostic and that delivery
 * truth lands on the domain: status webhooks transition the matching message
 * (including failure_code + failure_reason — the blind-spot this phase fixes),
 * campaign rollups recompute, inbound messages become conversations, and
 * reactions become reaction rows. Driven through a real meta WbaConnection so
 * the canonical-event pipeline (provider->parseWebhook → job) is exercised end
 * to end.
 */
class ProcessWbaWebhookJobTest extends TestCase
{
    protected WbaTemplate $template;

    protected WbaConnection $connection;

    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
    }

    protected function setUp(): void
    {
        parent::setUp();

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
    }

    protected function runJob(array $payload): void
    {
        (new ProcessWbaWebhookJob($payload, null, $this->connection->getKey()))
            ->handle(app(WbaProviderManager::class));
    }

    /**
     * @param  array<int, array<string, mixed>>  $statuses
     * @return array<string, mixed>
     */
    protected function statusPayload(array $statuses): array
    {
        return [
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => ['statuses' => $statuses],
                ]],
            ]],
        ];
    }

    protected function message(array $overrides = []): WbaMessage
    {
        return WbaMessage::create(array_merge([
            'template_id' => $this->template->id,
            'connection_id' => $this->connection->getKey(),
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
            'waba_message_id' => 'wamid.test',
        ], $overrides));
    }

    public function test_status_transitions_sent_to_delivered_to_read(): void
    {
        Event::fake([MessageDelivered::class, MessageRead::class]);

        $message = $this->message(['status' => MessageStatus::Sent, 'sent_at' => now()]);

        $this->runJob($this->statusPayload([['id' => 'wamid.test', 'status' => 'delivered']]));
        $message->refresh();
        $this->assertSame(MessageStatus::Delivered, $message->status);
        $this->assertNotNull($message->delivered_at);

        $this->runJob($this->statusPayload([['id' => 'wamid.test', 'status' => 'read']]));
        $message->refresh();
        $this->assertSame(MessageStatus::Read, $message->status);
        $this->assertNotNull($message->read_at);

        Event::assertDispatched(MessageDelivered::class);
        Event::assertDispatched(MessageRead::class);
    }

    public function test_failed_status_persists_code_and_reason_on_the_row(): void
    {
        Event::fake([MessageFailed::class]);

        $message = $this->message(['status' => MessageStatus::Sent]);

        $this->runJob($this->statusPayload([[
            'id' => 'wamid.test',
            'status' => 'failed',
            'errors' => [[
                'code' => 131049,
                'title' => 'This message was not delivered to maintain healthy ecosystem engagement.',
            ]],
        ]]));

        $message->refresh();

        $this->assertSame(MessageStatus::Failed, $message->status);
        $this->assertNotNull($message->failed_at);
        // THE blind-spot fix: the failure code + reason are visible on the row.
        $this->assertSame('131049', $message->failure_code);
        $this->assertStringContainsString('healthy ecosystem engagement', $message->failure_reason);

        Event::assertDispatched(MessageFailed::class);
    }

    public function test_unknown_wamid_is_ignored(): void
    {
        Event::fake([MessageSent::class]);

        $this->runJob($this->statusPayload([['id' => 'wamid.unknown', 'status' => 'sent']]));

        Event::assertNotDispatched(MessageSent::class);
    }

    public function test_duplicate_status_does_not_refire_event(): void
    {
        Event::fake([MessageDelivered::class]);

        $this->message(['status' => MessageStatus::Delivered, 'delivered_at' => now()]);

        $this->runJob($this->statusPayload([['id' => 'wamid.test', 'status' => 'delivered']]));

        Event::assertNotDispatched(MessageDelivered::class);
    }

    public function test_status_change_recomputes_campaign_counts(): void
    {
        Event::fake();

        $campaign = WbaCampaign::query()->create([
            'name' => 'Eid blast',
            'connection_id' => $this->connection->getKey(),
            'template_id' => $this->template->id,
            'status_counts' => [],
        ]);

        $delivered = $this->message([
            'status' => MessageStatus::Sent,
            'waba_message_id' => 'wamid.c1',
            'campaign_id' => $campaign->getKey(),
        ]);

        $failed = $this->message([
            'status' => MessageStatus::Sent,
            'waba_message_id' => 'wamid.c2',
            'campaign_id' => $campaign->getKey(),
        ]);

        $this->runJob($this->statusPayload([
            ['id' => 'wamid.c1', 'status' => 'delivered'],
            ['id' => 'wamid.c2', 'status' => 'failed', 'errors' => [['code' => 131026, 'title' => 'Undeliverable']]],
        ]));

        $counts = $campaign->refresh()->status_counts;

        $this->assertSame(1, $counts[MessageStatus::Delivered->value] ?? null);
        $this->assertSame(1, $counts[MessageStatus::Failed->value] ?? null);
        $this->assertSame(2, $counts['total'] ?? null);
    }

    public function test_inbound_message_creates_conversation(): void
    {
        Event::fake();

        $payload = [
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'contacts' => [['wa_id' => '966500000000', 'profile' => ['name' => 'Sara']]],
                        'messages' => [[
                            'id' => 'wamid.inbound',
                            'from' => '966500000000',
                            'type' => 'text',
                            'text' => ['body' => 'Hi there'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $this->runJob($payload);

        $conversation = WbaConversation::where('waba_message_id', 'wamid.inbound')->first();

        $this->assertNotNull($conversation);
        $this->assertSame('incoming', $conversation->direction);
        $this->assertSame('966500000000', $conversation->phone);
        $this->assertSame('Sara', $conversation->contact_name);
        $this->assertSame('Hi there', $conversation->body);
        // P7: inbound conversation is tagged with the receiving connection so the
        // Chat Center reply goes back out through the same connection.
        $this->assertSame($this->connection->getKey(), $conversation->connection_id);
    }

    public function test_reaction_creates_reaction_row(): void
    {
        Event::fake();

        $payload = [
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messages' => [[
                            'id' => 'wamid.reactionmsg',
                            'from' => '966500000000',
                            'type' => 'reaction',
                            'reaction' => ['message_id' => 'wamid.target', 'emoji' => '❤️'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $this->runJob($payload);

        $reaction = WbaReaction::where('waba_message_id', 'wamid.target')->first();

        $this->assertNotNull($reaction);
        $this->assertSame('❤️', $reaction->emoji);
        $this->assertSame('incoming', $reaction->direction);
        $this->assertSame('966500000000', $reaction->phone);
    }

    public function test_job_without_connection_falls_back_to_default_provider(): void
    {
        Event::fake([MessageDelivered::class]);

        $message = $this->message(['status' => MessageStatus::Sent, 'waba_message_id' => 'wamid.default']);

        // No connection id → manager default() provider (meta) parses the payload.
        (new ProcessWbaWebhookJob(
            $this->statusPayload([['id' => 'wamid.default', 'status' => 'delivered']]),
        ))->handle(app(WbaProviderManager::class));

        $this->assertSame(MessageStatus::Delivered, $message->refresh()->status);
        Event::assertDispatched(MessageDelivered::class);
    }
}
