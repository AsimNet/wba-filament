<?php

namespace Asimnet\WbaFilament\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class DoctorCommand extends Command
{
    protected $signature = 'wba:doctor';

    protected $description = 'Validate the WhatsApp Business API setup chain (config, token, WABA id, webhook, queue)';

    /**
     * Whether any hard check failed.
     */
    protected bool $failed = false;

    public function handle(): int
    {
        $this->newLine();
        $this->line('  <options=bold>WhatsApp Business API — setup diagnostics</>');
        $this->newLine();

        $simulate = (bool) config('wba.simulate', false);

        if ($simulate) {
            $this->skipCheck('Simulation mode is enabled (WBA_SIMULATE=true) — live Meta Graph checks are skipped');
        }

        $configOk = $this->checkConfigPresence();

        if ($simulate) {
            $this->skipCheck('Access token check skipped (simulation mode)');
            $this->skipCheck('Business account id check skipped (simulation mode)');
        } elseif (! $configOk) {
            $this->skipCheck('Access token check skipped (missing config values above)');
            $this->skipCheck('Business account id check skipped (missing config values above)');
        } else {
            $this->checkAccessToken();
            $this->checkBusinessAccountId();
        }

        $this->checkWebhook();
        $this->checkQueue();
        $this->checkConfigCache();

        $this->newLine();

        if ($this->failed) {
            $this->line('  <fg=red;options=bold>Some checks failed.</> Fix the hints above and re-run <options=bold>php artisan wba:doctor</>.');
            $this->newLine();

            return self::FAILURE;
        }

        $this->line('  <fg=green;options=bold>All checks passed.</>');
        $this->newLine();

        return self::SUCCESS;
    }

    /**
     * Check that every required WBA_* config value is present.
     */
    protected function checkConfigPresence(): bool
    {
        $required = [
            'wba.app_id' => 'WBA_APP_ID',
            'wba.business_account_id' => 'WBA_BUSINESS_ACCOUNT_ID',
            'wba.phone_number_id' => 'WBA_PHONE_NUMBER_ID',
            'wba.access_token' => 'WBA_ACCESS_TOKEN',
            'wba.webhook.verify_token' => 'WBA_WEBHOOK_VERIFY_TOKEN',
            'wba.webhook.secret' => 'WBA_WEBHOOK_SECRET',
        ];

        $missing = [];

        foreach ($required as $key => $env) {
            if (blank(config($key))) {
                $missing[] = $env;
            }
        }

        if ($missing === []) {
            $this->passCheck('All WBA_* config values are present');

            return true;
        }

        $this->failCheck(
            'Missing config values: '.implode(', ', $missing),
            'Add the missing WBA_* keys to your .env file (see config/wba.php for the full list)'
        );

        return false;
    }

    /**
     * Cheap Graph call to validate the access token: GET /{phone-number-id}.
     */
    protected function checkAccessToken(): void
    {
        $apiUrl = rtrim((string) config('wba.api_url', 'https://graph.facebook.com/v24.0'), '/');
        $phoneNumberId = config('wba.phone_number_id');

        try {
            $response = Http::withToken((string) config('wba.access_token'))
                ->timeout(15)
                ->get("{$apiUrl}/{$phoneNumberId}");
        } catch (Throwable $e) {
            $this->failCheck(
                'Could not reach the Meta Graph API: '.$e->getMessage(),
                'Check your network connectivity / outbound firewall to graph.facebook.com'
            );

            return;
        }

        if ($response->successful()) {
            $this->passCheck('Access token is valid (GET /{phone-number-id} succeeded)');

            return;
        }

        $error = (string) $response->json('error.message', 'HTTP '.$response->status());
        $code = $response->json('error.code');

        $hint = in_array($code, [190], true)
            ? 'The token was rejected (expired or revoked); generate a new permanent System User token in Meta Business Settings and update WBA_ACCESS_TOKEN'
            : 'Verify WBA_ACCESS_TOKEN and WBA_PHONE_NUMBER_ID in your .env (the token must have whatsapp_business_messaging permission)';

        $this->failCheck("Access token check failed: {$error}", $hint);
    }

    /**
     * Verify WBA_BUSINESS_ACCOUNT_ID actually resolves as a WhatsApp Business
     * Account (WABA) and not a Business portfolio id.
     */
    protected function checkBusinessAccountId(): void
    {
        $apiUrl = rtrim((string) config('wba.api_url', 'https://graph.facebook.com/v24.0'), '/');
        $businessAccountId = config('wba.business_account_id');

        try {
            $response = Http::withToken((string) config('wba.access_token'))
                ->timeout(15)
                ->get("{$apiUrl}/{$businessAccountId}", [
                    // message_template_namespace only exists on WABA nodes, so a
                    // Business-portfolio id produces a distinctive error here.
                    'fields' => 'id,name,message_template_namespace',
                ]);
        } catch (Throwable $e) {
            $this->failCheck(
                'Could not reach the Meta Graph API: '.$e->getMessage(),
                'Check your network connectivity / outbound firewall to graph.facebook.com'
            );

            return;
        }

        if ($response->successful()) {
            $name = $response->json('name');
            $this->passCheck('WBA_BUSINESS_ACCOUNT_ID resolves as a WhatsApp Business Account'.($name ? " ({$name})" : ''));

            return;
        }

        $error = (string) $response->json('error.message', 'HTTP '.$response->status());

        if (Str::contains($error, ['(Business)', 'nonexisting field'], ignoreCase: true)) {
            $this->failCheck(
                "WBA_BUSINESS_ACCOUNT_ID is not a WhatsApp Business Account: {$error}",
                'This looks like your Business portfolio id; use the WhatsApp Business Account id from WhatsApp Manager'
            );

            return;
        }

        $this->failCheck(
            "Business account check failed: {$error}",
            'Verify WBA_BUSINESS_ACCOUNT_ID in WhatsApp Manager (Business Settings > Accounts > WhatsApp Accounts)'
        );
    }

