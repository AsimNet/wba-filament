<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Filament\Pages\ChatCenter;
use Asimnet\WbaFilament\Filament\Pages\WorkingHoursSettings;
use Asimnet\WbaFilament\Filament\Resources\ConnectionResource;
use Asimnet\WbaFilament\Filament\Resources\WbaInteractiveMenuResource;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource;
use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Asimnet\WbaFilament\Filament\Widgets\WbaAnalyticsWidget;
use Asimnet\WbaFilament\Filament\Widgets\WbaMessageStatsWidget;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Asimnet\WbaFilament\Tests\Fixtures\DenyingLicenseGate;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Panel;

/**
 * Proves the paid-plugin opt-out model: by default every surface registers, and
 * each flag unregisters exactly its own surface. A denying LicenseGate blocks
 * every surface (single check point), while the default gate registers all.
 */
class PluginRegistrationTest extends FilamentTestCase
{
    protected int $panelCounter = 0;

    /**
     * Build a fresh panel, configure the plugin via $configure, register it and
     * return the panel for inspection.
     */
    protected function registerPlugin(?callable $configure = null): Panel
    {
        $plugin = WbaPlugin::make();

        if ($configure) {
            $configure($plugin);
        }

        $panel = Panel::make()->id('flagtest-'.(++$this->panelCounter));

        $plugin->register($panel);

        return $panel;
    }

    public function test_all_surfaces_register_by_default(): void
    {
        $panel = $this->registerPlugin();

        $resources = $panel->getResources();
        $pages = $panel->getPages();
        $widgets = $panel->getWidgets();

        $this->assertContains(ConnectionResource::class, $resources);
        $this->assertContains(WbaTemplateResource::class, $resources);
        $this->assertContains(WbaMessageResource::class, $resources);
        $this->assertContains(WbaQuickReplyResource::class, $resources);
        $this->assertContains(WbaInteractiveMenuResource::class, $resources);

        $this->assertContains(ChatCenter::class, $pages);
        $this->assertContains(WorkingHoursSettings::class, $pages);

        $this->assertContains(WbaMessageStatsWidget::class, $widgets);
        $this->assertContains(WbaAnalyticsWidget::class, $widgets);
    }

    public function test_connections_flag_unregisters_only_connection_resource(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->connections(false));

        $resources = $panel->getResources();

        $this->assertNotContains(ConnectionResource::class, $resources);
        // Everything else still registers.
        $this->assertContains(WbaTemplateResource::class, $resources);
        $this->assertContains(WbaMessageResource::class, $resources);
        $this->assertContains(WbaQuickReplyResource::class, $resources);
        $this->assertContains(WbaInteractiveMenuResource::class, $resources);
    }

    public function test_template_resource_flag_unregisters_only_templates(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->templateResource(false));

        $this->assertNotContains(WbaTemplateResource::class, $panel->getResources());
        $this->assertContains(ConnectionResource::class, $panel->getResources());
    }

    public function test_message_resource_flag_unregisters_only_messages(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->messageResource(false));

        $this->assertNotContains(WbaMessageResource::class, $panel->getResources());
        $this->assertContains(ConnectionResource::class, $panel->getResources());
    }

    public function test_quick_reply_flag_unregisters_only_quick_replies(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->quickReplyResource(false));

        $this->assertNotContains(WbaQuickReplyResource::class, $panel->getResources());
        $this->assertContains(WbaInteractiveMenuResource::class, $panel->getResources());
    }

    public function test_interactive_menu_flag_unregisters_only_interactive_menus(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->interactiveMenuResource(false));

        $this->assertNotContains(WbaInteractiveMenuResource::class, $panel->getResources());
        $this->assertContains(WbaQuickReplyResource::class, $panel->getResources());
    }

    public function test_chat_center_flag_unregisters_only_chat_center(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->chatCenter(false));

        $this->assertNotContains(ChatCenter::class, $panel->getPages());
        $this->assertContains(WorkingHoursSettings::class, $panel->getPages());
    }

    public function test_working_hours_flag_unregisters_only_working_hours(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->workingHoursPage(false));

        $this->assertNotContains(WorkingHoursSettings::class, $panel->getPages());
        $this->assertContains(ChatCenter::class, $panel->getPages());
    }

    public function test_stats_widget_flag_unregisters_only_stats_widget(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->statsWidget(false));

        $this->assertNotContains(WbaMessageStatsWidget::class, $panel->getWidgets());
        $this->assertContains(WbaAnalyticsWidget::class, $panel->getWidgets());
    }

    public function test_analytics_widget_flag_unregisters_only_analytics_widget(): void
    {
        $panel = $this->registerPlugin(fn (WbaPlugin $p) => $p->analyticsWidget(false));

        $this->assertNotContains(WbaAnalyticsWidget::class, $panel->getWidgets());
        $this->assertContains(WbaMessageStatsWidget::class, $panel->getWidgets());
    }

    public function test_denying_license_gate_blocks_every_surface(): void
    {
        config()->set('wba.license.gate', DenyingLicenseGate::class);

        $panel = $this->registerPlugin();

        $this->assertEmpty($panel->getResources());
        $this->assertEmpty($panel->getPages());
        $this->assertEmpty($panel->getWidgets());
    }

    public function test_default_license_gate_registers_all_surfaces(): void
    {
        // No gate override → AllowAllLicenseGate.
        $panel = $this->registerPlugin();

        $this->assertNotEmpty($panel->getResources());
        $this->assertNotEmpty($panel->getPages());
    }
}
