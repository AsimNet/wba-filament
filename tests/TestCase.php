<?php

namespace Asimnet\WbaFilament\Tests;

use Asimnet\WbaFilament\WbaServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            WbaServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        // Required for the `encrypted:array` cast on WbaConnection credentials.
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('wba.meta.api_url', 'https://graph.facebook.com/v18.0');
        $app['config']->set('wba.meta.business_account_id', 'test_account_id');
        $app['config']->set('wba.meta.phone_number_id', 'test_phone_id');
        $app['config']->set('wba.meta.access_token', 'test_access_token');
        $app['config']->set('wba.cancellation.window_minutes', 1);
        $app['config']->set('wba.queue.name', 'whatsapp');
    }
}
