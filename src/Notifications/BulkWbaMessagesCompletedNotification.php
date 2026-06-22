<?php

namespace Asimnet\WbaFilament\Notifications;

use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Notification sent when a bulk WBA message job completes.
 */
class BulkWbaMessagesCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected int $sentCount,
        protected int $failedCount,
        protected int $totalCount,
        protected string $templateName,
    ) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification for database storage.
     */
    public function toArray(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title($this->getTitle())
            ->body($this->getBody())
            ->icon($this->getIcon())
            ->iconColor($this->getIconColor())
            ->getDatabaseMessage();
    }

    protected function getTitle(): string
    {
        if ($this->failedCount === 0) {
            return __('wba-filament::integration.notifications.bulk_completed_success', [
                'count' => $this->sentCount,
            ]);
        }

        return __('wba-filament::integration.notifications.bulk_completed_partial', [
            'sent' => $this->sentCount,
            'failed' => $this->failedCount,
        ]);
    }

    protected function getBody(): string
    {
        return __('wba-filament::integration.notifications.bulk_completed_body', [
            'template' => $this->templateName,
        ]);
    }

    protected function getIcon(): string
    {
        return $this->failedCount === 0
            ? 'heroicon-o-check-circle'
            : 'heroicon-o-exclamation-triangle';
    }

    protected function getIconColor(): string
    {
        return $this->failedCount === 0 ? 'success' : 'warning';
    }
}
