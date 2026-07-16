<?php

namespace Asimnet\WbaFilament\Tests\Feature;

use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Services\SetupCheckService;
use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\WbaPlugin;
use Illuminate\Support\Facades\Http;

class SetupCheckServiceTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.simulate', false);
        $app['config']->set('wba.tenant.credentials_resolver', null);
        $app['config']->set('wba.tenant.settings_class', null);
        $app['config']->set('wba.api_url', 'https://graph.facebook.com/v24.0');
    }

    protected function setCredentials(): void
    {
        config([
            'wba.app_id' => '123456',
            'wba.business_account_id' => '111111111111111',
            'wba.phone_number_id' => '222222222222222',
            'wba.access_token' => 'valid-token',
        ]);
    }

    protected function service(): SetupCheckService
    {
        // Fresh instance so the MetaApiClient re-reads config set in the test.
        return new SetupCheckService(new \Asimnet\WbaFilament\Services\MetaApiClient);
    }

    public function test_checks_report_missing_credentials(): void
    {
        config([
            'wba.app_id' => null,
            'wba.business_account_id' => null,
            'wba.phone_number_id' => null,
            'wba.access_token' => null,
        ]);

        $credentials = $this->service()->checkCredentials();

        $this->assertSame('warning', $credentials['app_id']['status']);
        $this->assertSame('missing', $credentials['access_token']['status']);
        $this->assertSame('missing', $credentials['business_account_id']['status']);
        $this->assertSame('missing', $credentials['phone_number_id']['status']);
    }

    public function test_checks_pass_with_valid_graph_responses(): void
    {
        $this->setCredentials();

        Http::fake([
            'graph.facebook.com/*/me*' => Http::response(['id' => '999']),
            'graph.facebook.com/*/111111111111111*' => Http::response([
                'id' => '111111111111111',
                'name' => 'Acme WABA',
                'message_template_namespace' => 'abc',
            ]),
            'graph.facebook.com/*/222222222222222*' => Http::response([
                'id' => '222222222222222',
                'display_phone_number' => '+966 50 000 0000',
                'verified_name' => 'Acme',
            ]),
        ]);

        $credentials = $this->service()->checkCredentials();

        $this->assertSame('ok', $credentials['app_id']['status']);
        $this->assertSame('ok', $credentials['access_token']['status']);
        $this->assertSame('ok', $credentials['business_account_id']['status']);
        $this->assertStringContainsString('Acme WABA', $credentials['business_account_id']['message']);
        $this->assertSame('ok', $credentials['phone_number_id']['status']);
    }

    public function test_waba_check_hints_at_business_portfolio_id_mixup(): void
    {
        $this->setCredentials();

        Http::fake([
            'graph.facebook.com/*/me*' => Http::response(['id' => '999']),
            'graph.facebook.com/*/111111111111111*' => Http::response([
                'error' => [
                    'message' => '(#100) Tried accessing nonexisting field (message_template_namespace) on node type (Business)',
                    'code' => 100,
                ],
            ], 400),
            'graph.facebook.com/*' => Http::response(['id' => 'x']),
        ]);

        $credentials = $this->service()->checkCredentials();

        $this->assertSame('failed', $credentials['business_account_id']['status']);
        $this->assertNotNull($credentials['business_account_id']['hint']);
    }

    public function test_invalid_token_is_reported_as_failed(): void
    {
        $this->setCredentials();

        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'error' => ['message' => 'Invalid OAuth access token.', 'code' => 190],
            ], 401),
        ]);

        $credentials = $this->service()->checkCredentials();

        $this->assertSame('failed', $credentials['access_token']['status']);
    }

    public function test_checks_never_throw_on_connection_errors(): void
    {
        $this->setCredentials();

        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Could not resolve host');
        });

        $credentials = $this->service()->checkCredentials();

        $this->assertSame('failed', $credentials['access_token']['status']);
    }

    public function test_webhook_url_is_built_from_the_registered_route(): void
    {
        $url = $this->service()->webhookUrl();

        $this->assertNotNull($url);
        $this->assertStringEndsWith('api/wba/webhook', $url);
    }

    public function test_webhook_url_is_null_when_webhook_disabled(): void
    {
        config(['wba.webhook.enabled' => false]);

        $this->assertNull($this->service()->webhookUrl());
    }

    public function test_last_webhook_event_uses_latest_incoming_conversation(): void
    {
        $this->assertNull($this->service()->lastWebhookEventAt());

        WbaConversation::create([
            'phone' => '966500000001',
            'direction' => 'incoming',
            'type' => 'text',
            'body' => 'Hello',
            'status' => 'received',
        ]);

        $this->assertNotNull($this->service()->lastWebhookEventAt());
    }

    public function test_queue_check_flags_sync_driver_and_never_throws(): void
    {
        config(['queue.default' => 'sync']);
        $this->assertSame('warning', $this->service()->checkQueue()['status']);

        config(['queue.default' => 'redis']);
        $this->assertSame('info', $this->service()->checkQueue()['status']);

        // Database driver without a jobs table must not throw.
        config(['queue.default' => 'database']);
        $result = $this->service()->checkQueue();
        $this->assertContains($result['status'], ['ok', 'warning', 'unknown']);
    }

    public function test_run_caches_results(): void
    {
        config(['wba.access_token' => null, 'wba.business_account_id' => null, 'wba.phone_number_id' => null]);

        $service = $this->service();
        $results = $service->run();

        $this->assertSame($results, $service->cached());
        $this->assertFalse($results['simulated']);
        $this->assertArrayHasKey('credentials', $results);
        $this->assertArrayHasKey('webhook', $results);
        $this->assertArrayHasKey('queue', $results);
    }

    public function test_simulation_mode_marks_checks_as_simulated(): void
    {
        config(['wba.simulate' => true]);

        Http::fake(['graph.facebook.com/*' => Http::response(['id' => 'sim', 'name' => 'Sim'])]);

        $service = $this->service();
        $results = $service->run();

        $this->assertTrue($results['simulated']);
        $this->assertTrue($results['credentials']['access_token']['simulated']);
    }

    public function test_plugin_setup_page_toggle(): void
    {
        $plugin = WbaPlugin::make();

        $this->assertTrue($plugin->hasSetupPage());

        $plugin->setupPage(false);

        $this->assertFalse($plugin->hasSetupPage());
    }
}
