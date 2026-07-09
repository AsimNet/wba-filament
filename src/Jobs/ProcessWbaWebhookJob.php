<?php

namespace Asimnet\WbaFilament\Jobs;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Events\ConversationMessageReceived;
use Asimnet\WbaFilament\Events\MessageDelivered;
use Asimnet\WbaFilament\Events\MessageFailed;
use Asimnet\WbaFilament\Events\MessageRead;
use Asimnet\WbaFilament\Events\MessageSent;
use Asimnet\WbaFilament\Events\ReactionReceived;
use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaInteractiveMenu;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaReaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Process WhatsApp webhook payload asynchronously.
 * This prevents webhook floods from overwhelming the server.
 */
class ProcessWbaWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying.
     */
    public array $backoff = [5, 30, 60];

    public function __construct(
        public array $payload,
        public ?string $tenantId = null,
    ) {
        $this->onQueue(config('wba.webhook.queue', 'default'));
    }

    public function tags(): array
    {
        return array_filter([
            'wba',
            'wba:webhook',
            $this->tenantId ? 'tenant:'.$this->tenantId : null,
        ]);
    }

    public function handle(): void
    {
        // Initialize tenant if multi-tenant
        if ($this->tenantId) {
            tenancy()->initialize($this->tenantId);
        }

        $this->processWebhook($this->payload);
    }

    /**
     * Process the webhook payload.
     */
    protected function processWebhook(array $payload): void
    {
        if (isset($payload['entry'])) {
            foreach ($payload['entry'] as $entry) {
                $this->processEntry($entry);
            }
        }
    }

    /**
     * Process a single webhook entry.
     */
    protected function processEntry(array $entry): void
    {
        $changes = $entry['changes'] ?? [];

        foreach ($changes as $change) {
            if (($change['field'] ?? '') !== 'messages') {
                continue;
            }

            $value = $change['value'] ?? [];

            // Process message status updates
            if (isset($value['statuses'])) {
                foreach ($value['statuses'] as $status) {
                    $this->processStatusUpdate($status);
                }
            }

            // Process incoming messages
            if (isset($value['messages'])) {
                foreach ($value['messages'] as $message) {
                    $messageType = $message['type'] ?? 'unknown';

                    if ($messageType === 'reaction') {
                        $this->processIncomingReaction($message, $value['contacts'] ?? []);
                    } else {
                        $this->processIncomingMessage($message, $value['contacts'] ?? []);
                    }
                }
            }
        }
    }

    /**
     * Process a message status update.
     */
    protected function processStatusUpdate(array $status): void
    {
        $wabaMessageId = $status['id'] ?? null;
        $statusValue = $status['status'] ?? null;
        $timestamp = isset($status['timestamp']) ? (int) $status['timestamp'] : now()->timestamp;
        $errors = $status['errors'] ?? [];

        if (! $wabaMessageId || ! $statusValue) {
            return;
        }

        $message = WbaMessage::where('waba_message_id', $wabaMessageId)->first();

        // Also update conversation message status if exists
        $this->updateConversationStatus($wabaMessageId, $statusValue, $errors);

        if (! $message) {
            return;
        }

        switch ($statusValue) {
            case 'sent':
                if ($message->status !== MessageStatus::Sent) {
                    $message->markAsSent($wabaMessageId);
                    event(new MessageSent($message));
                }
                break;

            case 'delivered':
                if ($message->status !== MessageStatus::Delivered) {
                    $message->markAsDelivered();
                    event(new MessageDelivered($message));
                }
                break;

            case 'read':
                if ($message->status !== MessageStatus::Read) {
                    $message->markAsRead();
                    event(new MessageRead($message));
                }
                break;

            case 'failed':
                $errorMessage = $this->extractErrorMessage($errors);
                $message->markAsFailed($errorMessage);
                event(new MessageFailed($message, $errorMessage));
                break;
        }
    }

    /**
     * Process an incoming message.
     */
    protected function processIncomingMessage(array $message, array $contacts): void
    {
        try {
            if (($message['type'] ?? '') === 'reaction') {
                return;
            }

            $wabaMessageId = $message['id'] ?? null;
            if ($wabaMessageId && WbaConversation::where('waba_message_id', $wabaMessageId)->exists()) {
                return;
            }

            $phone = $message['from'] ?? null;

            $conversation = WbaConversation::createFromWebhook($message, $contacts);
            ConversationMessageReceived::dispatch($conversation);

            // Process interactive message responses first
            $messageType = $message['type'] ?? '';
            $isInteractive = in_array($messageType, ['interactive', 'button']);

            // Send welcome menu for any non-interactive message (with cooldown)
            if ($phone && ! $isInteractive) {
                $this->dispatchWelcomeMenu($phone);
            }

            // Process interactive message responses
            if ($isInteractive) {
                Log::info('WBA: Dispatching interactive response job', [
                    'conversation_id' => $conversation->id,
                    'message_type' => $messageType,
                    'tenant_id' => $this->tenantId,
                ]);
                ProcessInteractiveResponseJob::dispatch($conversation->id, $this->tenantId);
            }
        } catch (\Throwable $e) {
            Log::error('WBA Webhook Job: Failed to store incoming message', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Dispatch welcome menu job if configured.
     */
    protected function dispatchWelcomeMenu(string $phone): void
    {
        // Check if there's an active welcome menu before dispatching
        if (WbaInteractiveMenu::active()->welcome()->exists()) {
            Log::info('WBA: Dispatching welcome menu job', [
                'phone' => $phone,
                'tenant_id' => $this->tenantId,
            ]);
            SendWelcomeMenuJob::dispatch($phone, $this->tenantId);
        } else {
            Log::debug('WBA: No active welcome menu to dispatch', [
                'phone' => $phone,
                'tenant_id' => $this->tenantId,
            ]);
        }
    }

    /**
     * Update conversation message status.
     */
    protected function updateConversationStatus(string $wabaMessageId, string $status, array $errors = []): void
    {
        $conversation = WbaConversation::where('waba_message_id', $wabaMessageId)->first();

        if (! $conversation) {
            return;
        }

        $errorMessage = ! empty($errors) ? $this->extractErrorMessage($errors) : null;
        $conversation->updateStatus($status, $errorMessage);
    }

    /**
     * Extract error message from webhook errors array.
     */
    protected function extractErrorMessage(array $errors): ?string
    {
        if (empty($errors)) {
            return null;
        }

        $firstError = $errors[0] ?? [];
        $errorCode = $firstError['code'] ?? '';
        $errorTitle = $firstError['title'] ?? '';
        $errorMessage = $firstError['message'] ?? $firstError['error_data']['details'] ?? '';

        $parts = array_filter([$errorCode, $errorTitle, $errorMessage]);

        return ! empty($parts) ? implode(': ', $parts) : __('wba-filament::messages.errors.unknown');
    }

    /**
     * Process an incoming reaction.
     */
    protected function processIncomingReaction(array $message, array $contacts): void
    {
        try {
            $phone = $message['from'] ?? null;
            $reactionData = $message['reaction'] ?? [];
            $targetMessageId = $reactionData['message_id'] ?? null;
            $emoji = $reactionData['emoji'] ?? '';

            if (! $phone || ! $targetMessageId) {
                return;
            }

            $contactName = null;
            foreach ($contacts as $contact) {
                if (($contact['wa_id'] ?? null) === $phone) {
                    $contactName = $contact['profile']['name'] ?? null;
                    break;
                }
            }

            if (empty($emoji)) {
                WbaReaction::removeReaction($targetMessageId, $phone, 'incoming');

                return;
            }

            $reaction = WbaReaction::createFromWebhook(
                array_merge($reactionData, ['timestamp' => $message['timestamp'] ?? null]),
                $phone,
                $contactName
            );

            ReactionReceived::dispatch($reaction);
        } catch (\Throwable $e) {
            Log::error('WBA Webhook Job: Failed to process reaction', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function tags(): array
    {
        return ['wba', 'wba-webhook'];
    }
}
