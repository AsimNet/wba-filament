<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaMessageResource\Pages;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewWbaMessage extends ViewRecord
{
    protected static string $resource = WbaMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('cancel')
                ->label(__('wba-filament::messages.actions.cancel'))
                ->icon('heroicon-o-no-symbol')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->canBeCancelled())
                ->action(function () {
                    if ($this->record->cancel()) {
                        Notification::make()
                            ->success()
                            ->title(__('wba-filament::messages.notifications.cancelled'))
                            ->send();
                    } else {
                        Notification::make()
                            ->danger()
                            ->title(__('wba-filament::messages.notifications.cancel_failed'))
                            ->send();
                    }
                }),

            Actions\Action::make('retry')
                ->label(__('wba-filament::messages.actions.retry'))
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->canBeRetried())
                ->action(function () {
                    $this->record->update([
                        'status' => MessageStatus::Pending,
                        'failed_at' => null,
                        'cancellable_until' => WbaMessage::calculateCancellableUntil(),
                    ]);

                    SendWbaMessage::dispatch($this->record);

                    Notification::make()
                        ->success()
                        ->title(__('wba-filament::messages.notifications.retry_queued'))
                        ->send();
                }),
        ];
    }
}
