<?php

namespace Asimnet\WbaFilament\Tests\Feature;

use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class DoctorCommandTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.simulate', false);
        $app['config']->set('wba.api_url', 'https://graph.facebook.com/v24.0');
        $app['config']->set('wba.app_id', 'test_app_id');
        $app['config']->set('wba.business_account_id', 'test_waba_id');
        $app['config']->set('wba.phone_number_id', 'test_phone_id');
        $app['config']->set('wba.access_token', 'test_access_token');
        $app['config']->set('wba.webhook.enabled', true);
        $app['config']->set('wba.webhook.verify_token', 'test_verify_token');
        $app['config']->set('wba.webhook.secret', 'test_webhook_secret');
        $app['config']->set('wba.tenant.credentials_resolver', null);
        $app['config']->set('wba.tenant.settings_class', null);
    }

    protected function fakeHealthyGraphApi(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_phone_id*' => Http::response([
                'id' => 'test_phone_id',
                'display_phone_number' => '+966 50 000 0000',
            ]),
            'graph.facebook.com/*/test_waba_id*' => Http::response([
                'id' => 'test_waba_id',
                'name' => 'Acme WABA',
                'message_template_namespace' => 'abc123',
            ]),
        ]);
    }

    public function test_passes_with_full_config_and_healthy_graph_api(): void
    {
        $this->fakeHealthyGraphApi();

        $this->artisan('wba:doctor')
            ->expectsOutputToContain('All WBA_* config values are present')
            ->expectsOutputToContain('Access token is valid')
            ->expectsOutputToContain('resolves as a WhatsApp Business Account')
            ->expectsOutputToContain('verify handshake works')
            ->expectsOutputToContain('All checks passed.')
            ->assertExitCode(0);
    }

    public function test_fails_and_lists_missing_config_values(): void
    {
        config()->set('wba.access_token', null);
        config()->set('wba.webhook.verify_token', '');

        Http::fake();

        $this->artisan('wba:doctor')
            ->expectsOutputToContain('Missing config values: WBA_ACCESS_TOKEN, WBA_WEBHOOK_VERIFY_TOKEN')
            ->expectsOutputToContain('Access token check skipped (missing config values above)')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_fails_when_access_token_is_rejected(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_phone_id*' => Http::response([
                'error' => [
                    'message' => 'Error validating access token: Session has expired',
                    'code' => 190,
                ],
            ], 401),
            'graph.facebook.com/*/test_waba_id*' => Http::response([
                'id' => 'test_waba_id',
                'name' => 'Acme WABA',
            ]),
        ]);

        $this->artisan('wba:doctor')
            ->expectsOutputToContain('Access token check failed')
            ->expectsOutputToContain('generate a new permanent System User token')
            ->assertExitCode(1);
    }

    public function test_detects_business_portfolio_id_used_as_waba_id(): void
    {
        Http::fake([
            'graph.facebook.com/*/test_phone_id*' => Http::response(['id' => 'test_phone_id']),
            'graph.facebook.com/*/test_waba_id*' => Http::response([
                'error' => [
                    'message' => '(#100) Tried accessing nonexisting field (message_template_namespace) on node type (Business)',
                    'code' => 100,
                ],
            ], 400),
        ]);

        $this->artisan('wba:doctor')
            ->expectsOutputToContain('This looks like your Business portfolio id; use the WhatsApp Business Account id from WhatsApp Manager')
            ->assertExitCode(1);
    }

    public function test_simulation_mode_skips_live_graph_checks(): void
    {
        config()->set('wba.simulate', true);

        Http::fake();

        $this->artisan('wba:doctor')
            ->expectsOutputToContain('Simulation mode is enabled')
            ->expectsOutputToContain('Access token check skipped (simulation mode)')
            ->expectsOutputToContain('Business account id check skipped (simulation mode)')
            ->assertExitCode(0);

        Http::assertNothingSent();
    }

    public function test_stale_database_queue_jobs_fail_the_check(): void
    {
        $this->fakeHealthyGraphApi();

        config()->set('queue.default', 'database');
        config()->set('queue.connections.database', [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
        ]);

        $this->app['db']->connection()->getSchemaBuilder()->create('jobs', function ($table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        $this->app['db']->table('jobs')->insert([
            'queue' => 'whatsapp',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subMinutes(10)->getTimestamp(),
            'created_at' => now()->subMinutes(10)->getTimestamp(),
        ]);

        $this->artisan('wba:doctor')
            ->expectsOutputToContain('older than 2 minutes')
            ->expectsOutputToContain('php artisan queue:work')
            ->assertExitCode(1);
    }
}
