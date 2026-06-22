<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaInteractiveMenuResource\Pages;

use Asimnet\WbaFilament\Filament\Actions\ExportMenusAction;
use Asimnet\WbaFilament\Filament\Actions\ImportMenusAction;
use Asimnet\WbaFilament\Filament\Resources\WbaInteractiveMenuResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWbaInteractiveMenus extends ListRecords
{
    protected static string $resource = WbaInteractiveMenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ExportMenusAction::make(),
            ImportMenusAction::make(),
        ];
    }
}
