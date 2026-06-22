<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaMessageResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource;
use Filament\Resources\Pages\ListRecords;

class ListWbaMessages extends ListRecords
{
    protected static string $resource = WbaMessageResource::class;

    public function getSubheading(): ?string
    {
        return __('wba-filament::messages.webhook_notice');
    }
}
