<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\TestCase;
use InvalidArgumentException;

class WbaProviderManagerForConnectionTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
    }

    public function test_for_connection_returns_meta_client_for_meta_provider(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Meta',
            'provider' => 'meta',
            'credentials' => [
                'access_token' => 'token',
                'phone_number_id' => 'pn',
                'business_account_id' => 'ba',
            ],
        ]);

        $client = app(WbaProviderManager::class)->forConnection($connection);

        $this->assertInstanceOf(MetaApiClient::class, $client);
        $this->assertSame('meta', $client->getName());
    }

    public function test_for_connection_returns_faal_client_for_faal_provider(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Faal',
            'provider' => 'faal',
            'credentials' => [
                'bearer_token' => 'token',
            ],
        ]);

        $client = app(WbaProviderManager::class)->forConnection($connection);

        $this->assertInstanceOf(FaalApiClient::class, $client);
        $this->assertSame('faal', $client->getName());
    }

    public function test_for_connection_throws_for_unknown_provider(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Mystery',
            'provider' => 'does-not-exist',
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(WbaProviderManager::class)->forConnection($connection);
    }

    public function test_for_connection_throws_when_client_does_not_implement_contract(): void
    {
        config(['wba.providers.broken' => ['client' => \stdClass::class, 'label' => 'Broken']]);

        $connection = WbaConnection::query()->create([
            'name' => 'Broken',
            'provider' => 'broken',
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(WbaProviderManager::class)->forConnection($connection);
    }
}