    /**
     * Check that the webhook route is registered and the Meta verify
     * handshake succeeds against it.
     */
    protected function checkWebhook(): void
    {
        if (! Route::has('wba.webhook.verify')) {
            $this->failCheck(
                'Webhook route is not registered',
                'Set WBA_WEBHOOK_ENABLED=true (wba.webhook.enabled) so the package registers its webhook routes'
            );

            return;
        }

        $verifyToken = config('wba.webhook.verify_token');

        if (blank($verifyToken)) {
            $this->skipCheck('Webhook handshake skipped (WBA_WEBHOOK_VERIFY_TOKEN is not set)');

            return;
        }

        $challenge = 'wba-doctor-'.Str::random(16);

        $url = route('wba.webhook.verify', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => $verifyToken,
            'hub_challenge' => $challenge,
        ], false);

        try {
            $request = Request::create($url, 'GET');
            $response = app(HttpKernel::class)->handle($request);
        } catch (Throwable $e) {
            $this->failCheck(
                'Webhook verify request errored: '.$e->getMessage(),
                'Run the GET '.route('wba.webhook.verify', [], false).' route manually to debug the exception'
            );

            return;
        }

        if ($response->getStatusCode() === 200 && $response->getContent() === $challenge) {
            $this->passCheck('Webhook route is registered and the verify handshake works');

            return;
        }

        $this->failCheck(
            'Webhook verify handshake failed (HTTP '.$response->getStatusCode().')',
            'Make sure WBA_WEBHOOK_VERIFY_TOKEN matches the Verify Token you entered in the Meta App Dashboard webhook settings'
        );
    }

    /**
     * If the queue driver is `database`, flag pending jobs that have been
     * sitting for more than ~2 minutes (usually means no worker is running).
     */
    protected function checkQueue(): void
    {
        $connection = config('wba.queue.connection') ?: config('queue.default');
        $driver = config("queue.connections.{$connection}.driver");

        if ($driver === 'sync') {
            $this->skipCheck("Queue check skipped: the '{$connection}' connection runs jobs synchronously (fine for local, use a real queue in production)");

            return;
        }

        if ($driver !== 'database') {
            $this->skipCheck("Queue check skipped: cannot inspect pending jobs for the '{$driver}' driver — verify your worker with your queue's own tooling");

            return;
        }

        $table = config("queue.connections.{$connection}.table", 'jobs');

        try {
            if (! Schema::hasTable($table)) {
                $this->failCheck(
                    "Queue driver is 'database' but the '{$table}' table does not exist",
                    'Run: php artisan queue:table && php artisan migrate'
                );

                return;
            }

            $stale = DB::table($table)
                ->whereNull('reserved_at')
                ->where('available_at', '<=', now()->subMinutes(2)->getTimestamp())
                ->count();
        } catch (Throwable $e) {
            $this->skipCheck('Queue check skipped: could not inspect the jobs table ('.$e->getMessage().')');

            return;
        }

        if ($stale > 0) {
            $this->failCheck(
                "{$stale} pending job(s) in the '{$table}' table are older than 2 minutes",
                'Your queue worker looks down — start one with: php artisan queue:work'
            );

            return;
        }

        $this->passCheck('No stale pending jobs in the queue');
    }

    /**
     * Warn when the config cache no longer matches .env.
     */
    protected function checkConfigCache(): void
    {
        if (! app()->configurationIsCached()) {
            $this->passCheck('Config cache is not in use (config is read live from .env)');

            return;
        }

        $envValue = $this->rawEnv('WBA_ACCESS_TOKEN');

        if ($envValue !== null && $envValue !== (string) config('wba.access_token')) {
            $this->warnCheck(
                'Config is cached and WBA_ACCESS_TOKEN in .env differs from the cached value',
                'Re-run: php artisan config:cache'
            );

            return;
        }

        $this->passCheck('Config cache matches .env');
    }

    /**
     * Read a variable straight from the .env file, since env() is unreliable
     * once the configuration is cached.
     */
    protected function rawEnv(string $key): ?string
    {
        $value = env($key);

        if ($value !== null) {
            return (string) $value;
        }

        $path = app()->environmentFilePath();

        if (! is_file($path)) {
            return null;
        }

        try {
            $parsed = \Dotenv\Dotenv::parse((string) file_get_contents($path));
        } catch (Throwable) {
            return null;
        }

        return isset($parsed[$key]) ? (string) $parsed[$key] : null;
    }

    protected function passCheck(string $message): void
    {
        $this->line("  <fg=green>✔</> {$message}");
    }

    protected function failCheck(string $message, string $hint): void
    {
        $this->failed = true;

        $this->line("  <fg=red>✘</> {$message}");
        $this->line("    <fg=yellow>↳ {$hint}</>");
    }

    protected function warnCheck(string $message, string $hint): void
    {
        $this->line("  <fg=yellow>⚠</> {$message}");
        $this->line("    <fg=yellow>↳ {$hint}</>");
    }

    protected function skipCheck(string $message): void
    {
        $this->line("  <fg=gray>◌</> {$message}");
    }
}
