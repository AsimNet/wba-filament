<?php

namespace Asimnet\WbaFilament\Filament\Pages;

use Asimnet\WbaFilament\Contracts\ContactResolverContract;
use Asimnet\WbaFilament\Events\ConversationMessageSent;
use Asimnet\WbaFilament\Events\ReactionSent;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaQuickReply;
use Asimnet\WbaFilament\Models\WbaReaction;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\On;

class ChatCenter extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-ellipsis';

    public static function shouldRegisterNavigation(): bool
    {
        try {
            return app(WbaProviderManager::class)->default()->isConfigured();
        } catch (\Throwable) {
            return false;
        }
    }

    protected string $view = 'wba-filament::filament.pages.chat-center';

    public array $chats = [];

    public ?string $selectedPhone = null;

    public ?array $selectedChat = null;

    public array $messages = [];

    public string $messageText = '';

    public string $chatSearch = '';

    public string $messageSearch = '';

    public bool $isLoadingChats = false;

    public bool $isLoadingMessages = false;

    public bool $isSendingMessage = false;

    public int $chatLimit = 50;

    public bool $hasMoreChats = false;

    public bool $isLoadingMoreChats = false;

    public string $chatFilter = 'all'; // 'all' or 'unread'

    /**
     * The connection currently scoping the conversation list (null = all connections).
     */
    public ?int $connectionId = null;

    /**
     * Active connections available for filtering, keyed by id.
     *
     * @var array<int, string>
     */
    public array $connectionOptions = [];

    public int $messagesPerPage = 50;

    public bool $hasMoreMessages = false;

    public bool $isLoadingMoreMessages = false;

    public ?string $lightboxMediaId = null;

    public ?string $lightboxMediaUrl = null;

    public bool $showLightbox = false;

    public bool $showDocumentPreview = false;

    public ?string $documentPreviewUrl = null;

    public ?string $documentPreviewFilename = null;

    public ?string $documentPreviewMimeType = null;

    // Reaction properties
    public ?int $reactionMenuMessageId = null;

    public array $availableEmojis = ['👍', '❤️', '😂', '😮', '😢', '🙏'];

    // CTA URL Button modal properties
    public bool $showCtaUrlModal = false;

    public string $ctaBodyText = '';

    public string $ctaButtonText = '';

    public string $ctaButtonUrl = '';

    public string $ctaHeaderText = '';

    public string $ctaFooterText = '';

    // List Message modal properties
    public bool $showListModal = false;

    public string $listBodyText = '';

    public string $listButtonText = '';

    public string $listHeaderText = '';

    public string $listFooterText = '';

    public array $listSections = [];

    // Carousel Message modal properties
    public bool $showCarouselModal = false;

    public string $carouselBodyText = '';

    public string $carouselHeaderType = 'image';

    public array $carouselCards = [];

    public array $messageReactions = [];

    // Quick Replies modal properties
    public bool $showQuickRepliesModal = false;

    public array $quickReplies = [];

    public static function getNavigationGroup(): ?string
    {
        return WbaPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return WbaPlugin::get()->getNavigationSort() + 3;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::chat_center.navigation_label');
    }

    public static function getNavigationBadge(): ?string
    {
        $unreadCount = WbaConversation::getTotalUnreadCount();

        return $unreadCount > 0 ? (string) $unreadCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $unreadCount = WbaConversation::getTotalUnreadCount();

        // Use danger color when there are many unread messages (like WhatsApp)
        if ($unreadCount >= 10) {
            return 'danger';
        }

        return $unreadCount > 0 ? 'warning' : null;
    }

    /**
     * Determine if the user can access this page.
     */
    public static function canAccess(): bool
    {
        return WbaAuthorization::canAccessChatCenter();
    }

    public function getTitle(): string|Htmlable
    {
        return __('wba-filament::chat_center.title');
    }

    public function mount(): void
    {
        $this->loadConnectionOptions();
        $this->loadChats(showLoading: true);
        $this->loadQuickReplies();
    }

    /**
     * Load the active connections used for filtering/scoping the chat list.
     *
     * When exactly one active connection exists we silently scope to it (no
     * selector is shown). With multiple connections the list is unscoped by
     * default and a selector is offered.
     */
    public function loadConnectionOptions(): void
    {
        try {
            $this->connectionOptions = WbaConnection::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all();
        } catch (\Throwable $e) {
            report($e);
            $this->connectionOptions = [];
        }

        // Silently scope to the only connection when there is exactly one.
        if (count($this->connectionOptions) === 1) {
            $this->connectionId = (int) array_key_first($this->connectionOptions);
        }
    }

    /**
     * Whether to show the connection selector (more than one active connection).
     */
    public function shouldShowConnectionFilter(): bool
    {
        return count($this->connectionOptions) > 1;
    }

    /**
     * Switch the conversation list to a specific connection (or all).
     */
    public function setConnectionFilter(?int $connectionId): void
    {
        $connectionId = $connectionId !== null ? (int) $connectionId : null;

        if ($connectionId !== null && ! array_key_exists($connectionId, $this->connectionOptions)) {
            return;
        }

        if ($this->connectionId === $connectionId) {
            return;
        }

        $this->connectionId = $connectionId;
        $this->selectedPhone = null;
        $this->selectedChat = null;
        $this->messages = [];
        $this->loadChats(showLoading: true);
    }

    /**
     * Get the Echo listeners for real-time updates
     */
    public function getListeners(): array
    {
        // Echo listeners are only registered when real-time is enabled AND the
        // configured driver is 'echo'. With realtime disabled or in 'polling'
        // mode no Echo subscriptions are bound (the view polls instead).
        if (! config('wba.realtime.enabled', true) || config('wba.realtime.driver', 'echo') !== 'echo') {
            return [];
        }

        $listeners = [
            'echo-private:wba.chat-center,.message.received' => 'onNewMessageReceived',
            'echo-private:wba.chat-center,.message.sent' => 'onMessageSent',
            'echo-private:wba.chat-center,.reaction.received' => 'onReactionReceived',
            'echo-private:wba.chat-center,.reaction.sent' => 'onReactionSent',
        ];

        // Add conversation-specific listener if a chat is selected
        if ($this->selectedPhone) {
            $listeners["echo-private:wba.conversation.{$this->selectedPhone},.message.received"] = 'onConversationMessage';
            $listeners["echo-private:wba.conversation.{$this->selectedPhone},.reaction.received"] = 'onConversationReaction';
        }

        return $listeners;
    }

    /**
     * Handle new message received via Echo (chat list refresh)
     */
    #[On('echo-private:wba.chat-center,.message.received')]
    public function onNewMessageReceived(array $payload): void
    {
        // Refresh the chat list
        $this->loadChats();

        // If this message is for the selected conversation, add it
        if ($this->selectedPhone && ($payload['phone'] ?? null) === $this->selectedPhone) {
            $this->addMessageToList($payload, false);
        }

        // Show notification if not viewing this conversation
        if ($this->selectedPhone !== ($payload['phone'] ?? null)) {
            Notification::make()
                ->title(__('wba-filament::chat_center.new_message'))
                ->body($payload['body'] ?? '')
                ->info()
                ->send();
        }
    }

    /**
     * Handle message sent via Echo
     */
    #[On('echo-private:wba.chat-center,.message.sent')]
    public function onMessageSent(array $payload): void
    {
        // Refresh the chat list to update last message
        $this->loadChats();
    }

    /**
     * Handle conversation-specific message
     */
    public function onConversationMessage(array $payload): void
    {
        $this->addMessageToList($payload, $payload['direction'] === 'outgoing');
        $this->dispatch('chat-messages-loaded');
    }

    /**
     * Add a message to the messages list
     */
    protected function addMessageToList(array $payload, bool $fromMe): void
    {
        $this->messages[] = [
            'id' => $payload['id'] ?? 'new_'.uniqid(),
            'body' => $payload['body'] ?? '',
            'fromMe' => $fromMe,
            'type' => $payload['type'] ?? 'text',
            'status' => $payload['status'] ?? 'received',
            'timestamp' => $this->formatTimestamp($payload['timestamp'] ?? now()->timestamp),
            'rawTimestamp' => $payload['timestamp'] ?? now()->timestamp,
        ];
    }

    /**
     * Check if realtime is enabled
     */
    public function isRealtimeEnabled(): bool
    {
        return config('wba.realtime.enabled', true);
    }

    /**
     * Get polling interval for fallback mode
     */
    public function getPollingInterval(): int
    {
        return config('wba.realtime.polling_interval', 5);
    }

    /**
     * Check if using Echo driver (only when real-time is enabled).
     */
    public function isEchoDriver(): bool
    {
        return config('wba.realtime.enabled', true)
            && config('wba.realtime.driver', 'echo') === 'echo';
    }

    /**
     * Check if current user can send messages (for view)
     */
    public function canSendMessages(): bool
    {
        return WbaAuthorization::canSendMessages();
    }

    /**
     * Get the configured contact resolver instance.
     */
    protected function getContactResolver(): ?ContactResolverContract
    {
        $resolverClass = config('wba.chat.contact_resolver');

        if (! $resolverClass || ! class_exists($resolverClass)) {
            return null;
        }

        $resolver = app($resolverClass);

        if (! $resolver instanceof ContactResolverContract) {
            return null;
        }

        return $resolver;
    }

    /**
     * Resolve the connection that should send replies for the selected chat.
     *
     * Replies must go out through the SAME connection that owns the
     * conversation. We prefer the connection id captured on the selected chat,
     * fall back to the conversation row in the database, and finally to the
     * package default connection (covers legacy rows with a null connection_id).
     */
    protected function resolveConnectionForReply(): ?WbaConnection
    {
        $connectionId = $this->selectedChat['connectionId'] ?? null;

        if ($connectionId === null && $this->selectedPhone) {
            $connectionId = WbaConversation::query()
                ->fromPhone($this->selectedPhone)
                ->whereNotNull('connection_id')
                ->orderByDesc('id')
                ->value('connection_id');
        }

        if ($connectionId !== null) {
            $connection = WbaConnection::query()->find($connectionId);

            if ($connection) {
                return $connection;
            }
        }

        return WbaConnection::resolveDefault();
    }

    public function loadChats(bool $showLoading = false): void
    {
        if ($showLoading) {
            $this->isLoadingChats = true;
        }

        try {
            // Get distinct phones with latest message info
            $latestMessagesQuery = WbaConversation::query()
                ->selectRaw('phone, MAX(id) as latest_id')
                ->groupBy('phone');

            // Scope to the active connection when one is selected
            if ($this->connectionId !== null) {
                $latestMessagesQuery->where('connection_id', $this->connectionId);
            }

            // If filtering by unread, only get phones with unread messages
            if ($this->chatFilter === 'unread') {
                $phonesWithUnread = WbaConversation::unread()
                    ->when($this->connectionId !== null, fn ($q) => $q->where('connection_id', $this->connectionId))
                    ->distinct('phone')
                    ->pluck('phone');

                $latestMessagesQuery->whereIn('phone', $phonesWithUnread);
            }

            $latestMessages = $latestMessagesQuery->pluck('latest_id');

            // Get total count for pagination
            $totalConversations = $latestMessages->count();

            // Preserve loaded count: if we've loaded more chats, maintain that count on refresh
            $currentLoadedCount = count($this->chats);
            $loadLimit = max($this->chatLimit, $currentLoadedCount);

            $chats = WbaConversation::query()
                ->whereIn('id', $latestMessages)
                ->orderByDesc('created_at')
                ->limit($loadLimit)
                ->get();

            // Check if there are more conversations to load
            $this->hasMoreChats = $totalConversations > $loadLimit;

            // Resolve contact information in bulk
            $phones = $chats->pluck('phone')->unique()->toArray();
            $contactResolver = $this->getContactResolver();
            $resolvedContacts = $contactResolver ? $contactResolver->resolveMany($phones) : [];

            // Bulk load unread counts and service window info (prevents N+1)
            $unreadCounts = WbaConversation::getUnreadCountsForPhones($phones);
            $serviceWindows = WbaConversation::getServiceWindowInfoForPhones($phones);

            $this->chats = $chats->map(function (WbaConversation $message) use ($resolvedContacts, $unreadCounts, $serviceWindows) {
                // Get unread count from bulk-loaded data
                $unreadCount = $unreadCounts[$message->phone] ?? 0;

                // Get resolved contact info
                $contactInfo = $resolvedContacts[$message->phone] ?? null;

                // Get service window info from bulk-loaded data
                $serviceWindow = $serviceWindows[$message->phone] ?? ['is_open' => false, 'time_remaining' => null];

                return [
                    'phone' => $message->phone,
                    'displayName' => $contactInfo['name'] ?? $message->contact_name ?: $message->phone,
                    'avatarUrl' => $contactInfo['avatar_url'] ?? null,
                    'contactUrl' => $contactInfo['url'] ?? null,
                    'contactId' => $contactInfo['identifier'] ?? null,
                    'lastMessage' => $message->body,
                    'lastMessageAt' => $this->formatTimestamp($message->created_at),
                    'rawLastMessageAt' => $message->created_at?->timestamp,
                    'unreadCount' => $unreadCount,
                    'direction' => $message->direction,
                    'serviceWindowOpen' => $serviceWindow['is_open'],
                    'serviceWindowExpires' => $serviceWindow['time_remaining'],
                    'connectionId' => $message->connection_id,
                    'connectionName' => $message->connection_id ? ($this->connectionOptions[$message->connection_id] ?? null) : null,
                ];
            })->toArray();
        } catch (\Exception $e) {
            report($e);
            $this->chats = [];
        }

        $this->isLoadingChats = false;

        // Refresh selected chat if exists
        if ($this->selectedPhone) {
            $this->selectedChat = collect($this->chats)->firstWhere('phone', $this->selectedPhone);
        }
    }

    public function loadMoreChats(): void
    {
        if (! $this->hasMoreChats) {
            return;
        }

        $this->isLoadingMoreChats = true;

        try {
            // Get distinct phones with latest message info
            $latestMessagesQuery = WbaConversation::query()
                ->selectRaw('phone, MAX(id) as latest_id')
                ->groupBy('phone');

            // Scope to the active connection when one is selected
            if ($this->connectionId !== null) {
                $latestMessagesQuery->where('connection_id', $this->connectionId);
            }

            // If filtering by unread, only get phones with unread messages
            if ($this->chatFilter === 'unread') {
                $phonesWithUnread = WbaConversation::unread()
                    ->when($this->connectionId !== null, fn ($q) => $q->where('connection_id', $this->connectionId))
                    ->distinct('phone')
                    ->pluck('phone');

                $latestMessagesQuery->whereIn('phone', $phonesWithUnread);
            }

            $latestMessages = $latestMessagesQuery->pluck('latest_id');

            // Get total count for pagination
            $totalConversations = $latestMessages->count();

            // Current offset is the number of chats we already have
            $currentOffset = count($this->chats);

            // Load more chats
            $moreChats = WbaConversation::query()
                ->whereIn('id', $latestMessages)
                ->orderByDesc('created_at')
                ->skip($currentOffset)
                ->take($this->chatLimit)
                ->get();

            if ($moreChats->isEmpty()) {
                $this->hasMoreChats = false;
                $this->isLoadingMoreChats = false;

                return;
            }

            // Resolve contact information in bulk
            $phones = $moreChats->pluck('phone')->unique()->toArray();
            $contactResolver = $this->getContactResolver();
            $resolvedContacts = $contactResolver ? $contactResolver->resolveMany($phones) : [];

            // Bulk load unread counts and service window info
            $unreadCounts = WbaConversation::getUnreadCountsForPhones($phones);
            $serviceWindows = WbaConversation::getServiceWindowInfoForPhones($phones);

            $newChats = $moreChats->map(function (WbaConversation $message) use ($resolvedContacts, $unreadCounts, $serviceWindows) {
                $unreadCount = $unreadCounts[$message->phone] ?? 0;
                $contactInfo = $resolvedContacts[$message->phone] ?? null;
                $serviceWindow = $serviceWindows[$message->phone] ?? ['is_open' => false, 'time_remaining' => null];

                return [
                    'phone' => $message->phone,
                    'displayName' => $contactInfo['name'] ?? $message->contact_name ?: $message->phone,
                    'avatarUrl' => $contactInfo['avatar_url'] ?? null,
                    'contactUrl' => $contactInfo['url'] ?? null,
                    'contactId' => $contactInfo['identifier'] ?? null,
                    'lastMessage' => $message->body,
                    'lastMessageAt' => $this->formatTimestamp($message->created_at),
                    'rawLastMessageAt' => $message->created_at?->timestamp,
                    'unreadCount' => $unreadCount,
                    'direction' => $message->direction,
                    'serviceWindowOpen' => $serviceWindow['is_open'],
                    'serviceWindowExpires' => $serviceWindow['time_remaining'],
                    'connectionId' => $message->connection_id,
                    'connectionName' => $message->connection_id ? ($this->connectionOptions[$message->connection_id] ?? null) : null,
                ];
            })->toArray();

            // Append to existing chats
            $this->chats = array_merge($this->chats, $newChats);

            // Check if there are still more conversations
            $this->hasMoreChats = count($this->chats) < $totalConversations;
        } catch (\Exception $e) {
            report($e);
        }

        $this->isLoadingMoreChats = false;
    }

    public function setChatFilter(string $filter): void
    {
        if (! in_array($filter, ['all', 'unread'])) {
            return;
        }

        if ($this->chatFilter === $filter) {
            return;
        }

        $this->chatFilter = $filter;
        $this->loadChats(showLoading: true);
    }

    public function selectChat(string $phone): void
    {
        $chat = collect($this->chats)->firstWhere('phone', $phone);
        if (! $chat) {
            return;
        }

        $this->selectedPhone = $phone;
        $this->selectedChat = $chat;
        $this->messageSearch = '';

        // Mark all messages from this phone as read (WhatsApp/Telegram behavior)
        WbaConversation::markAsReadForPhone($phone);

        // Update the unread count in the selected chat
        $this->selectedChat['unreadCount'] = 0;

        // Store the selected chat before refreshing (in case it gets filtered out)
        $preservedChat = $this->selectedChat;

        // Refresh chat list to update unread counts
        $this->loadChats();

        // Restore selected chat if it was filtered out (e.g., when in "unread" filter)
        if ($this->selectedPhone && ! $this->selectedChat) {
            $this->selectedChat = $preservedChat;
        }

        $this->dispatch('chat-selected');
        $this->loadMessages(showLoading: true);
    }

    public function loadMessages(bool $showLoading = false): void
    {
        if (! $this->selectedPhone) {
            return;
        }

        if ($showLoading) {
            $this->isLoadingMessages = true;
        }

        // Get total count to determine if there are more messages (exclude reaction messages)
        $totalCount = WbaConversation::fromPhone($this->selectedPhone)
            ->where('type', '!=', 'reaction')
            ->count();

        // Calculate offset to get the most recent messages
        $offset = max(0, $totalCount - $this->messagesPerPage);

        $messages = WbaConversation::fromPhone($this->selectedPhone)
            ->where('type', '!=', 'reaction')
            ->orderBy('created_at')
            ->skip($offset)
            ->take($this->messagesPerPage)
            ->get();

        $this->messages = $this->mapMessages($messages);
        $this->hasMoreMessages = $offset > 0;

        $this->isLoadingMessages = false;
        $this->dispatch('chat-messages-loaded');
    }

    public function loadOlderMessages(): void
    {
        if (! $this->selectedPhone || ! $this->hasMoreMessages) {
            return;
        }

        $this->isLoadingMoreMessages = true;

        // Get the oldest message timestamp we currently have
        $oldestTimestamp = collect($this->messages)->min('rawTimestamp');

        if (! $oldestTimestamp) {
            $this->isLoadingMoreMessages = false;

            return;
        }

        // Load messages older than our oldest (exclude reaction messages)
        $olderMessages = WbaConversation::fromPhone($this->selectedPhone)
            ->where('type', '!=', 'reaction')
            ->where('created_at', '<', \Carbon\Carbon::createFromTimestamp($oldestTimestamp))
            ->orderByDesc('created_at')
            ->take($this->messagesPerPage)
            ->get()
            ->reverse(); // Reverse to get chronological order

        if ($olderMessages->isEmpty()) {
            $this->hasMoreMessages = false;
            $this->isLoadingMoreMessages = false;

            return;
        }

        // Check if there are even more older messages (exclude reaction messages)
        $evenOlderCount = WbaConversation::fromPhone($this->selectedPhone)
            ->where('type', '!=', 'reaction')
            ->where('created_at', '<', $olderMessages->first()->created_at)
            ->count();

        $this->hasMoreMessages = $evenOlderCount > 0;

        // Prepend older messages to the beginning
        $olderMapped = $this->mapMessages($olderMessages);
        $this->messages = array_merge($olderMapped, $this->messages);

        $this->isLoadingMoreMessages = false;
        $this->dispatch('older-messages-loaded');
    }

    protected function mapMessages($messages): array
    {
        // Collect all waba_message_ids for bulk reaction loading
        $wabaMessageIds = $messages->pluck('waba_message_id')->filter()->toArray();
        $this->messageReactions = WbaReaction::getReactionsForMessages($wabaMessageIds);

        // Pre-fetch all media thumbnails concurrently to avoid consecutive HTTP calls
        $mediaIds = $messages
            ->filter(fn (WbaConversation $m) => in_array($m->type, ['image', 'video', 'audio', 'document', 'sticker']))
            ->map(fn (WbaConversation $m) => ($m->metadata ?? [])['media_id'] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (! empty($mediaIds)) {
            try {
                app(MetaApiClient::class)->prefetchMediaThumbnails($mediaIds);
            } catch (\Exception $e) {
                // Silently fail — getMediaThumbnail() will handle individual fetches as fallback
            }
        }

        $mappedMessages = $messages->map(function (WbaConversation $message) {
            $data = [
                'id' => $message->id,
                'waba_message_id' => $message->waba_message_id,
                'body' => $message->body,
                'fromMe' => $message->isOutgoing(),
                'type' => $message->type,
                'status' => $message->status,
                'timestamp' => $this->formatTimestamp($message->created_at),
                'rawTimestamp' => $message->created_at?->timestamp,
                'mediaId' => null,
                'mediaUrl' => null,
                'hidden' => false,
                'albumImages' => [],
            ];

            // Include media info for media types
            if (in_array($message->type, ['image', 'video', 'audio', 'document', 'sticker'])) {
                $metadata = $message->metadata ?? [];
                $data['mediaId'] = $metadata['media_id'] ?? null;
                $data['mimeType'] = $metadata['mime_type'] ?? null;

                // Include filename for documents
                if ($message->type === 'document') {
                    $data['filename'] = $metadata['filename'] ?? null;
                }
            }

            // Include contacts data
            if ($message->type === 'contacts') {
                $metadata = $message->metadata ?? [];
                $data['contacts'] = $metadata['contacts'] ?? [];
            }

            // Include location data
            if ($message->type === 'location') {
                $metadata = $message->metadata ?? [];
                $data['location'] = $metadata['location'] ?? [];
            }

            return $data;
        })->toArray();

        // Detect and group album images
        return $this->detectAndGroupAlbums($mappedMessages);
    }

    /**
     * Detect album patterns and group images together.
     * Pattern: unsupported message followed by 2+ images within 10 seconds
     */
    protected function detectAndGroupAlbums(array $messages): array
    {
        $albumThresholdSeconds = 10;

        for ($i = 0; $i < count($messages); $i++) {
            $message = $messages[$i];

            // Look for unsupported messages that might be album containers
            if ($message['type'] === 'unsupported' && ! $message['fromMe']) {
                $albumImages = [];
                $unsupportedTimestamp = $message['rawTimestamp'];

                // Look at following messages for images within threshold
                for ($j = $i + 1; $j < count($messages); $j++) {
                    $nextMessage = $messages[$j];

                    // Check if it's an image from the same sender within time threshold
                    if ($nextMessage['type'] === 'image'
                        && ! $nextMessage['fromMe']
                        && $albumThresholdSeconds >= $nextMessage['rawTimestamp'] - $unsupportedTimestamp
                    ) {
                        $albumImages[] = [
                            'id' => $nextMessage['id'],
                            'mediaId' => $nextMessage['mediaId'],
                            'body' => $nextMessage['body'],
                            'originalIndex' => $j,
                        ];
                    } else {
                        // Stop if we hit a non-image or different sender or outside threshold
                        break;
                    }
                }

                // If we found 2+ images, it's an album
                if (count($albumImages) >= 2) {
                    // Hide the unsupported message and convert it to album type
                    $messages[$i]['type'] = 'album';
                    $messages[$i]['albumImages'] = $albumImages;

                    // Mark the individual images as hidden
                    foreach ($albumImages as $albumImage) {
                        $messages[$albumImage['originalIndex']]['hidden'] = true;
                    }
                }
            }
        }

        return $messages;
    }

    public function sendMessage(): void
    {
        if (! WbaAuthorization::canSendMessages()) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::wba.errors.unauthorized'))
                ->send();

            return;
        }

        $text = trim($this->messageText);

        if (! $this->selectedPhone || $text === '') {
            return;
        }

        // WhatsApp text message limit is 4096 characters
        if (mb_strlen($text) > 4096) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.errors.message_too_long'))
                ->body(__('wba-filament::chat_center.errors.message_max_length', ['max' => 4096]))
                ->send();

            return;
        }

        // Check if service window is open for free-form messages
        if (! WbaConversation::isServiceWindowOpen($this->selectedPhone)) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.service_window_closed'))
                ->body(__('wba-filament::chat_center.errors.service_window_closed'))
                ->persistent()
                ->send();

            return;
        }

        $this->isSendingMessage = true;

        try {
            // Replies go out through the conversation's OWN connection (falls
            // back to the default connection for legacy/untagged conversations).
            $connection = $this->resolveConnectionForReply();

            $provider = $connection
                ? app(WbaProviderManager::class)->forConnection($connection)
                : app(WbaProviderManager::class)->default();

            $response = $provider->sendTextMessage($this->selectedPhone, $text);

            $wabaMessageId = $response['messages'][0]['id']
                ?? $response['message_id']
                ?? $response['mid']
                ?? $response['data']['message_id']
                ?? $response['data']['mid']
                ?? $response['data']['id']
                ?? null;

            if ($response && $wabaMessageId) {

                // Store outgoing message, tagged with the connection it went out through
                $conversation = WbaConversation::createOutgoing(
                    $this->selectedPhone,
                    $text,
                    $wabaMessageId,
                    'text',
                    null,
                    $connection?->id,
                );

                // Broadcast the message for other listeners
                ConversationMessageSent::dispatch($conversation);

                // Add to messages array for immediate display
                $this->messages[] = [
                    'id' => $conversation->id,
                    'body' => $text,
                    'fromMe' => true,
                    'type' => 'text',
                    'status' => 'sent',
                    'timestamp' => $this->formatTimestamp(now()),
                    'rawTimestamp' => now()->timestamp,
                ];

                $this->messageText = '';
                $this->dispatch('chat-messages-loaded');
                $this->loadChats();
            } else {
                $errorMessage = $response['error']['message'] ?? __('wba-filament::chat_center.errors.send_failed');
                Notification::make()
                    ->danger()
                    ->title(__('wba-filament::chat_center.errors.send_failed'))
                    ->body($errorMessage)
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.errors.send_failed'))
                ->body($e->getMessage())
                ->send();
        }

        $this->isSendingMessage = false;
    }

    /**
     * Open CTA URL Button modal
     */
    public function openCtaUrlModal(): void
    {
        $this->showCtaUrlModal = true;
        $this->ctaBodyText = '';
        $this->ctaButtonText = '';
        $this->ctaButtonUrl = '';
        $this->ctaHeaderText = '';
        $this->ctaFooterText = '';
    }

    /**
     * Close CTA URL Button modal
     */
    public function closeCtaUrlModal(): void
    {
        $this->showCtaUrlModal = false;
    }

    /**
     * Send CTA URL Button message
     */
    public function sendCtaUrlMessage(): void
    {
        if (! WbaAuthorization::canSendMessages()) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::wba.errors.unauthorized'))
                ->send();

            return;
        }

        $bodyText = trim($this->ctaBodyText);
        $buttonText = trim($this->ctaButtonText);
        $buttonUrl = trim($this->ctaButtonUrl);
        $headerText = trim($this->ctaHeaderText) ?: null;
        $footerText = trim($this->ctaFooterText) ?: null;

        // Validation
        if (! $this->selectedPhone || $bodyText === '' || $buttonText === '' || $buttonUrl === '') {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.cta_url.validation_error'))
                ->body(__('wba-filament::chat_center.cta_url.required_fields'))
                ->send();

            return;
        }

        // Character limits validation
        if (mb_strlen($bodyText) > 1024) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.cta_url.body_too_long'))
                ->send();

            return;
        }

        if (mb_strlen($buttonText) > 20) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.cta_url.button_text_too_long'))
                ->send();

            return;
        }

        // URL validation
        if (! filter_var($buttonUrl, FILTER_VALIDATE_URL)) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.cta_url.invalid_url'))
                ->send();

            return;
        }

        // Check service window
        if (! WbaConversation::isServiceWindowOpen($this->selectedPhone)) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.service_window_closed'))
                ->body(__('wba-filament::chat_center.errors.service_window_closed'))
                ->persistent()
                ->send();

            return;
        }

        $this->isSendingMessage = true;

        try {
            $apiClient = app(MetaApiClient::class);
            $response = $apiClient->sendCtaUrlMessage(
                $this->selectedPhone,
                $bodyText,
                $buttonText,
                $buttonUrl,
                $headerText,
                $footerText
            );

            if ($response && isset($response['messages'][0]['id'])) {
                $wabaMessageId = $response['messages'][0]['id'];

                // Build display body with button info
                $displayBody = $bodyText;
                if ($headerText) {
                    $displayBody = "*{$headerText}*\n\n{$displayBody}";
                }
                $displayBody .= "\n\n🔗 [{$buttonText}]";
                if ($footerText) {
                    $displayBody .= "\n\n_{$footerText}_";
                }

                // Store outgoing message
                $conversation = WbaConversation::createOutgoing(
                    $this->selectedPhone,
                    $displayBody,
                    $wabaMessageId,
                    'interactive',
                    [
                        'interactive_type' => 'cta_url',
                        'button_text' => $buttonText,
                        'button_url' => $buttonUrl,
                        'header_text' => $headerText,
                        'footer_text' => $footerText,
                    ]
                );

                // Broadcast the message
                ConversationMessageSent::dispatch($conversation);

                // Add to messages array for immediate display
                $this->messages[] = [
                    'id' => $conversation->id,
                    'body' => $displayBody,
                    'fromMe' => true,
                    'type' => 'interactive',
                    'status' => 'sent',
                    'timestamp' => $this->formatTimestamp(now()),
                    'rawTimestamp' => now()->timestamp,
                ];

                $this->closeCtaUrlModal();
                $this->dispatch('chat-messages-loaded');
                $this->loadChats();

                Notification::make()
                    ->success()
                    ->title(__('wba-filament::chat_center.cta_url.sent_success'))
                    ->send();
            } else {
                $errorMessage = $response['error']['message'] ?? __('wba-filament::chat_center.errors.send_failed');
                Notification::make()
                    ->danger()
                    ->title(__('wba-filament::chat_center.errors.send_failed'))
                    ->body($errorMessage)
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.errors.send_failed'))
                ->body($e->getMessage())
                ->send();
        }

        $this->isSendingMessage = false;
    }

    /**
     * Open List Message modal
     */
    public function openListModal(): void
    {
        $this->showListModal = true;
        $this->listBodyText = '';
        $this->listButtonText = '';
        $this->listHeaderText = '';
        $this->listFooterText = '';
        // Start with one section containing one row
        $this->listSections = [
            [
                'title' => '',
                'rows' => [
                    ['id' => '', 'title' => '', 'description' => ''],
                ],
            ],
        ];
    }

    /**
     * Close List Message modal
     */
    public function closeListModal(): void
    {
        $this->showListModal = false;
    }

    /**
     * Add a new section to the list
     */
    public function addListSection(): void
    {
        if (count($this->listSections) >= 10) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.list.max_sections'))
                ->send();

            return;
        }

        $this->listSections[] = [
            'title' => '',
            'rows' => [
                ['id' => '', 'title' => '', 'description' => ''],
            ],
        ];
    }

    /**
     * Remove a section from the list
     */
    public function removeListSection(int $sectionIndex): void
    {
        if (count($this->listSections) <= 1) {
            return;
        }

        unset($this->listSections[$sectionIndex]);
        $this->listSections = array_values($this->listSections);
    }

    /**
     * Add a new row to a section
     */
    public function addListRow(int $sectionIndex): void
    {
        // Count total rows across all sections
        $totalRows = 0;
        foreach ($this->listSections as $section) {
            $totalRows += count($section['rows'] ?? []);
        }

        if ($totalRows >= 10) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.list.max_rows'))
                ->send();

            return;
        }

        $this->listSections[$sectionIndex]['rows'][] = ['id' => '', 'title' => '', 'description' => ''];
    }

    /**
     * Remove a row from a section
     */
    public function removeListRow(int $sectionIndex, int $rowIndex): void
    {
        // Ensure at least one row remains in the section
        if (count($this->listSections[$sectionIndex]['rows'] ?? []) <= 1) {
            return;
        }

        unset($this->listSections[$sectionIndex]['rows'][$rowIndex]);
        $this->listSections[$sectionIndex]['rows'] = array_values($this->listSections[$sectionIndex]['rows']);
    }

    /**
     * Send List Message
     */
    public function sendListMessage(): void
    {
        if (! WbaAuthorization::canSendMessages()) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::wba.errors.unauthorized'))
                ->send();

            return;
        }

        $bodyText = trim($this->listBodyText);
        $buttonText = trim($this->listButtonText);
        $headerText = trim($this->listHeaderText) ?: null;
        $footerText = trim($this->listFooterText) ?: null;

        // Basic validation
        if (! $this->selectedPhone || $bodyText === '' || $buttonText === '') {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.list.validation_error'))
                ->body(__('wba-filament::chat_center.list.required_fields'))
                ->send();

            return;
        }

        // Character limits validation
        if (mb_strlen($bodyText) > 4096) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.list.body_too_long'))
                ->send();

            return;
        }

        if (mb_strlen($buttonText) > 20) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.list.button_text_too_long'))
                ->send();

            return;
        }

        // Build sections array for API
        $apiSections = [];
        $hasValidRow = false;

        foreach ($this->listSections as $section) {
            $sectionData = [];
            $sectionTitle = trim($section['title'] ?? '');

            // Title is required if more than 1 section
            if (count($this->listSections) > 1 && $sectionTitle !== '') {
                $sectionData['title'] = $sectionTitle;
            } elseif (count($this->listSections) > 1 && $sectionTitle === '') {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.list.section_title_required'))
                    ->send();

                return;
            }

            $rows = [];
            foreach ($section['rows'] ?? [] as $row) {
                $rowId = trim($row['id'] ?? '');
                $rowTitle = trim($row['title'] ?? '');
                $rowDescription = trim($row['description'] ?? '');

                if ($rowId !== '' && $rowTitle !== '') {
                    $hasValidRow = true;
                    $rowData = [
                        'id' => $rowId,
                        'title' => $rowTitle,
                    ];
                    if ($rowDescription !== '') {
                        $rowData['description'] = $rowDescription;
                    }
                    $rows[] = $rowData;
                }
            }

            if (! empty($rows)) {
                $sectionData['rows'] = $rows;
                $apiSections[] = $sectionData;
            }
        }

        if (! $hasValidRow) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.list.validation_error'))
                ->body(__('wba-filament::chat_center.list.row_required'))
                ->send();

            return;
        }

        // Check service window
        if (! WbaConversation::isServiceWindowOpen($this->selectedPhone)) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.service_window_closed'))
                ->body(__('wba-filament::chat_center.errors.service_window_closed'))
                ->persistent()
                ->send();

            return;
        }

        $this->isSendingMessage = true;

        try {
            $apiClient = app(MetaApiClient::class);
            $response = $apiClient->sendListMessage(
                $this->selectedPhone,
                $bodyText,
                $buttonText,
                $apiSections,
                $headerText,
                $footerText
            );

            if ($response && isset($response['messages'][0]['id'])) {
                $wabaMessageId = $response['messages'][0]['id'];

                // Build display body
                $displayBody = $bodyText;
                if ($headerText) {
                    $displayBody = "*{$headerText}*\n\n{$displayBody}";
                }
                $displayBody .= "\n\n📋 [{$buttonText}]";
                if ($footerText) {
                    $displayBody .= "\n\n_{$footerText}_";
                }

                // Store outgoing message
                $conversation = WbaConversation::createOutgoing(
                    $this->selectedPhone,
                    $displayBody,
                    $wabaMessageId,
                    'interactive',
                    [
                        'interactive_type' => 'list',
                        'button_text' => $buttonText,
                        'sections' => $apiSections,
                        'header_text' => $headerText,
                        'footer_text' => $footerText,
                    ]
                );

                // Broadcast the message
                ConversationMessageSent::dispatch($conversation);

                // Add to messages array for immediate display
                $this->messages[] = [
                    'id' => $conversation->id,
                    'body' => $displayBody,
                    'fromMe' => true,
                    'type' => 'interactive',
                    'status' => 'sent',
                    'timestamp' => $this->formatTimestamp(now()),
                    'rawTimestamp' => now()->timestamp,
                ];

                $this->closeListModal();
                $this->dispatch('chat-messages-loaded');
                $this->loadChats();

                Notification::make()
                    ->success()
                    ->title(__('wba-filament::chat_center.list.sent_success'))
                    ->send();
            } else {
                $errorMessage = $response['error']['message'] ?? __('wba-filament::chat_center.errors.send_failed');
                Notification::make()
                    ->danger()
                    ->title(__('wba-filament::chat_center.errors.send_failed'))
                    ->body($errorMessage)
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.errors.send_failed'))
                ->body($e->getMessage())
                ->send();
        }

        $this->isSendingMessage = false;
    }

    /**
     * Open Carousel Message modal
     */
    public function openCarouselModal(): void
    {
        $this->showCarouselModal = true;
        $this->carouselBodyText = '';
        $this->carouselHeaderType = 'image';
        // Start with 2 cards (minimum required)
        $this->carouselCards = [
            ['media_url' => '', 'body' => '', 'button_text' => '', 'button_url' => ''],
            ['media_url' => '', 'body' => '', 'button_text' => '', 'button_url' => ''],
        ];
    }

    /**
     * Close Carousel Message modal
     */
    public function closeCarouselModal(): void
    {
        $this->showCarouselModal = false;
    }

    /**
     * Add a new card to the carousel
     */
    public function addCarouselCard(): void
    {
        if (count($this->carouselCards) >= 10) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.carousel.max_cards'))
                ->send();

            return;
        }

        $this->carouselCards[] = ['media_url' => '', 'body' => '', 'button_text' => '', 'button_url' => ''];
    }

    /**
     * Remove a card from the carousel
     */
    public function removeCarouselCard(int $cardIndex): void
    {
        if (count($this->carouselCards) <= 2) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.carousel.min_cards'))
                ->send();

            return;
        }

        unset($this->carouselCards[$cardIndex]);
        $this->carouselCards = array_values($this->carouselCards);
    }

    /**
     * Send Carousel Message
     */
    public function sendCarouselMessage(): void
    {
        if (! WbaAuthorization::canSendMessages()) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::wba.errors.unauthorized'))
                ->send();

            return;
        }

        $bodyText = trim($this->carouselBodyText);

        // Basic validation
        if (! $this->selectedPhone || $bodyText === '') {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.carousel.validation_error'))
                ->body(__('wba-filament::chat_center.carousel.body_required'))
                ->send();

            return;
        }

        // Body text limit
        if (mb_strlen($bodyText) > 1024) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.carousel.body_too_long'))
                ->send();

            return;
        }

        // Validate cards
        $validCards = [];
        foreach ($this->carouselCards as $card) {
            $mediaUrl = trim($card['media_url'] ?? '');
            $buttonText = trim($card['button_text'] ?? '');
            $buttonUrl = trim($card['button_url'] ?? '');
            $cardBody = trim($card['body'] ?? '');

            if ($mediaUrl === '' || $buttonText === '' || $buttonUrl === '') {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.carousel.validation_error'))
                    ->body(__('wba-filament::chat_center.carousel.card_required_fields'))
                    ->send();

                return;
            }

            if (! filter_var($mediaUrl, FILTER_VALIDATE_URL)) {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.carousel.invalid_media_url'))
                    ->send();

                return;
            }

            if (! filter_var($buttonUrl, FILTER_VALIDATE_URL)) {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.carousel.invalid_button_url'))
                    ->send();

                return;
            }

            if (mb_strlen($buttonText) > 20) {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.carousel.button_text_too_long'))
                    ->send();

                return;
            }

            if (mb_strlen($cardBody) > 160) {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.carousel.card_body_too_long'))
                    ->send();

                return;
            }

            $validCards[] = [
                'media_url' => $mediaUrl,
                'body' => $cardBody,
                'button_text' => $buttonText,
                'button_url' => $buttonUrl,
            ];
        }

        if (count($validCards) < 2) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.carousel.min_cards'))
                ->send();

            return;
        }

        // Check service window
        if (! WbaConversation::isServiceWindowOpen($this->selectedPhone)) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.service_window_closed'))
                ->body(__('wba-filament::chat_center.errors.service_window_closed'))
                ->persistent()
                ->send();

            return;
        }

        $this->isSendingMessage = true;

        try {
            $apiClient = app(MetaApiClient::class);
            $response = $apiClient->sendCarouselMessage(
                $this->selectedPhone,
                $bodyText,
                $validCards,
                $this->carouselHeaderType
            );

            if ($response && isset($response['messages'][0]['id'])) {
                $wabaMessageId = $response['messages'][0]['id'];

                // Build display body
                $displayBody = $bodyText;
                $mediaType = $this->carouselHeaderType === 'video' ? '🎬' : '🖼️';
                $displayBody .= "\n\n{$mediaType} [".count($validCards).' '.__('wba-filament::chat_center.carousel.cards').']';

                // Store outgoing message
                $conversation = WbaConversation::createOutgoing(
                    $this->selectedPhone,
                    $displayBody,
                    $wabaMessageId,
                    'interactive',
                    [
                        'interactive_type' => 'carousel',
                        'header_type' => $this->carouselHeaderType,
                        'cards_count' => count($validCards),
                        'cards' => $validCards,
                    ]
                );

                // Broadcast the message
                ConversationMessageSent::dispatch($conversation);

                // Add to messages array for immediate display
                $this->messages[] = [
                    'id' => $conversation->id,
                    'body' => $displayBody,
                    'fromMe' => true,
                    'type' => 'interactive',
                    'status' => 'sent',
                    'timestamp' => $this->formatTimestamp(now()),
                    'rawTimestamp' => now()->timestamp,
                ];

                $this->closeCarouselModal();
                $this->dispatch('chat-messages-loaded');
                $this->loadChats();

                Notification::make()
                    ->success()
                    ->title(__('wba-filament::chat_center.carousel.sent_success'))
                    ->send();
            } else {
                $errorMessage = $response['error']['message'] ?? __('wba-filament::chat_center.errors.send_failed');
                Notification::make()
                    ->danger()
                    ->title(__('wba-filament::chat_center.errors.send_failed'))
                    ->body($errorMessage)
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.errors.send_failed'))
                ->body($e->getMessage())
                ->send();
        }

        $this->isSendingMessage = false;
    }

    public function getFilteredChatsProperty(): array
    {
        if (blank($this->chatSearch)) {
            return $this->chats;
        }

        $needle = mb_strtolower($this->chatSearch);

        return collect($this->chats)
            ->filter(function ($chat) use ($needle) {
                $hay = mb_strtolower($chat['displayName'] ?? '');

                return str_contains($hay, $needle)
                    || str_contains(mb_strtolower($chat['phone']), $needle);
            })
            ->values()
            ->toArray();
    }

    public function getFilteredMessagesProperty(): array
    {
        if (blank($this->messageSearch)) {
            return $this->messages;
        }

        $needle = mb_strtolower($this->messageSearch);

        return collect($this->messages)
            ->filter(function ($message) use ($needle) {
                $body = mb_strtolower($message['body'] ?? '');

                return str_contains($body, $needle);
            })
            ->values()
            ->toArray();
    }

    public function clearMessageSearch(): void
    {
        $this->messageSearch = '';
    }

    protected function formatTimestamp($timestamp): ?string
    {
        if (blank($timestamp)) {
            return null;
        }

        if (is_numeric($timestamp)) {
            $timestamp = Carbon::createFromTimestamp((int) $timestamp);
        } elseif (! $timestamp instanceof Carbon) {
            try {
                $timestamp = Carbon::parse($timestamp);
            } catch (\Throwable) {
                return (string) $timestamp;
            }
        }

        return $timestamp->timezone(config('app.timezone'))->format('Y-m-d H:i');
    }

    /**
     * Format message body with clickable links
     */
    public function formatMessageBody(?string $body): HtmlString
    {
        if (blank($body)) {
            return new HtmlString('');
        }

        // First escape HTML to prevent XSS
        $escaped = e($body);

        // Convert URLs to clickable links
        // Match URLs starting with http:// or https://
        $pattern = '/(https?:\/\/[^\s<>"\']+)/i';
        $replacement = '<a href="$1" target="_blank" rel="noopener noreferrer" class="wba-link">$1</a>';

        $formatted = preg_replace($pattern, $replacement, $escaped);

        return new HtmlString($formatted);
    }

    /**
     * Open lightbox - show immediately, then load media
     */
    public function openLightbox(string $mediaId): void
    {
        $this->lightboxMediaId = $mediaId;
        $this->lightboxMediaUrl = null;
        $this->showLightbox = true;
    }

    /**
     * Load media content for lightbox (called after lightbox is shown)
     */
    public function loadLightboxMedia(): void
    {
        if (! $this->lightboxMediaId) {
            return;
        }

        try {
            $apiClient = app(MetaApiClient::class);
            $mediaInfo = $apiClient->downloadMedia($this->lightboxMediaId);

            if ($mediaInfo && isset($mediaInfo['data_url'])) {
                $this->lightboxMediaUrl = $mediaInfo['data_url'];
            } else {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.media_load_failed'))
                    ->send();
                $this->showLightbox = false;
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.media_load_failed'))
                ->body($e->getMessage())
                ->send();
            $this->showLightbox = false;
        }
    }

    /**
     * Close lightbox
     */
    public function closeLightbox(): void
    {
        $this->showLightbox = false;
        $this->lightboxMediaId = null;
        $this->lightboxMediaUrl = null;
    }

    /**
     * Get media thumbnail URL (cached or download)
     */
    public function getMediaThumbnail(string $mediaId): ?string
    {
        // Check cache first (use tenant-aware key from MetaApiClient)
        $apiClient = app(MetaApiClient::class);
        $cacheKey = $apiClient->getMediaCacheKey($mediaId);
        $cached = cache()->get($cacheKey);

        if ($cached) {
            return $cached;
        }

        // Download and cache
        try {
            // Check if API client is configured
            if (! $apiClient->isConfigured()) {
                Log::warning('WBA ChatCenter: API client not configured for media download', [
                    'media_id' => $mediaId,
                ]);

                return null;
            }

            $mediaInfo = $apiClient->downloadMedia($mediaId);

            if ($mediaInfo && isset($mediaInfo['data_url'])) {
                // Cache for 24 hours
                cache()->put($cacheKey, $mediaInfo['data_url'], now()->addHours(24));

                return $mediaInfo['data_url'];
            }

            Log::warning('WBA ChatCenter: Media download returned no data', [
                'media_id' => $mediaId,
            ]);
        } catch (\Exception $e) {
            Log::warning('WBA ChatCenter: Failed to download media thumbnail', [
                'media_id' => $mediaId,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Open document preview modal for PDFs, or download for other files
     */
    public function openDocument(string $mediaId, ?string $filename = null, ?string $mimeType = null): void
    {
        $this->documentPreviewFilename = $filename;
        $this->documentPreviewMimeType = $mimeType;

        // For PDFs, show preview modal
        if ($mimeType === 'application/pdf') {
            $this->documentPreviewUrl = null;
            $this->showDocumentPreview = true;
            // Load the document content
            $this->loadDocumentPreview($mediaId);
        } else {
            // For other files, trigger download
            $this->downloadDocument($mediaId, $filename, $mimeType);
        }
    }

    /**
     * Load document content for PDF preview
     */
    public function loadDocumentPreview(string $mediaId): void
    {
        try {
            $apiClient = app(MetaApiClient::class);
            $mediaInfo = $apiClient->downloadMedia($mediaId);

            if ($mediaInfo && isset($mediaInfo['data_url'])) {
                $this->documentPreviewUrl = $mediaInfo['data_url'];
            } else {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.document_load_failed'))
                    ->send();
                $this->showDocumentPreview = false;
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.document_load_failed'))
                ->body($e->getMessage())
                ->send();
            $this->showDocumentPreview = false;
        }
    }

    /**
     * Download a document file
     */
    public function downloadDocument(string $mediaId, ?string $filename = null, ?string $mimeType = null): void
    {
        try {
            $apiClient = app(MetaApiClient::class);
            $mediaInfo = $apiClient->downloadMedia($mediaId);

            if ($mediaInfo && isset($mediaInfo['data_url'])) {
                // Dispatch browser event to trigger download
                $this->dispatch('download-file', [
                    'dataUrl' => $mediaInfo['data_url'],
                    'filename' => $filename ?? 'document',
                    'mimeType' => $mimeType ?? 'application/octet-stream',
                ]);
            } else {
                Notification::make()
                    ->warning()
                    ->title(__('wba-filament::chat_center.document_load_failed'))
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.document_load_failed'))
                ->body($e->getMessage())
                ->send();
        }
    }

    /**
     * Close document preview modal
     */
    public function closeDocumentPreview(): void
    {
        $this->showDocumentPreview = false;
        $this->documentPreviewUrl = null;
        $this->documentPreviewFilename = null;
        $this->documentPreviewMimeType = null;
    }

    /**
     * Toggle reaction menu for a message
     */
    public function toggleReactionMenu(int $messageId): void
    {
        if ($this->reactionMenuMessageId === $messageId) {
            $this->reactionMenuMessageId = null;
        } else {
            $this->reactionMenuMessageId = $messageId;
        }
    }

    /**
     * Close the reaction menu
     */
    public function closeReactionMenu(): void
    {
        $this->reactionMenuMessageId = null;
    }

    /**
     * Send a reaction to a message
     */
    public function sendReaction(int $messageId, string $emoji): void
    {
        $this->reactionMenuMessageId = null;

        if (! WbaAuthorization::canSendMessages()) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::wba.errors.unauthorized'))
                ->send();

            return;
        }

        // Find the message
        $message = collect($this->messages)->firstWhere('id', $messageId);
        if (! $message || ! $message['waba_message_id']) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.reaction_failed'))
                ->send();

            return;
        }

        // WhatsApp API only allows reacting to incoming messages (not outgoing)
        if ($message['fromMe'] ?? false) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::chat_center.reaction_failed'))
                ->body(__('wba-filament::chat_center.reaction_outgoing_not_allowed'))
                ->send();

            return;
        }

        try {
            $apiClient = app(MetaApiClient::class);

            // Check if admin already has a reaction on this message
            $existingEmoji = WbaReaction::getAdminReaction($message['waba_message_id'], $this->selectedPhone);

            // If clicking the same emoji, remove the reaction
            if ($existingEmoji === $emoji) {
                $response = $apiClient->sendReaction($this->selectedPhone, $message['waba_message_id'], '');

                if ($response) {
                    WbaReaction::removeReaction($message['waba_message_id'], $this->selectedPhone, 'outgoing');

                    // Update local reactions - remove our outgoing reaction
                    if (isset($this->messageReactions[$message['waba_message_id']])) {
                        $this->messageReactions[$message['waba_message_id']] = array_values(
                            array_filter(
                                $this->messageReactions[$message['waba_message_id']],
                                fn ($r) => $r['direction'] !== 'outgoing'
                            )
                        );
                    }
                }

                return;
            }

            // Send the new reaction
            $response = $apiClient->sendReaction($this->selectedPhone, $message['waba_message_id'], $emoji);

            if ($response && isset($response['messages'][0]['id'])) {
                $reactionWabaId = $response['messages'][0]['id'];

                // Store the reaction
                $reaction = WbaReaction::createOutgoing(
                    $this->selectedPhone,
                    $message['waba_message_id'],
                    $emoji,
                    $reactionWabaId
                );

                // Dispatch event
                ReactionSent::dispatch($reaction);

                // Update local reactions - remove old outgoing reaction if exists
                if (! isset($this->messageReactions[$message['waba_message_id']])) {
                    $this->messageReactions[$message['waba_message_id']] = [];
                }

                // Filter out any existing outgoing reaction
                $this->messageReactions[$message['waba_message_id']] = array_values(
                    array_filter(
                        $this->messageReactions[$message['waba_message_id']],
                        fn ($r) => $r['direction'] !== 'outgoing'
                    )
                );

                // Add new outgoing reaction
                $this->messageReactions[$message['waba_message_id']][] = [
                    'emoji' => $emoji,
                    'direction' => 'outgoing',
                    'reactor_name' => null,
                ];
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::chat_center.reaction_failed'))
                ->body($e->getMessage())
                ->send();
        }
    }

    /**
     * Get reactions for a specific message
     */
    public function getReactionsForMessage(string $wabaMessageId): array
    {
        return $this->messageReactions[$wabaMessageId] ?? [];
    }

    /**
     * Handle reaction received via Echo
     */
    #[On('echo-private:wba.chat-center,.reaction.received')]
    public function onReactionReceived(array $payload): void
    {
        // Refresh reactions for the message if we're viewing this conversation
        if ($this->selectedPhone && ($payload['phone'] ?? null) === $this->selectedPhone) {
            $wabaMessageId = $payload['waba_message_id'] ?? null;
            $emoji = $payload['emoji'] ?? null;
            $reactorName = $payload['reactor_name'] ?? null;

            if ($wabaMessageId && $emoji) {
                if (! isset($this->messageReactions[$wabaMessageId])) {
                    $this->messageReactions[$wabaMessageId] = [];
                }

                // Remove any existing incoming reaction (user can only have one)
                $this->messageReactions[$wabaMessageId] = array_values(
                    array_filter(
                        $this->messageReactions[$wabaMessageId],
                        fn ($r) => $r['direction'] !== 'incoming'
                    )
                );

                // Add the new incoming reaction
                $this->messageReactions[$wabaMessageId][] = [
                    'emoji' => $emoji,
                    'direction' => 'incoming',
                    'reactor_name' => $reactorName,
                ];
            }
        }
    }

    /**
     * Handle reaction sent via Echo
     */
    #[On('echo-private:wba.chat-center,.reaction.sent')]
    public function onReactionSent(array $payload): void
    {
        // Already handled locally when sending
    }

    /**
     * Handle conversation-specific reaction
     */
    public function onConversationReaction(array $payload): void
    {
        $this->onReactionReceived($payload);
    }

    /**
     * Open Quick Replies modal and load quick replies
     */
    public function openQuickRepliesModal(): void
    {
        $this->loadQuickReplies();
        $this->showQuickRepliesModal = true;
    }

    /**
     * Close Quick Replies modal
     */
    public function closeQuickRepliesModal(): void
    {
        $this->showQuickRepliesModal = false;
    }

    /**
     * Load quick replies for the current user
     */
    public function loadQuickReplies(): void
    {
        $this->quickReplies = WbaQuickReply::getAvailableForUser(auth()->id())
            ->map(fn (WbaQuickReply $reply) => [
                'id' => $reply->id,
                'title' => $reply->title,
                'content' => $reply->content,
                'is_shared' => $reply->is_shared,
                'is_mine' => $reply->user_id === auth()->id(),
            ])
            ->toArray();
    }

    /**
     * Select a quick reply and insert its content into the message input
     */
    public function selectQuickReply(int $id): void
    {
        $reply = collect($this->quickReplies)->firstWhere('id', $id);

        if ($reply) {
            $this->messageText = $reply['content'];
            $this->closeQuickRepliesModal();
        }
    }
}
