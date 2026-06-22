<?php

namespace Asimnet\WbaFilament\Filament\Resources\ConnectionResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\ConnectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListConnections extends ListRecords
{
    protected static string $resource = ConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
