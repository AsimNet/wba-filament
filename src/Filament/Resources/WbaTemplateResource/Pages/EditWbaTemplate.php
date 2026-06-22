<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWbaTemplate extends EditRecord
{
    protected static string $resource = WbaTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return WbaTemplateResource::mutateFormDataBeforeFill($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return WbaTemplateResource::mutateFormDataBeforeSave($data);
    }
}
