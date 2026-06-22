<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWbaQuickReply extends CreateRecord
{
    protected static string $resource = WbaQuickReplyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }
}
