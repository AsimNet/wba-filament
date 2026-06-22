<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Exception;
use Illuminate\Support\Facades\Http;

/**
 * Proves the Meta client is fully driven by a WbaConnection for every
 * operation: credentials, base URL, send template (body/header/buttons),
 * send text, list approved templates, and testConnection — with loud error
 * handling on 4xx/5xx and malformed responses.
 */
class MetaApiClientConnectionTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);

        // No global flat credentials: the connection is the only source of truth.
        $app['config']->set('wba.api_url', null);
        $app['config']->set('wba.app_id', null);
        $app['config']->set('wba.business_account_id', null);
        $app['config']->set('wba.phone_number_id', null);
        $app['config']->set('wba.access_token', null);
    }

    protected function metaConnection(array $overrides = []): WbaConnection
    {
        return WbaConnection::query()->create([
            'name' => 'Meta Primary',
            'provider' => 'meta',
            'credentials' => array_merge([
                'api_url' => 'https://graph.facebook.com/v24.0',
                'access_token' => 'conn-token',
                'phone_number_id' => 'conn-phone',
                'business_account_id' => 'conn-business',
            ], $overrides),
        ]);
    }

    public function test_client_is_driven_by_connection_credentials_and_base_url(): void
    {
        $client = (new MetaApiClient)->forConnection($this->metaConnection([
            'api_url' => 'https://graph.facebook.com/v99.0',
        ]));

        $this->assertTrue($client->isConfigured());
        $this->assertSame('conn-token', $client->getAccessToken());
        $this->assertSame('conn-phone', $client->getPhoneNumberId());
        $this->assertSame('conn-business', $client->getBusinessAccountId());
        $this->assertSame('https://graph.facebook.com/v99.0', $client->getApiUrl());
    }

    public function test_send_template_message_uses_connection_credentials_with_body_header_and_buttons(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.conn.123']],
            ], 200),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $result = $client->sendTemplateMessage(
            '966500000000',
            'order_update',
            'ar',
            ['Ahmed', '#1234'],
            ['type' => 'image', 'url' => 'https://example.com/banner.jpg'],
            [['type' => 'url', 'value' => 'track-1234', 'index' => 0]],
        );

        $this->assertSame('wamid.conn.123', $result['messages'][0]['id']);

        Http::assertSent(function ($request) {
            $body = $request->data();
            $components = collect($body['template']['components'] ?? []);

            return str_contains($request->url(), 'conn-phone/messages')
                && $request->hasHeader('Authorization', 'Bearer conn-token')
                && ($body['template']['name'] ?? null) === 'order_update'
                && ($body['template']['language']['code'] ?? null) === 'ar'
                && $components->firstWhere('type', 'header') !== null
                && $components->firstWhere('type', 'body') !== null
                && $components->firstWhere('type', 'button') !== null
                && ($components->firstWhere('type', 'body')['parameters'][0]['text'] ?? null) === 'Ahmed'
                && ($components->firstWhere('type', 'button')['parameters'][0]['text'] ?? null) === 'track-1234';
        });
    }

    public function test_send_text_message_uses_connection_endpoint_and_token(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.text.1']],
            ], 200),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $result = $client->sendTextMessage('966500000000', 'Hello from a connection');

        $this->assertSame('wamid.text.1', $result['messages'][0]['id']);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains($request->url(), 'conn-phone/messages')
                && $request->hasHeader('Authorization', 'Bearer conn-token')
                && ($body['type'] ?? null) === 'text'
                && ($body['text']['body'] ?? null) === 'Hello from a connection';
        });
    }

    public function test_get_approved_templates_hits_connection_business_account(): void
    {
        Http::fake([
            'graph.facebook.com/*/message_templates*' => Http::response([
                'data' => [
                    ['name' => 'approved_one', 'status' => 'APPROVED', 'language' => 'ar'],
                ],
            ], 200),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $templates = $client->getApprovedTemplates();

        $this->assertCount(1, $templates);
        $this->assertSame('approved_one', $templates[0]['name']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'conn-business/message_templates')
                && $request->hasHeader('Authorization', 'Bearer conn-token')
                && str_contains($request->url(), 'status=APPROVED');
        });
    }

    public function test_test_connection_succeeds_against_connection_account(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'id' => 'conn-business',
                'name' => 'Connected Business',
            ], 200),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $result = $client->testConnection();

        $this->assertTrue($result['success']);
        $this->assertSame('Connected Business', $result['business_account_name']);
        $this->assertSame('conn-business', $result['business_account_id']);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'conn-business')
            && $request->hasHeader('Authorization', 'Bearer conn-token'));
    }

    public function test_test_connection_fails_loudly_on_api_error(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'error' => ['message' => 'Invalid OAuth access token', 'code' => 190],
            ], 401),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $result = $client->testConnection();

        $this->assertFalse($result['success']);
        $this->assertNotEmpty($result['message']);
    }

    public function test_send_template_message_throws_on_4xx(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'error' => [
                    'message' => 'Template name does not exist',
                    'code' => 132001,
                ],
            ], 400),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Template name does not exist');

        $client->sendTemplateMessage('966500000000', 'missing', 'ar');
    }

    public function test_send_text_message_throws_on_5xx(): void
    {
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response([
                'error' => ['message' => 'Internal server error'],
            ], 500),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $this->expectException(Exception::class);

        $client->sendTextMessage('966500000000', 'will fail');
    }

    public function test_get_approved_templates_returns_empty_on_failure_without_crashing(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => 'nope'], 403),
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $this->assertSame([], $client->getApprovedTemplates());
    }

    public function test_connection_driven_client_ignores_global_config_fallback(): void
    {
        // Even with conflicting global config, the bound connection wins and
        // host/tenant lookups are bypassed entirely.
        config([
            'wba.access_token' => 'GLOBAL-token',
            'wba.business_account_id' => 'GLOBAL-business',
            'wba.phone_number_id' => 'GLOBAL-phone',
        ]);

        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $this->assertSame('conn-token', $client->getAccessToken());
        $this->assertSame('conn-business', $client->getBusinessAccountId());
        $this->assertSame('conn-phone', $client->getPhoneNumberId());
    }

    public function test_capabilities_reports_supported_meta_features(): void
    {
        $client = (new MetaApiClient)->forConnection($this->metaConnection());

        $this->assertSame([
            'text' => true,
            'template' => true,
            'media_header' => true,
            'buttons' => true,
            'template_sync' => true,
            'marketing_mm_lite' => true,
            'subscriber_lookup' => false,
        ], $client->capabilities());
    }
}
