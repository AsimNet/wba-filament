<?php

namespace Asimnet\WbaFilament\Console;

use Asimnet\WbaFilament\Services\MetaApiClient;
use Illuminate\Console\Command;

class MmLiteStatusCommand extends Command
{
    protected $signature = 'wba:mm-lite-status';

    protected $description = 'Check Marketing Messages Lite (MM Lite) eligibility and status';

    public function handle(): int
    {
        // Create a fresh instance to ensure tenant credentials are loaded
        // (scoped bindings may be stale when running via tenants:run)
        $client = new MetaApiClient;

        if (! $client->isConfigured()) {
            $this->error(__('wba-filament::messages.mm_lite.not_configured'));

            return self::FAILURE;
        }

        $this->info(__('wba-filament::messages.mm_lite.checking_status'));
        $this->newLine();

        $onboardingStatus = $client->getMarketingMessagesOnboardingStatus();
        $liteApiStatus = $client->getMarketingMessagesLiteApiStatus();

        $this->table(
            [__('wba-filament::messages.mm_lite.field'), __('wba-filament::messages.mm_lite.value')],
            [
                [
                    __('wba-filament::messages.mm_lite.onboarding_status'),
                    $this->formatOnboardingStatus($onboardingStatus),
                ],
                [
                    __('wba-filament::messages.mm_lite.lite_api_status'),
                    $this->formatLiteApiStatus($liteApiStatus),
                ],
            ]
        );

        if (is_string($onboardingStatus) && $onboardingStatus === 'ELIGIBLE') {
            $this->newLine();
            $this->info(__('wba-filament::messages.mm_lite.eligible_hint'));
        }

        if (is_array($onboardingStatus) && ($onboardingStatus['status'] ?? null) === 'TERM_OF_SERVICE_SIGNED') {
            $this->newLine();
            $this->info(__('wba-filament::messages.mm_lite.tos_signed'));
        }

        if (is_array($liteApiStatus) && ($liteApiStatus['current_status'] ?? null) === 'ENABLED') {
            $this->newLine();
            $this->info(__('wba-filament::messages.mm_lite.enabled'));
        }

        return self::SUCCESS;
    }

    protected function formatOnboardingStatus(array|string|null $status): string
    {
        if ($status === null) {
            return __('wba-filament::messages.mm_lite.unknown');
        }

        if (is_string($status)) {
            return $status;
        }

        $text = $status['status'] ?? __('wba-filament::messages.mm_lite.unknown');

        if (isset($status['time'])) {
            $text .= ' (' . $status['time'] . ')';
        }

        return $text;
    }

    protected function formatLiteApiStatus(?array $status): string
    {
        if ($status === null) {
            return __('wba-filament::messages.mm_lite.unknown');
        }

        return $status['current_status'] ?? __('wba-filament::messages.mm_lite.unknown');
    }
}
