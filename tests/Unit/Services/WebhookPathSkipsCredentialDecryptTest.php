<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\Fixtures\CredentialSpyConnection;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Http\Request;

/**
 * Proves the status-webhook path (verify + parse) never decrypts the
 * connection's `encrypted:array` credentials: credential resolution is lazy, so
 * only an actual API call pays the decrypt. Verification needs only the separate
 * `webhook_secret` column and parsing needs only the request body, so a
 * high-volume status webhook avoids the per-event decrypt entirely.
 *
 * Behavior is otherwise unchanged: verify still validates the signature and
 * parse still produces the same canonical events.
 */
class WebhookPathSkipsCredentialDecryptTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);

        // The connection is the only credential source.
        $app['config']->set('wba.api_url', null);
        $app['config']->set('wba.app_id', null);
        $app['config']->set('wba.business_account_id', null);
        $app['config']->set('wba.phone_number_id', null);
        $app['config']->set('wba.access_token', null);
        $app['config']->set('wba.faal.bearer_token', null);
        $app['config']->set('wba.webhook.secret', null);
    }

    protected function spyConnection(string $provider, array $credentials): CredentialSpyConnection
    {
        $connection = new CredentialSpyConnection;
        $connection->forceFill([
            'name' => ucfirst($provider).' Primary',
            'provider' => $provider,
            'webhook_secret' => 'connection-secret',
            'webhook_verify_token' => 'connection-verify-token',
            'is_active' => true,
            'credentials' => $credentials,
        ])->save();

        // Reload through the spy so reads of `credentials` are counted from a
        // cold model (mirrors how the job/controller resolve the connection).
        // Use the instance query (not the static ::query() override, which
        // resolves the configured base model class) to keep the spy subclass.
        $fresh = (new CredentialSpyConnection)->newQuery()->whereKey($connection->getKey())->firstOrFail();
        $fresh->credentialReads = 0;

        return $fresh;
    }

    protected function metaStatusRequest(): Request
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => ['statuses' => [['id' => 'wamid.x', 'status' => 'delivered']]],
                ]],
            ]],
        ];

        $body = json_encode($payload);
        $signature = 'sha256='.hash_hmac('sha256', $body, 'connection-secret');

        return Request::create(
            uri: '',
            method: 'POST',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $signature,
            ],
            content: $body,
        );
    }

    public function test_meta_verify_and_parse_do_not_decrypt_credentials(): void
    {
        $connection = $this->spyConnection('meta', [
            'access_token' => 'conn-token',
            'phone_number_id' => 'conn-phone',
            'business_account_id' => 'conn-business',
        ]);

        $client = (new MetaApiClient)->forConnection($connection);

        $request = $this->metaStatusRequest();

        // The signature gate uses only the plaintext webhook_secret column.
        $this->assertTrue($client->verifyWebhook($request));

        $events = $client->parseWebhook($request);

        $this->assertCount(1, $events);
        $this->assertSame('status', $events[0]['type']);
        $this->assertSame('delivered', $events[0]['status']);
        $this->assertSame('wamid.x', $events[0]['wamid']);

        // The whole webhook path touched the credentials ZERO times.
        $this->assertSame(0, $connection->credentialReads, 'Webhook verify+parse must not decrypt credentials.');

        // An actual API call resolves credentials lazily — proving the decrypt
        // simply moved off the hot path rather than disappearing.
        $this->assertTrue($client->isConfigured());
        $this->assertGreaterThanOrEqual(1, $connection->credentialReads, 'An API call must resolve credentials.');
        $this->assertSame('conn-token', $client->getAccessToken());
    }

    public function test_faal_verify_and_parse_do_not_decrypt_credentials(): void
    {
        $connection = $this->spyConnection('faal', [
            'bearer_token' => 'conn-faal-token',
            'base_url' => 'https://faal.example.test/api',
        ]);

        $client = (new FaalApiClient)->forConnection($connection);

        // Faal verification echoes the shared secret (plaintext column) back.
        $request = Request::create(
            uri: '',
            method: 'POST',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FAAL_TOKEN' => 'connection-secret'],
            content: json_encode([
                'data' => [['message_id' => 'fm-1', 'is_delivered' => 1]],
            ]),
        );

        $this->assertTrue($client->verifyWebhook($request));

        $events = $client->parseWebhook($request);

        $this->assertCount(1, $events);
        $this->assertSame('status', $events[0]['type']);
        $this->assertSame('delivered', $events[0]['status']);
        $this->assertSame('fm-1', $events[0]['wamid']);

        $this->assertSame(0, $connection->credentialReads, 'Webhook verify+parse must not decrypt credentials.');

        $this->assertTrue($client->isConfigured());
        $this->assertGreaterThanOrEqual(1, $connection->credentialReads, 'An API call must resolve credentials.');
        $this->assertSame('conn-faal-token', $client->getBearerToken());
    }
}
