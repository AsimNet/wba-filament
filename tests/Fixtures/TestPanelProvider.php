<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\WbaPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('testing')
            ->path('testing')
            ->plugin(WbaPlugin::make());
    }
}
