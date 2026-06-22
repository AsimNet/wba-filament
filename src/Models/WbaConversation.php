<?php

namespace Asimnet\WbaFilament\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WbaConversation extends Model
{
    protected $table = 'wba_conversations';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'message_timestamp' => 'datetime',
            'read_at' => 'datetime',
            'connection_id' => 'integer',
        ];
    }

    /**
     * The connection this conversation belongs to.
     *
     * Nullable: legacy rows fall back to the default connection at send time.
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(WbaConnection::resolveModelClass(), 'connection_id');
    }

    /**
     * Scope conversations to a specific connection.
     */
    public function scopeForConnection($query, int $connectionId)
    {
        return $query->where('connection_id', $connectionId);
    }

    /**
     * Scope for incoming messages
     */
    public function scopeIncoming($query)
    {
        return $query->where('direction', 'incoming');
    }

    /**
     * Scope for outgoing messages
     */
    public function scopeOutgoing($query)
    {
        return $query->where('direction', 'outgoing');
    }

    /**
     * Scope for messages from a specific phone
     */
    public function scopeFromPhone($query, string $phone)
    {
        return $query->where('phone', $phone);
    }

    /**
     * Scope for unread incoming messages
     */
    public function scopeUnread($query)
    {
        return $query->incoming()->whereNull('read_at');
    }

    /**
     * Get total count of conversations with unread messages (distinct phones)
     */
    public static function getTotalUnreadCount(): int
    {
        return self::unread()->distinct('phone')->count('phone');
    }

    /**
     * Get unread messages count for a specific phone
     */
    public static function getUnreadCountForPhone(string $phone): int
    {
        return self::unread()->fromPhone($phone)->count();
    }

    /**
     * Get unread messages counts for multiple phones in bulk (prevents N+1)
     *
     * @return array<string, int> Phone => unread count
     */
    public static function getUnreadCountsForPhones(array $phones): array
    {
        if (empty($phones)) {
            return [];
        }

        return self::unread()
            ->whereIn('phone', $phones)
            ->groupBy('phone')
            ->selectRaw('phone, count(*) as count')
            ->pluck('count', 'phone')
            ->toArray();
    }

    /**
     * Get service window info for multiple phones in bulk (single optimized query)
     *
     * @return array<string, array> Phone => service window info
     */
    public static function getServiceWindowInfoForPhones(array $phones): array
    {
        if (empty($phones)) {
            return [];
        }

        // Initialize results with defaults for all phones
        $results = [];
        foreach ($phones as $phone) {
            $results[$phone] = [
                'is_open' => false,
                'last_incoming_at' => null,
                'time_remaining' => null,
            ];
        }

        // Single optimized query: get latest incoming message timestamp for each phone
        // Uses a subquery to find the max created_at directly
        $serviceWindowData = self::query()
            ->selectRaw('phone, MAX(created_at) as last_incoming_at')
            ->where('direction', 'incoming')
            ->whereIn('phone', $phones)
            ->groupBy('phone')
            ->get();

        $now = now();
        $windowDuration = 24; // hours

        foreach ($serviceWindowData as $data) {
            $lastIncomingAt = Carbon::parse($data->last_incoming_at);
            $isOpen = $lastIncomingAt->isAfter($now->copy()->subHours($windowDuration));
            $timeRemaining = null;

            if ($isOpen) {
                $expiresAt = $lastIncomingAt->addHours($windowDuration);
                $timeRemaining = $expiresAt->diffForHumans($now, [
                    'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
                    'parts' => 2,
                ]);
            }

            $results[$data->phone] = [
                'is_open' => $isOpen,
                'last_incoming_at' => $lastIncomingAt,
                'time_remaining' => $timeRemaining,
            ];
        }

        return $results;
    }

    /**
     * Mark all incoming messages from a phone as read
     */
    public static function markAsReadForPhone(string $phone): int
    {
        return self::unread()
            ->fromPhone($phone)
            ->update(['read_at' => now()]);
    }

    /**
     * Check if message is unread
     */
    public function isUnread(): bool
    {
        return $this->isIncoming() && $this->read_at === null;
    }

    /**
     * Mark this message as read
     */
    public function markAsRead(): void
    {
        if ($this->isUnread()) {
            $this->update(['read_at' => now()]);
        }
    }

    /**
     * Get display name (contact name or formatted phone)
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->contact_name ?: $this->phone;
    }

    /**
     * Check if message is incoming
     */
    public function isIncoming(): bool
    {
        return $this->direction === 'incoming';
    }

    /**
     * Check if message is outgoing
     */
    public function isOutgoing(): bool
    {
        return $this->direction === 'outgoing';
    }

    /**
     * Get the message timestamp (original or created_at)
     */
    public function getTimestampAttribute(): Carbon
    {
        return $this->message_timestamp ?? $this->created_at;
    }

    /**
     * Create an incoming message record from webhook data.
     *
     * @param  int|null  $connectionId  Connection that received the webhook (tags inbound rows so the reply goes back out the same connection).
     */
    public static function createFromWebhook(array $message, array $contacts = [], ?int $connectionId = null): self
    {
        $phone = $message['from'] ?? null;
        $type = $message['type'] ?? 'text';
        $wabaMessageId = $message['id'] ?? null;
        $timestamp = isset($message['timestamp'])
            ? Carbon::createFromTimestamp((int) $message['timestamp'])
            : now();

        // Extract contact name from contacts array
        $contactName = null;
        foreach ($contacts as $contact) {
            if (($contact['wa_id'] ?? null) === $phone) {
                $contactName = $contact['profile']['name'] ?? null;
                break;
            }
        }

        // Extract body based on message type
        $body = self::extractMessageBody($message, $type);
        $metadata = self::extractMetadata($message, $type);

        return self::create([
            'waba_message_id' => $wabaMessageId,
            'connection_id' => $connectionId,
            'phone' => $phone,
            'contact_name' => $contactName,
            'direction' => 'incoming',
            'type' => $type,
            'body' => $body,
            'metadata' => $metadata,
            'status' => 'received',
            'message_timestamp' => $timestamp,
        ]);
    }

    /**
     * Extract message body based on type
     */
    protected static function extractMessageBody(array $message, string $type): ?string
    {
        return match ($type) {
            'text' => $message['text']['body'] ?? null,
            'button' => $message['button']['text'] ?? $message['button']['payload'] ?? null,
            'interactive' => self::extractInteractiveBody($message),
            'image' => $message['image']['caption'] ?? null,
            'video' => $message['video']['caption'] ?? null,
            'document' => $message['document']['caption'] ?? $message['document']['filename'] ?? null,
            'audio' => null,
            'sticker' => null,
            'location' => self::formatLocation($message['location'] ?? []),
            'contacts' => self::formatContacts($message['contacts'] ?? []),
            default => null,
        };
    }

    /**
     * Extract interactive message body
     */
    protected static function extractInteractiveBody(array $message): ?string
    {
        $interactive = $message['interactive'] ?? [];

        if (isset($interactive['button_reply'])) {
            return $interactive['button_reply']['title'] ?? $interactive['button_reply']['id'] ?? null;
        }

        if (isset($interactive['list_reply'])) {
            return $interactive['list_reply']['title'] ?? $interactive['list_reply']['id'] ?? null;
        }

        return null;
    }

    /**
     * Format location as readable string
     */
    protected static function formatLocation(array $location): ?string
    {
        if (empty($location)) {
            return null;
        }

        $parts = [];
        if (isset($location['name'])) {
            $parts[] = $location['name'];
        }
        if (isset($location['address'])) {
            $parts[] = $location['address'];
        }
        if (isset($location['latitude']) && isset($location['longitude'])) {
            $parts[] = "({$location['latitude']}, {$location['longitude']})";
        }

        return implode(' - ', $parts) ?: null;
    }

    /**
     * Format contacts as readable string
     */
    protected static function formatContacts(array $contacts): ?string
    {
        if (empty($contacts)) {
            return null;
        }

        $names = [];
        foreach ($contacts as $contact) {
            $name = $contact['name']['formatted_name'] ?? $contact['name']['first_name'] ?? null;
            if ($name) {
                $names[] = $name;
            }
        }

        return implode(', ', $names) ?: null;
    }

    /**
     * Extract metadata based on message type
     */
    protected static function extractMetadata(array $message, string $type): ?array
    {
        $metadata = [];

        // Extract media info for media types
        if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'])) {
            $mediaData = $message[$type] ?? [];
            $metadata['media_id'] = $mediaData['id'] ?? null;
            $metadata['mime_type'] = $mediaData['mime_type'] ?? null;
            $metadata['sha256'] = $mediaData['sha256'] ?? null;

            if ($type === 'document') {
                $metadata['filename'] = $mediaData['filename'] ?? null;
            }
        }

        // Extract interactive data
        if ($type === 'interactive') {
            $interactive = $message['interactive'] ?? [];
            if (isset($interactive['button_reply'])) {
                $metadata['button_id'] = $interactive['button_reply']['id'] ?? null;
                $metadata['button_title'] = $interactive['button_reply']['title'] ?? null;
            }
            if (isset($interactive['list_reply'])) {
                $metadata['list_id'] = $interactive['list_reply']['id'] ?? null;
                $metadata['list_title'] = $interactive['list_reply']['title'] ?? null;
                $metadata['list_description'] = $interactive['list_reply']['description'] ?? null;
            }
        }

        // Extract button data
        if ($type === 'button') {
            $metadata['button_payload'] = $message['button']['payload'] ?? null;
        }

        // Extract location data
        if ($type === 'location') {
            $metadata['location'] = $message['location'] ?? null;
        }

        // Extract contacts data
        if ($type === 'contacts') {
            $metadata['contacts'] = $message['contacts'] ?? null;
        }

        // Extract context (if replying to a message)
        if (isset($message['context'])) {
            $metadata['context'] = $message['context'];
        }

        return ! empty($metadata) ? $metadata : null;
    }

    /**
     * Create an outgoing message record.
     *
     * @param  int|null  $connectionId  Connection the reply was sent through (kept in sync with the conversation it replies to).
     */
    public static function createOutgoing(
        string $phone,
        string $body,
        ?string $wabaMessageId = null,
        string $type = 'text',
        ?array $metadata = null,
        ?int $connectionId = null
    ): self {
        return self::create([
            'waba_message_id' => $wabaMessageId,
            'connection_id' => $connectionId,
            'phone' => $phone,
            'direction' => 'outgoing',
            'type' => $type,
            'body' => $body,
            'metadata' => $metadata,
            'status' => $wabaMessageId ? 'sent' : 'pending',
            'message_timestamp' => now(),
        ]);
    }

    /**
     * Update status from webhook
     */
    public function updateStatus(string $status, ?string $errorMessage = null): void
    {
        $data = ['status' => $status];

        if ($errorMessage) {
            $data['error_message'] = $errorMessage;
        }

        $this->update($data);
    }

    /**
     * Get the latest conversation for a phone number with contact info
     */
    public static function getContactInfo(string $phone): ?array
    {
        $latest = self::where('phone', $phone)
            ->orderByDesc('created_at')
            ->first();

        if (! $latest) {
            return null;
        }

        return [
            'phone' => $latest->phone,
            'contact_name' => $latest->contact_name,
            'display_name' => $latest->display_name,
        ];
    }

    /**
     * Check if the 24-hour messaging window is open for a phone number.
     *
     * The window opens when the customer sends a message and stays open for 24 hours.
     * During this window, you can send free-form messages. Outside the window,
     * only template messages are allowed.
     */
    public static function isServiceWindowOpen(string $phone): bool
    {
        $lastIncoming = self::incoming()
            ->fromPhone($phone)
            ->orderByDesc('created_at')
            ->first();

        if (! $lastIncoming) {
            return false;
        }

        return $lastIncoming->created_at->isAfter(now()->subHours(24));
    }

    /**
     * Get service window info for a phone number.
     *
     * Returns the last incoming message time and whether the window is open.
     */
    public static function getServiceWindowInfo(string $phone): array
    {
        $lastIncoming = self::incoming()
            ->fromPhone($phone)
            ->orderByDesc('created_at')
            ->first();

        if (! $lastIncoming) {
            return [
                'is_open' => false,
                'last_incoming_at' => null,
                'expires_at' => null,
                'time_remaining' => null,
            ];
        }

        $expiresAt = $lastIncoming->created_at->copy()->addHours(24);
        $isOpen = $expiresAt->isAfter(now());

        return [
            'is_open' => $isOpen,
            'last_incoming_at' => $lastIncoming->created_at,
            'expires_at' => $isOpen ? $expiresAt : null,
            'time_remaining' => $isOpen ? now()->diffForHumans($expiresAt, ['syntax' => CarbonInterface::DIFF_ABSOLUTE]) : null,
        ];
    }
}
