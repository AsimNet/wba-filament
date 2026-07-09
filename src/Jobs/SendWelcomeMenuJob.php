<?php

namespace Asimnet\WbaFilament\Jobs;

use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaInteractiveMenu;
use Asimnet\WbaFilament\Models\WbaWorkingHours;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Send the welcome menu to a new conversation.
 */
class SendWelcomeMenuJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying.
     */
    public array $backoff = [5, 15, 30];

    public function __construct(
        public string $phone,
        public ?string $tenantId = null,
    ) {
        $this->onQueue(config('wba.webhook.queue', 'default'));
    }

    /**
     * Get the cooldown period in hours from settings.
     */
    protected function getCooldownHours(): int
    {
        return WbaWorkingHours::getWelcomeMenuCooldownHours();
    }

    public function handle(MetaApiClient $client): void
    {
        Log::info('WBA: SendWelcomeMenuJob started', [
            'phone' => $this->phone,
            'tenant_id' => $this->tenantId,
        ]);

        // Initialize tenant if multi-tenant (requires stancl/tenancy)
        if ($this->tenantId && function_exists('tenancy')) {
            tenancy()->initialize($this->tenantId);
        }

        // Check cooldown - don't send if already sent within the cooldown period
        $cooldownHours = $this->getCooldownHours();
        $cacheKey = $this->getCooldownCacheKey();
        if (Cache::has($cacheKey)) {
            Log::debug('WBA: Skipping welcome menu due to cooldown', [
                'phone' => $this->phone,
                'tenant_id' => $this->tenantId,
                'cooldown_hours' => $cooldownHours,
            ]);

            return;
        }

        // Check working hours
        if (! WbaWorkingHours::shouldSendWelcome()) {
            Log::debug('WBA: Outside working hours, skipping welcome menu', [
                'phone' => $this->phone,
                'tenant_id' => $this->tenantId,
            ]);

            // Send out of hours message if configured
            $outOfHoursMessage = WbaWorkingHours::getOutOfHoursMessageIfNeeded();
            if ($outOfHoursMessage) {
                $this->sendOutOfHoursMessage($client, $outOfHoursMessage);
            }

            return;
        }

        // Get the active welcome menu
        $welcomeMenu = WbaInteractiveMenu::getWelcomeMenu();

        if (! $welcomeMenu) {
            Log::debug('WBA: No welcome menu configured', [
                'phone' => $this->phone,
                'tenant_id' => $this->tenantId,
            ]);

            return;
        }

        try {
            $response = $client->sendInteractiveMenu($this->phone, $welcomeMenu);

            // Log the outgoing message
            if ($response && isset($response['messages'][0]['id'])) {
                WbaConversation::createOutgoing(
                    $this->phone,
                    $welcomeMenu->body_text,
                    $response['messages'][0]['id'],
                    'interactive',
                    [
                        'menu_id' => $welcomeMenu->id,
                        'menu_name' => $welcomeMenu->name,
                        'menu_type' => $welcomeMenu->type,
                    ]
                );
            }

            // Set cooldown cache to prevent duplicate sends
            Cache::put($cacheKey, now()->toIso8601String(), now()->addHours($cooldownHours));

            Log::info('WBA: Sent welcome menu', [
                'phone' => $this->phone,
                'menu_id' => $welcomeMenu->id,
                'menu_name' => $welcomeMenu->name,
                'tenant_id' => $this->tenantId,
                'cooldown_until' => now()->addHours($cooldownHours)->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            Log::error('WBA: Failed to send welcome menu', [
                'phone' => $this->phone,
                'menu_id' => $welcomeMenu->id,
                'error' => $e->getMessage(),
                'tenant_id' => $this->tenantId,
            ]);

            throw $e;
        }
    }

    /**
     * Send the out of hours message.
     */
    protected function sendOutOfHoursMessage(MetaApiClient $client, string $message): void
    {
        try {
            $response = $client->sendTextMessage($this->phone, $message);

            if ($response && isset($response['messages'][0]['id'])) {
                WbaConversation::createOutgoing(
                    $this->phone,
                    $message,
                    $response['messages'][0]['id'],
                    'text',
                    ['out_of_hours_message' => true]
                );
            }

            Log::info('WBA: Sent out of hours message', [
                'phone' => $this->phone,
                'tenant_id' => $this->tenantId,
            ]);
        } catch (\Throwable $e) {
            Log::error('WBA: Failed to send out of hours message', [
                'phone' => $this->phone,
                'error' => $e->getMessage(),
                'tenant_id' => $this->tenantId,
            ]);
        }
    }

    public function tags(): array
    {
        return ['wba', 'wba-welcome-menu', 'phone:'.$this->phone];
    }

    /**
     * Get the cache key for cooldown tracking.
     */
    protected function getCooldownCacheKey(): string
    {
        $tenantPrefix = $this->tenantId ? "tenant_{$this->tenantId}_" : '';

        return "wba_{$tenantPrefix}welcome_menu_cooldown_{$this->phone}";
    }
}
