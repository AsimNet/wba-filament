<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWbaTemplates extends ListRecords
{
    protected static string $resource = WbaTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
