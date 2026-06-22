<?php

namespace Asimnet\WbaFilament\Support;

use Asimnet\WbaFilament\Contracts\InteractiveMenuHandler;
use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaMenuItem;
use Asimnet\WbaFilament\Services\MetaApiClient;

/**
 * Abstract base class for interactive menu handlers.
 *
 * Extend this class to create custom handlers with common functionality.
 */
abstract class BaseInteractiveMenuHandler implements InteractiveMenuHandler
{
    protected MetaApiClient $client;

    public function __construct()
    {
        $this->client = app(MetaApiClient::class);
    }

    /**
     * Get the unique identifier for this handler.
     */
    abstract public static function getId(): string;

    /**
     * Get the display name for this handler.
     */
    abstract public static function getDisplayName(): string;

    /**
     * Get the description of what this handler does.
     */
    abstract public static function getDescription(): string;

    /**
     * Determine if this handler can generate dynamic list items.
     *
     * Override in subclass to enable dynamic items.
     */
    public function supportsDynamicItems(): bool
    {
        return false;
    }

    /**
     * Get dynamic list items for the menu.
     *
     * Override in subclass to provide dynamic items.
     */
    public function getDynamicItems(string $phone, array $context = []): array
    {
        return [];
    }

    /**
     * Handle a user's selection from the menu.
     *
     * Override in subclass to provide custom handling.
     */
    public function handleSelection(
        WbaConversation $conversation,
        ?WbaMenuItem $menuItem = null,
        array $context = []
    ): ?string {
        return null;
    }

    /**
     * Send a text message response.
     */
    protected function sendTextMessage(string $phone, string $text): void
    {
        $this->client->sendTextMessage($phone, $text);
    }

    /**
     * Send an interactive menu.
     */
    protected function sendInteractiveMenu(string $phone, $menu): void
    {
        $this->client->sendInteractiveMenu($phone, $menu);
    }

    /**
     * Extract the selection ID from conversation metadata.
     */
    protected function getSelectionId(WbaConversation $conversation, array $context = []): ?string
    {
        // Check metadata for button_id or list_id
        $metadata = $conversation->metadata ?? [];

        return $metadata['button_id']
            ?? $metadata['list_id']
            ?? $context['selection_id']
            ?? null;
    }

    /**
     * Extract the selection title from conversation metadata.
     */
    protected function getSelectionTitle(WbaConversation $conversation, array $context = []): ?string
    {
        $metadata = $conversation->metadata ?? [];

        return $metadata['button_title']
            ?? $metadata['list_title']
            ?? $context['selection_title']
            ?? null;
    }
}
