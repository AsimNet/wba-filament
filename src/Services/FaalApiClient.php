<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Concerns\HasTenantSupport;
use Asimnet\WbaFilament\Concerns\NormalizesWebhookEvents;
use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FaalApiClient implements WbaProviderClient
{
    use HasTenantSupport;
    use NormalizesWebhookEvents;

    protected const DEFAULT_BASE_URL = 'https://chat.faal-wa.sa/api';

    protected string $apiUrl = self::DEFAULT_BASE_URL;

    protected ?string $bearerToken = null;

    protected ?string $templateNamespace = null;

    protected bool $isConfigured = false;

    protected bool $credentialsLoaded = false;

    protected ?WbaConnection $connection = null;

    /**
     * Bind this client to a specific connection, sourcing credentials from it.
     *
     * Falls back to config/tenant defaults for any value the connection omits.
     *
     * Credential resolution is deferred (see {@see self::ensureCredentialsLoaded()}):
     * binding a connection only marks the cached credentials stale. The webhook
     * path (verify + parse) never reads a credential property, so a status-only
     * webhook never triggers the connection's `encrypted:array` credential
     * decrypt — only an actual API call does.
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

    protected function loadCredentials(): void
    {
        $connectionCredentials = $this->getConnectionCredentials();
        $tenantCredentials = $this->connection instanceof WbaConnection
            ? []
            : $this->getFaalTenantCredentials();

        $this->apiUrl = rtrim((string) (
            $connectionCredentials['base_url']
            ?? $connectionCredentials['api_url']
            ?? $tenantCredentials['api_url']
            ?? config('wba.faal.api_url')
            ?? config('wba.faal.base_url')
            ?? self::DEFAULT_BASE_URL
        ), '/');

        $this->bearerToken = $connectionCredentials['bearer_token']
            ?? $tenantCredentials['bearer_token']
            ?? config('wba.faal.bearer_token')
            ?? config('wba.faal.access_token')
            ?? config('wba.faal.api_key');

        $this->templateNamespace = $connectionCredentials['template_namespace']
            ?? $tenantCredentials['template_namespace']
            ?? config('wba.faal.template_namespace')
            ?? config('wba.faal.namespace');

        if (is_string($this->bearerToken)) {
            $this->bearerToken = preg_replace('/^Bearer\s+/i', '', $this->bearerToken);
        }

        $this->isConfigured = ! empty($this->bearerToken);

        $this->credentialsLoaded = true;

        if (! $this->isConfigured && config('wba.logging.enabled', true)) {
            Log::warning('WBA Faal: API credentials not configured', [
                'bearer_token_set' => ! empty($this->bearerToken),
                'tenant_id' => $this->getTenantId(),
            ]);
        }
    }

    /**
     * Resolve Faal credentials from the bound connection, when present.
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

    protected function getFaalTenantCredentials(): array
    {
        if (! config('wba.tenant.enabled', true)) {
            return $this->getFaalBroadcastSenderCredentials();
        }

        try {
            $settingsClass = config('wba.tenant.settings_class');

            if (! $settingsClass || ! class_exists($settingsClass)) {
                return $this->getFaalBroadcastSenderCredentials();
            }

            $settings = app($settingsClass);

            $credentials = [
                'api_url' => $settings->faalWhatsappApiUrl ?? $settings->whatsappFaalApiUrl ?? null,
                'bearer_token' => $settings->faalWhatsappBearerToken ?? $settings->whatsappFaalBearerToken ?? null,
                'template_namespace' => $settings->faalWhatsappTemplateNamespace ?? $settings->whatsappFaalTemplateNamespace ?? null,
            ];

            $credentials = array_filter($credentials);

            return $credentials ?: $this->getFaalBroadcastSenderCredentials();
        } catch (Exception $e) {
            Log::warning('WBA Faal: Failed to load tenant credentials', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    protected function getFaalBroadcastSenderCredentials(): array
    {
        $senderModel = 'App\\Models\\BroadcastChannelSender';

        if (! class_exists($senderModel)) {
            return [];
        }

        try {
            $sender = $senderModel::query()
                ->where('driver', 'faal_whatsapp')
                ->active()
                ->default()
                ->first();

            if (! $sender) {
                $sender = $senderModel::query()
                    ->where('driver', 'faal_whatsapp')
                    ->active()
                    ->first();
            }

            if (! $sender) {
                return [];
            }

            $metadata = $sender->metadata ?? [];

            return array_filter([
                'api_url' => $metadata['base_url']
                    ?? $metadata['api_url']
                    ?? $metadata['provider_url']
                    ?? $sender->getProviderUrl(),
                'bearer_token' => $metadata['bearer_token']
                    ?? $metadata['access_token']
                    ?? $metadata['api_key']
                    ?? null,
                'template_namespace' => $metadata['template_namespace']
                    ?? $metadata['namespace']
                    ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('WBA Faal: Failed to load broadcast sender credentials', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    public function getName(): string
    {
        return 'faal';
    }

    public function isConfigured(): bool
    {
        $this->ensureCredentialsLoaded();

        return $this->isConfigured;
    }

    /**
     * Feature support for the Faal WhatsApp provider.
     *
     * Faal sends free-form text via a resolved subscriber `user_ns`, sends
     * approved templates with header/body/button params, lists templates, and
     * resolves phone numbers to subscribers. It has no Meta MM Lite endpoint.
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
            'marketing_mm_lite' => false,
            'subscriber_lookup' => true,
        ];
    }

    /**
     * Verify an incoming Faal webhook request.
     *
     * TODO(faal-webhook): confirm Faal's actual signing scheme with Faal. Faal's
     * OpenAPI only documents *registering* an inbound webhook URL (hook_uid,
     * sub_flow_ns, url) — it does NOT document how Faal authenticates the
     * callbacks it then POSTs. Until confirmed this is a permissive-but-documented
     * shared-secret check:
     *   - if the connection defines a `webhook_secret`/`webhook_verify_token`, the
     *     request must echo it in an `X-Faal-Token`/`X-Webhook-Token`/`Authorization`
     *     header or a `token` query param (constant-time compared); otherwise it
     *     is rejected;
     *   - if no secret is configured the request is accepted (turnkey dev path).
     */
    public function verifyWebhook(Request $request): bool
    {
        $secret = $this->webhookSecret();

        if (empty($secret)) {
            return true;
        }

        $provided = $request->header('X-Faal-Token')
            ?? $request->header('X-Webhook-Token')
            ?? $this->bearerFromHeader($request->header('Authorization'))
            ?? $request->query('token');

        if (! is_string($provided) || $provided === '') {
            return false;
        }

        return hash_equals((string) $secret, $provided);
    }

    /**
     * Parse a Faal webhook request into canonical, provider-agnostic events.
     *
     * TODO(faal-webhook): confirm the exact payload with Faal. This is a
     * BEST-EFFORT normalizer derived from Faal's documented shapes — its
     * delivery-receipt webhook body is UNDOCUMENTED:
     *   - DELIVERY STATUS: Faal's dashboard exposes `is_delivered` where
     *     1 = delivered, 2 = failed (0/absent = sent/pending). We map that onto a
     *     status event keyed by the message id (`message_id`/`mid`/`id`). Read
     *     receipts are mapped from an `is_read`/`read` truthy flag when present.
     *   - INBOUND: Faal's `ChatMsg` shape is `{type: in|out|agent, msg_type,
     *     content, sender_id, ts}`; `type === 'in'` (or a Meta-like `messages[]`)
     *     becomes an inbound event.
     * The parser accepts a single event object, a `{data: [...]}` wrapper, or a
     * bare list so it tolerates whichever envelope Faal actually sends.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseWebhook(Request $request): array
    {
        $events = [];

        foreach ($this->extractFaalEntries($request->all()) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            if ($event = $this->parseFaalEvent($entry)) {
                $events[] = $event;
            }
        }

        return $events;
    }

    /**
     * Pull the list of raw Faal event entries out of whatever envelope arrived.
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, mixed>
     */
    protected function extractFaalEntries(array $payload): array
    {
        if (isset($payload['data']) && is_array($payload['data'])) {
            return array_is_list($payload['data']) ? $payload['data'] : [$payload['data']];
        }

        if (isset($payload['messages']) && is_array($payload['messages'])) {
            return $payload['messages'];
        }

        if (isset($payload['events']) && is_array($payload['events'])) {
            return $payload['events'];
        }

        if (array_is_list($payload)) {
            return $payload;
        }

        return $payload === [] ? [] : [$payload];
    }

    /**
     * Normalize a single raw Faal entry into a canonical event.
     *
     * TODO(faal-webhook): confirm field names with Faal.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>|null
     */
    protected function parseFaalEvent(array $entry): ?array
    {
        $wamid = $entry['message_id']
            ?? $entry['mid']
            ?? $entry['waba_message_id']
            ?? $entry['id']
            ?? null;

        $type = strtolower((string) ($entry['type'] ?? ''));

        // Inbound: Faal ChatMsg `type === 'in'`, or an explicit inbound marker.
        if ($type === 'in' || $type === 'inbound' || ($entry['direction'] ?? null) === 'incoming') {
            return $this->makeEvent('inbound', [
                'wamid' => $wamid,
                'phone' => $entry['phone'] ?? $entry['sender_id'] ?? $entry['user_id'] ?? null,
                'contact_name' => $entry['name'] ?? $entry['contact_name'] ?? null,
                'message_type' => $entry['msg_type'] ?? 'text',
                'body' => $entry['content'] ?? ($entry['payload']['text'] ?? null),
            ], $entry);
        }

        // Delivery status: Faal exposes is_delivered (1 = delivered, 2 = failed).
        $status = $this->mapFaalDeliveryStatus($entry);

        if ($status === null || $wamid === null) {
            return null;
        }

        return $this->makeEvent('status', [
            'wamid' => $wamid,
            'status' => $status,
            'code' => $entry['error_code'] ?? $entry['failure_code'] ?? null,
            'reason' => $entry['error'] ?? $entry['error_message'] ?? $entry['reason'] ?? null,
            'phone' => $entry['phone'] ?? $entry['user_id'] ?? null,
        ], $entry);
    }

    /**
     * Map a Faal delivery-status entry to a canonical status string.
     *
     * TODO(faal-webhook): confirm with Faal. Faal's dashboard semantics:
     * is_delivered 1 = delivered, 2 = failed. A truthy `is_read`/`read` maps to
     * read; an explicit string `status` is honoured as a fallback.
     */
    protected function mapFaalDeliveryStatus(array $entry): ?string
    {
        if (! empty($entry['is_read']) || ! empty($entry['read'])) {
            return 'read';
        }

        if (array_key_exists('is_delivered', $entry)) {
            return match ((int) $entry['is_delivered']) {
                1 => 'delivered',
                2 => 'failed',
                default => 'sent',
            };
        }

        $status = strtolower((string) ($entry['status'] ?? $entry['delivery_status'] ?? ''));

        return in_array($status, ['sent', 'delivered', 'read', 'failed'], true) ? $status : null;
    }

    /**
     * Resolve the webhook shared secret from the connection.
     */
    protected function webhookSecret(): ?string
    {
        if (! $this->connection instanceof WbaConnection) {
            return config('wba.webhook.secret') ?: null;
        }

        return $this->connection->webhook_secret
            ?: $this->connection->webhook_verify_token
            ?: null;
    }

    /**
     * Extract the bearer token from an Authorization header, if present.
     */
    protected function bearerFromHeader(?string $header): ?string
    {
        if (! is_string($header) || ! preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return null;
        }

        return trim($matches[1]);
    }

    public function getApiUrl(): string
    {
        $this->ensureCredentialsLoaded();

        return $this->apiUrl;
    }

    public function getBearerToken(): ?string
    {
        $this->ensureCredentialsLoaded();

        return $this->bearerToken;
    }

    /**
     * Fetch approved WhatsApp templates from Faal.
     */
    public function getApprovedTemplates(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        return Cache::remember($this->getTenantCacheKey('faal_templates'), config('wba.cache.ttl', 3600), function () {
            $response = $this->request('POST', '/whatsapp-template/list', [], 30, [
                'limit' => 100,
                'page' => 1,
            ]);

            $templates = $response['data'] ?? $response['templates'] ?? $response['items'] ?? null;

            if (! is_array($templates)) {
                throw new Exception('Faal WhatsApp template list response is missing data/templates/items array.');
            }

            return array_values(array_filter($templates, function ($template) {
                $status = strtoupper((string) ($template['status'] ?? $template['review_status'] ?? 'APPROVED'));

                return $status === 'APPROVED';
            }));
        });
    }

    /**
     * @return array<string, string>
     */
    public function getTemplateOptions(): array
    {
        try {
            $options = [];

            foreach ($this->getApprovedTemplates() as $template) {
                $name = $template['name'] ?? null;
                $language = $template['language'] ?? $template['lang'] ?? 'ar';
                $namespace = $template['namespace'] ?? null;
                $status = $template['status'] ?? 'APPROVED';

                if (! $name) {
                    continue;
                }

                $key = "{$name}|{$language}";
                $label = "{$name} ({$language}) [{$status}]";

                if ($namespace) {
                    $label .= " - {$namespace}";
                }

                $options[$key] = $label;
            }

            return $options;
        } catch (Exception $e) {
            Log::error('WBA Faal: failed to get template options', [
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            return [];
        }
    }

    /**
     * Send a Faal free-form text message. Faal requires user_ns for this endpoint;
     * phone numbers are resolved through /subscribers before sending.
     */
    public function sendTextMessage(string $userNsOrPhone, string $content, ?bool $previewUrl = null): array
    {
        if (trim($content) === '') {
            throw new Exception('Faal WhatsApp text content is required.');
        }

        return $this->normalizeSendResponse($this->request('POST', '/subscriber/send-text', [
            'user_ns' => $this->resolveUserNs($userNsOrPhone),
            'content' => $content,
        ]));
    }

    /**
     * Send an approved template through Faal.
     */
    public function sendTemplateMessage(
        string $phone,
        string $templateName,
        string $language = 'ar',
        array $bodyParams = [],
        ?array $headerParams = null,
        array $buttonParams = [],
    ): array {
        if (trim($templateName) === '') {
            throw new Exception('Faal WhatsApp template name is required.');
        }

        return $this->normalizeSendResponse($this->request('POST', '/subscriber/send-whatsapp-template-by-user-id', [
            'user_id' => $this->formatUserId($phone),
            'create_if_not_found' => 'yes',
            'content' => [
                'namespace' => $this->resolveTemplateNamespace($templateName, $language),
                'name' => $templateName,
                'lang' => $language,
                'params' => $this->buildTemplateParamsForTemplate($templateName, $language, $bodyParams, $headerParams ?? [], $buttonParams),
            ],
        ]));
    }

    protected function normalizeSendResponse(array $response): array
    {
        if (($response['status'] ?? null) === 'ok') {
            $response['success'] = true;

            if (empty($response['message_id']) && empty($response['messages'])) {
                $response['message_id'] = 'faal-'.(string) str()->uuid();
            }
        }

        return $response;
    }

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
            $response = $this->request('GET', '/subscribers', [], 10, [
                'limit' => 1,
                'page' => 1,
            ]);

            return [
                'success' => true,
                'message' => __('Faal WhatsApp connection successful'),
                'details' => [
                    'has_data' => ! empty($response['data']),
                ],
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('Faal WhatsApp connection failed'),
                'details' => ['error' => $e->getMessage()],
            ];
        }
    }

    public function clearTemplateCache(): void
    {
        Cache::forget($this->getTenantCacheKey('faal_templates'));
    }

    protected function request(string $method, string $path, array $payload = [], int $timeout = 30, array $query = []): array
    {
        if (! $this->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $url = $this->apiUrl.'/'.ltrim($path, '/');

        try {
            $pendingRequest = Http::withToken((string) $this->bearerToken)
                ->acceptJson()
                ->asJson()
                ->timeout($timeout);

            $response = match (strtoupper($method)) {
                'GET' => $pendingRequest->get($url, $query),
                default => $pendingRequest->withOptions(['query' => $query])->send(strtoupper($method), $url, [
                    'json' => $payload,
                ]),
            };

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            Log::error('WBA Faal: API request failed', [
                'method' => strtoupper($method),
                'path' => $path,
                'status_code' => $response->status(),
                'error_body' => $response->body(),
                'tenant_id' => $this->getTenantId(),
            ]);

            throw new Exception("Faal WhatsApp API error: HTTP {$response->status()} - {$response->body()}");
        } catch (Exception $e) {
            Log::error('WBA Faal: API exception', [
                'method' => strtoupper($method),
                'path' => $path,
                'error' => $e->getMessage(),
                'tenant_id' => $this->getTenantId(),
            ]);

            throw $e;
        }
    }

    protected function resolveTemplateNamespace(string $templateName, string $language): string
    {
        $this->ensureCredentialsLoaded();

        if ($this->templateNamespace) {
            return $this->templateNamespace;
        }

        $syncedNamespace = $this->resolveNamespaceFromSyncedTemplate($templateName, $language);

        if ($syncedNamespace !== null) {
            return $syncedNamespace;
        }

        foreach ($this->getApprovedTemplates() as $template) {
            $sameName = ($template['name'] ?? null) === $templateName;
            $sameLanguage = ($template['language'] ?? $template['lang'] ?? 'ar') === $language;

            if ($sameName && $sameLanguage && ! empty($template['namespace'])) {
                return $template['namespace'];
            }
        }

        throw new Exception("Faal WhatsApp template namespace not found for {$templateName} ({$language}). Configure wba.faal.template_namespace or sync/list templates first.");
    }

    /**
     * Resolve the template namespace from the locally synced {@see WbaTemplate}
     * (its {@see TemplateSyncService::syncProviderTemplate()}-stored
     * `example_data['namespace']`), avoiding a `/whatsapp-template/list` call.
     *
     * Returns null when no synced template exists, no namespace is stored, or
     * the templates table is unavailable (e.g. no DB) — the caller then falls
     * back to the live list scan.
     */
    protected function resolveNamespaceFromSyncedTemplate(string $templateName, string $language): ?string
    {
        try {
            $template = WbaTemplate::query()
                ->where('meta_template_name', $templateName)
                ->where('language', $language)
                ->first();
        } catch (\Throwable) {
            return null;
        }

        $namespace = $template?->example_data['namespace'] ?? null;

        return is_string($namespace) && $namespace !== '' ? $namespace : null;
    }

    protected function buildTemplateParams(array $bodyParams, array $headerParams, array $buttonParams): array
    {
        $params = [];

        foreach ($bodyParams as $key => $value) {
            $params[is_string($key) ? $key : 'BODY_{{'.($key + 1).'}}'] = $value;
        }

        foreach ($headerParams as $key => $value) {
            $params[is_string($key) ? $key : 'HEADER_IMAGE'] = $value;
        }

        foreach ($buttonParams as $key => $value) {
            $params[is_string($key) ? $key : 'QUICK_REPLY_'.($key + 1)] = $value;
        }

        return $params;
    }

    /**
     * Build Faal template params from the synced {@see WbaTemplate} instead of a
     * live `/whatsapp-template/list` call.
     *
     * P3 persists `variable_map` keyed by the Faal `params[].label` (e.g. CODE).
     * Body params are mapped onto those labels in order. String-keyed body params
     * are passed through verbatim. If no synced template (or no usable
     * variable_map) is found, falls back to the positional/label heuristic in
     * {@see self::buildTemplateParams()} — no network call is made on the send
     * path.
     */
    protected function buildTemplateParamsForTemplate(string $templateName, string $language, array $bodyParams, array $headerParams, array $buttonParams): array
    {
        $labels = $this->resolveBodyParamLabelsFromSyncedTemplate($templateName, $language);

        if ($labels !== [] && $bodyParams !== []) {
            $params = $this->mapBodyParamsOntoLabels($bodyParams, $labels);

            foreach ($headerParams as $key => $value) {
                $params[is_string($key) ? $key : 'HEADER_IMAGE'] = $value;
            }

            foreach ($buttonParams as $key => $value) {
                $params[is_string($key) ? $key : 'QUICK_REPLY_'.($key + 1)] = $value;
            }

            return $params;
        }

        return $this->buildTemplateParams($bodyParams, $headerParams, $buttonParams);
    }

    /**
     * Resolve the ordered body-param labels for a template from its synced
     * variable_map (body/header sources), without hitting the provider API.
     *
     * @return array<int, string>
     */
    protected function resolveBodyParamLabelsFromSyncedTemplate(string $templateName, string $language): array
    {
        try {
            $template = WbaTemplate::query()
                ->where('meta_template_name', $templateName)
                ->where('language', $language)
                ->first();
        } catch (\Throwable) {
            // No templates table / DB available → fall back to positional labels.
            return [];
        }

        $variableMap = $template?->variable_map;

        if (! is_array($variableMap) || $variableMap === []) {
            return [];
        }

        return collect($variableMap)
            ->filter(fn ($meta) => ! in_array(($meta['source'] ?? 'body'), ['button'], true))
            ->keys()
            ->map(fn ($key): string => (string) $key)
            ->values()
            ->all();
    }

    /**
     * Map ordered body param values onto label keys.
     *
     * String-keyed entries are kept verbatim; numerically-keyed values are
     * assigned to the labels in order.
     *
     * @param  array<int|string, mixed>  $bodyParams
     * @param  array<int, string>  $labels
     * @return array<string, mixed>
     */
    protected function mapBodyParamsOntoLabels(array $bodyParams, array $labels): array
    {
        $params = [];
        $positional = [];

        foreach ($bodyParams as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;

                continue;
            }

            $positional[] = $value;
        }

        foreach (array_values($positional) as $index => $value) {
            $label = $labels[$index] ?? null;

            if ($label === null) {
                $params['BODY_{{'.($index + 1).'}}'] = $value;

                continue;
            }

            $params[$label] = $value;
        }

        return $params;
    }

    protected function resolveUserNs(string $userNsOrPhone): string
    {
        if (preg_match('/^f\d+u\d+$/', $userNsOrPhone)) {
            return $userNsOrPhone;
        }

        $phone = $this->formatUserId($userNsOrPhone);

        if (! config('wba.cache.enabled', true)) {
            return $this->lookupUserNs($phone);
        }

        return Cache::remember(
            $this->getTenantCacheKey('faal_user_ns_'.$phone),
            config('wba.cache.ttl', 3600),
            fn (): string => $this->lookupUserNs($phone),
        );
    }

    /**
     * Resolve a subscriber `user_ns` from Faal by issuing the `/subscribers`
     * lookup for the already-formatted phone number.
     */
    protected function lookupUserNs(string $phone): string
    {
        $response = $this->request('GET', '/subscribers', [], 15, [
            'phone' => $phone,
            'limit' => 10,
            'page' => 1,
        ]);

        foreach ($response['data'] ?? [] as $subscriber) {
            $subscriberUserId = $this->formatUserId((string) ($subscriber['user_id'] ?? ''));
            $subscriberPhone = $this->formatUserId((string) ($subscriber['phone'] ?? ''));

            if (($subscriberUserId === $phone || $subscriberPhone === $phone) && ! empty($subscriber['user_ns'])) {
                return $subscriber['user_ns'];
            }
        }

        throw new Exception("Faal WhatsApp subscriber not found for phone {$phone}.");
    }

    protected function formatUserId(string $userId): string
    {
        $digits = preg_replace('/\D+/', '', $userId) ?: '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $countryCode = match (config('wba.phone.default_country', 'SA')) {
                'AE' => '971',
                'EG' => '20',
                default => '966',
            };

            return $countryCode.substr($digits, 1);
        }

        return $digits;
    }
}
