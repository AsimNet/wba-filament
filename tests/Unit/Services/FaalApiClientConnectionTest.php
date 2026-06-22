<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Proves the Faal client is fully driven by a WbaConnection for every
 * operation: credentials, base URL, send template (namespace/body/header/
 * buttons), send text (with subscriber lookup), list approved templates
 * (filtered to APPROVED), and testConnection — failing loudly on HTTP errors
 * and malformed payloads.
 */
class FaalApiClientConnectionTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);

        // No global Faal config: the connection is the only source of truth.
        $app['config']->set('wba.faal.api_url', null);
        $app['config']->set('wba.faal.bearer_token', null);
        $app['config']->set('wba.faal.template_namespace', null);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Cache::clear();
    }

    protected function faalConnection(array $overrides = []): WbaConnection
    {
        return WbaConnection::query()->create([
            'name' => 'Faal Primary',
            'provider' => 'faal',
            'credentials' => array_merge([
                'base_url' => 'https://faal.example.test/api',
                'bearer_token' => 'conn-faal-token',
                'template_namespace' => 'conn_ns',
            ], $overrides),
        ]);
    }

    public function test_client_is_driven_by_connection_credentials_and_base_url(): void
    {
        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $this->assertTrue($client->isConfigured());
        $this->assertSame('https://faal.example.test/api', $client->getApiUrl());
        $this->assertSame('conn-faal-token', $client->getBearerToken());
    }

    public function test_send_template_message_uses_connection_namespace_body_header_and_buttons(): void
    {
        Http::fake([
            // The param builder inspects the template list for CODE-labelled params.
            'faal.example.test/*whatsapp-template/list*' => Http::response([
                'data' => [
                    ['name' => 'order_update', 'language' => 'ar', 'namespace' => 'conn_ns', 'status' => 'APPROVED'],
                ],
            ], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $result = $client->sendTemplateMessage(
            '0500000000',
            'order_update',
            'ar',
            ['#1234'],
            ['https://example.com/banner.jpg'],
            ['track'],
        );

        $this->assertTrue($result['success']);
        $this->assertSame('ok', $result['status']);
        $this->assertStringStartsWith('faal-', $result['message_id']);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains((string) $request->url(), '/subscriber/send-whatsapp-template-by-user-id')
                && $request->hasHeader('Authorization', 'Bearer conn-faal-token')
                && ($body['user_id'] ?? null) === '966500000000'
                && ($body['create_if_not_found'] ?? null) === 'yes'
                && ($body['content']['namespace'] ?? null) === 'conn_ns'
                && ($body['content']['name'] ?? null) === 'order_update'
                && ($body['content']['lang'] ?? null) === 'ar'
                && ($body['content']['params']['BODY_{{1}}'] ?? null) === '#1234'
                && ($body['content']['params']['HEADER_IMAGE'] ?? null) === 'https://example.com/banner.jpg'
                && ($body['content']['params']['QUICK_REPLY_1'] ?? null) === 'track';
        });
    }

    public function test_send_template_message_resolves_namespace_from_list_when_connection_omits_it(): void
    {
        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response([
                'data' => [
                    ['name' => 'otp', 'language' => 'ar', 'namespace' => 'listed_ns', 'status' => 'APPROVED'],
                ],
            ], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection(['template_namespace' => null]));

        $client->sendTemplateMessage('966500000000', 'otp', 'ar', ['123456']);

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/subscriber/send-whatsapp-template-by-user-id')
            && ($request->data()['content']['namespace'] ?? null) === 'listed_ns');
    }

    public function test_send_template_message_resolves_namespace_from_synced_template_without_listing(): void
    {
        WbaTemplate::query()->create([
            'name' => 'OTP',
            'meta_template_name' => 'otp',
            'language' => 'ar',
            'status' => 'APPROVED',
            'example_data' => ['provider' => 'faal', 'namespace' => 'synced_ns'],
        ]);

        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response(['data' => []], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
        ]);

        // Connection omits the namespace, forcing resolution to fall to the
        // synced WbaTemplate rather than the live list endpoint.
        $client = (new FaalApiClient)->forConnection($this->faalConnection(['template_namespace' => null]));

        $client->sendTemplateMessage('966500000000', 'otp', 'ar', ['123456']);

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/subscriber/send-whatsapp-template-by-user-id')
            && ($request->data()['content']['namespace'] ?? null) === 'synced_ns');

        Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), '/whatsapp-template/list'));
    }

    public function test_send_template_message_falls_back_to_list_when_synced_template_has_no_namespace(): void
    {
        WbaTemplate::query()->create([
            'name' => 'OTP',
            'meta_template_name' => 'otp',
            'language' => 'ar',
            'status' => 'APPROVED',
            'example_data' => ['provider' => 'faal'],
        ]);

        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response([
                'data' => [
                    ['name' => 'otp', 'language' => 'ar', 'namespace' => 'listed_ns', 'status' => 'APPROVED'],
                ],
            ], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection(['template_namespace' => null]));

        $client->sendTemplateMessage('966500000000', 'otp', 'ar', ['123456']);

        // No stored namespace on the synced template → fall back to the list scan.
        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/whatsapp-template/list'));

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/subscriber/send-whatsapp-template-by-user-id')
            && ($request->data()['content']['namespace'] ?? null) === 'listed_ns');
    }

    public function test_send_text_message_resolves_phone_to_user_ns_using_connection(): void
    {
        Http::fake([
            'faal.example.test/*subscribers*' => Http::response([
                'data' => [
                    ['user_id' => '966500000000', 'user_ns' => 'f1u9'],
                ],
            ], 200),
            'faal.example.test/*send-text*' => Http::response(['status' => 'ok'], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $result = $client->sendTextMessage('0500000000', 'hello there');

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/subscribers')
            && $request->hasHeader('Authorization', 'Bearer conn-faal-token')
            && ($request->data()['phone'] ?? null) === '966500000000');

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains((string) $request->url(), '/subscriber/send-text')
                && ($body['user_ns'] ?? null) === 'f1u9'
                && ($body['content'] ?? null) === 'hello there';
        });
    }

    public function test_get_approved_templates_filters_to_approved_against_connection(): void
    {
        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response([
                'data' => [
                    ['name' => 'otp', 'language' => 'ar', 'namespace' => 'conn_ns', 'status' => 'APPROVED'],
                    ['name' => 'draft', 'language' => 'ar', 'namespace' => 'conn_ns', 'status' => 'PENDING'],
                    ['name' => 'rejected', 'language' => 'ar', 'namespace' => 'conn_ns', 'status' => 'REJECTED'],
                ],
            ], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $templates = $client->getApprovedTemplates();

        $this->assertCount(1, $templates);
        $this->assertSame('otp', $templates[0]['name']);

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/whatsapp-template/list')
            && $request->hasHeader('Authorization', 'Bearer conn-faal-token'));
    }

    public function test_test_connection_succeeds_against_connection(): void
    {
        Http::fake([
            'faal.example.test/*subscribers*' => Http::response(['data' => [['user_ns' => 'f1u1']]], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $result = $client->testConnection();

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/subscribers')
            && $request->hasHeader('Authorization', 'Bearer conn-faal-token'));
    }

    public function test_test_connection_fails_loudly_on_api_error(): void
    {
        Http::fake([
            'faal.example.test/*subscribers*' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $result = $client->testConnection();

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result['details']);
    }

    public function test_send_template_message_throws_on_http_error(): void
    {
        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response([
                'data' => [
                    ['name' => 'missing', 'language' => 'ar', 'namespace' => 'conn_ns', 'status' => 'APPROVED'],
                ],
            ], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['message' => 'Template not found'], 422),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Faal WhatsApp API error: HTTP 422');

        $client->sendTemplateMessage('966500000000', 'missing', 'ar', ['x']);
    }

    public function test_send_text_message_throws_on_server_error(): void
    {
        Http::fake([
            'faal.example.test/*subscribers*' => Http::response([
                'data' => [['user_id' => '966500000000', 'user_ns' => 'f1u9']],
            ], 200),
            'faal.example.test/*send-text*' => Http::response(['message' => 'boom'], 500),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Faal WhatsApp API error: HTTP 500');

        $client->sendTextMessage('0500000000', 'will fail');
    }

    public function test_get_approved_templates_throws_on_malformed_payload(): void
    {
        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response(['unexpected' => true], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('missing data/templates/items array');

        $client->getApprovedTemplates();
    }

    public function test_send_text_message_throws_when_subscriber_not_found(): void
    {
        Http::fake([
            'faal.example.test/*subscribers*' => Http::response(['data' => []], 200),
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('subscriber not found');

        $client->sendTextMessage('0500000000', 'no subscriber');
    }

    public function test_connection_driven_client_ignores_global_config_fallback(): void
    {
        config([
            'wba.faal.bearer_token' => 'GLOBAL-token',
            'wba.faal.api_url' => 'https://global.faal.test/api',
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $this->assertSame('conn-faal-token', $client->getBearerToken());
        $this->assertSame('https://faal.example.test/api', $client->getApiUrl());
    }

    public function test_capabilities_reports_supported_faal_features(): void
    {
        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $this->assertSame([
            'text' => true,
            'template' => true,
            'media_header' => true,
            'buttons' => true,
            'template_sync' => true,
            'marketing_mm_lite' => false,
            'subscriber_lookup' => true,
        ], $client->capabilities());
    }
}
