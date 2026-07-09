<?php

namespace Asimnet\WbaFilament\Http\Controllers;

use Asimnet\WbaFilament\Jobs\ProcessWbaWebhookJob;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    /**
     * Handle webhook verification from Meta.
     */
    public function verify(Request $request): Response
    {
        $verifyToken = config('wba.webhook.verify_token');

        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === $verifyToken) {
            Log::info('WBA Webhook verified successfully');

            return response($challenge, 200);
        }

        Log::warning('WBA Webhook verification failed', [
            'mode' => $mode,
            'token_match' => $token === $verifyToken,
        ]);

        return response('Verification failed', 403);
    }

    /**
     * Handle incoming webhook events from Meta.
     * Dispatches to queue for async processing to prevent webhook floods.
     */
    public function handle(Request $request): Response
    {
        $payload = $request->all();

        if (! $this->isValidSignature($request)) {
            Log::warning('WBA Webhook invalid signature');

            return response('Invalid signature', 403);
        }

        // Get current tenant ID for multi-tenant support
        $tenantId = function_exists('tenant') && tenant() ? tenant()->id : null;

        // Dispatch to queue with random delay to spread load
        $maxDelay = config('wba.webhook.delay', 60); // Max delay in seconds
        $delay = $maxDelay > 0 ? random_int(0, $maxDelay) : 0;
        ProcessWbaWebhookJob::dispatch($payload, $tenantId)->delay(now()->addSeconds($delay));

        return response('OK', 200);
    }

    /**
     * Validate the webhook signature.
     *
     * Without a configured secret, unsigned requests are accepted outside
     * production (development convenience) but rejected in production
     * unless wba.webhook.allow_unsigned is explicitly enabled.
     */
    protected function isValidSignature(Request $request): bool
    {
        $secret = config('wba.webhook.secret');

        if (empty($secret)) {
            if (app()->environment('production') && ! config('wba.webhook.allow_unsigned', false)) {
                Log::error('WBA Webhook rejected: no webhook secret configured in production. Set WBA_WEBHOOK_SECRET (your Meta app secret) or opt in via WBA_WEBHOOK_ALLOW_UNSIGNED.');

                return false;
            }

            Log::warning('WBA Webhook accepted without signature validation (no secret configured).');

            return true;
        }

        $signature = $request->header('X-Hub-Signature-256');

        if (empty($signature)) {
            return false;
        }

        $payload = $request->getContent();
        $expectedSignature = 'sha256='.hash_hmac('sha256', $payload, $secret);

        return hash_equals($expectedSignature, $signature);
    }
}
