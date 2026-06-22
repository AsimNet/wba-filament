<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Events\MessageQueued;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Asimnet\WbaFilament\Messages\WbaTextMessage;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Services\WbaService;
use Asimnet\WbaFilament\Tests\Fixtures\FakeProviderClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

class WbaServiceTest extends TestCase
{
    protected WbaService $service;

    protected TemplateSyncService $syncService;

    protected WbaTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->syncService = $this->createMock(TemplateSyncService::class);
        $this->service = new WbaService($this->syncService);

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
        $this->expectException(ModelNotFoundException::class);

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

    public function test_test_connection_delegates_to_default_provider(): void
    {
        $provider = new FakeProviderClient;

        $service = $this->serviceWithProviderManager(function ($manager) use ($provider) {
            $manager->shouldReceive('default')->andReturn($provider);
        });

        $result = $service->testConnection();

        $this->assertTrue($result['success']);
    }

    public function test_test_connection_delegates_to_connection_provider(): void
    {
        $provider = new FakeProviderClient;
        $connection = $this->fakeConnection();

        $service = $this->serviceWithProviderManager(function ($manager) use ($provider, $connection) {
            $manager->shouldReceive('forConnection')->with($connection)->andReturn($provider);
        });

        $result = $service->testConnection($connection);

        $this->assertTrue($result['success']);
    }

    public function test_is_configured_delegates_to_default_provider(): void
    {
        $provider = new FakeProviderClient;
        $provider->configured = true;

        $service = $this->serviceWithProviderManager(function ($manager) use ($provider) {
            $manager->shouldReceive('default')->andReturn($provider);
        });

        $this->assertTrue($service->isConfigured());
    }

