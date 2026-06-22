<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ProviderClientConnectionCredentialsTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);

        // Ensure there are no global flat credentials so the connection is the
        // only possible source of truth.
        $app['config']->set('wba.api_url', null);
        $app['config']->set('wba.business_account_id', null);
        $app['config']->set('wba.phone_number_id', null);
        $app['config']->set('wba.access_token', null);
        $app['config']->set('wba.faal.api_url', null);
        $app['config']->set('wba.faal.bearer_token', null);
        $app['config']->set('wba.faal.template_namespace', null);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Cache::clear();
    }

    public function test_meta_client_is_not_configured_without_a_connection(): void
    {
        $client = new MetaApiClient;

        $this->assertFalse($client->isConfigured());
    }

    public function test_meta_client_reads_credentials_from_connection(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Meta',
            'provider' => 'meta',
            'credentials' => [
                'api_url' => 'https://graph.facebook.com/v24.0',
                'access_token' => 'conn-token',
                'phone_number_id' => 'conn-phone',
                'business_account_id' => 'conn-business',
            ],
        ]);

        $client = (new MetaApiClient)->forConnection($connection);

        $this->assertTrue($client->isConfigured());
        $this->assertSame('conn-token', $client->getAccessToken());
        $this->assertSame('conn-phone', $client->getPhoneNumberId());
        $this->assertSame('conn-business', $client->getBusinessAccountId());

        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'conn-business', 'name' => 'Connected'], 200),
        ]);

        $result = $client->testConnection();

        $this->assertTrue($result['success']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'conn-business')
                && $request->hasHeader('Authorization', 'Bearer conn-token');
        });
    }

    public function test_faal_client_is_not_configured_without_a_connection(): void
    {
        $client = new FaalApiClient;

        $this->assertFalse($client->isConfigured());
    }

    public function test_faal_client_reads_credentials_from_connection(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Faal',
            'provider' => 'faal',
            'credentials' => [
                'base_url' => 'https://faal.example.test/api',
                'bearer_token' => 'conn-faal-token',
                'template_namespace' => 'conn_ns',
            ],
        ]);

        $client = (new FaalApiClient)->forConnection($connection);

        $this->assertTrue($client->isConfigured());
        $this->assertSame('https://faal.example.test/api', $client->getApiUrl());
        $this->assertSame('conn-faal-token', $client->getBearerToken());

        Http::fake([
            'faal.example.test/*' => Http::response(['data' => []], 200),
        ]);

        $result = $client->testConnection();

        $this->assertTrue($result['success']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'faal.example.test')
                && $request->hasHeader('Authorization', 'Bearer conn-faal-token');
        });
    }
}
