<?php

namespace Asimnet\WbaFilament\Filament\Resources\ConnectionResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\ConnectionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateConnection extends CreateRecord
{
    protected static string $resource = ConnectionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
