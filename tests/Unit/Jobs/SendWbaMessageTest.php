<?php

namespace Asimnet\WbaFilament\Tests\Unit\Jobs;

use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\TemplateCategory;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

/**
 * Exercises the connection-aware SendWbaMessage job. The job resolves the
 * message's connection through {@see WbaProviderManager::forConnection()} (or
 * the default provider when the message has no connection), so each test injects
 * a controllable provider through a partial-mocked manager rather than passing a
 * client directly.
 */
class SendWbaMessageTest extends TestCase
{
    public function test_handle_uses_explicit_image_header_metadata(): void
    {
        Event::fake();

        $template = $this->createTemplateWithHeader('IMAGE', 'image_template');
        $message = $this->createMessage($template, [
            'header_type' => 'image',
            'header_url' => 'https://example.com/header.jpg',
        ]);

        $provider = $this->createMock(MetaApiClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->expects($this->once())
            ->method('sendTemplateMessage')
            ->with(
                '966500000000',
                'image_template',
                'ar',
                [],
                [
                    'type' => 'image',
                    'url' => 'https://example.com/header.jpg',
                    'filename' => null,
                ],
                []
            )
            ->willReturn([
                'messages' => [['id' => 'wamid.image.123']],
            ]);

        $this->handleWithDefaultProvider($message, $provider);
    }

    public function test_handle_infers_flow_button_sub_type_from_template(): void
    {
        Event::fake();

        $template = WbaTemplate::create([
            'name' => 'Flow Template',
            'meta_template_name' => 'flow_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello'],
                [
                    'type' => 'BUTTONS',
                    'buttons' => [
                        ['type' => 'FLOW', 'text' => 'Open Flow'],
                    ],
                ],
            ],
        ]);

        $message = $this->createMessage(
            $template,
            [
                'button_parameters' => ['flow-token-123'],
            ],
            [
                'messageable_type' => 'App\\Models\\User',
                'messageable_id' => 42,
            ]
        );

        $provider = $this->createMock(MetaApiClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->expects($this->once())
            ->method('sendTemplateMessage')
            ->with(
                '966500000000',
                'flow_template',
                'ar',
                [],
                null,
                [[
                    'sub_type' => 'flow',
                    'index' => '0',
                    'flow_token' => 'flow-token-123',
                ]]
            )
            ->willReturn([
                'messages' => [['id' => 'wamid.flow.123']],
            ]);

        $this->handleWithDefaultProvider($message, $provider);

        $this->assertSame(
            '966500000000',
            Cache::get('wba:flow-recipient:central:'.sha1('flow-token-123'))
        );
        $this->assertSame(
            ['type' => 'App\\Models\\User', 'id' => 42],
            Cache::get('wba:flow-messageable:central:'.sha1('flow-token-123'))
        );
    }

    public function test_handle_adds_default_flow_button_component_without_metadata_parameters(): void
    {
        Event::fake();

        $template = WbaTemplate::create([
            'name' => 'Flow Template Without Params',
            'meta_template_name' => 'flow_template_without_params',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello'],
                [
                    'type' => 'BUTTONS',
                    'buttons' => [
                        ['type' => 'FLOW', 'text' => 'Open Flow'],
                    ],
                ],
            ],
        ]);

        $message = $this->createMessage($template, []);
        $expectedFlowToken = sprintf('wba-flow-%d-0', $message->id);

        $provider = $this->createMock(MetaApiClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->expects($this->once())
            ->method('sendTemplateMessage')
            ->with(
                '966500000000',
                'flow_template_without_params',
                'ar',
                [],
                null,
                [[
                    'sub_type' => 'flow',
                    'index' => '0',
                    'flow_token' => $expectedFlowToken,
                ]]
            )
            ->willReturn([
                'messages' => [['id' => 'wamid.flow.default.123']],
            ]);

        $this->handleWithDefaultProvider($message, $provider);

        $this->assertSame(
            $expectedFlowToken,
            $message->fresh()->metadata['generated_flow_tokens']['0'] ?? null
        );
        $this->assertSame(
            '966500000000',
            Cache::get('wba:flow-recipient:central:'.sha1($expectedFlowToken))
        );
    }

