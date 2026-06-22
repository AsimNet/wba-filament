<?php

namespace Asimnet\WbaFilament\Concerns;

use Exception;
use Illuminate\Support\Facades\Log;

trait HasTenantSupport
{
    /**
     * Get credentials from tenant settings or config fallback
     */
    protected function getTenantCredentials(): array
    {
        if (! config('wba.tenant.enabled', true)) {
            return [];
        }

        try {
            $settingsClass = config('wba.tenant.settings_class');

            if (! $settingsClass || ! class_exists($settingsClass)) {
                return [];
            }

            $settings = app($settingsClass);

            return [
                'api_url' => $settings->whatsappMetaApiUrl ?? null,
                'app_id' => $settings->whatsappMetaAppId ?? null,
                'business_account_id' => $settings->whatsappMetaBusinessAccountId ?? null,
                'phone_number_id' => $settings->whatsappMetaPhoneNumberId ?? null,
                'access_token' => $settings->whatsappMetaAccessToken ?? null,
            ];
        } catch (Exception $e) {
            Log::warning('WBA: Failed to load tenant credentials', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Get current tenant ID if available
     */
    protected function getTenantId(): ?string
    {
        if (! config('wba.tenant.enabled', true)) {
            return null;
        }

        try {
            if (function_exists('tenant') && tenant()) {
                return tenant('id');
            }
        } catch (Exception $e) {
            // Tenant context not available
        }

        return null;
    }

    /**
     * Generate a tenant-aware cache key
     */
    protected function getTenantCacheKey(string $key): string
    {
        $tenantId = $this->getTenantId();
        $prefix = config('wba.cache.prefix', 'wba_');

        if ($tenantId) {
            return "{$prefix}{$tenantId}_{$key}";
        }

        return "{$prefix}{$key}";
    }
}
