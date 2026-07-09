<?php

namespace Asimnet\WbaFilament\Contracts;

interface CredentialsResolverContract
{
    /**
     * Resolve WhatsApp Business API credentials for the current context
     * (for example, the current tenant). Return any subset of the keys
     * below; missing or null values fall back to the package config.
     *
     * @return array{
     *     api_url?: string|null,
     *     app_id?: string|null,
     *     business_account_id?: string|null,
     *     phone_number_id?: string|null,
     *     access_token?: string|null,
     * }
     */
    public function resolve(): array;
}
