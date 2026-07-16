<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class MetaApiClientTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.api_url', 'https://graph.facebook.com/v24.0');
        $app['config']->set('wba.business_account_id', 'test_business_account');
        $app['config']->set('wba.phone_number_id', 'test_phone_number');
        $app['config']->set('wba.access_token', 'test_access_token');
        $app['config']->set('wba.logging.enabled', false);
    }

    public function test_is_configured_returns_true_when_credentials_are_set(): void
    {
        $client = new MetaApiClient;

        $this->assertTrue($client->isConfigured());
    }

    public function test_is_configured_returns_false_when_credentials_are_missing(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->assertFalse($client->isConfigured());
    }

    public function test_get_api_url_returns_configured_url(): void
    {
        $client = new MetaApiClient;

        $this->assertEquals('https://graph.facebook.com/v24.0', $client->getApiUrl());
    }

    public function test_get_business_account_id_returns_configured_id(): void
    {
        $client = new MetaApiClient;

        $this->assertEquals('test_business_account', $client->getBusinessAccountId());
    }

    public function test_get_phone_number_id_returns_configured_id(): void
    {
        $client = new MetaApiClient;

        $this->assertEquals('test_phone_number', $client->getPhoneNumberId());
    }

    public function test_get_access_token_returns_configured_token(): void
    {
        $client = new MetaApiClient;

        $this->assertEquals('test_access_token', $client->getAccessToken());
    }

    public function test_get_approved_templates_returns_empty_array_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->assertEquals([], $client->getApprovedTemplates());
    }

    public function test_get_approved_templates_returns_templates_on_success(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'data' => [
                    ['name' => 'template_1', 'status' => 'APPROVED', 'language' => 'ar'],
                    ['name' => 'template_2', 'status' => 'APPROVED', 'language' => 'en'],
                ],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $templates = $client->getApprovedTemplates();

        $this->assertCount(2, $templates);
        $this->assertEquals('template_1', $templates[0]['name']);
        $this->assertEquals('template_2', $templates[1]['name']);
    }

    public function test_get_approved_templates_returns_empty_array_on_failure(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $client = new MetaApiClient;
        $templates = $client->getApprovedTemplates();

        $this->assertEquals([], $templates);
    }

    public function test_test_connection_returns_success_on_valid_credentials(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'id' => 'test_business_account',
                'name' => 'Test Business',
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->testConnection();

        $this->assertTrue($result['success']);
        $this->assertEquals('Test Business', $result['business_account_name']);
    }

    public function test_test_connection_returns_failure_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;
        $result = $client->testConnection();

        $this->assertFalse($result['success']);
        $this->assertEquals('CREDENTIALS_MISSING', $result['error_code']);
    }

    public function test_test_connection_returns_failure_on_api_error(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'error' => [
                    'message' => 'Invalid token',
                    'code' => 190,
                ],
            ], 401),
        ]);

        $client = new MetaApiClient;
        $result = $client->testConnection();

        $this->assertFalse($result['success']);
    }

    public function test_send_template_message_throws_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->expectException(\Exception::class);

        $client->sendTemplateMessage('966500000000', 'test_template', 'ar');
    }

    public function test_send_template_message_returns_response_on_success(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'contacts' => [['wa_id' => '966500000000']],
                'messages' => [['id' => 'wamid.123']],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->sendTemplateMessage('966500000000', 'test_template', 'ar', ['param1']);

        $this->assertNotNull($result);
        $this->assertEquals('wamid.123', $result['messages'][0]['id']);
    }

    public function test_send_template_message_includes_image_header(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.123']],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->sendTemplateMessage(
            '966500000000',
            'test_template',
            'ar',
            ['param1'],
            [
                'type' => 'image',
                'url' => 'https://example.com/image.jpg',
            ]
        );

        $this->assertNotNull($result);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return isset($body['template']['components'][0]['type'])
                && $body['template']['components'][0]['type'] === 'header';
        });
    }

    public function test_send_template_message_throws_exception_on_failure(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'error' => [
                    'message' => 'Invalid template parameters',
                    'code' => 100,
                ],
            ], 400),
        ]);

        $client = new MetaApiClient;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid template parameters');

        $client->sendTemplateMessage('966500000000', 'test_template', 'ar');
    }

    public function test_send_template_message_includes_error_details_in_exception(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'error' => [
                    'message' => 'Parameter format does not match',
                    'code' => 132012,
                    'error_data' => [
                        'details' => 'header: Format mismatch, expected IMAGE',
                    ],
                ],
            ], 400),
        ]);

        $client = new MetaApiClient;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Parameter format does not match - header: Format mismatch, expected IMAGE');

        $client->sendTemplateMessage('966500000000', 'test_template', 'ar');
    }

    public function test_create_template_throws_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->expectException(\Exception::class);

        $client->createTemplate(['name' => 'new_template']);
    }

    public function test_create_template_returns_response_on_success(): void
    {
        Http::fake([
            'graph.facebook.com/*/message_templates' => Http::response([
                'id' => 'template_id_123',
                'status' => 'PENDING',
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->createTemplate([
            'name' => 'new_template',
            'language' => 'ar',
            'category' => 'MARKETING',
            'components' => [],
        ]);

        $this->assertNotNull($result);
        $this->assertEquals('template_id_123', $result['id']);
    }

    public function test_delete_template_throws_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->expectException(\Exception::class);

        $client->deleteTemplate('template_name');
    }

    public function test_delete_template_returns_true_on_success(): void
    {
        Http::fake([
            'graph.facebook.com/*/message_templates*' => Http::response(['success' => true], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->deleteTemplate('template_name');

        $this->assertTrue($result);
    }

    public function test_delete_template_returns_false_on_failure(): void
    {
        Http::fake([
            'graph.facebook.com/*/message_templates*' => Http::response(['error' => 'Not found'], 404),
        ]);

        $client = new MetaApiClient;
        $result = $client->deleteTemplate('template_name');

        $this->assertFalse($result);
    }

    public function test_send_template_message_includes_document_header_with_array(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.123']],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->sendTemplateMessage(
            '966500000000',
            'test_template',
            'ar',
            ['param1'],
            [
                'type' => 'document',
                'url' => 'https://example.com/document.pdf',
                'filename' => 'my-document.pdf',
            ]
        );

        $this->assertNotNull($result);

        Http::assertSent(function ($request) {
            $body = $request->data();

            // Check that header component exists with document type
            $headerComponent = collect($body['template']['components'] ?? [])
                ->firstWhere('type', 'header');

            return $headerComponent !== null
                && isset($headerComponent['parameters'][0]['type'])
                && $headerComponent['parameters'][0]['type'] === 'document'
                && isset($headerComponent['parameters'][0]['document']['link'])
                && isset($headerComponent['parameters'][0]['document']['filename']);
        });
    }

    public function test_send_template_message_includes_video_header_with_array(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.123']],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->sendTemplateMessage(
            '966500000000',
            'test_template',
            'ar',
            ['param1'],
            [
                'type' => 'video',
                'url' => 'https://example.com/video.mp4',
            ]
        );

        $this->assertNotNull($result);

        Http::assertSent(function ($request) {
            $body = $request->data();

            // Check that header component exists with video type
            $headerComponent = collect($body['template']['components'] ?? [])
                ->firstWhere('type', 'header');

            return $headerComponent !== null
                && isset($headerComponent['parameters'][0]['type'])
                && $headerComponent['parameters'][0]['type'] === 'video'
                && isset($headerComponent['parameters'][0]['video']['link']);
        });
    }

    public function test_send_template_message_includes_image_header_with_array(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.123']],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->sendTemplateMessage(
            '966500000000',
            'test_template',
            'ar',
            ['param1'],
            [
                'type' => 'image',
                'url' => 'https://example.com/image.jpg',
            ]
        );

        $this->assertNotNull($result);

        Http::assertSent(function ($request) {
            $body = $request->data();

            // Check that header component exists with image type
            $headerComponent = collect($body['template']['components'] ?? [])
                ->firstWhere('type', 'header');

            return $headerComponent !== null
                && isset($headerComponent['parameters'][0]['type'])
                && $headerComponent['parameters'][0]['type'] === 'image'
                && isset($headerComponent['parameters'][0]['image']['link']);
        });
    }

    public function test_send_template_message_normalizes_button_sub_type(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.123']],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->sendTemplateMessage(
            '966500000000',
            'test_template',
            'ar',
            ['param1'],
            null,
            [
                [
                    'type' => 'URL',
                    'value' => 'invoice-123',
                    'index' => 0,
                ],
            ]
        );

        $this->assertNotNull($result);

        Http::assertSent(function ($request) {
            $body = $request->data();

            $buttonComponent = collect($body['template']['components'] ?? [])
                ->firstWhere('type', 'button');

            return $buttonComponent !== null
                && ($buttonComponent['sub_type'] ?? null) === 'url'
                && ($buttonComponent['parameters'][0]['text'] ?? null) === 'invoice-123';
        });
    }

    public function test_get_message_status_returns_null_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->assertNull($client->getMessageStatus('wamid.abc'));
    }

    public function test_get_message_status_returns_null_when_pull_disabled(): void
    {
        config(['wba.enable_status_pull' => false]);

        $client = new MetaApiClient;

        $this->assertNull($client->getMessageStatus('wamid.abc'));
    }

    public function test_get_marketing_messages_onboarding_status_returns_string_when_eligible(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_business_account*' => Http::response([
                'marketing_messages_onboarding_status' => 'ELIGIBLE',
                'id' => 'test_business_account',
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->getMarketingMessagesOnboardingStatus();

        $this->assertEquals('ELIGIBLE', $result);
    }

    public function test_get_marketing_messages_onboarding_status_returns_array_when_tos_signed(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_business_account*' => Http::response([
                'marketing_messages_onboarding_status' => [
                    'status' => 'TERM_OF_SERVICE_SIGNED',
                    'time' => '2024-01-15T10:30:00+0000',
                ],
                'id' => 'test_business_account',
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->getMarketingMessagesOnboardingStatus();

        $this->assertIsArray($result);
        $this->assertEquals('TERM_OF_SERVICE_SIGNED', $result['status']);
    }

    public function test_get_marketing_messages_onboarding_status_returns_null_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->assertNull($client->getMarketingMessagesOnboardingStatus());
    }

    public function test_get_marketing_messages_lite_api_status_returns_enabled(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_business_account*' => Http::response([
                'marketing_messages_lite_api_status' => [
                    'current_status' => 'ENABLED',
                ],
                'id' => 'test_business_account',
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->getMarketingMessagesLiteApiStatus();

        $this->assertIsArray($result);
        $this->assertEquals('ENABLED', $result['current_status']);
    }

    public function test_get_marketing_messages_lite_api_status_returns_null_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->assertNull($client->getMarketingMessagesLiteApiStatus());
    }

    public function test_is_marketing_messages_lite_enabled_returns_true_when_enabled(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_business_account*' => Http::response([
                'marketing_messages_lite_api_status' => [
                    'current_status' => 'ENABLED',
                ],
            ], 200),
        ]);

        $client = new MetaApiClient;

        $this->assertTrue($client->isMarketingMessagesLiteEnabled());
    }

    public function test_is_marketing_messages_lite_enabled_returns_true_when_onboarded(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_business_account*' => Http::response([
                'marketing_messages_lite_api_status' => [
                    'current_status' => 'ONBOARDED',
                ],
            ], 200),
        ]);

        $client = new MetaApiClient;

        $this->assertTrue($client->isMarketingMessagesLiteEnabled());
    }

    public function test_is_marketing_messages_lite_enabled_returns_false_when_not_enabled(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_business_account*' => Http::response([
                'marketing_messages_lite_api_status' => [
                    'current_status' => 'DISABLED',
                ],
            ], 200),
        ]);

        $client = new MetaApiClient;

        $this->assertFalse($client->isMarketingMessagesLiteEnabled());
    }

    public function test_is_marketing_messages_lite_enabled_returns_false_when_api_fails(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $client = new MetaApiClient;

        $this->assertFalse($client->isMarketingMessagesLiteEnabled());
    }

    public function test_send_marketing_message_posts_to_marketing_messages_endpoint(): void
    {
        Http::fake([
            'graph.facebook.com/*/marketing_messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.mm.123']],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $result = $client->sendMarketingMessage('966500000000', 'promo_template', 'ar', ['param1']);

        $this->assertNotNull($result);
        $this->assertEquals('wamid.mm.123', $result['messages'][0]['id']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/marketing_messages')
                && $request->data()['recipient_type'] === 'individual';
        });
    }

    public function test_send_marketing_message_throws_when_not_configured(): void
    {
        config(['wba.access_token' => null]);

        $client = new MetaApiClient;

        $this->expectException(\Exception::class);

        $client->sendMarketingMessage('966500000000', 'promo_template', 'ar');
    }

    public function test_send_marketing_message_throws_on_api_error(): void
    {
        Http::fake([
            'graph.facebook.com/*/marketing_messages' => Http::response([
                'error' => [
                    'message' => 'Not eligible for MM Lite',
                    'code' => 100,
                ],
            ], 400),
        ]);

        $client = new MetaApiClient;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Not eligible for MM Lite');

        $client->sendMarketingMessage('966500000000', 'promo_template', 'ar');
    }

    public function test_get_conversation_analytics_defaults_to_daily_granularity(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'conversation_analytics' => ['data' => []],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $client->getConversationAnalytics('1750000000', '1752000000');

        Http::assertSent(function ($request) {
            return str_contains($request->data()['fields'] ?? '', 'granularity(DAILY)');
        });
    }

    public function test_get_conversation_analytics_sends_monthly_granularity(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'conversation_analytics' => ['data' => []],
            ], 200),
        ]);

        $client = new MetaApiClient;
        $client->getConversationAnalytics('1750000000', '1752000000', 'MONTHLY', ['conversation_category']);

        Http::assertSent(function ($request) {
            $fields = $request->data()['fields'] ?? '';

            return str_contains($fields, 'granularity(MONTHLY)')
                && str_contains($fields, 'dimensions([conversation_category])');
        });
    }
}
