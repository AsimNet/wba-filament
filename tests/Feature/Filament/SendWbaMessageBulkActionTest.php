<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaCampaign;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Asimnet\WbaFilament\Tests\Fixtures\TestRecipient;
use Asimnet\WbaFilament\Tests\Fixtures\TestRecipientsTable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

/**
 * Drives the reusable Send WhatsApp bulk action attached to an arbitrary host
 * table (TestRecipientsTable). Covers send-now (campaign + N messages),
 * scheduling, and the phoneResolver / parametersResolver closures.
 */
class SendWbaMessageBulkActionTest extends FilamentTestCase
{
    protected WbaConnection $connection;

    protected WbaTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        TestRecipientsTable::$phoneResolver = null;
        TestRecipientsTable::$parametersResolver = null;
        TestRecipientsTable::$preselectedTemplateId = null;

        $this->connection = WbaConnection::query()->create([
            'name' => 'Primary Meta',
            'provider' => 'meta',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->template = WbaTemplate::create([
            'name' => 'Greeting',
            'meta_template_name' => 'greeting',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Positional,
            'parameters' => [
                ['name' => 'name', 'placeholder' => 'Name', 'source' => 'fixed'],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}'],
            ],
        ]);
    }

    protected function makeRecipients(int $count): Collection
    {
        return collect(range(1, $count))->map(fn (int $i) => TestRecipient::create([
            'name' => "User {$i}",
            'phone' => '96650000000'.$i,
        ]));
    }

    public function test_send_now_creates_campaign_and_one_message_per_record(): void
    {
        Queue::fake();

        $recipients = $this->makeRecipients(3);

        Livewire::test(TestRecipientsTable::class)
            ->callTableBulkAction('send_wba_message_bulk', $recipients, [
                'connection_id' => $this->connection->id,
                'template_id' => $this->template->id,
                'param_0_source' => 'fixed',
                'param_0_fixed' => 'Ahmed',
                'schedule' => false,
            ]);

        $this->assertSame(1, WbaCampaign::query()->count());
        $campaign = WbaCampaign::query()->first();
        $this->assertSame($this->connection->id, $campaign->connection_id);
        $this->assertSame($this->template->id, $campaign->template_id);

        $messages = WbaMessage::query()->get();
        $this->assertCount(3, $messages);
        $this->assertTrue($messages->every(fn (WbaMessage $m) => $m->connection_id === $this->connection->id));
        $this->assertTrue($messages->every(fn (WbaMessage $m) => $m->campaign_id === $campaign->id));
        $this->assertTrue($messages->every(fn (WbaMessage $m) => $m->parameters === ['Ahmed']));

        Queue::assertPushed(SendWbaMessage::class, 3);
    }

    public function test_schedule_sets_scheduled_at_and_delays_dispatch(): void
    {
        Queue::fake();

        $recipients = $this->makeRecipients(2);
        $scheduledAt = now()->addDay()->startOfMinute();

        Livewire::test(TestRecipientsTable::class)
            ->callTableBulkAction('send_wba_message_bulk', $recipients, [
                'connection_id' => $this->connection->id,
                'template_id' => $this->template->id,
                'param_0_source' => 'fixed',
                'param_0_fixed' => 'Ahmed',
                'schedule' => true,
                'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
            ]);

        $messages = WbaMessage::query()->get();
        $this->assertCount(2, $messages);
        $this->assertTrue($messages->every(
            fn (WbaMessage $m) => $m->scheduled_at?->format('Y-m-d H:i') === $scheduledAt->format('Y-m-d H:i')
        ));

        Queue::assertPushed(SendWbaMessage::class, fn ($job) => $job->delay !== null);

        $campaign = WbaCampaign::query()->first();
        $this->assertNotNull($campaign->scheduled_at);
    }

    public function test_phone_resolver_closure_is_honored(): void
    {
        Queue::fake();

        TestRecipientsTable::$phoneResolver = fn (TestRecipient $record) => '966555'.str_pad((string) $record->id, 6, '0', STR_PAD_LEFT);

        $recipients = $this->makeRecipients(1);

        Livewire::test(TestRecipientsTable::class)
            ->callTableBulkAction('send_wba_message_bulk', $recipients, [
                'connection_id' => $this->connection->id,
                'template_id' => $this->template->id,
                'param_0_source' => 'fixed',
                'param_0_fixed' => 'Ahmed',
                'schedule' => false,
            ]);

        $message = WbaMessage::query()->first();
        $expected = '966555'.str_pad((string) $recipients->first()->id, 6, '0', STR_PAD_LEFT);
        $this->assertSame($expected, $message->recipient_phone);
    }

    public function test_parameters_resolver_closure_is_honored(): void
    {
        Queue::fake();

        TestRecipientsTable::$parametersResolver = fn (TestRecipient $record, WbaTemplate $template) => [$record->name];

        $recipients = $this->makeRecipients(2);

        Livewire::test(TestRecipientsTable::class)
            ->callTableBulkAction('send_wba_message_bulk', $recipients, [
                'connection_id' => $this->connection->id,
                'template_id' => $this->template->id,
                'param_0_source' => 'fixed',
                'param_0_fixed' => 'IGNORED',
                'schedule' => false,
            ]);

        $messages = WbaMessage::query()->orderBy('id')->get();
        $this->assertSame(['User 1'], $messages[0]->parameters);
        $this->assertSame(['User 2'], $messages[1]->parameters);
    }

    public function test_records_without_phone_are_skipped(): void
    {
        Queue::fake();

        $withPhone = TestRecipient::create(['name' => 'Has Phone', 'phone' => '966500000001']);
        $withoutPhone = TestRecipient::create(['name' => 'No Phone', 'phone' => null]);

        Livewire::test(TestRecipientsTable::class)
            ->callTableBulkAction('send_wba_message_bulk', collect([$withPhone, $withoutPhone]), [
                'connection_id' => $this->connection->id,
                'template_id' => $this->template->id,
                'param_0_source' => 'fixed',
                'param_0_fixed' => 'Ahmed',
                'schedule' => false,
            ]);

        $this->assertSame(1, WbaMessage::query()->count());
        $this->assertSame('966500000001', WbaMessage::query()->first()->recipient_phone);
    }
}
