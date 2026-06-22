<?php

namespace Asimnet\WbaFilament\Jobs;

use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Events\ConversationMessageReceived;
use Asimnet\WbaFilament\Events\MessageDelivered;
use Asimnet\WbaFilament\Events\MessageFailed;
use Asimnet\WbaFilament\Events\MessageRead;
use Asimnet\WbaFilament\Events\MessageSent;
use Asimnet\WbaFilament\Events\ReactionReceived;
use Asimnet\WbaFilament\Models\WbaCampaign;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaInteractiveMenu;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaReaction;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Process a WhatsApp webhook payload asynchronously and PROVIDER-AGNOSTICALLY.
 *
 * Delivery truth lives only in webhooks — provider REST APIs never expose
 * delivery status. This job resolves the connection's provider, normalizes the
 * raw payload into canonical events via {@see WbaProviderClient::parseWebhook()},
 * and applies each event to the domain:
 *   - status   → transition the matching {@see WbaMessage} (sent/delivered/read/
 *                failed + failure_code/failure_reason) and recompute the
 *                campaign's status counts;
 *   - inbound  → upsert a {@see WbaConversation} (+ welcome menu / interactive
 *                response handling);
 *   - reaction → upsert a {@see WbaReaction}.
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

    /**
     * @param  array<string, mixed>  $payload  Raw provider webhook body.
     * @param  int|null  $connectionId  Connection the webhook is scoped to (drives provider resolution).
     */
    public function __construct(
        public array $payload,
        public ?string $tenantId = null,
        public ?int $connectionId = null,
    ) {
        $this->onQueue(config('wba.webhook.queue', 'default'));
    }

    public function tags(): array
    {
        return array_filter([
            'wba',
            'wba:webhook',
            $this->tenantId ? 'tenant:'.$this->tenantId : null,
            $this->connectionId ? 'connection:'.$this->connectionId : null,
        ]);
    }

    public function handle(WbaProviderManager $providerManager): void
    {
        if ($this->tenantId) {
            tenancy()->initialize($this->tenantId);
        }

        $client = $this->resolveClient($providerManager);

        if (! $client instanceof WbaProviderClient) {
            return;
        }

        $events = $client->parseWebhook($this->buildRequest());

        foreach ($events as $event) {
            $this->handleEvent($event);
        }
    }

    /**
     * Resolve the provider client for this webhook's connection.
     *
     * Falls back to the manager's default provider for legacy/non-scoped
     * webhooks that arrive without a connection id (back-compat).
     */
    protected function resolveClient(WbaProviderManager $providerManager): ?WbaProviderClient
    {
        if ($this->connectionId !== null) {
            $connection = WbaConnection::query()->find($this->connectionId);

            if (! $connection) {
                Log::warning('WBA Webhook Job: connection not found', [
                    'connection_id' => $this->connectionId,
                    'tenant_id' => $this->tenantId,
                ]);

                return null;
            }

            return $providerManager->forConnection($connection);
        }

        return $providerManager->default();
    }

    /**
     * Rebuild a Request from the stored payload so the provider parser, which
     * accepts a Request, can read it. Signature verification already ran in the
     * controller before this job was dispatched.
     *
     * The JSON content-type header makes `$request->all()` read from the JSON
     * body (see Request::getInputSource()), matching how the live webhook arrives.
     */
    protected function buildRequest(): Request
    {
        $body = json_encode($this->payload) ?: '{}';

        return Request::create(
            uri: '',
            method: 'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: $body,
        );
    }

    /**
     * Dispatch a single canonical event to its handler.
     *
     * @param  array<string, mixed>  $event
     */
    protected function handleEvent(array $event): void
    {
        match ($event['type'] ?? null) {
            'status' => $this->handleStatusEvent($event),
            'inbound' => $this->handleInboundEvent($event),
            'reaction' => $this->handleReactionEvent($event),
            default => null,
        };
    }

    /**
     * Apply a canonical status event to the matching message + campaign.
     *
     * @param  array<string, mixed>  $event
     */
    protected function handleStatusEvent(array $event): void
    {
        $wamid = $event['wamid'] ?? null;
        $status = $event['status'] ?? null;

        if (! $wamid || ! $status) {
            return;
        }

        $this->updateConversationStatus($wamid, $status, $event['reason'] ?? null);

        $message = WbaMessage::where('waba_message_id', $wamid)->first();

        if (! $message) {
            return;
        }

        $previousStatus = $message->status?->value;

        $changed = $this->applyStatus($message, $status, $event['reason'] ?? null, $event['code'] ?? null);

        if ($changed) {
            $this->applyCampaignCountDelta($message, $previousStatus, $message->status?->value);
        }
    }

    /**
     * Transition a message to the given status, firing the matching event.
     *
     * Returns whether the message actually changed (so duplicate webhooks don't
     * re-fire events or churn campaign counts). The caller reads the message's
     * real status before and after to drive the incremental campaign delta, so
     * the monotonic guards here are the single source of truth for what counts as
     * a change.
     */
    protected function applyStatus(WbaMessage $message, string $status, ?string $reason, ?string $code): bool
    {
        switch ($status) {
            case 'sent':
                if ($message->status === MessageStatus::Sent) {
                    return false;
                }
                $message->markAsSent((string) $message->waba_message_id);
                event(new MessageSent($message));

                return true;

            case 'delivered':
                if ($message->status === MessageStatus::Delivered) {
                    return false;
                }
                $message->markAsDelivered();
                event(new MessageDelivered($message));

                return true;

            case 'read':
                if ($message->status === MessageStatus::Read) {
                    return false;
                }
                $message->markAsRead();
                event(new MessageRead($message));

                return true;

            case 'failed':
                if ($message->status === MessageStatus::Failed) {
                    return false;
                }
                $reason ??= __('wba-filament::messages.errors.unknown');
                $message->markAsFailed($reason, $code);
                event(new MessageFailed($message, $reason));

                return true;
        }

        return false;
    }

    /**
     * Apply the campaign rollup delta for a message that just changed status.
     *
     * Incrementally adjusts the campaign's `status_counts` (decrement the old
     * bucket, increment the new one) instead of re-aggregating every message on
     * each webhook — the O(events × campaign_size) hot path this phase removes.
     * The delta is driven by the message's REAL old→new status, so duplicates and
     * out-of-order events keep the running counts exactly equal to a fresh
     * {@see WbaCampaign::recomputeStatusCounts()} aggregate. That aggregate stays
     * available as a reconciliation safety net; on any failure here we fall back
     * to it so a transient error can never leave counts drifted.
     */
    protected function applyCampaignCountDelta(WbaMessage $message, ?string $from, ?string $to): void
    {
        if (! $message->campaign_id) {
            return;
        }

        $campaign = $message->campaign;

        if (! $campaign) {
            return;
        }

        try {
            $campaign->applyStatusCountDelta($from, $to);
        } catch (\Throwable $e) {
            Log::warning('WBA Webhook Job: failed to apply incremental campaign counts; reconciling', [
                'campaign_id' => $message->campaign_id,
                'error' => $e->getMessage(),
            ]);

            $this->reconcileCampaignCounts($campaign);
        }
    }

    /**
     * Reconcile a campaign's rollup from a full aggregate (safety net).
     */
    protected function reconcileCampaignCounts(WbaCampaign $campaign): void
    {
        try {
            $campaign->recomputeStatusCounts();
        } catch (\Throwable $e) {
            Log::warning('WBA Webhook Job: failed to recompute campaign counts', [
                'campaign_id' => $campaign->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Upsert a conversation row from a canonical inbound event.
     *
     * @param  array<string, mixed>  $event
     */
    protected function handleInboundEvent(array $event): void
    {
        $raw = $event['raw'] ?? [];

        try {
            $wabaMessageId = $event['wamid'] ?? null;

            if ($wabaMessageId && WbaConversation::where('waba_message_id', $wabaMessageId)->exists()) {
                return;
            }

            $phone = $event['phone'] ?? null;
            $messageType = $event['message_type'] ?? 'text';

            $conversation = WbaConversation::createFromWebhook(
                $this->inboundConversationPayload($event, $raw),
                $this->inboundContacts($event, $raw),
                $this->connectionId,
            );

            ConversationMessageReceived::dispatch($conversation);

            $isInteractive = in_array($messageType, ['interactive', 'button'], true);

            if ($phone && ! $isInteractive) {
                $this->dispatchWelcomeMenu($phone);
            }

            if ($isInteractive) {
                ProcessInteractiveResponseJob::dispatch($conversation->id, $this->tenantId);
            }
        } catch (\Throwable $e) {
            Log::error('WBA Webhook Job: Failed to store incoming message', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Build the message array WbaConversation::createFromWebhook() expects.
     *
     * Prefers the provider's raw message (so Meta keeps its rich body/metadata
     * extraction), but synthesizes a minimal Meta-shaped message for providers
     * (e.g. Faal) whose raw payload is not Meta-shaped.
     *
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected function inboundConversationPayload(array $event, array $raw): array
    {
        if (isset($raw['from']) || isset($raw['id'])) {
            return $raw;
        }

        $type = $event['message_type'] ?? 'text';

        $message = [
            'id' => $event['wamid'] ?? null,
            'from' => $event['phone'] ?? null,
            'type' => $type,
            'timestamp' => $raw['ts'] ?? $raw['timestamp'] ?? null,
        ];

        if ($event['body'] !== null) {
            $message[$type] = $type === 'text'
                ? ['body' => $event['body']]
                : ['caption' => $event['body']];
        }

        return $message;
    }

    /**
     * Build a Meta-shaped contacts array so contact names survive normalization.
     *
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $raw
     * @return array<int, array<string, mixed>>
     */
    protected function inboundContacts(array $event, array $raw): array
    {
        if (isset($raw['contacts']) && is_array($raw['contacts'])) {
            return $raw['contacts'];
        }

        if ($event['phone'] === null || $event['contact_name'] === null) {
            return [];
        }

        return [[
            'wa_id' => $event['phone'],
            'profile' => ['name' => $event['contact_name']],
        ]];
    }

    /**
     * Upsert a reaction row from a canonical reaction event.
     *
     * @param  array<string, mixed>  $event
     */
    protected function handleReactionEvent(array $event): void
    {
        try {
            $phone = $event['phone'] ?? null;
            $targetMessageId = $event['wamid'] ?? null;
            $emoji = $event['emoji'] ?? '';

            if (! $phone || ! $targetMessageId) {
                return;
            }

            if (empty($emoji)) {
                WbaReaction::removeReaction($targetMessageId, $phone, 'incoming');

                return;
            }

            $reaction = WbaReaction::createFromWebhook(
                [
                    'message_id' => $targetMessageId,
                    'emoji' => $emoji,
                    'timestamp' => ($event['raw']['timestamp'] ?? null),
                ],
                $phone,
                $event['contact_name'] ?? null,
            );

            ReactionReceived::dispatch($reaction);
        } catch (\Throwable $e) {
            Log::error('WBA Webhook Job: Failed to process reaction', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Dispatch the welcome menu job when one is active.
     */
    protected function dispatchWelcomeMenu(string $phone): void
    {
        if (WbaInteractiveMenu::active()->welcome()->exists()) {
            SendWelcomeMenuJob::dispatch($phone, $this->tenantId);
        }
    }

    /**
     * Mirror a delivery status onto the conversation row, when one exists.
     */
    protected function updateConversationStatus(string $wabaMessageId, string $status, ?string $reason): void
    {
        $conversation = WbaConversation::where('waba_message_id', $wabaMessageId)->first();

        $conversation?->updateStatus($status, $reason);
    }
}