    public function test_handle_routes_marketing_template_to_mm_lite_when_enabled(): void
    {
        Event::fake();

        config(['wba.mm_lite.enabled' => true]);

        $template = WbaTemplate::create([
            'name' => 'Marketing Template',
            'meta_template_name' => 'promo_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'category' => TemplateCategory::Marketing,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello'],
            ],
        ]);

        $message = $this->createMessage($template, []);

        $provider = $this->createMock(MetaApiClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->method('capabilities')->willReturn($this->metaCapabilities());
        $provider->expects($this->once())
            ->method('isMarketingMessagesLiteEnabled')
            ->willReturn(true);
        $provider->expects($this->once())
            ->method('sendMarketingMessage')
            ->with('966500000000', 'promo_template', 'ar', [], null, [])
            ->willReturn([
                'messages' => [['id' => 'wamid.mm.123']],
            ]);
        $provider->expects($this->never())
            ->method('sendTemplateMessage');

        $this->handleWithDefaultProvider($message, $provider);

        $this->assertSame(MessageStatus::Sent, $message->fresh()->status);
    }

    public function test_handle_routes_utility_template_to_standard_endpoint(): void
    {
        Event::fake();

        config(['wba.mm_lite.enabled' => true]);

        $template = WbaTemplate::create([
            'name' => 'Utility Template',
            'meta_template_name' => 'utility_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'category' => TemplateCategory::Utility,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello'],
            ],
        ]);

        $message = $this->createMessage($template, []);

        $provider = $this->createMock(MetaApiClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->method('capabilities')->willReturn($this->metaCapabilities());
        $provider->expects($this->never())
            ->method('sendMarketingMessage');
        $provider->expects($this->once())
            ->method('sendTemplateMessage')
            ->willReturn([
                'messages' => [['id' => 'wamid.util.123']],
            ]);

        $this->handleWithDefaultProvider($message, $provider);

        $this->assertSame(MessageStatus::Sent, $message->fresh()->status);
    }

    public function test_handle_routes_marketing_template_to_standard_when_mm_lite_disabled(): void
    {
        Event::fake();

        config(['wba.mm_lite.enabled' => false]);

        $template = WbaTemplate::create([
            'name' => 'Marketing Template Disabled',
            'meta_template_name' => 'promo_disabled_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'category' => TemplateCategory::Marketing,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello'],
            ],
        ]);

        $message = $this->createMessage($template, []);

        $provider = $this->createMock(MetaApiClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->method('capabilities')->willReturn($this->metaCapabilities());
        $provider->expects($this->never())
            ->method('sendMarketingMessage');
        $provider->expects($this->once())
            ->method('sendTemplateMessage')
            ->willReturn([
                'messages' => [['id' => 'wamid.standard.123']],
            ]);

        $this->handleWithDefaultProvider($message, $provider);
    }

    public function test_handle_routes_marketing_to_standard_when_mm_lite_not_enabled_on_api(): void
    {
        Event::fake();

        config(['wba.mm_lite.enabled' => true]);

        $template = WbaTemplate::create([
            'name' => 'Marketing Not Enabled',
            'meta_template_name' => 'promo_not_enabled',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'category' => TemplateCategory::Marketing,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello'],
            ],
        ]);

        $message = $this->createMessage($template, []);

        $provider = $this->createMock(MetaApiClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->method('capabilities')->willReturn($this->metaCapabilities());
        $provider->expects($this->once())
            ->method('isMarketingMessagesLiteEnabled')
            ->willReturn(false);
        $provider->expects($this->never())
            ->method('sendMarketingMessage');
        $provider->expects($this->once())
            ->method('sendTemplateMessage')
            ->willReturn([
                'messages' => [['id' => 'wamid.fallback.123']],
            ]);

        $this->handleWithDefaultProvider($message, $provider);
    }

    public function test_handle_routes_through_message_connection_provider(): void
    {
        Event::fake();

        $template = $this->createTemplateWithHeader('IMAGE', 'conn_template');
        $connection = WbaConnection::query()->create([
            'name' => 'Faal Sandbox',
            'provider' => 'faal',
            'is_active' => true,
        ]);

        $message = $this->createMessage($template, [
            'header_type' => 'image',
            'header_url' => 'https://example.com/header.jpg',
        ], ['connection_id' => $connection->id]);

        $provider = $this->createMock(WbaProviderClient::class);
        $provider->method('getName')->willReturn('faal');
        $provider->method('capabilities')->willReturn($this->faalCapabilities());
        $provider->expects($this->once())
            ->method('sendTemplateMessage')
            ->willReturn(['success' => true]);

        $manager = \Mockery::mock(WbaProviderManager::class)->makePartial();
        $manager->shouldReceive('forConnection')
            ->with(\Mockery::on(fn ($arg) => $arg instanceof WbaConnection && $arg->is($connection)))
            ->andReturn($provider);
        $manager->shouldNotReceive('default');

        (new SendWbaMessage($message))->handle($manager);

        $fresh = $message->fresh();
        $this->assertSame(MessageStatus::Sent, $fresh->status);
        $this->assertStringStartsWith('faal-', $fresh->waba_message_id);
    }

    public function test_handle_marks_message_failed_with_failure_code_on_provider_error(): void
    {
        Event::fake();

        $template = $this->createTemplateWithHeader('IMAGE', 'failing_template');
        $message = $this->createMessage($template, []);

        $provider = $this->createMock(WbaProviderClient::class);
        $provider->method('getName')->willReturn('meta');
        $provider->method('capabilities')->willReturn($this->metaCapabilities());
        // Provider reports success=false with no id → message cannot be sent.
        $provider->method('sendTemplateMessage')->willReturn(['success' => false]);

        $this->handleWithDefaultProvider($message, $provider);

        $fresh = $message->fresh();
        $this->assertSame(MessageStatus::Failed, $fresh->status);
        $this->assertSame('NO_MESSAGE_ID', $fresh->failure_code);
        $this->assertNotNull($fresh->failure_reason);
    }

    protected function createTemplateWithHeader(string $headerFormat, string $metaTemplateName): WbaTemplate
    {
        return WbaTemplate::create([
            'name' => ucfirst(strtolower($headerFormat)).' Template',
            'meta_template_name' => $metaTemplateName,
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'HEADER', 'format' => $headerFormat],
                ['type' => 'BODY', 'text' => 'Hello'],
            ],
        ]);
    }

    protected function createMessage(WbaTemplate $template, array $metadata, array $attributes = []): WbaMessage
    {
        return WbaMessage::create(array_merge([
            'template_id' => $template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'metadata' => $metadata,
        ], $attributes));
    }

    /**
     * Run the job with a provider returned as the manager's default provider
     * (used for messages without an explicit connection).
     */
    protected function handleWithDefaultProvider(WbaMessage $message, WbaProviderClient $provider): void
    {
        $manager = \Mockery::mock(WbaProviderManager::class)->makePartial();
        $manager->shouldReceive('default')->andReturn($provider);

        (new SendWbaMessage($message))->handle($manager);
    }

    /**
     * @return array<string, bool>
     */
    protected function metaCapabilities(): array
    {
        return [
            'text' => true,
            'template' => true,
            'media_header' => true,
            'buttons' => true,
            'template_sync' => true,
            'marketing_mm_lite' => true,
            'subscriber_lookup' => false,
        ];
    }

    /**
     * @return array<string, bool>
     */
    protected function faalCapabilities(): array
    {
        return [
            'text' => true,
            'template' => true,
            'media_header' => true,
            'buttons' => true,
            'template_sync' => true,
            'marketing_mm_lite' => false,
            'subscriber_lookup' => true,
        ];
    }
}
