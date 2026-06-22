<?php

namespace Asimnet\WbaFilament\Tests\Feature\Http;

use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Route;

/**
 * When webhooks are disabled (the "routes.enabled = false" opt-out), the
 * package registers none of its webhook routes.
 */
class WebhookRouteDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.webhook.enabled', false);
    }

    public function test_webhook_routes_are_not_registered_when_disabled(): void
    {
        $this->assertFalse(Route::has('wba.webhook'));
        $this->assertFalse(Route::has('wba.webhook.connection'));
        $this->assertFalse(Route::has('wba.webhook.verify'));
        $this->assertFalse(Route::has('wba.webhook.connection.verify'));
    }
}
