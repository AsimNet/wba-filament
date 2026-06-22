<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Asimnet\WbaFilament\Tests\Fixtures\TestRecipient;
use Asimnet\WbaFilament\Tests\Fixtures\TestRecipientsTable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

/**
 * Drives the reusable Send WhatsApp row action attached to an arbitrary host
 * table (TestRecipientsTable). One record → one connection-linked message.
 */
class SendWbaMessageActionTest extends FilamentTestCase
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
                ['name' => 'name', 'placeholder' => 'Name'],
            ],
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}'],
            ],
        ]);
    }

    public function test_row_action_creates_a_single_connection_linked_message(): void
    {
        Queue::fake();

        $recipient = TestRecipient::create(['name' => 'Sara', 'phone' => '966500000009']);

        Livewire::test(TestRecipientsTable::class)
            ->callAction(
                TestAction::make('send_wba_message')->table($recipient),
                [
                    'phone' => '966500000009',
                    'connection_id' => $this->connection->id,
                    'template_id' => $this->template->id,
                    'parameters' => ['Sara'],
                    'schedule' => false,
                ],
            );

        $messages = WbaMessage::query()->get();
        $this->assertCount(1, $messages);

        $message = $messages->first();
        $this->assertSame($this->connection->id, $message->connection_id);
        $this->assertSame('966500000009', $message->recipient_phone);
        $this->assertSame(['Sara'], $message->parameters);
        $this->assertSame(TestRecipient::class, $message->messageable_type);
        $this->assertSame($recipient->id, (int) $message->messageable_id);
        $this->assertNull($message->campaign_id);

        Queue::assertPushed(SendWbaMessage::class, 1);
    }

    public function test_row_action_honors_parameters_resolver(): void
    {
        Queue::fake();

        TestRecipientsTable::$parametersResolver = fn (TestRecipient $record, WbaTemplate $template) => [$record->name];

        $recipient = TestRecipient::create(['name' => 'Lina', 'phone' => '966500000010']);

        Livewire::test(TestRecipientsTable::class)
            ->callAction(
                TestAction::make('send_wba_message')->table($recipient),
                [
                    'phone' => '966500000010',
                    'connection_id' => $this->connection->id,
                    'template_id' => $this->template->id,
                    'parameters' => ['IGNORED'],
                    'schedule' => false,
                ],
            );

        $this->assertSame(['Lina'], WbaMessage::query()->first()->parameters);
    }
}
