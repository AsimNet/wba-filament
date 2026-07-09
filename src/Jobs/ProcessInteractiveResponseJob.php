<?php

namespace Asimnet\WbaFilament\Jobs;

use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaMenuItem;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Process interactive message responses and invoke appropriate handlers.
 */
class ProcessInteractiveResponseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying.
     */
    public array $backoff = [5, 15, 30];

    public function __construct(
        public int $conversationId,
        public ?string $tenantId = null,
    ) {
        $this->onQueue(config('wba.webhook.queue', 'default'));
    }

    public function handle(MetaApiClient $client): void
    {
        // Initialize tenant if multi-tenant (requires stancl/tenancy)
        if ($this->tenantId && function_exists('tenancy')) {
            tenancy()->initialize($this->tenantId);
        }

        $conversation = WbaConversation::find($this->conversationId);

        if (! $conversation) {
            Log::warning('WBA: Interactive response - conversation not found', [
                'conversation_id' => $this->conversationId,
                'tenant_id' => $this->tenantId,
            ]);

            return;
        }

        // Get the selection ID from metadata
        $metadata = $conversation->metadata ?? [];
        $selectionId = $metadata['button_id'] ?? $metadata['list_id'] ?? null;

        if (! $selectionId) {
            Log::debug('WBA: Interactive response - no selection ID found', [
                'conversation_id' => $this->conversationId,
                'metadata' => $metadata,
            ]);

            return;
        }

        // Find the menu item by item_id
        $menuItem = WbaMenuItem::where('item_id', $selectionId)->first();

        if (! $menuItem) {
            Log::debug('WBA: Interactive response - menu item not found', [
                'selection_id' => $selectionId,
                'conversation_id' => $this->conversationId,
            ]);

            return;
        }

        // Process based on action type
        $this->processAction($conversation, $menuItem, $client);
    }

    /**
     * Process the menu item action.
     */
    protected function processAction(
        WbaConversation $conversation,
        WbaMenuItem $menuItem,
        MetaApiClient $client
    ): void {
        try {
            switch ($menuItem->action_type) {
                case 'text':
                    // Send the configured text response
                    if ($menuItem->action_value) {
                        $response = $client->sendTextMessage($conversation->phone, $menuItem->action_value);
                        $this->logOutgoingMessage($conversation->phone, $menuItem->action_value, $response, $menuItem);
                    }
                    break;

                case 'callback':
                    // Invoke the handler
                    $this->invokeHandler($conversation, $menuItem);
                    break;

                case 'url':
                    // URL actions are handled client-side, but we can log or send a confirmation
                    Log::debug('WBA: URL action selected', [
                        'item_id' => $menuItem->item_id,
                        'url' => $menuItem->action_value,
                    ]);
                    break;

                case 'whatsapp':
                    // WhatsApp redirect actions are handled client-side
                    Log::debug('WBA: WhatsApp redirect action selected', [
                        'item_id' => $menuItem->item_id,
                        'phone' => $menuItem->action_value,
                    ]);
                    break;
            }
        } catch (\Throwable $e) {
            Log::error('WBA: Failed to process interactive action', [
                'conversation_id' => $conversation->id,
                'menu_item_id' => $menuItem->id,
                'action_type' => $menuItem->action_type,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Invoke the callback handler.
     */
    protected function invokeHandler(WbaConversation $conversation, WbaMenuItem $menuItem): void
    {
        $handler = $menuItem->getHandler();

        if (! $handler) {
            Log::warning('WBA: Handler not found for menu item', [
                'menu_item_id' => $menuItem->id,
                'handler_class' => $menuItem->action_handler,
            ]);

            return;
        }

        $context = array_merge($menuItem->getHandlerContext(), [
            'selection_id' => $conversation->metadata['button_id'] ?? $conversation->metadata['list_id'] ?? null,
            'selection_title' => $conversation->metadata['button_title'] ?? $conversation->metadata['list_title'] ?? null,
        ]);

        $responseMessage = $handler->handleSelection($conversation, $menuItem, $context);

        // If handler returns a message, send it
        if ($responseMessage) {
            $client = app(MetaApiClient::class);
            $response = $client->sendTextMessage($conversation->phone, $responseMessage);
            $this->logOutgoingMessage($conversation->phone, $responseMessage, $response, $menuItem);
        }

        Log::info('WBA: Handler invoked successfully', [
            'handler' => get_class($handler),
            'menu_item_id' => $menuItem->id,
            'conversation_id' => $conversation->id,
        ]);
    }

    /**
     * Log outgoing message to conversation.
     */
    protected function logOutgoingMessage(
        string $phone,
        string $body,
        ?array $response,
        WbaMenuItem $menuItem
    ): void {
        if ($response && isset($response['messages'][0]['id'])) {
            WbaConversation::createOutgoing(
                $phone,
                $body,
                $response['messages'][0]['id'],
                'text',
                [
                    'triggered_by_menu_item' => $menuItem->id,
                    'menu_id' => $menuItem->menu_id,
                ]
            );
        }
    }

    public function tags(): array
    {
        return ['wba', 'wba-interactive-response', 'conversation:'.$this->conversationId];
    }
}
