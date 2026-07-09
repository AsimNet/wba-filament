<?php

namespace Asimnet\WbaFilament\Tests\Unit\Jobs;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\TemplateCategory;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

class SendWbaMessageTest extends TestCase
{
    public function test_job_uses_the_host_default_queue_connection_by_default(): void
    {
        config()->set('wba.queue.connection', null);

        $template = $this->createTemplateWithHeader('IMAGE', 'default_connection_template');
        $message = $this->createMessage($template, []);

        $job = new SendWbaMessage($message);

        $this->assertNull($job->connection);
        $this->assertSame('whatsapp', $job->queue);
    }

    public function test_job_uses_the_configured_queue_connection(): void
    {
        config()->set('wba.queue.connection', 'redis');

        $template = $this->createTemplateWithHeader('IMAGE', 'redis_connection_template');
        $message = $this->createMessage($template, []);

        $job = new SendWbaMessage($message);

        $this->assertSame('redis', $job->connection);
    }

    public function test_handle_uses_explicit_image_header_metadata(): void
    {
        Event::fake();

        $template = $this->createTemplateWithHeader('IMAGE', 'image_template');
        $message = $this->createMessage($template, [
            'header_type' => 'image',
            'header_url' => 'https://example.com/header.jpg',
        ]);

        $client = $this->createMock(MetaApiClient::class);
        $client->expects($this->once())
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

        (new SendWbaMessage($message))->handle($client);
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

        $client = $this->createMock(MetaApiClient::class);
        $client->expects($this->once())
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

        (new SendWbaMessage($message))->handle($client);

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

        $client = $this->createMock(MetaApiClient::class);
        $client->expects($this->once())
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

        (new SendWbaMessage($message))->handle($client);

        $this->assertSame(
            $expectedFlowToken,
            $message->fresh()->metadata['generated_flow_tokens']['0'] ?? null
        );
        $this->assertSame(
            '966500000000',
            Cache::get('wba:flow-recipient:central:'.sha1($expectedFlowToken))
        );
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

        $client = $this->createMock(MetaApiClient::class);
        $client->expects($this->once())
            ->method('isMarketingMessagesLiteEnabled')
            ->willReturn(true);
        $client->expects($this->once())
            ->method('sendMarketingMessage')
            ->with('966500000000', 'promo_template', 'ar', [], null, [])
            ->willReturn([
                'messages' => [['id' => 'wamid.mm.123']],
            ]);
        $client->expects($this->never())
            ->method('sendTemplateMessage');

        (new SendWbaMessage($message))->handle($client);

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

        $client = $this->createMock(MetaApiClient::class);
        $client->expects($this->never())
            ->method('sendMarketingMessage');
        $client->expects($this->once())
            ->method('sendTemplateMessage')
            ->willReturn([
                'messages' => [['id' => 'wamid.util.123']],
            ]);

        (new SendWbaMessage($message))->handle($client);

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

        $client = $this->createMock(MetaApiClient::class);
        $client->expects($this->never())
            ->method('sendMarketingMessage');
        $client->expects($this->once())
            ->method('sendTemplateMessage')
            ->willReturn([
                'messages' => [['id' => 'wamid.standard.123']],
            ]);

        (new SendWbaMessage($message))->handle($client);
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

        $client = $this->createMock(MetaApiClient::class);
        $client->expects($this->once())
            ->method('isMarketingMessagesLiteEnabled')
            ->willReturn(false);
        $client->expects($this->never())
            ->method('sendMarketingMessage');
        $client->expects($this->once())
            ->method('sendTemplateMessage')
            ->willReturn([
                'messages' => [['id' => 'wamid.fallback.123']],
            ]);

        (new SendWbaMessage($message))->handle($client);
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
}
