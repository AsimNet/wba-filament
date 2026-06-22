<?php

namespace Asimnet\WbaFilament\Contracts;

use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaMenuItem;

/**
 * Interface for dynamic interactive menu handlers.
 *
 * Implement this interface to create custom handlers that:
 * - Generate dynamic menu items at runtime
 * - Handle user responses to menu selections
 */
interface InteractiveMenuHandler
{
    /**
     * Get the unique identifier for this handler.
     */
    public static function getId(): string;

    /**
     * Get the display name for this handler.
     */
    public static function getDisplayName(): string;

    /**
     * Get the description of what this handler does.
     */
    public static function getDescription(): string;

    /**
     * Determine if this handler can generate dynamic list items.
     */
    public function supportsDynamicItems(): bool;

    /**
     * Get dynamic list items for the menu.
     *
     * Return an array of items, each with:
     * - id: string (unique identifier)
     * - title: string (max 24 chars for list items, 20 for buttons)
     * - description: string|null (max 72 chars, only for list items)
     *
     * @param  string  $phone  The recipient phone number
     * @param  array  $context  Additional context (e.g., menu_id, item_id)
     * @return array<int, array{id: string, title: string, description?: string}>
     */
    public function getDynamicItems(string $phone, array $context = []): array;

    /**
     * Handle a user's selection from the menu.
     *
     * @param  WbaConversation  $conversation  The incoming message with the selection
     * @param  WbaMenuItem|null  $menuItem  The menu item configuration (if available)
     * @param  array  $context  Additional context from the message metadata
     * @return string|null Optional response message to send back
     */
    public function handleSelection(
        WbaConversation $conversation,
        ?WbaMenuItem $menuItem = null,
        array $context = []
    ): ?string;
}
