<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Events\MessageQueued;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Services\WbaService;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

class WbaServiceTest extends TestCase
{
    protected WbaService $service;

    protected MetaApiClient $apiClient;

    protected TemplateSyncService $syncService;

    protected WbaTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->apiClient = $this->createMock(MetaApiClient::class);
        $this->syncService = $this->createMock(TemplateSyncService::class);
        $this->service = new WbaService($this->apiClient, $this->syncService);

        $this->template = WbaTemplate::create([
            'name' => 'Test Template',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Positional,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}!'],
            ],
        ]);
    }

    public function test_send_creates_message_and_dispatches_job(): void
    {
        Queue::fake();
        Event::fake([MessageQueued::class]);

        $message = $this->service->send(
            '966500000000',
            $this->template->id,
            ['John']
        );

        $this->assertDatabaseHas('wba_messages', [
            'id' => $message->id,
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => 'pending',
        ]);

        Queue::assertPushed(SendWbaMessage::class);
        Event::assertDispatched(MessageQueued::class);
    }

    public function test_send_throws_exception_for_unusable_template(): void
    {
        $inactiveTemplate = WbaTemplate::create([
            'name' => 'Inactive Template',
            'meta_template_name' => 'inactive_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => false,
        ]);

        $this->expectException(\Exception::class);

        $this->service->send('966500000000', $inactiveTemplate->id);
    }

    public function test_send_formats_phone_number_correctly(): void
    {
        Queue::fake();
        Event::fake();

        $message = $this->service->send(
            '0500000000',
            $this->template->id
        );

        $this->assertEquals('966500000000', $message->recipient_phone);
    }

    public function test_send_schedules_message_with_delay(): void
    {
        Queue::fake();
        Event::fake();

        $scheduledAt = now()->addHour();

        $message = $this->service->send(
            '966500000000',
            $this->template->id,
            [],
            $scheduledAt
        );

        $this->assertEquals($scheduledAt->format('Y-m-d H:i'), $message->scheduled_at->format('Y-m-d H:i'));

        Queue::assertPushed(SendWbaMessage::class, function ($job) {
            return $job->delay !== null;
        });
    }

    public function test_send_by_template_name_finds_template_and_sends(): void
    {
        Queue::fake();
        Event::fake();

        $message = $this->service->sendByTemplateName(
            '966500000000',
            'test_template',
            'ar',
            ['John']
        );

        $this->assertEquals($this->template->id, $message->template_id);
    }

    public function test_send_by_template_name_throws_for_nonexistent_template(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->service->sendByTemplateName(
            '966500000000',
            'nonexistent_template',
            'ar'
        );
    }

    public function test_preview_generates_template_preview(): void
    {
        $preview = $this->service->preview($this->template->id, ['Ahmed']);

        $this->assertEquals('Hello Ahmed!', $preview);
    }

    public function test_retry_resets_failed_message(): void
    {
        Queue::fake();
        Event::fake([MessageQueued::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Failed,
            'failed_at' => now(),
        ]);

        $retriedMessage = $this->service->retry($message);

        $this->assertEquals(MessageStatus::Pending, $retriedMessage->status);
        $this->assertNull($retriedMessage->failed_at);
        $this->assertNotNull($retriedMessage->cancellable_until);
        $this->assertEquals(1, $retriedMessage->metadata['retry_count']);

        Queue::assertPushed(SendWbaMessage::class);
        Event::assertDispatched(MessageQueued::class);
    }

    public function test_retry_throws_exception_for_non_retriable_message(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
        ]);

        $this->expectException(\Exception::class);

        $this->service->retry($message);
    }

    public function test_cancel_cancels_pending_message(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->addMinutes(5),
        ]);

        Event::fake();

        $result = $this->service->cancel($message);

        $this->assertTrue($result);
        $this->assertEquals(MessageStatus::Cancelled, $message->fresh()->status);
    }

    public function test_cancel_returns_false_for_non_cancellable_message(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
        ]);

        $result = $this->service->cancel($message);

        $this->assertFalse($result);
    }

    public function test_sync_templates_delegates_to_sync_service(): void
    {
        $this->syncService->method('syncFromMeta')
            ->willReturn(5);

        $result = $this->service->syncTemplates();

        $this->assertEquals(5, $result);
    }

    public function test_get_template_options_delegates_to_sync_service(): void
    {
        $this->syncService->method('getTemplateOptions')
            ->willReturn(['1' => 'Template One', '2' => 'Template Two']);

        $options = $this->service->getTemplateOptions();

        $this->assertCount(2, $options);
    }

    public function test_test_connection_delegates_to_api_client(): void
    {
        $this->apiClient->method('testConnection')
            ->willReturn(['success' => true, 'message' => 'Connected']);

        $result = $this->service->testConnection();

        $this->assertTrue($result['success']);
    }

    public function test_is_configured_delegates_to_api_client(): void
    {
        $this->apiClient->method('isConfigured')
            ->willReturn(true);

        $this->assertTrue($this->service->isConfigured());
    }

    public function test_get_api_client_returns_client(): void
    {
        $client = $this->service->getApiClient();

        $this->assertInstanceOf(MetaApiClient::class, $client);
    }

    public function test_get_template_sync_service_returns_service(): void
    {
        $syncService = $this->service->getTemplateSyncService();

        $this->assertInstanceOf(TemplateSyncService::class, $syncService);
    }

    public function test_format_phone_removes_leading_zero_and_adds_country_code(): void
    {
        Queue::fake();
        Event::fake();

        // Test with SA default country
        config(['wba.phone.default_country' => 'SA']);

        $message = $this->service->send('0500000000', $this->template->id);
        $this->assertEquals('966500000000', $message->recipient_phone);
    }

    public function test_format_phone_handles_international_format(): void
    {
        Queue::fake();
        Event::fake();

        $message = $this->service->send('+966500000000', $this->template->id);
        $this->assertEquals('966500000000', $message->recipient_phone);
    }

    public function test_format_phone_removes_special_characters(): void
    {
        Queue::fake();
        Event::fake();

        $message = $this->service->send('966-50-000-0000', $this->template->id);
        $this->assertEquals('966500000000', $message->recipient_phone);
    }
}
