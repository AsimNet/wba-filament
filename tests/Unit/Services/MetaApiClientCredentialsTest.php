<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\Fixtures\FakeCredentialsResolver;
use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Panel;

class MetaApiClientCredentialsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('wba.business_account_id', null);
        config()->set('wba.phone_number_id', null);
        config()->set('wba.access_token', null);
        config()->set('wba.tenant.credentials_resolver', null);
        config()->set('wba.tenant.settings_class', null);
        config()->set('wba.logging.enabled', false);
    }

    public function test_unconfigured_client_reports_not_configured(): void
    {
        $this->assertFalse((new MetaApiClient)->isConfigured());
    }

    public function test_config_credentials_configure_the_client(): void
    {
        config()->set('wba.business_account_id', 'env-waba-id');
        config()->set('wba.phone_number_id', 'env-phone-id');
        config()->set('wba.access_token', 'env-access-token');

        $this->assertTrue((new MetaApiClient)->isConfigured());
    }

    public function test_credentials_resolver_configures_the_client_without_env(): void
    {
        config()->set('wba.tenant.credentials_resolver', FakeCredentialsResolver::class);

        $this->assertTrue((new MetaApiClient)->isConfigured());
    }

    public function test_resolver_not_implementing_the_contract_is_ignored(): void
    {
        config()->set('wba.tenant.credentials_resolver', \stdClass::class);

        $this->assertFalse((new MetaApiClient)->isConfigured());
    }

    public function test_resolver_is_skipped_when_tenant_support_is_disabled(): void
    {
        config()->set('wba.tenant.enabled', false);
        config()->set('wba.tenant.credentials_resolver', FakeCredentialsResolver::class);

        $this->assertFalse((new MetaApiClient)->isConfigured());
    }

    public function test_plugin_option_registers_the_resolver_in_config(): void
    {
        WbaPlugin::make()
            ->credentialsResolver(FakeCredentialsResolver::class)
            ->register(Panel::make()->id('wba-credentials-test'));

        $this->assertSame(
            FakeCredentialsResolver::class,
            config('wba.tenant.credentials_resolver'),
        );

        $this->assertTrue((new MetaApiClient)->isConfigured());
    }
}
