<?php

namespace Asimnet\WbaFilament\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class WbaReaction extends Model
{
    protected $table = 'wba_reactions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'reacted_at' => 'datetime',
        ];
    }

    /**
     * Get the message this reaction is for
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(WbaConversation::class, 'waba_message_id', 'waba_message_id');
    }

    /**
     * Scope for incoming reactions (user reacted to admin message)
     */
    public function scopeIncoming($query)
    {
        return $query->where('direction', 'incoming');
    }

    /**
     * Scope for outgoing reactions (admin reacted to user message)
     */
    public function scopeOutgoing($query)
    {
        return $query->where('direction', 'outgoing');
    }

    /**
     * Scope for reactions on a specific message
     */
    public function scopeForMessage($query, string $wabaMessageId)
    {
        return $query->where('waba_message_id', $wabaMessageId);
    }

    /**
     * Scope for reactions from a specific phone
     */
    public function scopeFromPhone($query, string $phone)
    {
        return $query->where('phone', $phone);
    }

    /**
     * Check if this is an incoming reaction
     */
    public function isIncoming(): bool
    {
        return $this->direction === 'incoming';
    }

    /**
     * Check if this is an outgoing reaction
     */
    public function isOutgoing(): bool
    {
        return $this->direction === 'outgoing';
    }

    /**
     * Get a summary of reactions for a specific message
     * Returns array of emoji => count
     */
    public static function getReactionsSummary(string $wabaMessageId): array
    {
        return self::forMessage($wabaMessageId)
            ->selectRaw('emoji, COUNT(*) as count')
            ->groupBy('emoji')
            ->pluck('count', 'emoji')
            ->toArray();
    }

    /**
     * Get all reactions for multiple messages at once
     * Returns array of waba_message_id => array of reactions with emoji and direction
     */
    public static function getReactionsForMessages(array $wabaMessageIds): array
    {
        if (empty($wabaMessageIds)) {
            return [];
        }

        return self::whereIn('waba_message_id', $wabaMessageIds)
            ->select('waba_message_id', 'emoji', 'direction', 'reactor_name')
            ->orderBy('reacted_at')
            ->get()
            ->groupBy('waba_message_id')
            ->map(fn ($reactions) => $reactions->map(fn ($r) => [
                'emoji' => $r->emoji,
                'direction' => $r->direction,
                'reactor_name' => $r->reactor_name,
            ])->toArray())
            ->toArray();
    }

    /**
     * Create an incoming reaction from webhook data
     */
    public static function createFromWebhook(array $reactionData, string $phone, ?string $contactName = null): self
    {
        $targetMessageId = $reactionData['message_id'] ?? null;
        $emoji = $reactionData['emoji'] ?? '';
        $timestamp = isset($reactionData['timestamp'])
            ? \Carbon\Carbon::createFromTimestamp((int) $reactionData['timestamp'])
            : now();

        return self::updateOrCreate(
            [
                'waba_message_id' => $targetMessageId,
                'phone' => $phone,
                'direction' => 'incoming',
            ],
            [
                'emoji' => $emoji,
                'reactor_name' => $contactName,
                'reacted_at' => $timestamp,
            ]
        );
    }

    /**
     * Create an outgoing reaction (admin reacted)
     */
    public static function createOutgoing(
        string $phone,
        string $targetMessageId,
        string $emoji,
        ?string $reactionWabaId = null
    ): self {
        return self::updateOrCreate(
            [
                'waba_message_id' => $targetMessageId,
                'phone' => $phone,
                'direction' => 'outgoing',
            ],
            [
                'emoji' => $emoji,
                'reaction_waba_id' => $reactionWabaId,
                'reacted_at' => now(),
            ]
        );
    }

    /**
     * Remove a reaction (when emoji is empty)
     */
    public static function removeReaction(string $targetMessageId, string $phone, string $direction): bool
    {
        return self::where('waba_message_id', $targetMessageId)
            ->where('phone', $phone)
            ->where('direction', $direction)
            ->delete() > 0;
    }

    /**
     * Check if admin has already reacted to a message
     */
    public static function hasAdminReaction(string $targetMessageId, string $phone): bool
    {
        return self::where('waba_message_id', $targetMessageId)
            ->where('phone', $phone)
            ->where('direction', 'outgoing')
            ->exists();
    }

    /**
     * Get admin's reaction for a message
     */
    public static function getAdminReaction(string $targetMessageId, string $phone): ?string
    {
        return self::where('waba_message_id', $targetMessageId)
            ->where('phone', $phone)
            ->where('direction', 'outgoing')
            ->value('emoji');
    }
}
