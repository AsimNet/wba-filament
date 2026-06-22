<?php

namespace Asimnet\WbaFilament\Tests\Feature\Http;

use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\WbaPlugin;
use Illuminate\Support\Facades\Route;

/**
 * The webhook route registration is an opt-out surface. It is gated by
 * config('wba.webhook.enabled') (the service provider boots once, before
 * per-panel plugin config), with a matching plugin flag for discoverability.
 *
 * Routes-disabled behaviour is covered by {@see WebhookRouteDisabledTest},
 * which boots the app with the flag off.
 */
class WebhookRouteToggleTest extends TestCase
{
    public function test_webhook_routes_are_registered_by_default(): void
    {
        $this->assertTrue(Route::has('wba.webhook'));
        $this->assertTrue(Route::has('wba.webhook.connection'));
    }

    public function test_plugin_webhook_routes_flag_defaults_true_and_opts_out(): void
    {
        $this->assertTrue((new WbaPlugin)->hasWebhookRoutes());
        $this->assertFalse((new WbaPlugin)->webhookRoutes(false)->hasWebhookRoutes());
        $this->assertInstanceOf(WbaPlugin::class, (new WbaPlugin)->webhookRoutes());
    }
}
