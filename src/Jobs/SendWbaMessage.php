<?php

namespace Asimnet\WbaFilament\Jobs;

use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\TemplateCategory;
use Asimnet\WbaFilament\Events\MessageFailed;
use Asimnet\WbaFilament\Events\MessageSent;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendWbaMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The maximum number of unhandled exceptions to allow before failing.
     * This is used instead of $tries because rate limiting releases don't count as exceptions.
     */
    public int $maxExceptions;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public array $backoff;

    public function __construct(
        public WbaMessage $message,
    ) {
        $queueConfig = config('wba.queue', []);

        $this->maxExceptions = $queueConfig['max_tries'] ?? 3;
        $this->backoff = $queueConfig['backoff'] ?? [60, 120, 300];
        $this->onQueue($queueConfig['queue'] ?? 'whatsapp');
        $this->onConnection($queueConfig['connection'] ?? 'redis');
    }

    /**
     * Get the middleware the job should pass through.
     */
    public function middleware(): array
    {
        return [
            new RateLimited('whatsapp-api'),
        ];
    }

    public function handle(WbaProviderManager $providerManager): void
    {
        // Refresh the message to get latest status
        $this->message->refresh();

        // Check if message was cancelled
        if ($this->message->status === MessageStatus::Cancelled) {
            Log::info('WBA: Message was cancelled, skipping', [
                'message_id' => $this->message->id,
            ]);

            return;
        }

        // Check if message is scheduled for later
        if ($this->message->scheduled_at && now()->lt($this->message->scheduled_at)) {
            $delay = now()->diffInSeconds($this->message->scheduled_at);
            $this->release($delay);

            return;
        }

        // Update status to queued
        $this->message->update(['status' => MessageStatus::Queued]);

        // Load the template
        $template = $this->message->template;

        if (! $template || ! $template->isUsable()) {
            $this->markAsFailed(__('wba-filament::validation.template.not_approved'), 'TEMPLATE_NOT_APPROVED');

            return;
        }

        $provider = $this->resolveProvider($providerManager);

        try {
            // Build header media from metadata
            $headerMedia = $this->buildHeaderMediaFromMetadata($template);
            $buttonParameters = $this->buildButtonParametersFromMetadata($template);
            $buttonParameters = $this->resolveFlowButtonTokens($buttonParameters);
            $this->cacheFlowRecipients($buttonParameters);

            Log::debug('WBA: Sending message', [
                'message_id' => $this->message->id,
                'template' => $template->meta_template_name,
                'header_media' => $headerMedia,
                'has_media_header' => $template->hasMediaHeader(),
                'provider' => $provider->getName(),
            ]);

            $response = $this->shouldUseMmLite($template, $provider)
                ? $provider->sendMarketingMessage(
                    $this->message->recipient_phone,
                    $template->meta_template_name,
                    $template->language,
                    $this->message->parameters ?? [],
                    $headerMedia,
                    $buttonParameters
                )
                : $provider->sendTemplateMessage(
                    $this->message->recipient_phone,
                    $template->meta_template_name,
                    $template->language,
                    $this->message->parameters ?? [],
                    $headerMedia,
                    $buttonParameters
                );

            $messageId = $this->resolveProviderMessageId($response);

            if ($response && $messageId) {
                $this->message->markAsSent($messageId);

                event(new MessageSent($this->message));

                Log::info('WBA: Message sent successfully', [
                    'message_id' => $this->message->id,
                    'waba_message_id' => $messageId,
                    'recipient' => $this->message->recipient_phone,
                ]);
            } else {
                $this->markAsFailed(__('wba-filament::validation.api.connection_failed'), 'NO_MESSAGE_ID');
            }
        } catch (\Exception $e) {
            Log::error('WBA: Message send failed', [
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
            ]);

            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Resolve the provider client for this message.
     *
     * Prefers the message's own connection (so each message sends through the
     * connection it was created against). Falls back to the configured default
     * provider when the message has no connection (back-compat).
     */
    protected function resolveProvider(WbaProviderManager $providerManager): WbaProviderClient
    {
        $connection = $this->message->connection;

        if ($connection instanceof WbaConnection) {
            return $providerManager->forConnection($connection);
        }

        return $providerManager->default();
    }

    /**
     * Extract a provider message id (WAMID, Faal synthetic id, etc.) from a
     * provider response. Synthesizes a `faal-*` id for providers that report
     * success without returning an id.
     */
    protected function resolveProviderMessageId(?array $response): ?string
    {
        if (! is_array($response)) {
            return null;
        }

        return $response['messages'][0]['id']
            ?? $response['message_id']
            ?? $response['mid']
            ?? $response['id']
            ?? (($response['success'] ?? false) ? 'faal-'.(string) str()->uuid() : null);
    }

    /**
     * Handle job failure.
     */
    public function failed(\Throwable $exception): void
    {
        $this->markAsFailed($exception->getMessage());
    }

    /**
     * Determine whether the message should be sent via the MM Lite API.
     *
     * MM Lite is routed ONLY when the resolved provider advertises the
     * `marketing_mm_lite` capability (Faal = false → standard endpoint), the
     * template is a marketing template, the feature is enabled in config, and
     * the provider confirms MM Lite is enabled on the account at runtime.
     */
    protected function shouldUseMmLite(WbaTemplate $template, WbaProviderClient $provider): bool
    {
        if ($template->category !== TemplateCategory::Marketing) {
            return false;
        }

        if (! config('wba.mm_lite.enabled', false)) {
            return false;
        }

        if (! ($provider->capabilities()['marketing_mm_lite'] ?? false)) {
            return false;
        }

        if (! method_exists($provider, 'isMarketingMessagesLiteEnabled')) {
            return false;
        }

        return $provider->isMarketingMessagesLiteEnabled();
    }

    /**
     * Mark the message as failed.
     */
    protected function markAsFailed(string $reason, ?string $code = null): void
    {
        $this->message->markAsFailed($reason, $code);

        event(new MessageFailed($this->message, $reason));

        Log::error('WBA: Message marked as failed', [
            'message_id' => $this->message->id,
            'reason' => $reason,
            'failure_code' => $code,
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return [
            'wba',
            'wba-message:'.$this->message->id,
            'recipient:'.$this->message->recipient_phone,
        ];
    }

    /**
     * Build header media configuration from message metadata.
     *
     * Supports metadata defining `header_type`, `header_url`, and `header_filename`.
     */
    protected function buildHeaderMediaFromMetadata(WbaTemplate $template): ?array
    {
        $metadata = $this->message->metadata ?? [];

        // New format with explicit header_type
        if (isset($metadata['header_type']) && isset($metadata['header_url'])) {
            return [
                'type' => $metadata['header_type'],
                'url' => $metadata['header_url'],
                'filename' => $metadata['header_filename'] ?? null,
            ];
        }

        return null;
    }

    /**
     * Build button parameters from metadata and enrich with template button subtypes.
     */
    protected function buildButtonParametersFromMetadata(WbaTemplate $template): array
    {
        $metadata = $this->message->metadata ?? [];
        $rawButtonParameters = $metadata['button_parameters'] ?? [];
        $templateButtons = array_values($template->getButtons());

        if (! is_array($rawButtonParameters) || empty($rawButtonParameters)) {
            return collect($templateButtons)
                ->map(function ($templateButton, int $index) {
                    $templateSubType = $this->resolveTemplateButtonSubType($templateButton);
                    if ($templateSubType !== 'flow') {
                        return null;
                    }

                    return [
                        'sub_type' => 'flow',
                        'index' => (string) $index,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        $normalizedParameters = [];

        foreach (array_values($rawButtonParameters) as $index => $buttonParameter) {
            $templateSubType = $this->resolveTemplateButtonSubType($templateButtons[$index] ?? null);

            if (is_array($buttonParameter)) {
                if ($templateSubType !== null && ! isset($buttonParameter['sub_type']) && ! isset($buttonParameter['type'])) {
                    $buttonParameter['sub_type'] = $templateSubType;
                }

                $buttonParameter['index'] = (string) ($buttonParameter['index'] ?? $index);
                $normalizedParameters[] = $buttonParameter;

                continue;
            }

            if (! is_string($buttonParameter) && ! is_numeric($buttonParameter)) {
                continue;
            }

            $value = (string) $buttonParameter;

            if ($templateSubType === null) {
                $normalizedParameters[] = $value;

                continue;
            }

            $parameter = [
                'sub_type' => $templateSubType,
                'index' => (string) $index,
            ];

            if ($templateSubType === 'flow') {
                if ($value !== '') {
                    $parameter['flow_token'] = $value;
                }
            } else {
                $parameter['value'] = $value;
            }

            $normalizedParameters[] = $parameter;
        }

        return $normalizedParameters;
    }

    protected function resolveTemplateButtonSubType(mixed $templateButton): ?string
    {
        if (! is_array($templateButton)) {
            return null;
        }

        $type = strtolower(trim((string) ($templateButton['type'] ?? '')));
        if ($type === '') {
            return null;
        }

        $normalized = str_replace('-', '_', $type);

        return match ($normalized) {
            'quickreply' => 'quick_reply',
            default => $normalized,
        };
    }

    /**
     * Ensure each flow button has a stable flow token.
     */
    protected function resolveFlowButtonTokens(array $buttonParameters): array
    {
        $metadata = $this->message->metadata ?? [];
        $generatedFlowTokens = $metadata['generated_flow_tokens'] ?? [];
        if (! is_array($generatedFlowTokens)) {
            $generatedFlowTokens = [];
        }

        $didGenerateToken = false;
        $resolvedParameters = [];

        foreach (array_values($buttonParameters) as $defaultIndex => $buttonParameter) {
            if (! is_array($buttonParameter)) {
                $resolvedParameters[] = $buttonParameter;

                continue;
            }

            if ($this->resolveButtonSubType($buttonParameter) !== 'flow') {
                $resolvedParameters[] = $buttonParameter;

                continue;
            }

            $index = (string) ($buttonParameter['index'] ?? $defaultIndex);
            $flowToken = trim((string) ($buttonParameter['flow_token'] ?? ''));

            if ($flowToken === '') {
                $flowToken = trim((string) ($generatedFlowTokens[$index] ?? ''));
            }

            if ($flowToken === '') {
                $flowToken = $this->buildGeneratedFlowToken($index);
                $generatedFlowTokens[$index] = $flowToken;
                $didGenerateToken = true;
            }

            $buttonParameter['flow_token'] = $flowToken;
            $resolvedParameters[] = $buttonParameter;
        }

        if ($didGenerateToken) {
            $metadata['generated_flow_tokens'] = $generatedFlowTokens;
            $this->message->update(['metadata' => $metadata]);
            $this->message->refresh();
        }

        return $resolvedParameters;
    }

    /**
     * Remember flow token -> recipient mapping for post-flow follow-up messages.
     */
    protected function cacheFlowRecipients(array $buttonParameters): void
    {
        $messageableContext = $this->resolveMessageableContext();

        foreach ($buttonParameters as $buttonParameter) {
            if (! is_array($buttonParameter)) {
                continue;
            }

            if ($this->resolveButtonSubType($buttonParameter) !== 'flow') {
                continue;
            }

            $flowToken = trim((string) ($buttonParameter['flow_token'] ?? ''));
            if ($flowToken === '') {
                continue;
            }

            Cache::put(
                $this->buildFlowRecipientCacheKey($flowToken),
                $this->message->recipient_phone,
                now()->addDay()
            );

            if ($messageableContext !== null) {
                Cache::put(
                    $this->buildFlowMessageableCacheKey($flowToken),
                    $messageableContext,
                    now()->addDay()
                );
            }
        }
    }

    /**
     * @return array{type: string, id: int}|null
     */
    protected function resolveMessageableContext(): ?array
    {
        $messageableType = trim((string) ($this->message->messageable_type ?? ''));
        $messageableId = $this->message->messageable_id;

        if ($messageableType === '' || ! is_numeric((string) $messageableId)) {
            return null;
        }

        return [
            'type' => $messageableType,
            'id' => (int) $messageableId,
        ];
    }

    protected function resolveButtonSubType(array $buttonParameter): string
    {
        return str_replace(
            '-',
            '_',
            strtolower(trim((string) ($buttonParameter['sub_type'] ?? $buttonParameter['type'] ?? '')))
        );
    }

    protected function buildGeneratedFlowToken(string $index): string
    {
        return sprintf('wba-flow-%s-%s', (string) $this->message->id, $index);
    }

    protected function buildFlowRecipientCacheKey(string $flowToken): string
    {
        return sprintf('wba:flow-recipient:%s:%s', $this->resolveTenantIdForFlowCache(), sha1($flowToken));
    }

    protected function buildFlowMessageableCacheKey(string $flowToken): string
    {
        return sprintf('wba:flow-messageable:%s:%s', $this->resolveTenantIdForFlowCache(), sha1($flowToken));
    }

    protected function resolveTenantIdForFlowCache(): string
    {
        if (function_exists('tenant')) {
            $tenantId = tenant('id');
            $normalizedTenantId = is_scalar($tenantId) ? trim((string) $tenantId) : '';
            if ($normalizedTenantId !== '') {
                return $normalizedTenantId;
            }
        }

        return 'central';
    }
}
