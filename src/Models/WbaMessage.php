<?php

namespace Asimnet\WbaFilament\Models;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Events\MessageCancelled;
use Asimnet\WbaFilament\WbaPlugin;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WbaMessage extends Model
{
    protected $table = 'wba_messages';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'parameters' => 'array',
            'metadata' => 'array',
            'scheduled_at' => 'datetime',
            'cancellable_until' => 'datetime',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Latest webhook-driven status update timestamp.
     */
    public function getLastStatusUpdatedAtAttribute(): ?Carbon
    {
        return collect([
            $this->read_at,
            $this->delivered_at,
            $this->failed_at,
            $this->sent_at,
            $this->updated_at,
        ])->filter()->max();
    }

    /**
     * Get the template used for this message
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(WbaTemplate::class, 'template_id');
    }

    /**
     * Connection this message was sent through.
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(WbaConnection::resolveModelClass(), 'connection_id');
    }

    /**
     * Campaign this message belongs to, when sent as part of a bulk send.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(WbaCampaign::resolveModelClass(), 'campaign_id');
    }

    /**
     * Get the messageable entity (polymorphic)
     */
    public function messageable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope for messages with specific status
     */
    public function scopeStatus($query, MessageStatus $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for pending messages
     */
    public function scopePending($query)
    {
        return $query->where('status', MessageStatus::Pending);
    }

    /**
     * Scope for failed messages
     */
    public function scopeFailed($query)
    {
        return $query->where('status', MessageStatus::Failed);
    }

    /**
     * Scope for cancellable messages
     */
    public function scopeCancellable($query)
    {
        return $query
            ->whereIn('status', [MessageStatus::Pending, MessageStatus::Queued])
            ->where('cancellable_until', '>', now());
    }

    /**
     * Scope for messages to a specific recipient
     */
    public function scopeRecipient($query, string $phone)
    {
        return $query->where('recipient_phone', $phone);
    }

    /**
     * Check if message can be cancelled
     */
    public function canBeCancelled(): bool
    {
        if (! $this->status->canBeCancelled()) {
            return false;
        }

        if ($this->cancellable_until && now()->gt($this->cancellable_until)) {
            return false;
        }

        return true;
    }

    /**
     * Cancel the message
     */
    public function cancel(): bool
    {
        if (! $this->canBeCancelled()) {
            return false;
        }

        $this->update([
            'status' => MessageStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        event(new MessageCancelled($this));

        return true;
    }

    /**
     * Check if message can be retried
     */
    public function canBeRetried(): bool
    {
        return $this->status->canBeRetried();
    }

    /**
     * Get the failure reason from metadata
     */
    public function getFailureReason(): ?string
    {
        return $this->metadata['failure_reason'] ?? null;
    }

    /**
     * Set failure reason in metadata
     */
    public function setFailureReason(string $reason): void
    {
        $this->update([
            'metadata' => array_merge($this->metadata ?? [], [
                'failure_reason' => $reason,
            ]),
        ]);
    }

    /**
     * Get the message preview with parameters substituted
     */
    public function getPreview(): string
    {
        if (! $this->template) {
            return '';
        }

        return $this->template->generatePreview($this->parameters ?? []);
    }

    /**
     * Check if message was successfully delivered
     */
    public function wasDelivered(): bool
    {
        return in_array($this->status, [
            MessageStatus::Delivered,
            MessageStatus::Read,
        ]);
    }

    /**
     * Check if message was read
     */
    public function wasRead(): bool
    {
        return $this->status === MessageStatus::Read;
    }

    /**
     * Get time remaining until cancellation deadline
     */
    public function getCancellationTimeRemaining(): ?int
    {
        if (! $this->cancellable_until || ! $this->canBeCancelled()) {
            return null;
        }

        $seconds = now()->diffInSeconds($this->cancellable_until, false);

        return max(0, $seconds);
    }

    /**
     * Update status to sent
     */
    public function markAsSent(string $wabaMessageId): void
    {
        $this->update([
            'status' => MessageStatus::Sent,
            'waba_message_id' => $wabaMessageId,
            'sent_at' => now(),
        ]);
    }

    /**
     * Update status to delivered
     */
    public function markAsDelivered(): void
    {
        $this->update([
            'status' => MessageStatus::Delivered,
            'delivered_at' => now(),
        ]);
    }

    /**
     * Update status to read
     */
    public function markAsRead(): void
    {
        $this->update([
            'status' => MessageStatus::Read,
            'read_at' => now(),
        ]);
    }

    /**
     * Update status to failed.
     *
     * The reason is persisted to the dedicated `failure_reason` column (and an
     * optional `failure_code`) as well as mirrored into metadata for back-compat.
     */
    public function markAsFailed(string $reason, ?string $code = null): void
    {
        $this->update([
            'status' => MessageStatus::Failed,
            'failed_at' => now(),
            'failure_code' => $code,
            'failure_reason' => $reason,
            'metadata' => array_merge($this->metadata ?? [], [
                'failure_reason' => $reason,
            ]),
        ]);
    }

    /**
     * Calculate and set the cancellable_until timestamp
     */
    public static function calculateCancellableUntil(): Carbon
    {
        $minutes = config('wba.cancellation_window', 1);

        try {
            $minutes = WbaPlugin::get()->getCancellationWindowMinutes();
        } catch (\Exception $e) {
            // Use config value if plugin not available
        }

        return now()->addMinutes($minutes);
    }
}
