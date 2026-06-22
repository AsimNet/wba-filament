<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Http\Request;

/**
 * Proves the Meta provider turns raw webhook bodies into canonical, normalized
 * events (status / inbound / reaction) and authenticates them via the App
 * Secret signature. Delivery truth — including failure codes/reasons such as
 * 131049 "not delivered to maintain healthy ecosystem engagement" — only ever
 * arrives through these webhooks, so the parser is the keystone of this phase.
 */
class MetaWebhookParserTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
        $app['config']->set('wba.webhook.secret', null);
    }

    protected function client(?WbaConnection $connection = null): MetaApiClient
    {
        $client = new MetaApiClient;

        return $connection ? $client->forConnection($connection) : $client;
    }

    protected function metaConnection(array $overrides = []): WbaConnection
    {
        return WbaConnection::query()->create(array_merge([
            'name' => 'Meta Primary',
            'provider' => 'meta',
            'webhook_secret' => 'app-secret',
            'credentials' => [
                'access_token' => 'conn-token',
                'phone_number_id' => 'conn-phone',
                'business_account_id' => 'conn-business',
            ],
        ], $overrides));
    }

    /**
     * Build a JSON Request the way the live webhook arrives.
     *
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
     * @param  array<int, array<string, mixed>>  $statuses
     * @return array<string, mixed>
     */
    protected function statusPayload(array $statuses): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'business_id',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'statuses' => $statuses,
                    ],
                ]],
            ]],
        ];
    }

    public function test_verify_webhook_passes_with_valid_signature(): void
    {
        $connection = $this->metaConnection();
        $payload = $this->statusPayload([['id' => 'wamid.1', 'status' => 'sent']]);
        $body = json_encode($payload);
        $signature = 'sha256='.hash_hmac('sha256', $body, 'app-secret');

        $request = $this->jsonRequest($payload, ['X-Hub-Signature-256' => $signature]);

        $this->assertTrue($this->client($connection)->verifyWebhook($request));
    }

    public function test_verify_webhook_rejects_tampered_signature(): void
    {
        $connection = $this->metaConnection();
        $request = $this->jsonRequest(
            $this->statusPayload([['id' => 'wamid.1', 'status' => 'sent']]),
            ['X-Hub-Signature-256' => 'sha256=deadbeef'],
        );

        $this->assertFalse($this->client($connection)->verifyWebhook($request));
    }

    public function test_verify_webhook_rejects_missing_signature_when_secret_set(): void
    {
        $connection = $this->metaConnection();
        $request = $this->jsonRequest($this->statusPayload([['id' => 'wamid.1', 'status' => 'sent']]));

        $this->assertFalse($this->client($connection)->verifyWebhook($request));
    }

    public function test_verify_webhook_is_permissive_when_no_secret_configured(): void
    {
        $connection = $this->metaConnection(['webhook_secret' => null]);
        $request = $this->jsonRequest($this->statusPayload([['id' => 'wamid.1', 'status' => 'sent']]));

        $this->assertTrue($this->client($connection)->verifyWebhook($request));
    }

    public function test_parses_status_events_sent_delivered_read(): void
    {
        $request = $this->jsonRequest($this->statusPayload([
            ['id' => 'wamid.sent', 'status' => 'sent', 'recipient_id' => '966500000001', 'timestamp' => '1700000000'],
            ['id' => 'wamid.delivered', 'status' => 'delivered', 'recipient_id' => '966500000002'],
            ['id' => 'wamid.read', 'status' => 'read', 'recipient_id' => '966500000003'],
        ]));

        $events = $this->client()->parseWebhook($request);

        $this->assertCount(3, $events);

        $this->assertSame('status', $events[0]['type']);
        $this->assertSame('wamid.sent', $events[0]['wamid']);
        $this->assertSame('sent', $events[0]['status']);
        $this->assertSame('966500000001', $events[0]['phone']);
        $this->assertNull($events[0]['code']);

        $this->assertSame('delivered', $events[1]['status']);
        $this->assertSame('read', $events[2]['status']);
    }

    public function test_parses_failed_status_with_error_code_131049(): void
    {
        $request = $this->jsonRequest($this->statusPayload([[
            'id' => 'wamid.failed',
            'status' => 'failed',
            'recipient_id' => '966500000000',
            'errors' => [[
                'code' => 131049,
                'title' => 'This message was not delivered to maintain healthy ecosystem engagement.',
                'error_data' => ['details' => 'Per-user marketing limit reached.'],
            ]],
        ]]));

        $events = $this->client()->parseWebhook($request);

        $this->assertCount(1, $events);
        $this->assertSame('status', $events[0]['type']);
        $this->assertSame('failed', $events[0]['status']);
        $this->assertSame('131049', $events[0]['code']);
        $this->assertStringContainsString('healthy ecosystem engagement', $events[0]['reason']);
    }

    public function test_parses_inbound_text_message(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'contacts' => [['wa_id' => '966500000000', 'profile' => ['name' => 'Sara']]],
                        'messages' => [[
                            'id' => 'wamid.in',
                            'from' => '966500000000',
                            'type' => 'text',
                            'text' => ['body' => 'Hello there'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $events = $this->client()->parseWebhook($this->jsonRequest($payload));

        $this->assertCount(1, $events);
        $this->assertSame('inbound', $events[0]['type']);
        $this->assertSame('966500000000', $events[0]['phone']);
        $this->assertSame('Sara', $events[0]['contact_name']);
        $this->assertSame('text', $events[0]['message_type']);
    }

    public function test_parses_reaction_message(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messages' => [[
                            'id' => 'wamid.reactionmsg',
                            'from' => '966500000000',
                            'type' => 'reaction',
                            'reaction' => ['message_id' => 'wamid.target', 'emoji' => '👍'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $events = $this->client()->parseWebhook($this->jsonRequest($payload));

        $this->assertCount(1, $events);
        $this->assertSame('reaction', $events[0]['type']);
        $this->assertSame('wamid.target', $events[0]['wamid']);
        $this->assertSame('👍', $events[0]['emoji']);
        $this->assertSame('966500000000', $events[0]['phone']);
    }

    public function test_ignores_non_message_changes(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [['field' => 'account_update', 'value' => ['x' => 'y']]],
            ]],
        ];

        $this->assertSame([], $this->client()->parseWebhook($this->jsonRequest($payload)));
    }
}
