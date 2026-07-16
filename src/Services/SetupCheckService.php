<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Models\WbaConversation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Runs the guided onboarding checks that power the in-panel Setup page.
 *
 * Every check is defensive: a failing Graph call, a missing table or a
 * misconfigured queue must never throw — it is reported as a status instead.
 */
class SetupCheckService
{
    public const CACHE_KEY = 'wba_setup_checks';

    /**
     * How long check results stay cached, in seconds.
     */
    public const CACHE_TTL = 60;

    public function __construct(protected MetaApiClient $client) {}

    /**
     * Run all checks and cache the result briefly.
     *
     * @return array<string, mixed>
     */
    public function run(): array
    {
        $results = [
            'ran_at' => now()->toIso8601String(),
            'simulated' => $this->isSimulated(),
            'credentials' => $this->checkCredentials(),
            'webhook' => $this->checkWebhook(),
            'queue' => $this->checkQueue(),
        ];

        try {
            cache()->put(static::CACHE_KEY, $results, static::CACHE_TTL);
        } catch (Throwable) {
            // Caching is best-effort only.
        }

        return $results;
    }

    /**
     * Return the most recent cached results, if any.
     *
     * @return array<string, mixed>|null
     */
    public function cached(): ?array
    {
        try {
            return cache()->get(static::CACHE_KEY);
        } catch (Throwable) {
            return null;
        }
    }

    public function isSimulated(): bool
    {
        return (bool) config('wba.simulate', false);
    }

    /**
     * Per-credential connection status with live Graph checks.
     *
     * @return array<string, array{status: string, message: string, hint: string|null, simulated: bool}>
     */
    public function checkCredentials(): array
    {
        $results = [];
        $simulated = $this->isSimulated();

        $apiUrl = $this->client->getApiUrl() ?: 'https://graph.facebook.com/v24.0';
        $token = $this->client->getAccessToken();
        $wabaId = $this->client->getBusinessAccountId();
        $phoneId = $this->client->getPhoneNumberId();

        // App ID is only needed for template media uploads, so a missing value
        // is a warning rather than a failure. There is no cheap Graph call to
        // verify it with a WhatsApp user token, so this is a config-only check.
        $appIdSet = $this->client->hasAppIdConfigured();
        $results['app_id'] = $this->result(
            $appIdSet ? 'ok' : 'warning',
            $appIdSet
                ? __('wba-filament::setup.credentials.app_id_set')
                : __('wba-filament::setup.credentials.app_id_missing'),
            simulated: false,
        );

        // Access token: cheapest possible Graph call.
        if (empty($token)) {
            $results['access_token'] = $this->result('missing', __('wba-filament::setup.credentials.access_token_missing'));
        } else {
            $results['access_token'] = $this->liveCheck(
                fn () => Http::withToken($token)->timeout(10)->get("{$apiUrl}/me", ['fields' => 'id']),
                fn (array $data) => __('wba-filament::setup.credentials.access_token_ok'),
                simulated: $simulated,
            );
        }

        // WhatsApp Business Account ID. Requesting message_template_namespace
        // is deliberate: it exists on WABA nodes but NOT on Business portfolio
        // nodes, so it exposes the common WABA-id-vs-portfolio-id mix-up.
        if (empty($wabaId)) {
            $results['business_account_id'] = $this->result('missing', __('wba-filament::setup.credentials.business_account_id_missing'));
        } elseif (empty($token)) {
            $results['business_account_id'] = $this->result('not_checked', __('wba-filament::setup.credentials.needs_token'));
        } else {
            $results['business_account_id'] = $this->liveCheck(
                fn () => Http::withToken($token)->timeout(10)->get("{$apiUrl}/{$wabaId}", [
                    'fields' => 'id,name,message_template_namespace',
                ]),
                fn (array $data) => __('wba-filament::setup.credentials.business_account_id_ok', [
                    'name' => $data['name'] ?? $wabaId,
                ]),
                hintResolver: function (array $error): ?string {
                    $message = strtolower((string) ($error['message'] ?? ''));

                    if (str_contains($message, 'nonexisting field') || str_contains($message, 'unsupported get request')) {
                        return __('wba-filament::setup.hints.waba_portfolio_mixup');
                    }

                    return null;
                },
                simulated: $simulated,
            );
        }

        // Phone number ID.
        if (empty($phoneId)) {
            $results['phone_number_id'] = $this->result('missing', __('wba-filament::setup.credentials.phone_number_id_missing'));
        } elseif (empty($token)) {
            $results['phone_number_id'] = $this->result('not_checked', __('wba-filament::setup.credentials.needs_token'));
        } else {
            $results['phone_number_id'] = $this->liveCheck(
                fn () => Http::withToken($token)->timeout(10)->get("{$apiUrl}/{$phoneId}", [
                    'fields' => 'id,display_phone_number,verified_name',
                ]),
                fn (array $data) => __('wba-filament::setup.credentials.phone_number_id_ok', [
                    'number' => $data['display_phone_number'] ?? $phoneId,
                ]),
                simulated: $simulated,
            );
        }

        return $results;
    }

