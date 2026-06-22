<?php

namespace Asimnet\WbaFilament\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum MessageStatus: string implements HasColor, HasIcon, HasLabel
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('wba-filament::wba.status.pending'),
            self::Queued => __('wba-filament::wba.status.queued'),
            self::Sent => __('wba-filament::wba.status.sent'),
            self::Delivered => __('wba-filament::wba.status.delivered'),
            self::Read => __('wba-filament::wba.status.read'),
            self::Failed => __('wba-filament::wba.status.failed'),
            self::Cancelled => __('wba-filament::wba.status.cancelled'),
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Queued => 'info',
            self::Sent => 'primary',
            self::Delivered => 'success',
            self::Read => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'warning',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pending => 'heroicon-o-clock',
            self::Queued => 'heroicon-o-queue-list',
            self::Sent => 'heroicon-o-paper-airplane',
            self::Delivered => 'heroicon-o-check',
            self::Read => 'heroicon-o-check-circle',
            self::Failed => 'heroicon-o-x-circle',
            self::Cancelled => 'heroicon-o-no-symbol',
        };
    }

    /**
     * Check if this status indicates the message was sent
     */
    public function wasSent(): bool
    {
        return in_array($this, [
            self::Sent,
            self::Delivered,
            self::Read,
        ]);
    }

    /**
     * Check if this status indicates the message can be cancelled
     */
    public function canBeCancelled(): bool
    {
        return in_array($this, [
            self::Pending,
            self::Queued,
        ]);
    }

    /**
     * Check if this status indicates the message can be retried
     */
    public function canBeRetried(): bool
    {
        return $this === self::Failed;
    }

    /**
     * Check if this is a final status (cannot transition further)
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::Read,
            self::Failed,
            self::Cancelled,
        ]);
    }
}
