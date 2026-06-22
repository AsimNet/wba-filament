<?php

namespace Asimnet\WbaFilament\Http\Controllers;

use Asimnet\WbaFilament\Jobs\ProcessWbaWebhookJob;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/**
 * Receives provider webhooks — the ONLY source of delivery truth (provider REST
 * APIs never expose delivery status). Verification and parsing are delegated to
 * the connection's provider client; the controller responds 200 fast and hands
 * the raw payload to {@see ProcessWbaWebhookJob}.
 *
 * Two route shapes are supported:
 *   - connection-scoped `/{prefix}/webhook/{connection}` (preferred): resolves a
 *     {@see WbaConnection} and uses its provider for verify/parse;
 *   - legacy non-scoped `/{prefix}/webhook` (back-compat): uses the manager's
 *     default provider and the config-level verify token/secret.
 */
class WebhookController extends Controller
{
    public function __construct(
        protected WbaProviderManager $providerManager,
    ) {}

    /**
     * Handle the GET hub-challenge verification (non-scoped, config token).
     */
    public function verify(Request $request): Response
    {
        return $this->challenge($request, config('wba.webhook.verify_token'));
    }

    /**
     * Handle the GET hub-challenge verification for a specific connection.
     */
    public function verifyConnection(Request $request, string $connection): Response
    {
        $model = $this->resolveConnection($connection);

        if (! $model) {
            return response('Unknown connection', 404);
        }

        $token = $model->webhook_verify_token ?: config('wba.webhook.verify_token');

        return $this->challenge($request, $token);
    }

    /**
     * Handle an incoming webhook on the legacy non-scoped route.
     */
    public function handle(Request $request): Response
    {
        $client = $this->providerManager->default();

        if (! $client->verifyWebhook($request)) {
            Log::warning('WBA Webhook invalid signature');

            return response('Invalid signature', 403);
        }

        $this->dispatchJob($request, null);

        return response('OK', 200);
    }

    /**
     * Handle an incoming webhook scoped to a specific connection.
     */
    public function handleConnection(Request $request, string $connection): Response
    {
        $model = $this->resolveConnection($connection);

        if (! $model) {
            return response('Unknown connection', 404);
        }

        $client = $this->providerManager->forConnection($model);

        if (! $client->verifyWebhook($request)) {
            Log::warning('WBA Webhook invalid signature', ['connection_id' => $model->getKey()]);

            return response('Invalid signature', 403);
        }

        $this->dispatchJob($request, $model->getKey());

        return response('OK', 200);
    }

    /**
     * Respond to Meta's GET hub challenge against the expected verify token.
     */
    protected function challenge(Request $request, ?string $expectedToken): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $expectedToken !== null && $token === $expectedToken) {
            Log::info('WBA Webhook verified successfully');

            return response((string) $challenge, 200);
        }

        Log::warning('WBA Webhook verification failed', [
            'mode' => $mode,
            'token_match' => $token === $expectedToken,
        ]);

        return response('Verification failed', 403);
    }

    /**
     * Resolve an active connection by route key (id), or null when unknown/inactive.
     */
    protected function resolveConnection(string $connection): ?WbaConnection
    {
        return WbaConnection::query()
            ->whereKey($connection)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Dispatch the processing job with a spread-out delay to absorb floods.
     */
    protected function dispatchJob(Request $request, int|string|null $connectionId): void
    {
        $tenantId = function_exists('tenant') && tenant() ? tenant()->id : null;

        $maxDelay = (int) config('wba.webhook.delay', 60);
        $delay = $maxDelay > 0 ? random_int(0, $maxDelay) : 0;

        ProcessWbaWebhookJob::dispatch(
            $request->all(),
            $tenantId,
            $connectionId !== null ? (int) $connectionId : null,
        )->delay(now()->addSeconds($delay));
    }
}
