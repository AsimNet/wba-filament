<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Events\MessageQueued;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Asimnet\WbaFilament\Messages\WbaTextMessage;
use Asimnet\WbaFilament\Models\WbaCampaign;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Illuminate\Database\Eloquent\Model;

class WbaService
{
    public function __construct(
        protected TemplateSyncService $templateSyncService,
        protected ?WbaProviderManager $providerManager = null,
    ) {
        $this->providerManager ??= app(WbaProviderManager::class);
    }

    /**
     * Send a message using a template
     *
     * @param  string  $phone  Recipient phone number
     * @param  int  $templateId  Template ID to use
     * @param  array  $parameters  Template parameters
     * @param  \DateTimeInterface|null  $scheduledAt  Optional scheduled send time
     * @param  object|null  $messageable  Optional model to link the message to
     * @param  array  $metadata  Optional metadata (header_type, header_url, button_parameters, etc.)
     */
    public function send(
        string $phone,
        int $templateId,
        array $parameters = [],
        ?\DateTimeInterface $scheduledAt = null,
        ?object $messageable = null,
        array $metadata = [],
    ): WbaMessage {
        $template = WbaTemplate::findOrFail($templateId);

        if (! $template->isUsable()) {
            throw new \Exception(__('wba-filament::validation.template.not_approved'));
        }

        $message = WbaMessage::create([
            'template_id' => $template->id,
            'recipient_phone' => $this->formatPhone($phone),
            'parameters' => $parameters,
            'metadata' => $metadata ?: null,
            'status' => MessageStatus::Pending,
            'scheduled_at' => $scheduledAt,
            'cancellable_until' => WbaMessage::calculateCancellableUntil(),
            'messageable_type' => $messageable ? get_class($messageable) : null,
            'messageable_id' => $messageable?->getKey(),
        ]);

        // Calculate delay for scheduled messages
        $delay = null;
        if ($scheduledAt && now()->lt($scheduledAt)) {
            $delay = now()->diffInSeconds($scheduledAt);
        }

        // Dispatch the job
        if ($delay) {
            SendWbaMessage::dispatch($message)->delay($delay);
        } else {
            SendWbaMessage::dispatch($message);
        }

        event(new MessageQueued($message));

        return $message;
    }

    /**
     * Send a templated message through a specific connection.
     *
     * Creates a pending `wba_message` linked to the connection (and an optional
     * campaign), then dispatches {@see SendWbaMessage} — delayed when scheduled.
     * When `$sendInline` is true the job is run synchronously instead of queued
     * (used by non-queued notifications, e.g. OTP, where latency matters).
     *
     * @param  array<int|string, mixed>  $parameters
     * @param  array<string, mixed>  $metadata
     */
    public function dispatchToConnection(
        WbaConnection $connection,
        string $phone,
        int $templateId,
        array $parameters = [],
        ?\DateTimeInterface $scheduledAt = null,
        ?Model $messageable = null,
        ?WbaCampaign $campaign = null,
        array $metadata = [],
        bool $sendInline = false,
    ): WbaMessage {
        $template = WbaTemplate::findOrFail($templateId);

        if (! $template->isUsable()) {
            throw new \Exception(__('wba-filament::validation.template.not_approved'));
        }

        $message = WbaMessage::create([
            'template_id' => $template->id,
            'connection_id' => $connection->getKey(),
            'campaign_id' => $campaign?->getKey(),
            'recipient_phone' => $this->formatPhone($phone),
            'parameters' => $parameters,
            'metadata' => $metadata ?: null,
            'status' => MessageStatus::Pending,
            'scheduled_at' => $scheduledAt,
            'cancellable_until' => WbaMessage::calculateCancellableUntil(),
            'messageable_type' => $messageable ? get_class($messageable) : null,
            'messageable_id' => $messageable?->getKey(),
        ]);

        if ($sendInline) {
            $this->providerManager && (new SendWbaMessage($message))->handle($this->providerManager);

            event(new MessageQueued($message));

            return $message->fresh() ?? $message;
        }

        $delay = null;
        if ($scheduledAt && now()->lt($scheduledAt)) {
            $delay = now()->diffInSeconds($scheduledAt);
        }

        if ($delay) {
            SendWbaMessage::dispatch($message)->delay($delay);
        } else {
            SendWbaMessage::dispatch($message);
        }

        event(new MessageQueued($message));

        return $message;
    }

