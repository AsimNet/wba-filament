<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Asimnet\WbaFilament\Models\WbaQuickReply;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWbaQuickReply extends EditRecord
{
    protected static string $resource = WbaQuickReplyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (WbaQuickReply $record): bool => $record->user_id === auth()->id()),
        ];
    }
}
