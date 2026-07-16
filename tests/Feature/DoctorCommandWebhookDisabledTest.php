<?php

namespace Asimnet\WbaFilament\Tests\Feature;

use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class DoctorCommandWebhookDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.simulate', false);
        $app['config']->set('wba.app_id', 'test_app_id');
        $app['config']->set('wba.business_account_id', 'test_waba_id');
        $app['config']->set('wba.phone_number_id', 'test_phone_id');
        $app['config']->set('wba.access_token', 'test_access_token');
        $app['config']->set('wba.webhook.enabled', false);
        $app['config']->set('wba.webhook.verify_token', 'test_verify_token');
        $app['config']->set('wba.webhook.secret', 'test_webhook_secret');
        $app['config']->set('wba.tenant.credentials_resolver', null);
        $app['config']->set('wba.tenant.settings_class', null);
    }

    public function test_fails_when_webhook_routes_are_not_registered(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'ok', 'name' => 'Acme WABA']),
        ]);

        $this->artisan('wba:doctor')
            ->expectsOutputToContain('Webhook route is not registered')
            ->expectsOutputToContain('WBA_WEBHOOK_ENABLED=true')
            ->assertExitCode(1);
    }
}
