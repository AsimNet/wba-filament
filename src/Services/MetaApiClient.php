<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Concerns\HasTenantSupport;
use Asimnet\WbaFilament\Concerns\NormalizesWebhookEvents;
use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaInteractiveMenu;
use Exception;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaApiClient implements WbaProviderClient
{
    use HasTenantSupport;
    use NormalizesWebhookEvents;

    protected ?string $apiUrl = null;

    protected ?string $appId = null;

    protected ?string $businessAccountId = null;

    protected ?string $phoneNumberId = null;

    protected ?string $accessToken = null;

    protected bool $isConfigured = false;

    protected bool $credentialsLoaded = false;

    protected ?WbaConnection $connection = null;

    /**
     * Bind this client to a specific connection, sourcing credentials from it.
     *
     * Falls back to any value not present on the connection so config/tenant
     * defaults still apply (back-compat).
     *
     * Credential resolution is deferred (see {@see self::ensureCredentialsLoaded()}):
     * binding a connection only marks the cached credentials stale. The webhook
     * path (verify + parse) never reads a credential property, so a status-only
     * webhook never triggers the connection's `encrypted:array` credential
     * decrypt — only an actual API call (send/list/test) does.
     */
    public function forConnection(WbaConnection $connection): static
    {
        $this->connection = $connection;
        $this->credentialsLoaded = false;

        return $this;
    }

    /**
     * Resolve credentials lazily, decrypting the bound connection's credentials
     * only on first real use rather than eagerly on construction/binding.
     */
    protected function ensureCredentialsLoaded(): void
    {
        if (! $this->credentialsLoaded) {
            $this->loadCredentials();
        }
    }

    /**
     * Load credentials from the bound connection, tenant settings, or config.
     *
     * When a connection is bound it is the authoritative source: tenant/host
     * settings are skipped so a connection-driven client never reaches into
     * host state. Config still supplies values the connection omits (e.g.
     * api_url, app_id) so the connection stays minimal and turnkey.
     */
    protected function loadCredentials(): void
    {
        $connectionCredentials = $this->getConnectionCredentials();
        $tenantCredentials = $this->connection instanceof WbaConnection
            ? []
            : $this->getTenantCredentials();

        $this->apiUrl = $connectionCredentials['api_url']
            ?? $tenantCredentials['api_url']
            ?? config('wba.api_url', 'https://graph.facebook.com/v24.0');
        $this->appId = $connectionCredentials['app_id']
            ?? $tenantCredentials['app_id']
            ?? config('wba.app_id');
        $this->businessAccountId = $connectionCredentials['business_account_id']
            ?? $tenantCredentials['business_account_id']
            ?? config('wba.business_account_id');
        $this->phoneNumberId = $connectionCredentials['phone_number_id']
            ?? $tenantCredentials['phone_number_id']
            ?? config('wba.phone_number_id');
        $this->accessToken = $connectionCredentials['access_token']
            ?? $tenantCredentials['access_token']
            ?? config('wba.access_token');

        $this->isConfigured = ! empty($this->businessAccountId)
            && ! empty($this->phoneNumberId)
            && ! empty($this->accessToken);

        $this->credentialsLoaded = true;

        if (! $this->isConfigured && config('wba.logging.enabled', true)) {
            Log::warning('WBA: API credentials not configured', [
                'business_account_id_set' => ! empty($this->businessAccountId),
                'phone_number_id_set' => ! empty($this->phoneNumberId),
                'access_token_set' => ! empty($this->accessToken),
                'tenant_id' => $this->getTenantId(),
            ]);
        }
    }

    /**
     * Resolve Meta credentials from the bound connection, when present.
     *
     * @return array<string, mixed>
     */
    protected function getConnectionCredentials(): array
    {
        if (! $this->connection instanceof WbaConnection) {
            return [];
        }

        $credentials = $this->connection->credentials ?? [];

        return is_array($credentials) ? array_filter($credentials, fn ($value) => $value !== null && $value !== '') : [];
    }

    /**
     * Provider key for the official Meta WhatsApp Cloud API.
     */
    public function getName(): string
    {
        return 'meta';
    }

    /**
     * Check if the service is properly configured.
     *
     * Triggers lazy credential resolution (and thus the connection credential
     * decrypt) so every credential-gated call path that opens with this guard
     * loads on demand.
     */
    public function isConfigured(): bool
    {
        $this->ensureCredentialsLoaded();

        return $this->isConfigured;
    }

    /**
     * Feature support for the official Meta WhatsApp Cloud API.
     *
     * @return array{
     *     text: bool,
     *     template: bool,
     *     media_header: bool,
     *     buttons: bool,
     *     template_sync: bool,
     *     marketing_mm_lite: bool,
     *     subscriber_lookup: bool,
     * }
     */
    public function capabilities(): array
    {
        return [
            'text' => true,
            'template' => true,
            'media_header' => true,
            'buttons' => true,
            'template_sync' => true,
            'marketing_mm_lite' => true,
            'subscriber_lookup' => false,
        ];
    }

    /**
     * Verify a Meta webhook request via the App Secret signature.
     *
     * Meta signs the raw request body with HMAC-SHA256 keyed by the app secret
     * and sends it in `X-Hub-Signature-256` as `sha256=<hex>`. The secret is
     * sourced from the bound connection's `webhook_secret`, falling back to
     * config for back-compat. When no secret is configured the request is
     * accepted (development convenience) — production connections must set one.
     */
    public function verifyWebhook(Request $request): bool
    {
        $secret = $this->webhookSecret();

        if (empty($secret)) {
            return true;
        }

        $signature = $request->header('X-Hub-Signature-256');

        if (empty($signature)) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Parse a Meta webhook request into canonical, provider-agnostic events.
     *
     * Walks `entry[].changes[]` where `field === 'messages'`, mapping:
     * - `value.statuses[]` → status events (sent/delivered/read/failed, with the
     *   first `errors[]` entry surfaced as `code`/`reason` — the delivery-failure
     *   visibility this phase exists for);
     * - `value.messages[]` of type `reaction` → reaction events;
     * - all other `value.messages[]` → inbound events.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseWebhook(Request $request): array
    {
        $events = [];
        $payload = $request->all();

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'messages') {
                    continue;
                }

                $value = $change['value'] ?? [];
                $contacts = $value['contacts'] ?? [];

                foreach ($value['statuses'] ?? [] as $status) {
                    if ($event = $this->parseStatusEvent($status)) {
                        $events[] = $event;
                    }
                }

                foreach ($value['messages'] ?? [] as $message) {
                    $events[] = ($message['type'] ?? '') === 'reaction'
                        ? $this->parseReactionEvent($message, $contacts)
                        : $this->parseInboundEvent($message, $contacts);
                }
            }
        }

        return $events;
    }

    /**
     * Normalize a single Meta status object into a canonical status event.
     *
     * @param  array<string, mixed>  $status
     * @return array<string, mixed>|null
     */
    protected function parseStatusEvent(array $status): ?array
    {
        $wamid = $status['id'] ?? null;
        $statusValue = $status['status'] ?? null;

        if (! $wamid || ! $statusValue) {
            return null;
        }

        [$code, $reason] = $this->extractStatusError($status['errors'] ?? []);

        return $this->makeEvent('status', [
            'wamid' => $wamid,
            'status' => $statusValue,
            'code' => $code,
            'reason' => $reason,
            'phone' => $status['recipient_id'] ?? null,
        ], $status);
    }

    /**
     * Normalize a single inbound Meta message into a canonical inbound event.
     *
     * @param  array<string, mixed>  $message
     * @param  array<int, array<string, mixed>>  $contacts
     * @return array<string, mixed>
     */
    protected function parseInboundEvent(array $message, array $contacts): array
    {
        return $this->makeEvent('inbound', [
            'wamid' => $message['id'] ?? null,
            'phone' => $message['from'] ?? null,
            'contact_name' => $this->contactName($contacts, $message['from'] ?? null),
            'message_type' => $message['type'] ?? 'text',
        ], $message);
    }

    /**
     * Normalize a Meta reaction message into a canonical reaction event.
     *
     * @param  array<string, mixed>  $message
     * @param  array<int, array<string, mixed>>  $contacts
     * @return array<string, mixed>
     */
    protected function parseReactionEvent(array $message, array $contacts): array
    {
        $reaction = $message['reaction'] ?? [];

        return $this->makeEvent('reaction', [
            'wamid' => $reaction['message_id'] ?? null,
            'phone' => $message['from'] ?? null,
            'contact_name' => $this->contactName($contacts, $message['from'] ?? null),
            'emoji' => $reaction['emoji'] ?? null,
        ], $message);
    }

    /**
     * Extract the Meta failure code + human-readable reason from an errors array.
     *
     * Maps the FIRST error's `code` → canonical `code` and its
     * `title`/`message`/`error_data.details` → canonical `reason`. Example:
     * error `131049` "This message was not delivered to maintain healthy
     * ecosystem engagement." → code `'131049'`, reason that title text.
     *
     * @param  array<int, array<string, mixed>>  $errors
     * @return array{0: ?string, 1: ?string}
     */
    protected function extractStatusError(array $errors): array
    {
        if (empty($errors)) {
            return [null, null];
        }

        $first = $errors[0] ?? [];
        $code = $first['code'] ?? null;

        $reason = $first['title']
            ?? $first['message']
            ?? $first['error_data']['details']
            ?? null;

        return [
            $code !== null ? (string) $code : null,
            $reason !== null ? (string) $reason : null,
        ];
    }

    /**
     * Resolve a contact display name for a phone from the Meta contacts array.
     *
     * @param  array<int, array<string, mixed>>  $contacts
     */
    protected function contactName(array $contacts, ?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        foreach ($contacts as $contact) {
            if (($contact['wa_id'] ?? null) === $phone) {
                return $contact['profile']['name'] ?? null;
            }
        }

        return null;
    }

    /**
     * Resolve the webhook signing secret from the connection, then config.
     */
    protected function webhookSecret(): ?string
    {
        if ($this->connection instanceof WbaConnection && ! empty($this->connection->webhook_secret)) {
            return (string) $this->connection->webhook_secret;
        }

        return config('wba.webhook.secret') ?: null;
    }

    /**
     * Get a tenant-aware cache key for media thumbnails
     */
    public function getMediaCacheKey(string $mediaId): string
    {
        return $this->getTenantCacheKey('media_thumb_'.$mediaId);
    }

    /**
     * Static helper to check if WBA is configured for current tenant
     */
    public static function hasValidConnection(): bool
    {
        try {
            return app(WbaProviderManager::class)->default()->isConfigured();
        } catch (\Throwable) {
            return app(static::class)->isConfigured();
        }
    }

    /**
     * Get approved templates from Meta API
     */
    public function getApprovedTemplates(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->retry(2, 1000)
                ->get("{$this->apiUrl}/{$this->businessAccountId}/message_templates", [
                    'status' => 'APPROVED',
                    'limit' => 100,
                    'fields' => 'id,name,status,category,language,components,quality_score',
                ]);

            if ($response->successful()) {
                return $response->json('data', []);
            }

            $this->logApiError('Failed to fetch templates', $response);

            return [];
        } catch (Exception $e) {
            Log::error('WBA: Exception fetching templates', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return [];
        }
    }

    /**
     * Approved Meta templates as Select options keyed `name|language`.
     *
     * Labels read `"{name} ({language}) [{category}]"`, matching the dropdown
     * the host notification-settings page produced before the per-provider
     * label format moved onto the provider clients.
     *
     * @return array<string, string>
     */
    public function getTemplateOptions(): array
    {
        try {
            $options = [];

            foreach ($this->getApprovedTemplates() as $template) {
                $name = $template['name'] ?? null;

                if (! $name) {
                    continue;
                }

                $language = $template['language'] ?? $template['lang'] ?? 'ar';
                $category = $template['category'] ?? '';

                $key = "{$name}|{$language}";
                $label = "{$name} ({$language}) [{$category}]";

                $options[$key] = $label;
            }

            return $options;
        } catch (Exception $e) {
            Log::error('WBA Meta: failed to get template options', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return [];
        }
    }

    /**
     * Send a template message via Meta API
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $templateName  The template name in Meta
     * @param  string  $language  The template language code
     * @param  array  $parameters  Body parameters
     * @param  array|null  $headerMedia  Header media configuration
     *                                   Array format: ['type' => 'image|document|video', 'url' => '...', 'filename' => '...']
     * @param  array  $buttonParameters  Button parameter values for template buttons (e.g., URL strings)
     */
    public function sendTemplateMessage(
        string $phone,
        string $templateName,
        string $language,
        array $parameters = [],
        ?array $headerMedia = null,
        array $buttonParameters = []
    ): ?array {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $components = [];

        // Add header media if provided
        $headerComponent = $this->buildHeaderComponent($headerMedia);
        if ($headerComponent) {
            $components[] = $headerComponent;
        }

        // Add body parameters if provided
        if (! empty($parameters)) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(
                    fn ($value) => [
                        'type' => 'text',
                        'text' => $this->normalizeTextParameter($value),
                    ],
                    array_values($parameters)
                ),
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language],
            ],
        ];

        if (! empty($buttonParameters)) {
            foreach (array_values($buttonParameters) as $index => $buttonParameter) {
                $buttonComponent = $this->buildButtonComponent($index, $buttonParameter);

                if ($buttonComponent) {
                    $components[] = $buttonComponent;
                }
            }
        }

        if (! empty($components)) {
            $payload['template']['components'] = $components;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send message', $response, $payload);

            // Extract the actual error message from Meta API
            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');
            $errorDetails = $errorData['error']['error_data']['details'] ?? null;

            if ($errorDetails) {
                $errorMessage .= ' - '.$errorDetails;
            }

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'template' => $templateName,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Fetch a message status from Meta by WABA message ID.
     *
     * @return array{status: string|null, timestamp: int|null, raw: array}|null
     */
    public function getMessageStatus(string $wabaMessageId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        if (! config('wba.enable_status_pull', false)) {
            Log::notice('WBA: Skipping status pull; webhook-only updates are supported', [
                'message_id' => $wabaMessageId,
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(20)
                ->retry(2, 1000)
                ->get("{$this->apiUrl}/{$this->phoneNumberId}/messages", [
                    'message_id' => $wabaMessageId,
                    'fields' => 'id,status,timestamp',
                ]);

            if ($response->successful()) {
                $data = $response->json('data') ?? $response->json('messages') ?? [];
                $record = $data[0] ?? $data;

                if (is_array($record) && ! empty($record)) {
                    return [
                        'status' => $record['status'] ?? null,
                        'timestamp' => isset($record['timestamp']) ? (int) $record['timestamp'] : null,
                        'raw' => $record,
                    ];
                }
            }

            $this->logApiError('Failed to fetch message status', $response, ['message_id' => $wabaMessageId]);

            return null;
        } catch (Exception $e) {
            Log::warning('WBA: Exception fetching message status', [
                'message_id' => $wabaMessageId,
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Build header component for template message.
     *
     * Supports:
     * - IMAGE: ['type' => 'image', 'image' => ['link' => $url]]
     * - DOCUMENT: ['type' => 'document', 'document' => ['link' => $url, 'filename' => $filename]]
     * - VIDEO: ['type' => 'video', 'video' => ['link' => $url]]
     *
     * @param  array|null  $headerMedia  Header media config
     */
    protected function buildHeaderComponent(?array $headerMedia): ?array
    {
        if (empty($headerMedia)) {
            return null;
        }

        // Array format with explicit type
        $type = strtolower($headerMedia['type'] ?? 'image');
        $url = $headerMedia['url'] ?? null;

        if (empty($url)) {
            return null;
        }

        $parameter = match ($type) {
            'image' => [
                'type' => 'image',
                'image' => ['link' => $url],
            ],
            'document' => [
                'type' => 'document',
                'document' => array_filter([
                    'link' => $url,
                    'filename' => $headerMedia['filename'] ?? $this->extractFilename($url),
                ]),
            ],
            'video' => [
                'type' => 'video',
                'video' => ['link' => $url],
            ],
            default => null,
        };

        if (! $parameter) {
            return null;
        }

        return [
            'type' => 'header',
            'parameters' => [$parameter],
        ];
    }

    /**
     * Build a button component for template messages.
     */
    protected function buildButtonComponent(int $index, array|string $buttonParameter): ?array
    {
        $value = '';
        $subType = 'url';
        $componentIndex = (string) $index;

        if (is_array($buttonParameter)) {
            $value = $buttonParameter['value'] ?? $buttonParameter['text'] ?? $buttonParameter['url'] ?? '';
            $subType = $this->normalizeButtonSubType($buttonParameter['sub_type'] ?? $buttonParameter['type'] ?? 'url');
            $componentIndex = (string) ($buttonParameter['index'] ?? $index);
        } else {
            $value = (string) $buttonParameter;
        }

        $parameter = $this->buildButtonParameter($subType, $buttonParameter, $value);
        if (! $parameter) {
            return null;
        }

        return [
            'type' => 'button',
            'sub_type' => $subType,
            'index' => $componentIndex,
            'parameters' => [$parameter],
        ];
    }

    /**
     * Build a button parameter payload based on button subtype.
     */
    protected function buildButtonParameter(string $subType, array|string $buttonParameter, string $value): ?array
    {
        if ($subType === 'flow') {
            $action = ['flow_token' => 'unused'];

            if (is_array($buttonParameter)) {
                $flowToken = $buttonParameter['flow_token'] ?? $buttonParameter['token'] ?? $buttonParameter['value'] ?? $buttonParameter['text'] ?? null;
                if (is_string($flowToken) && trim($flowToken) !== '') {
                    $action['flow_token'] = trim($flowToken);
                }

                $flowActionData = $buttonParameter['flow_action_data'] ?? $buttonParameter['data'] ?? null;
                if (is_array($flowActionData) && ! empty($flowActionData)) {
                    $action['flow_action_data'] = $flowActionData;
                }
            } elseif ($value !== '') {
                $action['flow_token'] = $value;
            }

            return [
                'type' => 'action',
                'action' => $action,
            ];
        }

        if ($value === '') {
            return null;
        }

        return [
            'type' => 'text',
            'text' => $value,
        ];
    }

    protected function normalizeButtonSubType(string $subType): string
    {
        $normalized = strtolower(trim($subType));
        $normalized = str_replace('-', '_', $normalized);

        return match ($normalized) {
            'quickreply' => 'quick_reply',
            'cta_url' => 'url',
            default => $normalized,
        };
    }

    /**
     * Safely convert template text parameter values to strings.
     *
     * Meta expects scalar values; template examples sometimes provide nested arrays.
     * This picks the first scalar value from the array (after flattening) or falls back to JSON.
     */
    protected function normalizeTextParameter(mixed $value): string
    {
        if (is_array($value)) {
            $flattened = Arr::flatten($value);

            foreach ($flattened as $item) {
                if (is_scalar($item)) {
                    return (string) $item;
                }

                if (is_object($item) && method_exists($item, '__toString')) {
                    return (string) $item;
                }
            }

            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
        }

        if ($value === null) {
            return '';
        }

        if (is_object($value) && ! method_exists($value, '__toString')) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
        }

        return (string) $value;
    }

    /**
     * Extract filename from URL for document headers.
     */
    protected function extractFilename(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $filename = $path ? basename($path) : 'document.pdf';

        // Ensure it has an extension
        if (! str_contains($filename, '.')) {
            $filename .= '.pdf';
        }

        return $filename;
    }

    /**
     * Send a plain text message via Meta API
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $text  The message body (max 4096 characters)
     * @param  bool|null  $previewUrl  Enable link preview. If null, auto-detect URLs and enable preview.
     */
    public function sendTextMessage(string $phone, string $text, ?bool $previewUrl = null): ?array
    {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        // Auto-detect URLs if previewUrl is null
        if ($previewUrl === null) {
            $previewUrl = (bool) preg_match('/https?:\/\/[^\s]+/i', $text);
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => [
                'body' => $text,
                'preview_url' => $previewUrl,
            ],
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send text message', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending text message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Send an image message via Meta API.
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $imageUrl  Public image URL
     * @param  string|null  $caption  Optional image caption (max 1024 characters)
     */
    public function sendImageMessage(string $phone, string $imageUrl, ?string $caption = null): ?array
    {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'image',
            'image' => [
                'link' => $imageUrl,
            ],
        ];

        if ($caption !== null && trim($caption) !== '') {
            $payload['image']['caption'] = mb_substr($caption, 0, 1024);
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send image message', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending image message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'image_url' => $imageUrl,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Send an interactive CTA URL button message via Meta API
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $bodyText  The message body text (max 1024 characters)
     * @param  string  $buttonText  The button label text (max 20 characters)
     * @param  string  $buttonUrl  The URL to open when button is tapped
     * @param  string|null  $headerText  Optional header text (max 60 characters)
     * @param  string|null  $footerText  Optional footer text (max 60 characters)
     */
    public function sendCtaUrlMessage(
        string $phone,
        string $bodyText,
        string $buttonText,
        string $buttonUrl,
        ?string $headerText = null,
        ?string $footerText = null
    ): ?array {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $interactive = [
            'type' => 'cta_url',
            'body' => ['text' => $bodyText],
            'action' => [
                'name' => 'cta_url',
                'parameters' => [
                    'display_text' => $buttonText,
                    'url' => $buttonUrl,
                ],
            ],
        ];

        // Add optional header
        if ($headerText) {
            $interactive['header'] = [
                'type' => 'text',
                'text' => $headerText,
            ];
        }

        // Add optional footer
        if ($footerText) {
            $interactive['footer'] = ['text' => $footerText];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $phone,
            'type' => 'interactive',
            'interactive' => $interactive,
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send CTA URL message', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending CTA URL message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'button_url' => $buttonUrl,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Send an interactive reply buttons message via Meta API
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $bodyText  The message body text (max 1024 characters)
     * @param  array  $buttons  Array of buttons (max 3), each with 'id' (max 256) and 'title' (max 20)
     * @param  string|null  $headerText  Optional header text (max 60 characters)
     * @param  string|null  $footerText  Optional footer text (max 60 characters)
     */
    public function sendReplyButtons(
        string $phone,
        string $bodyText,
        array $buttons,
        ?string $headerText = null,
        ?string $footerText = null
    ): ?array {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        // Validate buttons count (max 3)
        if (count($buttons) > 3) {
            throw new Exception(__('wba-filament::validation.api.max_buttons_exceeded'));
        }

        // Build buttons array for API
        $apiButtons = [];
        foreach ($buttons as $button) {
            $apiButtons[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => mb_substr($button['id'], 0, 256),
                    'title' => mb_substr($button['title'], 0, 20),
                ],
            ];
        }

        $interactive = [
            'type' => 'button',
            'body' => ['text' => mb_substr($bodyText, 0, 1024)],
            'action' => [
                'buttons' => $apiButtons,
            ],
        ];

        // Add optional header
        if ($headerText) {
            $interactive['header'] = [
                'type' => 'text',
                'text' => mb_substr($headerText, 0, 60),
            ];
        }

        // Add optional footer
        if ($footerText) {
            $interactive['footer'] = ['text' => mb_substr($footerText, 0, 60)];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $phone,
            'type' => 'interactive',
            'interactive' => $interactive,
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send reply buttons message', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending reply buttons message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'buttons_count' => count($buttons),
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Send an interactive list message via Meta API
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $bodyText  The message body text (max 4096 characters)
     * @param  string  $buttonText  The button label text (max 20 characters)
     * @param  array  $sections  Array of sections, each with 'title' (optional, max 24 chars) and 'rows' array
     *                           Each row must have 'id' (max 200), 'title' (max 24), optional 'description' (max 72)
     * @param  string|null  $headerText  Optional header text (max 60 characters)
     * @param  string|null  $footerText  Optional footer text (max 60 characters)
     */
    public function sendListMessage(
        string $phone,
        string $bodyText,
        string $buttonText,
        array $sections,
        ?string $headerText = null,
        ?string $footerText = null
    ): ?array {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $interactive = [
            'type' => 'list',
            'body' => ['text' => $bodyText],
            'action' => [
                'button' => $buttonText,
                'sections' => $sections,
            ],
        ];

        // Add optional header
        if ($headerText) {
            $interactive['header'] = [
                'type' => 'text',
                'text' => $headerText,
            ];
        }

        // Add optional footer
        if ($footerText) {
            $interactive['footer'] = ['text' => $footerText];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $phone,
            'type' => 'interactive',
            'interactive' => $interactive,
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send list message', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending list message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'sections_count' => count($sections),
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Send an interactive media carousel message via Meta API
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $bodyText  The message body text (max 1024 characters)
     * @param  array  $cards  Array of card objects (2-10 cards required)
     *                        Each card: card_index, header (image/video link), body (optional, max 160 chars),
     *                        button_text (max 20 chars), button_url
     * @param  string  $headerType  Either 'image' or 'video' (all cards must match)
     */
    public function sendCarouselMessage(
        string $phone,
        string $bodyText,
        array $cards,
        string $headerType = 'image'
    ): ?array {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        // Build cards array for API
        $apiCards = [];
        $cardIndex = 0;
        foreach ($cards as $card) {
            // Ensure clean string values
            $mediaUrl = trim($card['media_url'] ?? '');
            $buttonText = trim($card['button_text'] ?? '');
            $buttonUrl = trim($card['button_url'] ?? '');
            $cardBody = trim($card['body'] ?? '');

            // Skip invalid cards
            if (empty($mediaUrl) || empty($buttonText) || empty($buttonUrl)) {
                continue;
            }

            $cardData = [
                'card_index' => (int) $cardIndex,
                'type' => 'cta_url',
                'header' => [
                    'type' => $headerType,
                    $headerType => [
                        'link' => $mediaUrl,
                    ],
                ],
                'action' => [
                    'name' => 'cta_url',
                    'parameters' => [
                        'display_text' => mb_substr($buttonText, 0, 20),
                        'url' => $buttonUrl,
                    ],
                ],
            ];

            // Add optional card body (max 160 chars)
            if (! empty($cardBody)) {
                $cardData['body'] = ['text' => mb_substr($cardBody, 0, 160)];
            }

            $apiCards[] = $cardData;
            $cardIndex++;
        }

        // Ensure we have at least 2 cards
        if (count($apiCards) < 2) {
            throw new Exception(__('wba-filament::chat_center.carousel.min_cards'));
        }

        $interactive = [
            'type' => 'carousel',
            'body' => ['text' => mb_substr($bodyText, 0, 1024)],
            'action' => [
                'cards' => $apiCards,
            ],
        ];

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $phone,
            'type' => 'interactive',
            'interactive' => $interactive,
        ];

        // Log the payload for debugging
        Log::info('WBA: Sending carousel message', [
            'phone' => $phone,
            'cards_count' => count($apiCards),
            'header_type' => $headerType,
            'payload' => $payload,
            'tenant_id' => $this->getTenantId(),
        ]);

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send carousel message', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');

            // Log detailed error for debugging
            Log::error('WBA: Carousel message API error', [
                'error_code' => $errorData['error']['code'] ?? null,
                'error_message' => $errorMessage,
                'error_details' => $errorData['error']['error_data'] ?? null,
                'payload' => $payload,
            ]);

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending carousel message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'cards_count' => count($cards),
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Send a reaction to a message via Meta API
     *
     * @param  string  $phone  The recipient phone number
     * @param  string  $targetMessageId  The waba_message_id of the message to react to
     * @param  string  $emoji  The emoji to react with (empty string to remove reaction)
     */
    public function sendReaction(string $phone, string $targetMessageId, string $emoji): ?array
    {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $phone,
            'type' => 'reaction',
            'reaction' => [
                'message_id' => $targetMessageId,
                'emoji' => $emoji,
            ],
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send reaction', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending reaction', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'target_message_id' => $targetMessageId,
                'emoji' => $emoji,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Test the API connection
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'message' => __('wba-filament::validation.api.not_configured'),
                'error_code' => 'CREDENTIALS_MISSING',
            ];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(15)
                ->get("{$this->apiUrl}/{$this->businessAccountId}", [
                    'fields' => 'id,name',
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'success' => true,
                    'message' => __('wba-filament::wba.notifications.connection_success'),
                    'business_account_name' => $data['name'] ?? 'Unknown',
                    'business_account_id' => $this->businessAccountId,
                ];
            }

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? 'Unknown error';

            return [
                'success' => false,
                'message' => $this->getHelpfulErrorMessage(
                    $errorData['error']['code'] ?? $response->status(),
                    $errorMessage
                ),
                'error_code' => $errorData['error']['code'] ?? 'API_ERROR',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('wba-filament::validation.api.connection_failed'),
                'error_code' => 'CONNECTION_ERROR',
                'error_details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a new template in Meta Business Manager
     */
    public function createTemplate(array $templateData): ?array
    {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->businessAccountId}/message_templates", $templateData);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to create template', $response, $templateData);

            // Extract the actual error message from Meta API
            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::templates.messages.submit_failed');
            $errorDetails = $errorData['error']['error_user_msg']
                ?? $errorData['error']['error_data']['details']
                ?? null;

            if ($errorDetails) {
                $errorMessage .= ' - '.$errorDetails;
            }

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception creating template', [
                'error' => $e->getMessage(),
                'template_data' => $templateData,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Get template quality score from Meta API
     */
    public function getTemplateQualityScore(string $metaTemplateId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(15)
                ->get("{$this->apiUrl}/{$metaTemplateId}", [
                    'fields' => 'quality_score,status',
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to fetch template quality score', $response);

            return null;
        } catch (Exception $e) {
            Log::error('WBA: Exception fetching template quality score', [
                'error' => $e->getMessage(),
                'meta_template_id' => $metaTemplateId,
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Get messaging analytics from Meta API
     *
     * @param  string  $start  Start date (Unix timestamp in seconds)
     * @param  string  $end  End date (Unix timestamp in seconds)
     * @param  string  $granularity  HALF_HOUR, DAY, or MONTH
     */
    public function getMessagingAnalytics(
        string $start,
        string $end,
        string $granularity = 'DAY'
    ): ?array {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->get("{$this->apiUrl}/{$this->businessAccountId}", [
                    'fields' => 'analytics.start('.$start.').end('.$end.').granularity('.$granularity.')',
                ]);

            if ($response->successful()) {
                return $response->json('analytics.data', []);
            }

            $this->logApiError('Failed to fetch messaging analytics', $response);

            return null;
        } catch (Exception $e) {
            Log::error('WBA: Exception fetching messaging analytics', [
                'error' => $e->getMessage(),
                'start' => $start,
                'end' => $end,
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Get conversation analytics from Meta API
     *
     * @param  string  $start  Start date (Unix timestamp in seconds)
     * @param  string  $end  End date (Unix timestamp in seconds)
     * @param  string  $granularity  HALF_HOUR, DAY, or MONTH
     * @param  array  $dimensions  conversation_category, conversation_type, country, phone
     */
    public function getConversationAnalytics(
        string $start,
        string $end,
        string $granularity = 'DAY',
        array $dimensions = ['conversation_category', 'conversation_type']
    ): ?array {
        if (! $this->isConfigured()) {
            return null;
        }

        $dimensionsStr = implode(',', $dimensions);

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->get("{$this->apiUrl}/{$this->businessAccountId}", [
                    'fields' => 'conversation_analytics.start('.$start.').end('.$end.').granularity('.$granularity.').dimensions(['.$dimensionsStr.'])',
                ]);

            if ($response->successful()) {
                return $response->json('conversation_analytics.data', []);
            }

            $this->logApiError('Failed to fetch conversation analytics', $response);

            return null;
        } catch (Exception $e) {
            Log::error('WBA: Exception fetching conversation analytics', [
                'error' => $e->getMessage(),
                'start' => $start,
                'end' => $end,
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Get template analytics from Meta API
     *
     * @param  string  $start  Unix timestamp for start date
     * @param  string  $end  Unix timestamp for end date
     * @param  array|null  $templateIds  Array of template IDs to filter
     * @param  string  $granularity  DAILY, HALF_HOUR, or MONTHLY
     * @return array|null Returns array of analytics data or null on failure
     */
    public function getTemplateAnalytics(
        string $start,
        string $end,
        ?array $templateIds = null,
        string $granularity = 'DAILY'
    ): ?array {
        if (! $this->isConfigured()) {
            return null;
        }

        // Build the fields query according to Meta API spec
        // Format: template_analytics.start(<TIMESTAMP>).end(<TIMESTAMP>).granularity(<GRANULARITY>).template_ids(<LIST>).metric_types(<METRICS>)
        $fieldsQuery = sprintf(
            'template_analytics.start(%s).end(%s).granularity(%s)',
            $start,
            $end,
            $granularity
        );

        // Template IDs must be quoted strings in array format: ["id1","id2"]
        if ($templateIds && count($templateIds) > 0) {
            $quotedIds = array_map(fn ($id) => '"'.$id.'"', $templateIds);
            $fieldsQuery .= '.template_ids(['.implode(',', $quotedIds).'])';
        }

        // Add metric types - must be quoted strings in array format
        $fieldsQuery .= '.metric_types(["SENT","DELIVERED","READ","CLICKED"])';

        try {
            Log::debug('WBA: Fetching template analytics', [
                'fields_query' => $fieldsQuery,
                'waba_id' => $this->businessAccountId,
                'tenant_id' => $this->getTenantId(),
            ]);

            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->get("{$this->apiUrl}/{$this->businessAccountId}", [
                    'fields' => $fieldsQuery,
                ]);

            if ($response->successful()) {
                $data = $response->json('template_analytics.data', []);

                Log::debug('WBA: Template analytics response', [
                    'data_count' => count($data),
                    'tenant_id' => $this->getTenantId(),
                ]);

                return $data;
            }

            // Check for specific error about Template Insights not being enabled
            $errorData = $response->json('error', []);
            $errorSubcode = $errorData['error_subcode'] ?? null;

            if ($errorSubcode === 4182004) {
                Log::info('WBA: Template Insights not enabled for this WABA', [
                    'waba_id' => $this->businessAccountId,
                    'tenant_id' => $this->getTenantId(),
                ]);

                // Return special marker to indicate feature not enabled
                return ['_insights_not_enabled' => true];
            }

            $this->logApiError('Failed to fetch template analytics', $response);

            return null;
        } catch (Exception $e) {
            Log::error('WBA: Exception fetching template analytics', [
                'error' => $e->getMessage(),
                'start' => $start,
                'end' => $end,
                'template_ids' => $templateIds,
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Enable Template Analytics for the WhatsApp Business Account
     *
     * This must be called before template analytics can be retrieved.
     * Note: Not available for WABAs in EU, UK, or Japan regions.
     *
     * @return bool True if enabled successfully, false otherwise
     */
    public function enableTemplateAnalytics(): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            Log::info('WBA: Enabling template analytics', [
                'waba_id' => $this->businessAccountId,
                'tenant_id' => $this->getTenantId(),
            ]);

            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->businessAccountId}/template_analytics", [
                    'enable' => true,
                ]);

            if ($response->successful()) {
                Log::info('WBA: Template analytics enabled successfully', [
                    'waba_id' => $this->businessAccountId,
                    'tenant_id' => $this->getTenantId(),
                ]);

                return true;
            }

            $this->logApiError('Failed to enable template analytics', $response);

            return false;
        } catch (Exception $e) {
            Log::error('WBA: Exception enabling template analytics', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return false;
        }
    }

    /**
     * Delete a template from Meta Business Manager
     */
    public function deleteTemplate(string $templateName): bool
    {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->delete("{$this->apiUrl}/{$this->businessAccountId}/message_templates", [
                    'name' => $templateName,
                ]);

            if ($response->successful()) {
                return true;
            }

            $this->logApiError('Failed to delete template', $response);

            return false;
        } catch (Exception $e) {
            Log::error('WBA: Exception deleting template', [
                'error' => $e->getMessage(),
                'template_name' => $templateName,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Log API errors with context
     */
    protected function logApiError(string $message, $response, ?array $payload = null): void
    {
        if (! config('wba.logging.enabled', true)) {
            return;
        }

        $context = [
            'status' => $response->status(),
            'body' => $response->body(),
            'tenant_id' => $this->getTenantId(),
        ];

        if ($payload) {
            $context['payload'] = $payload;
        }

        Log::error("WBA: {$message}", $context);
    }

    /**
     * Get helpful error message based on error code
     */
    protected function getHelpfulErrorMessage(int|string $errorCode, string $errorMessage): string
    {
        return match ((int) $errorCode) {
            100 => str_contains($errorMessage, 'nonexisting field')
                ? __('wba-filament::validation.api.invalid_credentials')
                : $errorMessage,
            190 => __('wba-filament::validation.api.invalid_token'),
            200 => __('wba-filament::validation.api.invalid_credentials'),
            803 => __('wba-filament::validation.api.rate_limited'),
            default => $errorMessage,
        };
    }

    /**
     * Get the access token
     */
    public function getAccessToken(): ?string
    {
        $this->ensureCredentialsLoaded();

        return $this->accessToken;
    }

    /**
     * Get the API URL
     */
    public function getApiUrl(): ?string
    {
        $this->ensureCredentialsLoaded();

        return $this->apiUrl;
    }

    /**
     * Get the phone number ID
     */
    public function getPhoneNumberId(): ?string
    {
        $this->ensureCredentialsLoaded();

        return $this->phoneNumberId;
    }

    /**
     * Get the business account ID
     */
    public function getBusinessAccountId(): ?string
    {
        $this->ensureCredentialsLoaded();

        return $this->businessAccountId;
    }

    /**
     * Get media metadata from Meta servers
     *
     * @return array{url: string, mime_type: string}|null
     */
    public function getMediaUrl(string $mediaId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(15)
                ->get("{$this->apiUrl}/{$mediaId}");

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'url' => $data['url'] ?? null,
                    'mime_type' => $data['mime_type'] ?? null,
                ];
            }

            $this->logApiError('Failed to fetch media URL', $response);

            return null;
        } catch (Exception $e) {
            Log::warning('WBA: Failed to fetch media URL', [
                'media_id' => $mediaId,
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Download media content from Meta servers and return as base64 data URL
     *
     * @return array{data_url: string, mime_type: string}|null
     */
    public function downloadMedia(string $mediaId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            // First get the media URL
            $mediaInfo = $this->getMediaUrl($mediaId);
            if (! $mediaInfo || empty($mediaInfo['url'])) {
                return null;
            }

            // Download the actual media content with authentication
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->get($mediaInfo['url']);

            if ($response->successful()) {
                $content = $response->body();
                $mimeType = $mediaInfo['mime_type'] ?? 'application/octet-stream';
                $base64 = base64_encode($content);

                return [
                    'data_url' => "data:{$mimeType};base64,{$base64}",
                    'mime_type' => $mimeType,
                ];
            }

            Log::warning('WBA: Failed to download media content', [
                'media_id' => $mediaId,
                'status' => $response->status(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        } catch (Exception $e) {
            Log::warning('WBA: Failed to download media', [
                'media_id' => $mediaId,
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Pre-fetch media URLs for multiple media IDs concurrently using Http::pool().
     * Returns a map of mediaId => media URL info, then downloads content concurrently.
     * Results are cached so subsequent getMediaThumbnail() calls hit cache.
     *
     * @param  array<string>  $mediaIds
     * @return array<string, string|null> Map of mediaId => data_url (or null on failure)
     */
    public function prefetchMediaThumbnails(array $mediaIds): array
    {
        if (! $this->isConfigured() || empty($mediaIds)) {
            return [];
        }

        // Filter out already-cached IDs
        $uncachedIds = [];
        $results = [];

        foreach ($mediaIds as $mediaId) {
            $cacheKey = $this->getMediaCacheKey($mediaId);
            $cached = cache()->get($cacheKey);

            if ($cached) {
                $results[$mediaId] = $cached;
            } else {
                $uncachedIds[] = $mediaId;
            }
        }

        if (empty($uncachedIds)) {
            return $results;
        }

        // Step 1: Fetch all media URLs concurrently
        $mediaUrlMap = [];

        try {
            $urlResponses = Http::pool(function (Pool $pool) use ($uncachedIds) {
                $requests = [];
                foreach ($uncachedIds as $mediaId) {
                    $requests[] = $pool->as($mediaId)
                        ->withToken($this->accessToken)
                        ->timeout(15)
                        ->get("{$this->apiUrl}/{$mediaId}");
                }

                return $requests;
            });

            foreach ($uncachedIds as $mediaId) {
                $response = $urlResponses[$mediaId] ?? null;

                if ($response && ! ($response instanceof \Throwable) && $response->successful()) {
                    $data = $response->json();

                    if (! empty($data['url'])) {
                        $mediaUrlMap[$mediaId] = [
                            'url' => $data['url'],
                            'mime_type' => $data['mime_type'] ?? 'application/octet-stream',
                        ];
                    }
                }
            }
        } catch (Exception $e) {
            Log::warning('WBA: Failed to bulk-fetch media URLs', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return $results;
        }

        if (empty($mediaUrlMap)) {
            return $results;
        }

        // Step 2: Download all media content concurrently
        try {
            $downloadResponses = Http::pool(function (Pool $pool) use ($mediaUrlMap) {
                $requests = [];
                foreach ($mediaUrlMap as $mediaId => $info) {
                    $requests[] = $pool->as($mediaId)
                        ->withToken($this->accessToken)
                        ->timeout(30)
                        ->get($info['url']);
                }

                return $requests;
            });

            foreach ($mediaUrlMap as $mediaId => $info) {
                $response = $downloadResponses[$mediaId] ?? null;

                if ($response && ! ($response instanceof \Throwable) && $response->successful()) {
                    $content = $response->body();
                    $mimeType = $info['mime_type'];
                    $dataUrl = 'data:'.$mimeType.';base64,'.base64_encode($content);

                    // Cache for 24 hours
                    cache()->put($this->getMediaCacheKey($mediaId), $dataUrl, now()->addHours(24));
                    $results[$mediaId] = $dataUrl;
                } else {
                    Log::warning('WBA: Failed to download media in bulk', [
                        'media_id' => $mediaId,
                        'tenant_id' => $this->getTenantId(),
                    ]);
                }
            }
        } catch (Exception $e) {
            Log::warning('WBA: Failed to bulk-download media content', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);
        }

        return $results;
    }

    /**
     * Send an interactive menu (buttons or list) using a WbaInteractiveMenu model
     *
     * @param  string  $phone  The recipient phone number
     * @param  WbaInteractiveMenu  $menu  The interactive menu to send
     */
    public function sendInteractiveMenu(string $phone, WbaInteractiveMenu $menu): ?array
    {
        if (! $menu->isActive()) {
            throw new Exception(__('wba-filament::validation.api.menu_not_active'));
        }

        $items = $menu->items;

        if ($items->isEmpty()) {
            throw new Exception(__('wba-filament::validation.api.menu_no_items'));
        }

        if ($menu->isButtonsType()) {
            // Send as reply buttons (max 3)
            $buttons = $items->take(3)->map(fn ($item) => [
                'id' => $item->item_id,
                'title' => $item->title,
            ])->toArray();

            return $this->sendReplyButtons(
                $phone,
                $menu->body_text,
                $buttons,
                $menu->header_text,
                $menu->footer_text
            );
        }

        // Send as list message
        $rows = $items->take(10)->map(fn ($item) => $item->toListRowFormat())->toArray();

        return $this->sendListMessage(
            $phone,
            $menu->body_text,
            $menu->button_text ?? __('wba-filament::interactive_menus.default_button_text'),
            [['rows' => $rows]], // Single section with all rows
            $menu->header_text,
            $menu->footer_text
        );
    }

    /**
     * Upload media for template creation using Meta's Resumable Upload API
     *
     * This is required for creating templates with media headers (IMAGE, DOCUMENT, VIDEO).
     * The returned handle can be used in the template creation payload.
     *
     * @param  string  $filePath  Path to the file to upload
     * @param  string  $mimeType  MIME type of the file (e.g., 'image/jpeg', 'application/pdf')
     * @return string|null The file handle to use in template creation, or null on failure
     *
     * @throws Exception If app_id is not configured or upload fails
     */
    public function uploadMediaForTemplate(string $filePath, string $mimeType): ?string
    {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        if (empty($this->appId)) {
            throw new Exception(__('wba-filament::validation.api.app_id_required'));
        }

        if (! file_exists($filePath)) {
            throw new Exception(__('wba-filament::validation.file.not_found'));
        }

        $fileSize = filesize($filePath);
        $fileName = basename($filePath);

        try {
            // Step 1: Create upload session
            Log::info('WBA: Creating upload session for template media', [
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'mime_type' => $mimeType,
                'tenant_id' => $this->getTenantId(),
            ]);

            $sessionResponse = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->appId}/uploads", [
                    'file_length' => $fileSize,
                    'file_type' => $mimeType,
                    'file_name' => $fileName,
                ]);

            if (! $sessionResponse->successful()) {
                $this->logApiError('Failed to create upload session', $sessionResponse);
                $errorData = $sessionResponse->json();

                throw new Exception(
                    $errorData['error']['message'] ?? __('wba-filament::validation.upload.session_failed')
                );
            }

            $uploadSessionId = $sessionResponse->json('id');
            if (empty($uploadSessionId)) {
                throw new Exception(__('wba-filament::validation.upload.no_session_id'));
            }

            Log::info('WBA: Upload session created', [
                'session_id' => $uploadSessionId,
                'tenant_id' => $this->getTenantId(),
            ]);

            // Step 2: Upload the file
            $fileContent = file_get_contents($filePath);

            $uploadResponse = Http::withToken($this->accessToken)
                ->withHeaders([
                    'file_offset' => 0,
                ])
                ->withBody($fileContent, $mimeType)
                ->timeout(120) // Longer timeout for file upload
                ->post("{$this->apiUrl}/{$uploadSessionId}");

            if (! $uploadResponse->successful()) {
                $this->logApiError('Failed to upload file', $uploadResponse);
                $errorData = $uploadResponse->json();

                throw new Exception(
                    $errorData['error']['message'] ?? __('wba-filament::validation.upload.file_failed')
                );
            }

            $fileHandle = $uploadResponse->json('h');
            if (empty($fileHandle)) {
                throw new Exception(__('wba-filament::validation.upload.no_handle'));
            }

            Log::info('WBA: Media uploaded successfully for template', [
                'handle_prefix' => substr($fileHandle, 0, 20).'...',
                'tenant_id' => $this->getTenantId(),
            ]);

            return $fileHandle;
        } catch (Exception $e) {
            Log::error('WBA: Exception uploading media for template', [
                'error' => $e->getMessage(),
                'file_path' => $filePath,
                'mime_type' => $mimeType,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Upload media from URL for template creation
     *
     * Downloads the file from URL first, then uploads using Resumable Upload API.
     *
     * @param  string  $url  URL of the media file
     * @param  string|null  $mimeType  MIME type (auto-detected if not provided)
     * @return string|null The file handle to use in template creation
     *
     * @throws Exception If download or upload fails
     */
    public function uploadMediaFromUrlForTemplate(string $url, ?string $mimeType = null): ?string
    {
        try {
            // Download the file
            Log::info('WBA: Downloading media from URL for template upload', [
                'url' => $url,
                'tenant_id' => $this->getTenantId(),
            ]);

            $response = Http::timeout(60)->get($url);

            if (! $response->successful()) {
                throw new Exception(__('wba-filament::validation.upload.download_failed'));
            }

            // Auto-detect MIME type from response headers if not provided
            if (empty($mimeType)) {
                $mimeType = $response->header('Content-Type') ?? 'application/octet-stream';
                // Remove charset if present
                $mimeType = explode(';', $mimeType)[0];
            }

            // Create temporary file
            $extension = $this->getExtensionFromMimeType($mimeType);
            $tempPath = sys_get_temp_dir().'/wba_upload_'.uniqid().'.'.$extension;
            file_put_contents($tempPath, $response->body());

            try {
                $handle = $this->uploadMediaForTemplate($tempPath, $mimeType);

                return $handle;
            } finally {
                // Clean up temp file
                if (file_exists($tempPath)) {
                    unlink($tempPath);
                }
            }
        } catch (Exception $e) {
            Log::error('WBA: Exception uploading media from URL for template', [
                'error' => $e->getMessage(),
                'url' => $url,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    /**
     * Get file extension from MIME type
     */
    protected function getExtensionFromMimeType(string $mimeType): string
    {
        return match ($mimeType) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'video/mp4' => 'mp4',
            'video/3gpp' => '3gp',
            default => 'bin',
        };
    }

    /**
     * Check if app_id is configured (required for template media uploads)
     */
    public function hasAppIdConfigured(): bool
    {
        $this->ensureCredentialsLoaded();

        return ! empty($this->appId);
    }

    /**
     * Get the Marketing Messages onboarding status from Meta API.
     *
     * @return array{status: string, time?: string}|string|null
     */
    public function getMarketingMessagesOnboardingStatus(): array|string|null
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->get("{$this->apiUrl}/{$this->businessAccountId}", [
                    'fields' => 'marketing_messages_onboarding_status',
                ]);

            if ($response->successful()) {
                return $response->json('marketing_messages_onboarding_status');
            }

            $this->logApiError('Failed to get MM onboarding status', $response);

            return null;
        } catch (Exception $e) {
            Log::error('WBA: Exception getting MM onboarding status', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Get the Marketing Messages Lite API status from Meta API.
     *
     * @return array{current_status: string}|null
     */
    public function getMarketingMessagesLiteApiStatus(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->get("{$this->apiUrl}/{$this->businessAccountId}", [
                    'fields' => 'marketing_messages_lite_api_status',
                ]);

            if ($response->successful()) {
                return $this->normalizeMarketingMessagesLiteApiStatus(
                    $response->json('marketing_messages_lite_api_status')
                );
            }

            $this->logApiError('Failed to get MM Lite API status', $response);

            return null;
        } catch (Exception $e) {
            Log::error('WBA: Exception getting MM Lite API status', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return null;
        }
    }

    /**
     * Check if Marketing Messages Lite is enabled for this business account.
     */
    public function isMarketingMessagesLiteEnabled(): bool
    {
        return in_array(
            $this->getMarketingMessagesLiteApiStatus()['current_status'] ?? null,
            ['ENABLED', 'ONBOARDED'],
            true,
        );
    }

    /**
     * Normalize MM Lite API status payloads that may be returned as strings or arrays.
     *
     * @return array{current_status: string}|null
     */
    protected function normalizeMarketingMessagesLiteApiStatus(mixed $status): ?array
    {
        if (is_string($status) && $status !== '') {
            return ['current_status' => $status];
        }

        if (! is_array($status)) {
            return null;
        }

        $currentStatus = $status['current_status'] ?? $status['status'] ?? null;

        if (! is_string($currentStatus) || $currentStatus === '') {
            return null;
        }

        return [
            ...$status,
            'current_status' => $currentStatus,
        ];
    }

    /**
     * Send a marketing message via the MM Lite endpoint.
     *
     * Uses POST /{phoneNumberId}/marketing_messages instead of /messages.
     */
    public function sendMarketingMessage(
        string $phone,
        string $templateName,
        string $language,
        array $parameters = [],
        ?array $headerMedia = null,
        array $buttonParameters = []
    ): ?array {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $components = [];

        $headerComponent = $this->buildHeaderComponent($headerMedia);
        if ($headerComponent) {
            $components[] = $headerComponent;
        }

        if (! empty($parameters)) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(
                    fn ($value) => [
                        'type' => 'text',
                        'text' => $this->normalizeTextParameter($value),
                    ],
                    array_values($parameters)
                ),
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language],
            ],
        ];

        if (! empty($buttonParameters)) {
            foreach (array_values($buttonParameters) as $index => $buttonParameter) {
                $buttonComponent = $this->buildButtonComponent($index, $buttonParameter);

                if ($buttonComponent) {
                    $components[] = $buttonComponent;
                }
            }
        }

        if (! empty($components)) {
            $payload['template']['components'] = $components;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(30)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/marketing_messages", $payload);

            if ($response->successful()) {
                return $response->json();
            }

            $this->logApiError('Failed to send marketing message', $response, $payload);

            $errorData = $response->json();
            $errorMessage = $errorData['error']['message'] ?? __('wba-filament::validation.api.connection_failed');
            $errorDetails = $errorData['error']['error_data']['details'] ?? null;

            if ($errorDetails) {
                $errorMessage .= ' - '.$errorDetails;
            }

            throw new Exception($errorMessage);
        } catch (Exception $e) {
            Log::error('WBA: Exception sending marketing message', [
                'error' => $e->getMessage(),
                'phone' => $phone,
                'template' => $templateName,
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }
}
