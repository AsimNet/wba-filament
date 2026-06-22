<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource\Pages\ListWbaMessages;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

/**
 * Covers the MessageLogResource (WbaMessageResource) delivery-failure surface:
 * the failure_code/failure_reason columns are visible at a glance, the Retry row
 * action re-dispatches a failed message via WbaService, and the status filter
 * narrows the table. Rendered through real Filament v5 Livewire pages.
 */
class WbaMessageResourceTest extends FilamentTestCase
{
    protected WbaTemplate $template;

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
    }

    protected function message(array $overrides = []): WbaMessage
    {
        return WbaMessage::create(array_merge([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
        ], $overrides));
    }

    public function test_failure_columns_are_visible(): void
    {
        $failed = $this->message([
            'status' => MessageStatus::Failed,
            'failed_at' => now(),
            'failure_code' => '131049',
            'failure_reason' => 'This message was not delivered to maintain healthy ecosystem engagement.',
        ]);

        Livewire::test(ListWbaMessages::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$failed])
            ->assertTableColumnExists('failure_code')
            ->assertTableColumnExists('failure_reason')
            ->assertSee('131049');
    }

    public function test_retry_row_action_redispatches_failed_message(): void
    {
        Queue::fake();

        $failed = $this->message([
            'status' => MessageStatus::Failed,
            'failed_at' => now(),
            'failure_code' => '131026',
            'failure_reason' => 'Undeliverable',
        ]);

        Livewire::test(ListWbaMessages::class)
            ->callAction(TestAction::make('retry')->table($failed))
            ->assertNotified();

        $failed->refresh();
        $this->assertSame(MessageStatus::Pending, $failed->status);
        $this->assertNull($failed->failed_at);

        Queue::assertPushed(SendWbaMessage::class);
    }

    public function test_status_filter_narrows_records(): void
    {
        $failed = $this->message(['status' => MessageStatus::Failed, 'failed_at' => now()]);
        $delivered = $this->message(['status' => MessageStatus::Delivered, 'delivered_at' => now()]);

        Livewire::test(ListWbaMessages::class)
            ->filterTable('status', MessageStatus::Failed->value)
            ->assertCanSeeTableRecords([$failed])
            ->assertCanNotSeeTableRecords([$delivered]);
    }

    public function test_connection_and_campaign_filters_exist(): void
    {
        Livewire::test(ListWbaMessages::class)
            ->assertTableFilterExists('connection_id')
            ->assertTableFilterExists('campaign_id')
            ->assertTableFilterExists('recipient_phone');
    }
}
