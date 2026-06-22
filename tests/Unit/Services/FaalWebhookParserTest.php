<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Http\Request;

/**
 * Proves the BEST-EFFORT Faal webhook normalizer.
 *
 * NOTE: Faal's delivery-receipt webhook payload is UNDOCUMENTED — its OpenAPI
 * only documents registering an inbound webhook URL, not the callback body. This
 * parser is derived from Faal's documented shapes:
 *   - is_delivered: 1 = delivered, 2 = failed (dashboard semantics);
 *   - ChatMsg: { type: in|out|agent, msg_type, content, sender_id, ts }.
 * The mapping is marked TODO(faal-webhook) in FaalApiClient and must be
 * confirmed with Faal. These assertions pin the current best-effort contract.
 */
class FaalWebhookParserTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
        $app['config']->set('wba.webhook.secret', null);
        $app['config']->set('wba.faal.api_url', null);
        $app['config']->set('wba.faal.bearer_token', null);
    }

    protected function client(?WbaConnection $connection = null): FaalApiClient
    {
        $client = new FaalApiClient;

        return $connection ? $client->forConnection($connection) : $client;
    }

    protected function faalConnection(array $overrides = []): WbaConnection
    {
        return WbaConnection::query()->create(array_merge([
            'name' => 'Faal Primary',
            'provider' => 'faal',
            'webhook_secret' => 'faal-shared-secret',
            'credentials' => [
                'base_url' => 'https://faal.example.test/api',
                'bearer_token' => 'conn-faal-token',
            ],
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     */
    protected function jsonRequest(array $payload, array $headers = []): Request
    {
        $server = ['CONTENT_TYPE' => 'application/json'];

        foreach ($headers as $key => $value) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($key))] = $value;
        }

        return Request::create('', 'POST', [], [], [], $server, json_encode($payload) ?: '{}');
    }

    /**
     * @return array<string, mixed>
     */
    protected function fixturePayload(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/faal-webhook-payload.json'), true);
    }

    public function test_representative_fixture_maps_delivery_and_inbound(): void
    {
        $events = $this->client()->parseWebhook($this->jsonRequest($this->fixturePayload()));

        $this->assertCount(3, $events);

        // is_delivered = 1 → delivered
        $this->assertSame('status', $events[0]['type']);
        $this->assertSame('faal-delivered-1', $events[0]['wamid']);
        $this->assertSame('delivered', $events[0]['status']);

        // is_delivered = 2 → failed, with code/reason surfaced
        $this->assertSame('status', $events[1]['type']);
        $this->assertSame('faal-failed-1', $events[1]['wamid']);
        $this->assertSame('failed', $events[1]['status']);
        $this->assertSame('E_UNDELIVERABLE', $events[1]['code']);
        $this->assertSame('Subscriber unreachable', $events[1]['reason']);

        // ChatMsg type=in → inbound
        $this->assertSame('inbound', $events[2]['type']);
        $this->assertSame('966500000003', $events[2]['phone']);
        $this->assertSame('Khalid', $events[2]['contact_name']);
        $this->assertSame('text', $events[2]['message_type']);
        $this->assertStringContainsString('مرحبا', $events[2]['body']);
    }

    public function test_is_delivered_two_maps_to_failed(): void
    {
        $events = $this->client()->parseWebhook($this->jsonRequest([
            'message_id' => 'm-1',
            'is_delivered' => 2,
        ]));

        $this->assertCount(1, $events);
        $this->assertSame('failed', $events[0]['status']);
    }

    public function test_is_delivered_one_maps_to_delivered(): void
    {
        $events = $this->client()->parseWebhook($this->jsonRequest([
            'message_id' => 'm-2',
            'is_delivered' => 1,
        ]));

        $this->assertCount(1, $events);
        $this->assertSame('delivered', $events[0]['status']);
    }

    public function test_read_flag_maps_to_read(): void
    {
        $events = $this->client()->parseWebhook($this->jsonRequest([
            'message_id' => 'm-3',
            'is_read' => 1,
        ]));

        $this->assertCount(1, $events);
        $this->assertSame('read', $events[0]['status']);
    }

    public function test_verify_webhook_passes_with_matching_secret_header(): void
    {
        $connection = $this->faalConnection();
        $request = $this->jsonRequest(['message_id' => 'm', 'is_delivered' => 1], [
            'X-Faal-Token' => 'faal-shared-secret',
        ]);

        $this->assertTrue($this->client($connection)->verifyWebhook($request));
    }

    public function test_verify_webhook_rejects_wrong_secret(): void
    {
        $connection = $this->faalConnection();
        $request = $this->jsonRequest(['message_id' => 'm', 'is_delivered' => 1], [
            'X-Faal-Token' => 'nope',
        ]);

        $this->assertFalse($this->client($connection)->verifyWebhook($request));
    }

    public function test_verify_webhook_is_permissive_when_no_secret_configured(): void
    {
        $connection = $this->faalConnection(['webhook_secret' => null, 'webhook_verify_token' => null]);
        $request = $this->jsonRequest(['message_id' => 'm', 'is_delivered' => 1]);

        $this->assertTrue($this->client($connection)->verifyWebhook($request));
    }
}
