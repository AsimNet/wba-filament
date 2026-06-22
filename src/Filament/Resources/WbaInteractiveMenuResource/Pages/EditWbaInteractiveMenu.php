<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaInteractiveMenuResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaInteractiveMenuResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWbaInteractiveMenu extends EditRecord
{
    protected static string $resource = WbaInteractiveMenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