    /**
     * Send a {@see WbaTemplateMessage}/{@see WbaTextMessage} DTO through a connection.
     *
     * The clean, host-facing entry point used by {@see WbaChannel}.
     * Tracked template messages create a {@see WbaMessage} via {@see dispatchToConnection()}
     * (resolving the template by name + language). Text messages — and template
     * messages flagged untracked via {@see WbaTemplateMessage::tracked()} — have no
     * row to link, so they are dispatched directly through the connection's
     * provider and return null. The untracked template path lets hosts whose
     * `wba_*` tables are not in the active schema (e.g. a central-schema OTP flow)
     * still deliver templated messages.
     *
     * Supported `$opts`:
     *  - `inline` (bool): send synchronously instead of queueing (OTP latency).
     *  - `scheduled_at` (?\DateTimeInterface): delay the send.
     *  - `messageable` (?Model): link the message to a model.
     *  - `campaign` (?WbaCampaign): group the message under a campaign.
     *
     * @param  array{inline?: bool, scheduled_at?: ?\DateTimeInterface, messageable?: ?Model, campaign?: ?WbaCampaign}  $opts
     */
    public function sendMessage(
        WbaConnection $connection,
        string $phone,
        WbaTemplateMessage|WbaTextMessage $message,
        array $opts = [],
    ): ?WbaMessage {
        $inline = (bool) ($opts['inline'] ?? false);

        if ($message instanceof WbaTextMessage) {
            $this->providerManager
                ->forConnection($connection)
                ->sendTextMessage($this->formatPhone($phone), $message->getText());

            return null;
        }

        // Untracked template send: deliver straight through the connection's
        // provider without touching the package's template/message tables. Used
        // by hosts whose `wba_*` tables are not present in the active schema
        // (e.g. a central-schema OTP path). No WbaMessage row is created, so we
        // return null and latency stays minimal (always inline).
        if (! $message->isTracked()) {
            $this->providerManager
                ->forConnection($connection)
                ->sendTemplateMessage(
                    $this->formatPhone($phone),
                    $message->getTemplate(),
                    $message->getLanguage(),
                    array_values($message->getParams()),
                    $message->getHeaderMedia(),
                    $message->getButtons() ?? [],
                );

            return null;
        }

        $template = WbaTemplate::query()
            ->where('meta_template_name', $message->getTemplate())
            ->where('language', $message->getLanguage())
            ->firstOrFail();

        return $this->dispatchToConnection(
            connection: $connection,
            phone: $phone,
            templateId: $template->id,
            parameters: $message->getParams(),
            scheduledAt: $opts['scheduled_at'] ?? null,
            messageable: $opts['messageable'] ?? null,
            campaign: $opts['campaign'] ?? null,
            metadata: $message->toMetadata(),
            sendInline: $inline,
        );
    }

    /**
     * Create a campaign grouping a batch of messages.
     *
     * @param  array<string, mixed>|null  $filtersSnapshot
     */
    public function createCampaign(
        string $name,
        WbaConnection $connection,
        ?int $templateId = null,
        ?\DateTimeInterface $scheduledAt = null,
        ?array $filtersSnapshot = null,
        ?int $createdBy = null,
    ): WbaCampaign {
        return WbaCampaign::query()->create([
            'name' => $name,
            'connection_id' => $connection->getKey(),
            'template_id' => $templateId,
            'scheduled_at' => $scheduledAt,
            'filters_snapshot' => $filtersSnapshot,
            'status_counts' => [],
            'created_by' => $createdBy,
        ]);
    }

    /**
     * Send a message using a template name directly
     */
    public function sendByTemplateName(
        string $phone,
        string $templateName,
        string $language,
        array $parameters = [],
        ?\DateTimeInterface $scheduledAt = null
    ): WbaMessage {
        $template = WbaTemplate::where('meta_template_name', $templateName)
            ->where('language', $language)
            ->firstOrFail();

        return $this->send($phone, $template->id, $parameters, $scheduledAt);
    }

    /**
     * Preview a message with parameters
     */
    public function preview(int $templateId, array $parameters = []): string
    {
        $template = WbaTemplate::findOrFail($templateId);

        return $template->generatePreview($parameters);
    }

    /**
     * Retry a failed message
     */
    public function retry(WbaMessage $message): WbaMessage
    {
        if (! $message->canBeRetried()) {
            throw new \Exception(__('wba-filament::validation.message.cannot_retry'));
        }

        // Reset the message status
        $message->update([
            'status' => MessageStatus::Pending,
            'failed_at' => null,
            'cancellable_until' => WbaMessage::calculateCancellableUntil(),
            'metadata' => array_merge($message->metadata ?? [], [
                'retry_count' => ($message->metadata['retry_count'] ?? 0) + 1,
                'retried_at' => now()->toIso8601String(),
            ]),
        ]);

        SendWbaMessage::dispatch($message);

        event(new MessageQueued($message));

        return $message->fresh();
    }

    /**
     * Cancel a pending message
     */
    public function cancel(WbaMessage $message): bool
    {
        return $message->cancel();
    }

    /**
     * Sync templates from Meta
     */
    public function syncTemplates(): int
    {
        return $this->templateSyncService->syncFromMeta();
    }

    /**
     * Get template options for forms
     */
    public function getTemplateOptions(): array
    {
        return $this->templateSyncService->getTemplateOptions();
    }

    /**
     * Test the provider connection.
     *
     * Delegates to the provider resolved through the {@see WbaProviderManager}:
     * the given connection's provider when supplied, otherwise the default.
     */
    public function testConnection(?WbaConnection $connection = null): array
    {
        return $this->resolveProvider($connection)->testConnection();
    }

    /**
     * Check if the service is configured.
     *
     * Delegates to the provider resolved through the {@see WbaProviderManager}:
     * the given connection's provider when supplied, otherwise the default.
     */
    public function isConfigured(?WbaConnection $connection = null): bool
    {
        return $this->resolveProvider($connection)->isConfigured();
    }

    /**
     * Resolve a provider client through the manager for a connection or default.
     */
    protected function resolveProvider(?WbaConnection $connection = null): WbaProviderClient
    {
        return $connection instanceof WbaConnection
            ? $this->providerManager->forConnection($connection)
            : $this->providerManager->default();
    }

    /**
     * Format phone number for WhatsApp
     */
    protected function formatPhone(string $phone): string
    {
        // Remove any non-numeric characters except +
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // If phone starts with 0, assume it's a local number
        if (str_starts_with($phone, '0')) {
            $defaultCountry = config('wba.phone.default_country', 'SA');
            $countryCodes = [
                'SA' => '966',
                'AE' => '971',
                'EG' => '20',
            ];
            $countryCode = $countryCodes[$defaultCountry] ?? '966';
            $phone = $countryCode.substr($phone, 1);
        }

        // Remove + if present (WhatsApp API expects numbers without +)
        $phone = ltrim($phone, '+');

        return $phone;
    }
}
