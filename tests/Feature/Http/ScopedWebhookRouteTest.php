<?php

namespace Asimnet\WbaFilament\Tests\Feature\Http;

use Asimnet\WbaFilament\Jobs\ProcessWbaWebhookJob;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Queue;

/**
 * Covers the connection-scoped webhook route /{prefix}/webhook/{connection}:
 * it resolves the connection, verifies via that connection's provider, responds
 * 200 fast and dispatches the processing job; unknown/inactive connections 404;
 * the GET hub challenge verifies; a bad signature is rejected without enqueuing.
 */
class ScopedWebhookRouteTest extends TestCase
{
    protected WbaConnection $connection;

    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
        $app['config']->set('wba.webhook.enabled', true);
        $app['config']->set('wba.webhook.delay', 0);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = WbaConnection::query()->create([
            'name' => 'Meta Primary',
            'provider' => 'meta',
            'webhook_verify_token' => 'connection-verify-token',
            'webhook_secret' => 'connection-secret',
            'credentials' => [
                'access_token' => 'tok',
                'phone_number_id' => 'phone',
                'business_account_id' => 'biz',
            ],
        ]);
    }

    protected function scopedUrl(int|string $connection): string
    {
        return '/api/wba/webhook/'.$connection;
    }

    /**
     * @return array<string, mixed>
     */
    protected function statusPayload(): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => ['statuses' => [['id' => 'wamid.x', 'status' => 'delivered']]],
                ]],
            ]],
        ];
    }

    public function test_scoped_route_resolves_connection_and_dispatches_job(): void
    {
        Queue::fake();

        $payload = $this->statusPayload();
        $body = json_encode($payload);
        $signature = 'sha256='.hash_hmac('sha256', $body, 'connection-secret');

        $response = $this->call(
            'POST',
            $this->scopedUrl($this->connection->getKey()),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature],
            $body,
        );

        $response->assertStatus(200);

        Queue::assertPushed(
            ProcessWbaWebhookJob::class,
            fn (ProcessWbaWebhookJob $job) => $job->connectionId === $this->connection->getKey(),
        );
    }

    public function test_unknown_connection_returns_404_and_does_not_enqueue(): void
    {
        Queue::fake();

        $response = $this->postJson($this->scopedUrl(999999), $this->statusPayload());

        $response->assertStatus(404);

        Queue::assertNotPushed(ProcessWbaWebhookJob::class);
    }

    public function test_inactive_connection_returns_404(): void
    {
        Queue::fake();

        $this->connection->update(['is_active' => false]);

        $response = $this->postJson($this->scopedUrl($this->connection->getKey()), $this->statusPayload());

        $response->assertStatus(404);
        Queue::assertNotPushed(ProcessWbaWebhookJob::class);
    }

    public function test_scoped_get_challenge_verifies_with_connection_token(): void
    {
        $response = $this->get($this->scopedUrl($this->connection->getKey()).'?'.http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'connection-verify-token',
            'hub_challenge' => 'challenge-987',
        ]));

        $response->assertStatus(200);
        $response->assertSee('challenge-987');
    }

    public function test_scoped_get_challenge_rejects_wrong_token(): void
    {
        $response = $this->get($this->scopedUrl($this->connection->getKey()).'?'.http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'wrong',
            'hub_challenge' => 'challenge-987',
        ]));

        $response->assertStatus(403);
    }

    public function test_scoped_invalid_signature_is_rejected_without_enqueue(): void
    {
        Queue::fake();

        $response = $this->call(
            'POST',
            $this->scopedUrl($this->connection->getKey()),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bogus'],
            json_encode($this->statusPayload()),
        );

        $response->assertStatus(403);

        Queue::assertNotPushed(ProcessWbaWebhookJob::class);
    }
}
