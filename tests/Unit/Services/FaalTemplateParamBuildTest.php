<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Proves the Faal param builder is driven by the synced WbaTemplate variable_map
 * (P3) rather than a live `/whatsapp-template/list` call on the send path.
 */
class FaalTemplateParamBuildTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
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

    public function test_params_are_built_from_variable_map_without_listing_templates(): void
    {
        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response(['data' => []], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
        ]);

        // A synced template whose Faal param label is CODE.
        WbaTemplate::create([
            'name' => 'OTP Template',
            'meta_template_name' => 'otp',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'variable_map' => [
                'CODE' => ['name' => 'verification code', 'sample' => '123456', 'source' => 'body'],
            ],
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $result = $client->sendTemplateMessage('966500000000', 'otp', 'ar', ['654321']);

        $this->assertTrue($result['success']);

        // The CODE label from variable_map is used for the body param.
        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/subscriber/send-whatsapp-template-by-user-id')
            && ($request->data()['content']['params']['CODE'] ?? null) === '654321');

        // The list endpoint must NOT be hit on the send path when a synced
        // template (with a namespace from the connection) exists.
        Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), '/whatsapp-template/list'));
    }

    public function test_multiple_body_params_map_onto_variable_map_labels_in_order(): void
    {
        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response(['data' => []], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
        ]);

        WbaTemplate::create([
            'name' => 'Order Template',
            'meta_template_name' => 'order_update',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'variable_map' => [
                'NAME' => ['name' => null, 'sample' => null, 'source' => 'body'],
                'ORDER' => ['name' => null, 'sample' => null, 'source' => 'body'],
            ],
        ]);

        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $client->sendTemplateMessage('966500000000', 'order_update', 'ar', ['Ahmed', '#1234']);

        Http::assertSent(function ($request) {
            $params = $request->data()['content']['params'] ?? [];

            return ($params['NAME'] ?? null) === 'Ahmed'
                && ($params['ORDER'] ?? null) === '#1234';
        });

        Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), '/whatsapp-template/list'));
    }

    public function test_falls_back_to_positional_params_when_no_synced_template(): void
    {
        Http::fake([
            'faal.example.test/*whatsapp-template/list*' => Http::response(['data' => []], 200),
            'faal.example.test/*send-whatsapp-template-by-user-id*' => Http::response(['status' => 'ok'], 200),
        ]);

        // No synced WbaTemplate → fall back to BODY_{{n}} positional labels.
        $client = (new FaalApiClient)->forConnection($this->faalConnection());

        $client->sendTemplateMessage('966500000000', 'unknown_template', 'ar', ['value-1']);

        Http::assertSent(fn ($request) => ($request->data()['content']['params']['BODY_{{1}}'] ?? null) === 'value-1');
    }
}
