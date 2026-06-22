<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWbaTemplate extends CreateRecord
{
    protected static string $resource = WbaTemplateResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return WbaTemplateResource::mutateFormDataBeforeSave($data);
    }
}
