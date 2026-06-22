<?php

namespace Asimnet\WbaFilament\Tests\Unit;

use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\WbaPlugin;

class WbaPluginConnectionsTest extends TestCase
{
    public function test_connections_resource_is_enabled_by_default(): void
    {
        $plugin = new WbaPlugin;

        $this->assertTrue($plugin->hasConnectionResource());
    }

    public function test_connections_flag_can_opt_out(): void
    {
        $plugin = (new WbaPlugin)->connections(false);

        $this->assertFalse($plugin->hasConnectionResource());
    }

    public function test_connections_flag_is_fluent(): void
    {
        $plugin = new WbaPlugin;

        $this->assertSame($plugin, $plugin->connections());
        $this->assertTrue($plugin->hasConnectionResource());
    }
}
