<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWbaQuickReplies extends ListRecords
{
    protected static string $resource = WbaQuickReplyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
