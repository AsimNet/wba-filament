<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Events\MessageQueued;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;

class WbaService
{
    public function __construct(
        protected MetaApiClient $apiClient,
        protected TemplateSyncService $templateSyncService
    ) {}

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
     * Test the API connection
     */
    public function testConnection(): array
    {
        return $this->apiClient->testConnection();
    }

    /**
     * Check if the service is configured
     */
    public function isConfigured(): bool
    {
        return $this->apiClient->isConfigured();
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

    /**
     * Get the API client instance
     */
    public function getApiClient(): MetaApiClient
    {
        return $this->apiClient;
    }

    /**
     * Get the template sync service instance
     */
    public function getTemplateSyncService(): TemplateSyncService
    {
        return $this->templateSyncService;
    }
}
