<?php

namespace Asimnet\WbaFilament\Tests\Unit;

use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\WbaPlugin;

class WbaPluginAuthorizeTest extends TestCase
{
    public function test_plugin_is_authorized_by_default(): void
    {
        $this->assertTrue(WbaPlugin::make()->isAuthorized());
    }

    public function test_authorize_accepts_a_boolean(): void
    {
        $this->assertFalse(WbaPlugin::make()->authorize(false)->isAuthorized());
        $this->assertTrue(WbaPlugin::make()->authorize(true)->isAuthorized());
    }

    public function test_authorize_accepts_a_closure(): void
    {
        $plugin = WbaPlugin::make()->authorize(fn (): bool => false);
        $this->assertFalse($plugin->isAuthorized());

        $plugin->authorize(fn (): bool => true);
        $this->assertTrue($plugin->isAuthorized());
    }
}