    public function test_is_configured_delegates_to_connection_provider(): void
    {
        $provider = new FakeProviderClient;
        $provider->configured = false;
        $connection = $this->fakeConnection();

        $service = $this->serviceWithProviderManager(function ($manager) use ($provider, $connection) {
            $manager->shouldReceive('forConnection')->with($connection)->andReturn($provider);
        });

        $this->assertFalse($service->isConfigured($connection));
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

    public function test_dispatch_to_connection_creates_pending_message_with_connection_id(): void
    {
        Queue::fake();
        Event::fake([MessageQueued::class]);

        $connection = $this->fakeConnection();

        $message = $this->service->dispatchToConnection(
            $connection,
            '966500000000',
            $this->template->id,
            ['John'],
        );

        $this->assertDatabaseHas('wba_messages', [
            'id' => $message->id,
            'template_id' => $this->template->id,
            'connection_id' => $connection->id,
            'recipient_phone' => '966500000000',
            'status' => 'pending',
        ]);
        $this->assertNull($message->campaign_id);

        Queue::assertPushed(SendWbaMessage::class);
        Event::assertDispatched(MessageQueued::class);
    }

    public function test_dispatch_to_connection_links_campaign_when_given(): void
    {
        Queue::fake();
        Event::fake();

        $connection = $this->fakeConnection();
        $campaign = $this->service->createCampaign('Promo', $connection, $this->template->id);

        $message = $this->service->dispatchToConnection(
            $connection,
            '966500000000',
            $this->template->id,
            ['John'],
            campaign: $campaign,
        );

        $this->assertEquals($campaign->id, $message->campaign_id);
        $this->assertEquals($connection->id, $message->connection_id);
    }

    public function test_dispatch_to_connection_schedules_with_delay(): void
    {
        Queue::fake();
        Event::fake();

        $connection = $this->fakeConnection();
        $scheduledAt = now()->addHour();

        $message = $this->service->dispatchToConnection(
            $connection,
            '966500000000',
            $this->template->id,
            [],
            scheduledAt: $scheduledAt,
        );

        $this->assertEquals($scheduledAt->format('Y-m-d H:i'), $message->scheduled_at->format('Y-m-d H:i'));

        Queue::assertPushed(SendWbaMessage::class, fn ($job) => $job->delay !== null);
    }

    public function test_dispatch_to_connection_sends_inline_when_requested(): void
    {
        Queue::fake();
        Event::fake([MessageQueued::class]);

        $provider = new FakeProviderClient;
        $connection = $this->fakeConnection();

        $service = $this->serviceWithProviderManager(function ($manager) use ($provider, $connection) {
            $manager->shouldReceive('forConnection')->with(\Mockery::on(
                fn ($arg) => $arg instanceof WbaConnection && $arg->is($connection)
            ))->andReturn($provider);
        });

        $message = $service->dispatchToConnection(
            $connection,
            '966500000000',
            $this->template->id,
            ['John'],
            sendInline: true,
        );

        // Inline send runs the job synchronously: nothing is queued and the
        // message reaches the sent status via the fake provider's response.
        Queue::assertNothingPushed();
        $this->assertEquals(MessageStatus::Sent, $message->status);
    }

    public function test_create_campaign_persists_attributes(): void
    {
        $connection = $this->fakeConnection();

        $campaign = $this->service->createCampaign(
            'Eid Greetings',
            $connection,
            $this->template->id,
            filtersSnapshot: ['city' => 'Riyadh'],
            createdBy: 7,
        );

        $this->assertDatabaseHas('wba_campaigns', [
            'id' => $campaign->id,
            'name' => 'Eid Greetings',
            'connection_id' => $connection->id,
            'template_id' => $this->template->id,
            'created_by' => 7,
        ]);
        $this->assertSame(['city' => 'Riyadh'], $campaign->filters_snapshot);
    }

    public function test_send_message_dto_resolves_template_by_name_and_dispatches(): void
    {
        Queue::fake();
        Event::fake([MessageQueued::class]);

        $connection = $this->fakeConnection();

        $dto = WbaTemplateMessage::make('test_template')
            ->language('ar')
            ->params(['John']);

        $message = $this->service->sendMessage($connection, '966500000000', $dto);

        $this->assertInstanceOf(WbaMessage::class, $message);
        $this->assertEquals($this->template->id, $message->template_id);
        $this->assertEquals($connection->id, $message->connection_id);
        $this->assertEquals(['John'], $message->parameters);

        Queue::assertPushed(SendWbaMessage::class);
    }

    public function test_send_message_dto_sends_inline_when_requested(): void
    {
        Queue::fake();
        Event::fake([MessageQueued::class]);

        $provider = new FakeProviderClient;
        $connection = $this->fakeConnection();

        $service = $this->serviceWithProviderManager(function ($manager) use ($provider) {
            $manager->shouldReceive('forConnection')->andReturn($provider);
        });

        $dto = WbaTemplateMessage::make('test_template')->params(['John']);

        $message = $service->sendMessage($connection, '966500000000', $dto, ['inline' => true]);

        Queue::assertNothingPushed();
        $this->assertEquals(MessageStatus::Sent, $message->status);
    }

    public function test_send_message_dto_passes_header_media_and_buttons_as_metadata(): void
    {
        Queue::fake();
        Event::fake();

        $connection = $this->fakeConnection();

        $dto = WbaTemplateMessage::make('test_template')
            ->headerMedia(['type' => 'image', 'url' => 'https://example.test/a.jpg'])
            ->buttons(['SAVE']);

        $message = $this->service->sendMessage($connection, '966500000000', $dto);

        $this->assertSame('image', $message->metadata['header_type']);
        $this->assertSame('https://example.test/a.jpg', $message->metadata['header_url']);
        $this->assertSame(['SAVE'], $message->metadata['button_parameters']);
    }

    public function test_send_message_dto_with_text_sends_through_provider_and_returns_null(): void
    {
        Queue::fake();

        $provider = new FakeProviderClient;
        $connection = $this->fakeConnection();

        $service = $this->serviceWithProviderManager(function ($manager) use ($provider, $connection) {
            $manager->shouldReceive('forConnection')->with($connection)->andReturn($provider);
        });

        $result = $service->sendMessage($connection, '966500000000', WbaTextMessage::make('Hi there'));

        $this->assertNull($result);
        $this->assertSame(0, WbaMessage::query()->count());
        Queue::assertNothingPushed();
    }

    protected function fakeConnection(string $provider = 'meta'): WbaConnection
    {
        return WbaConnection::query()->create([
            'name' => 'Test '.$provider,
            'provider' => $provider,
            'is_active' => true,
            'is_default' => true,
        ]);
    }

    /**
     * Build a WbaService whose provider manager is a partial mock, so provider
     * resolution can be controlled without hitting real clients.
     */
    protected function serviceWithProviderManager(\Closure $configure): WbaService
    {
        $manager = \Mockery::mock(WbaProviderManager::class)->makePartial();
        $configure($manager);

        return new WbaService($this->syncService, $manager);
    }
}
