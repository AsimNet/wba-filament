<?php

namespace Asimnet\WbaFilament\Concerns;

use Asimnet\WbaFilament\Contracts\CredentialsResolverContract;
use Exception;
use Illuminate\Support\Facades\Log;

trait HasTenantSupport
{
    /**
     * Get credentials from a configured resolver, tenant settings, or config fallback
     */
    protected function getTenantCredentials(): array
    {
        if (! config('wba.tenant.enabled', true)) {
            return [];
        }

        $resolved = $this->resolveCredentialsFromResolver();

        if ($resolved !== null) {
            return $resolved;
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
     * Resolve credentials through the configured CredentialsResolverContract, if any.
     *
     * @return array<string, string|null>|null Null when no usable resolver is configured.
     */
    protected function resolveCredentialsFromResolver(): ?array
    {
        $resolverClass = config('wba.tenant.credentials_resolver');

        if (! $resolverClass || ! class_exists($resolverClass)) {
            return null;
        }

        if (! is_subclass_of($resolverClass, CredentialsResolverContract::class)) {
            Log::warning('WBA: credentials_resolver must implement CredentialsResolverContract', [
                'class' => $resolverClass,
            ]);

            return null;
        }

        try {
            $credentials = app($resolverClass)->resolve();

            return [
                'api_url' => $credentials['api_url'] ?? null,
                'app_id' => $credentials['app_id'] ?? null,
                'business_account_id' => $credentials['business_account_id'] ?? null,
                'phone_number_id' => $credentials['phone_number_id'] ?? null,
                'access_token' => $credentials['access_token'] ?? null,
            ];
        } catch (Exception $e) {
            Log::warning('WBA: Failed to resolve credentials from resolver', [
                'class' => $resolverClass,
                'error' => $e->getMessage(),
            ]);

            return null;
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
