<?php

namespace Asimnet\WbaFilament\Tests\Feature\Notifications;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Asimnet\WbaFilament\Contracts\ConnectionResolver;
use Asimnet\WbaFilament\Contracts\ContactResolver;
use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Resolvers\DefaultConnectionResolver;
use Asimnet\WbaFilament\Resolvers\DefaultContactResolver;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Services\WbaService;
use Asimnet\WbaFilament\Tests\Fixtures\FakeInvalidNotification;
use Asimnet\WbaFilament\Tests\Fixtures\FakeNotifiable;
use Asimnet\WbaFilament\Tests\Fixtures\FakeProviderClient;
use Asimnet\WbaFilament\Tests\Fixtures\FakeQueuedTemplateNotification;
use Asimnet\WbaFilament\Tests\Fixtures\FakeTemplateNotification;
use Asimnet\WbaFilament\Tests\Fixtures\FakeTextNotification;
use Asimnet\WbaFilament\Tests\Fixtures\FakeUntrackedTemplateNotification;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

class WbaChannelTest extends TestCase
{
    protected WbaConnection $connection;

    protected WbaTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = WbaConnection::query()->create([
            'name' => 'Primary',
            'provider' => 'meta',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->template = WbaTemplate::create([
            'name' => 'OTP',
            'meta_template_name' => 'otp_code',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Positional,
            'components' => [
                ['type' => 'BODY', 'text' => 'Your code is {{1}}'],
            ],
        ]);
    }

    public function test_non_queued_notification_sends_inline_and_creates_message(): void
    {
        Queue::fake();

        $channel = $this->channelWithFakeProvider();
        $notifiable = new FakeNotifiable;

        $message = $channel->send($notifiable, new FakeTemplateNotification);

        // OTP-style: nothing is queued, the message reaches "sent" synchronously.
        Queue::assertNothingPushed();
        $this->assertInstanceOf(WbaMessage::class, $message);
        $this->assertSame(MessageStatus::Sent, $message->status);
        $this->assertSame($this->connection->id, $message->connection_id);
        $this->assertSame('966500000000', $message->recipient_phone);
        $this->assertSame($this->template->id, $message->template_id);
        $this->assertSame(['1436'], $message->parameters);
    }

    public function test_queued_notification_uses_the_queued_path(): void
    {
        Queue::fake();

        $channel = $this->channelWithFakeProvider();

        $message = $channel->send(new FakeNotifiable, new FakeQueuedTemplateNotification);

        // Queued notifications go through the normal queued send path.
        Queue::assertPushed(SendWbaMessage::class);
        $this->assertInstanceOf(WbaMessage::class, $message);
        $this->assertSame(MessageStatus::Pending, $message->status);
        $this->assertSame($this->connection->id, $message->connection_id);
    }

    public function test_untracked_template_notification_sends_directly_without_creating_a_message(): void
    {
        Queue::fake();

        $provider = new FakeProviderClient;
        $channel = $this->channelWithFakeProvider($provider);

        $result = $channel->send(new FakeNotifiable, new FakeUntrackedTemplateNotification);

        // Untracked template sends bypass the wba_* tables entirely (central-schema
        // OTP shape): no WbaMessage row, nothing queued, delivered inline.
        $this->assertNull($result);
        $this->assertSame(0, WbaMessage::query()->count());
        Queue::assertNothingPushed();

        // The provider received the resolved template send with formatted phone,
        // template name/language, body params and button params from the DTO.
        $this->assertCount(1, $provider->sentTemplates);
        $this->assertSame('966500000000', $provider->sentTemplates[0]['phone']);
        $this->assertSame('otp_code', $provider->sentTemplates[0]['template']);
        $this->assertSame('ar', $provider->sentTemplates[0]['language']);
        $this->assertSame(['1436'], $provider->sentTemplates[0]['parameters']);
        $this->assertSame(['1436'], $provider->sentTemplates[0]['button_parameters']);
    }

    public function test_text_notification_sends_directly_and_returns_null(): void
    {
        Queue::fake();

        $provider = new FakeProviderClient;
        $channel = $this->channelWithFakeProvider($provider);

        $result = $channel->send(new FakeNotifiable, new FakeTextNotification);

        // Free-form text has no template row to link, so no WbaMessage is created.
        $this->assertNull($result);
        $this->assertSame(0, WbaMessage::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_notification_without_phone_is_skipped_and_logged(): void
    {
        Queue::fake();
        Log::spy();

        $channel = $this->channelWithFakeProvider();
        $notifiable = new FakeNotifiable(phone: null);

        $result = $channel->send($notifiable, new FakeTemplateNotification);

        $this->assertNull($result);
        $this->assertSame(0, WbaMessage::query()->count());
        Queue::assertNothingPushed();
        Log::shouldHaveReceived('warning')
            ->atLeast()
            ->once()
            ->withArgs(fn (string $message) => str_contains($message, 'no phone resolved'));
    }

    public function test_notification_without_to_wba_method_throws(): void
    {
        $channel = $this->channelWithFakeProvider();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must define a toWba() method');

        $channel->send(new FakeNotifiable, new FakeInvalidNotification);
    }

    public function test_resolves_named_connection_from_message(): void
    {
        Queue::fake();

        $named = WbaConnection::query()->create([
            'name' => 'Faal',
            'provider' => 'meta',
            'is_active' => true,
            'is_default' => false,
        ]);

        $channel = $this->channelWithFakeProvider();

        $message = $channel->send(
            new FakeNotifiable,
            new FakeTemplateNotification(connection: 'Faal'),
        );

        $this->assertSame($named->id, $message->connection_id);
    }

    public function test_phone_resolution_prefers_route_notification_for(): void
    {
        Queue::fake();

        $channel = $this->channelWithFakeProvider();

        $notifiable = new class extends FakeNotifiable
        {
            public function routeNotificationForWba(): string
            {
                return '966599999999';
            }
        };

        $message = $channel->send($notifiable, new FakeTemplateNotification);

        $this->assertSame('966599999999', $message->recipient_phone);
    }

    /**
     * Build a WbaChannel with the default resolvers and a WbaService whose
     * provider manager resolves to a fake (no HTTP) client.
     */
    protected function channelWithFakeProvider(?FakeProviderClient $provider = null): WbaChannel
    {
        $provider ??= new FakeProviderClient;

        $manager = \Mockery::mock(WbaProviderManager::class)->makePartial();
        $manager->shouldReceive('forConnection')->andReturn($provider);

        $service = new WbaService(
            $this->createMock(TemplateSyncService::class),
            $manager,
        );

        return new WbaChannel(
            $service,
            new DefaultConnectionResolver,
            new DefaultContactResolver,
        );
    }

    public function test_channel_resolves_contracts_from_the_container(): void
    {
        $channel = app(WbaChannel::class);

        $this->assertInstanceOf(WbaChannel::class, $channel);
        $this->assertInstanceOf(DefaultConnectionResolver::class, app(ConnectionResolver::class));
        $this->assertInstanceOf(DefaultContactResolver::class, app(ContactResolver::class));
    }
}