    /**
     * Webhook configuration status: callback URL, verify token, last event.
     *
     * @return array<string, mixed>
     */
    public function checkWebhook(): array
    {
        return [
            'enabled' => (bool) config('wba.webhook.enabled', true),
            'url' => $this->webhookUrl(),
            'verify_token_set' => filled(config('wba.webhook.verify_token')),
            'last_event_at' => $this->lastWebhookEventAt(),
        ];
    }

    /**
     * The exact callback URL to paste into the Meta App dashboard.
     */
    public function webhookUrl(): ?string
    {
        if (! config('wba.webhook.enabled', true)) {
            return null;
        }

        try {
            if (Route::has('wba.webhook.verify')) {
                return route('wba.webhook.verify');
            }
        } catch (Throwable) {
            // Fall through to manual URL building.
        }

        try {
            $prefix = trim((string) config('wba.webhook.prefix', 'api/wba'), '/');

            return url($prefix.'/webhook');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Timestamp of the most recent inbound webhook event we persisted.
     */
    public function lastWebhookEventAt(): ?string
    {
        try {
            $value = WbaConversation::query()
                ->incoming()
                ->max('created_at');

            return $value ? (string) $value : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Queue worker health. Never throws.
     *
     * @return array{driver: string, status: string, message: string, stale_jobs: int|null}
     */
    public function checkQueue(): array
    {
        $driver = (string) config('queue.default', 'sync');

        try {
            if ($driver === 'sync') {
                return [
                    'driver' => $driver,
                    'status' => 'warning',
                    'message' => __('wba-filament::setup.queue.sync_warning'),
                    'stale_jobs' => null,
                ];
            }

            if ($driver === 'database') {
                $connection = config("queue.connections.{$driver}.connection");
                $table = config("queue.connections.{$driver}.table", 'jobs');

                $stale = DB::connection($connection)
                    ->table($table)
                    ->whereNull('reserved_at')
                    ->where('available_at', '<=', now()->subMinutes(2)->getTimestamp())
                    ->count();

                if ($stale > 0) {
                    return [
                        'driver' => $driver,
                        'status' => 'warning',
                        'message' => __('wba-filament::setup.queue.database_stale', ['count' => $stale]),
                        'stale_jobs' => $stale,
                    ];
                }

                return [
                    'driver' => $driver,
                    'status' => 'ok',
                    'message' => __('wba-filament::setup.queue.database_ok'),
                    'stale_jobs' => 0,
                ];
            }

            return [
                'driver' => $driver,
                'status' => 'info',
                'message' => __('wba-filament::setup.queue.info', ['driver' => $driver]),
                'stale_jobs' => null,
            ];
        } catch (Throwable $e) {
            return [
                'driver' => $driver,
                'status' => 'unknown',
                'message' => __('wba-filament::setup.queue.unknown'),
                'stale_jobs' => null,
            ];
        }
    }

    /**
     * Execute a Graph call defensively and normalise the outcome.
     *
     * @param  callable(): \Illuminate\Http\Client\Response  $request
     * @param  callable(array<string, mixed>): string  $successMessage
     * @param  (callable(array<string, mixed>): (string|null))|null  $hintResolver
     * @return array{status: string, message: string, hint: string|null, simulated: bool}
     */
    protected function liveCheck(
        callable $request,
        callable $successMessage,
        ?callable $hintResolver = null,
        bool $simulated = false,
    ): array {
        try {
            $response = $request();

            if ($response->successful()) {
                return $this->result('ok', $successMessage($response->json() ?? []), simulated: $simulated);
            }

            $error = $response->json('error') ?? [];
            $message = $error['message'] ?? __('wba-filament::setup.credentials.check_failed');
            $hint = $hintResolver ? $hintResolver($error) : null;

            return $this->result('failed', $message, $hint, $simulated);
        } catch (Throwable $e) {
            return $this->result('failed', __('wba-filament::setup.credentials.connection_error'), simulated: $simulated);
        }
    }

    /**
     * @return array{status: string, message: string, hint: string|null, simulated: bool}
     */
    protected function result(string $status, string $message, ?string $hint = null, bool $simulated = false): array
    {
        return [
            'status' => $status,
            'message' => $message,
            'hint' => $hint,
            'simulated' => $simulated,
        ];
    }
}
