<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\WbaServiceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;

class FaalApiClientTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            WbaServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.tenant.enabled', false);
        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.faal.api_url', 'https://chat.faal-wa.sa/api');
        $app['config']->set('wba.faal.bearer_token', 'test_faal_token');
        $app['config']->set('wba.faal.template_namespace', null);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Cache::clear();
    }

    public function test_is_configured_returns_true_when_bearer_token_is_set(): void
    {
        $client = new FaalApiClient;

        $this->assertTrue($client->isConfigured());
        $this->assertEquals('https://chat.faal-wa.sa/api', $client->getApiUrl());
        $this->assertEquals('test_faal_token', $client->getBearerToken());
    }

    public function test_is_configured_returns_false_when_bearer_token_is_missing(): void
    {
        config(['wba.faal.bearer_token' => null]);

        $client = new FaalApiClient;

        $this->assertFalse($client->isConfigured());
    }

    public function test_get_approved_templates_filters_faal_response_to_approved_templates(): void
    {
        Http::fake([
            'chat.faal-wa.sa/*' => Http::response([
                'data' => [
                    ['name' => 'otp', 'language' => 'ar', 'namespace' => 'ns_1', 'status' => 'APPROVED'],
                    ['name' => 'draft', 'language' => 'ar', 'namespace' => 'ns_1', 'status' => 'PENDING'],
                ],
            ], 200),
        ]);

        $templates = (new FaalApiClient)->getApprovedTemplates();

        $this->assertCount(1, $templates);
        $this->assertEquals('otp', $templates[0]['name']);
    }

    public function test_get_template_options_formats_name_language_status_and_namespace(): void
    {
        Http::fake([
            'chat.faal-wa.sa/*' => Http::response([
                'data' => [
                    ['name' => 'otp', 'language' => 'ar', 'namespace' => 'ns_1', 'status' => 'APPROVED'],
                ],
            ], 200),
        ]);

        $options = (new FaalApiClient)->getTemplateOptions();

        $this->assertSame([
            'otp|ar' => 'otp (ar) [APPROVED] - ns_1',
        ], $options);
    }

    public function test_send_template_message_uses_faal_template_endpoint_payload(): void
    {
        config(['wba.faal.template_namespace' => 'configured_ns']);

        Http::fake([
            'chat.faal-wa.sa/*whatsapp-template/list*' => Http::response([
                'data' => [
                    ['name' => 'otp', 'language' => 'ar', 'namespace' => 'configured_ns', 'status' => 'APPROVED'],
                ],
            ], 200),
            'chat.faal-wa.sa/*' => Http::response([
                'status' => 'ok',
            ], 200),
        ]);

        $result = (new FaalApiClient)->sendTemplateMessage(
            '0500000000',
            'otp',
            'ar',
            ['123456'],
            [],
            ['123456'],
        );

        $this->assertTrue($result['success']);
        $this->assertSame('ok', $result['status']);
        $this->assertStringStartsWith('faal-', $result['message_id']);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains((string) $request->url(), '/subscriber/send-whatsapp-template-by-user-id')
                && ($body['user_id'] ?? null) === '966500000000'
                && ($body['create_if_not_found'] ?? null) === 'yes'
                && ($body['content']['name'] ?? null) === 'otp'
                && ($body['content']['lang'] ?? null) === 'ar'
                && ($body['content']['params']['BODY_{{1}}'] ?? null) === '123456'
                && ($body['content']['params']['QUICK_REPLY_1'] ?? null) === '123456';
        });
    }

    public function test_send_template_message_falls_back_to_positional_params_without_synced_template(): void
    {
        // P4: the send path no longer derives param labels (e.g. CODE) from a
        // live /whatsapp-template/list call. With no synced WbaTemplate available
        // (this test has no DB), body params fall back to positional BODY_{{n}}
        // labels. Namespace is still resolved from the list when the connection
        // /config omits it.
        Http::fake([
            'chat.faal-wa.sa/*whatsapp-template/list*' => Http::response([
                'data' => [
                    [
                        'name' => 'otp',
                        'language' => 'ar',
                        'namespace' => 'ns_1',
                        'status' => 'APPROVED',
                        'params' => [['label' => 'CODE']],
                    ],
                ],
            ], 200),
            'chat.faal-wa.sa/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
            'chat.faal-wa.sa/*' => Http::response(['success' => true], 200),
        ]);

        (new FaalApiClient)->sendTemplateMessage('966500000000', 'otp', 'ar', ['123456']);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains((string) $request->url(), '/subscriber/send-whatsapp-template-by-user-id')
                && ($body['content']['namespace'] ?? null) === 'ns_1'
                && ($body['content']['params']['BODY_{{1}}'] ?? null) === '123456';
        });
    }

    public function test_send_text_message_resolves_phone_to_user_ns_before_sending(): void
    {
        Http::fake([
            'chat.faal-wa.sa/*subscribers*' => Http::response([
                'data' => [
                    ['user_id' => '966500000000', 'user_ns' => 'f1u2'],
                ],
            ], 200),
            'chat.faal-wa.sa/*send-text*' => Http::response(['status' => 'ok'], 200),
            'chat.faal-wa.sa/*' => Http::response(['success' => true], 200),
        ]);

        (new FaalApiClient)->sendTextMessage('0500000000', 'hello');

        Http::assertSent(function ($request) {
            return str_contains((string) $request->url(), '/subscribers')
                && ($request->data()['phone'] ?? null) === '966500000000';
        });

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains((string) $request->url(), '/subscriber/send-text')
                && ($body['user_ns'] ?? null) === 'f1u2'
                && ($body['content'] ?? null) === 'hello';
        });
    }

    public function test_send_text_message_caches_user_ns_lookup_across_sends_to_same_phone(): void
    {
        Http::fake([
            'chat.faal-wa.sa/*subscribers*' => Http::response([
                'data' => [
                    ['user_id' => '966500000000', 'user_ns' => 'f1u2'],
                ],
            ], 200),
            'chat.faal-wa.sa/*send-text*' => Http::response(['status' => 'ok'], 200),
            'chat.faal-wa.sa/*' => Http::response(['success' => true], 200),
        ]);

        $client = new FaalApiClient;
        $client->sendTextMessage('0500000000', 'first');
        $client->sendTextMessage('0500000000', 'second');

        // The /subscribers lookup is issued only once: the second send reuses the
        // cached user_ns for the same phone.
        Http::assertSentCount(3);

        $subscriberLookups = collect(Http::recorded())
            ->filter(fn ($pair) => str_contains((string) $pair[0]->url(), '/subscribers'))
            ->count();

        $this->assertSame(1, $subscriberLookups);

        // Both sends still carry the correct resolved user_ns.
        $textSends = collect(Http::recorded())
            ->filter(fn ($pair) => str_contains((string) $pair[0]->url(), '/subscriber/send-text'));

        $this->assertCount(2, $textSends);
        $textSends->each(fn ($pair) => $this->assertSame('f1u2', $pair[0]->data()['user_ns'] ?? null));
    }

    public function test_send_text_message_does_not_cache_user_ns_when_cache_disabled(): void
    {
        config(['wba.cache.enabled' => false]);

        Http::fake([
            'chat.faal-wa.sa/*subscribers*' => Http::response([
                'data' => [
                    ['user_id' => '966500000000', 'user_ns' => 'f1u2'],
                ],
            ], 200),
            'chat.faal-wa.sa/*send-text*' => Http::response(['status' => 'ok'], 200),
            'chat.faal-wa.sa/*' => Http::response(['success' => true], 200),
        ]);

        $client = new FaalApiClient;
        $client->sendTextMessage('0500000000', 'first');
        $client->sendTextMessage('0500000000', 'second');

        // With caching disabled the /subscribers lookup is issued for every send.
        $subscriberLookups = collect(Http::recorded())
            ->filter(fn ($pair) => str_contains((string) $pair[0]->url(), '/subscribers'))
            ->count();

        $this->assertSame(2, $subscriberLookups);
    }
}
