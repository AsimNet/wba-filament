<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\TestCase;
use InvalidArgumentException;

/**
 * Proves the manager resolves the right client per provider, exposes
 * capabilities through the registry, and rejects unknown providers clearly.
 */
class WbaProviderManagerCapabilitiesTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
    }

    public function test_registry_mirrors_configured_providers(): void
    {
        $registry = app(WbaProviderManager::class)->registry();

        $this->assertArrayHasKey('meta', $registry);
        $this->assertArrayHasKey('faal', $registry);
        $this->assertSame(MetaApiClient::class, $registry['meta']['client']);
        $this->assertSame(FaalApiClient::class, $registry['faal']['client']);
        $this->assertNotEmpty($registry['meta']['label']);
    }

    public function test_capabilities_for_returns_meta_capabilities(): void
    {
        $capabilities = app(WbaProviderManager::class)->capabilitiesFor('meta');

        $this->assertTrue($capabilities['marketing_mm_lite']);
        $this->assertFalse($capabilities['subscriber_lookup']);
    }

    public function test_capabilities_for_returns_faal_capabilities(): void
    {
        $capabilities = app(WbaProviderManager::class)->capabilitiesFor('faal');

        $this->assertFalse($capabilities['marketing_mm_lite']);
        $this->assertTrue($capabilities['subscriber_lookup']);
    }

    public function test_capabilities_are_reachable_through_for_connection(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Faal',
            'provider' => 'faal',
            'credentials' => ['bearer_token' => 'token'],
        ]);

        $client = app(WbaProviderManager::class)->forConnection($connection);

        $this->assertSame(
            app(WbaProviderManager::class)->capabilitiesFor('faal'),
            $client->capabilities()
        );
    }

    public function test_capabilities_for_unknown_provider_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(WbaProviderManager::class)->capabilitiesFor('does-not-exist');
    }

    public function test_for_connection_rejects_blank_provider(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Blank',
            'provider' => '',
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(WbaProviderManager::class)->forConnection($connection);
    }
}
