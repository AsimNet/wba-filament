<?php

namespace Asimnet\WbaFilament\Tests\Unit;

use Asimnet\WbaFilament\Filament\Pages\ChatCenter;
use Asimnet\WbaFilament\Filament\Pages\SendMessage;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource;
use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Panel;
use ReflectionProperty;

class WbaPluginRegistrationTest extends TestCase
{
    /**
     * The "panel registered without an id()" crash only occurs outside the
     * console, because Panel::hasCachedComponents() short-circuits when
     * running in console. Simulate an HTTP request so the regression is
     * actually exercised.
     */
    protected function fakeHttpContext(): void
    {
        $property = new ReflectionProperty($this->app, 'isRunningInConsole');
        $property->setValue($this->app, false);
    }

    public function test_plugin_can_be_registered_before_panel_id(): void
    {
        $this->fakeHttpContext();

        // Regression test for issue #1: registering the plugin before ->id()
        // used to throw "A panel has been registered without an `id()`.".
        $panel = Panel::make()
            ->default()
            ->plugin(WbaPlugin::make())
            ->id('portal')
            ->path('portal');

        $this->assertPanelHasPluginComponents($panel);
    }

    public function test_plugin_can_be_registered_after_panel_id(): void
    {
        $this->fakeHttpContext();

        $panel = Panel::make()
            ->id('portal')
            ->path('portal')
            ->plugin(WbaPlugin::make());

        $this->assertPanelHasPluginComponents($panel);
    }

    public function test_component_registration_is_deferred_until_the_panel_id_is_set(): void
    {
        $this->fakeHttpContext();

        $panel = Panel::make()->plugin(WbaPlugin::make());

        $this->assertNotContains(WbaTemplateResource::class, $panel->getResources());

        $panel->id('portal')->path('portal');

        $this->assertPanelHasPluginComponents($panel);
    }

    public function test_deferred_registration_does_not_leak_into_other_panels(): void
    {
        $this->fakeHttpContext();

        Panel::make()
            ->plugin(WbaPlugin::make())
            ->id('portal')
            ->path('portal');

        $otherPanel = Panel::make()
            ->id('admin')
            ->path('admin');

        $this->assertNotContains(WbaTemplateResource::class, $otherPanel->getResources());
    }

    protected function assertPanelHasPluginComponents(Panel $panel): void
    {
        $resources = $panel->getResources();
        $pages = $panel->getPages();

        $this->assertContains(WbaTemplateResource::class, $resources);
        $this->assertContains(WbaMessageResource::class, $resources);
        $this->assertContains(WbaQuickReplyResource::class, $resources);
        $this->assertContains(SendMessage::class, $pages);
        $this->assertContains(ChatCenter::class, $pages);
    }
}
