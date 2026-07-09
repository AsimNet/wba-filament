<?php

namespace Asimnet\WbaFilament\Tests\Feature\Http;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Events\MessageDelivered;
use Asimnet\WbaFilament\Events\MessageFailed;
use Asimnet\WbaFilament\Events\MessageRead;
use Asimnet\WbaFilament\Events\MessageSent;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Event;

class WebhookControllerTest extends TestCase
{
    protected WbaTemplate $template;

    protected string $webhookUrl = '/api/wba/webhook';

    protected function setUp(): void
    {
        parent::setUp();

        config(['wba.webhook.enabled' => true]);
        config(['wba.webhook.verify_token' => 'test_verify_token']);
        config(['wba.webhook.secret' => '']);  // Disable signature verification for tests

        $this->template = WbaTemplate::create([
            'name' => 'Test Template',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Positional,
        ]);
    }

    public function test_verify_succeeds_with_valid_token(): void
    {
        $response = $this->get($this->webhookUrl.'?'.http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'test_verify_token',
            'hub_challenge' => 'challenge_string_123',
        ]));

        $response->assertStatus(200);
        $response->assertSee('challenge_string_123');
    }

    public function test_verify_fails_with_invalid_token(): void
    {
        $response = $this->get($this->webhookUrl.'?'.http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'invalid_token',
            'hub_challenge' => 'challenge_string_123',
        ]));

        $response->assertStatus(403);
    }

    public function test_verify_fails_with_wrong_mode(): void
    {
        $response = $this->get($this->webhookUrl.'?'.http_build_query([
            'hub_mode' => 'unsubscribe',
            'hub_verify_token' => 'test_verify_token',
            'hub_challenge' => 'challenge_string_123',
        ]));

        $response->assertStatus(403);
    }

    public function test_handle_rejects_unsigned_requests_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            $response = $this->postJson($this->webhookUrl, [
                'object' => 'whatsapp_business_account',
                'entry' => [],
            ]);

            $response->assertStatus(403);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_handle_allows_unsigned_requests_in_production_when_opted_in(): void
    {
        $this->app['env'] = 'production';
        config(['wba.webhook.allow_unsigned' => true]);

        try {
            $response = $this->postJson($this->webhookUrl, [
                'object' => 'whatsapp_business_account',
                'entry' => [],
            ]);

            $response->assertStatus(200);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_handle_returns_200_on_valid_payload(): void
    {
        $response = $this->postJson($this->webhookUrl, [
            'object' => 'whatsapp_business_account',
            'entry' => [],
        ]);

        $response->assertStatus(200);
        $response->assertSee('OK');
    }

    public function test_handle_updates_message_status_to_sent(): void
    {
        Event::fake([MessageSent::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'waba_message_id' => 'wamid.test123',
        ]);

        $response = $this->postJson($this->webhookUrl, $this->buildStatusPayload('wamid.test123', 'sent'));

        $response->assertStatus(200);

        $message->refresh();
        $this->assertEquals(MessageStatus::Sent, $message->status);
        $this->assertNotNull($message->sent_at);

        Event::assertDispatched(MessageSent::class);
    }

    public function test_handle_updates_message_status_to_delivered(): void
    {
        Event::fake([MessageDelivered::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
            'waba_message_id' => 'wamid.test123',
            'sent_at' => now(),
        ]);

        $response = $this->postJson($this->webhookUrl, $this->buildStatusPayload('wamid.test123', 'delivered'));

        $response->assertStatus(200);

        $message->refresh();
        $this->assertEquals(MessageStatus::Delivered, $message->status);
        $this->assertNotNull($message->delivered_at);

        Event::assertDispatched(MessageDelivered::class);
    }

    public function test_handle_updates_message_status_to_read(): void
    {
        Event::fake([MessageRead::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Delivered,
            'waba_message_id' => 'wamid.test123',
            'sent_at' => now(),
            'delivered_at' => now(),
        ]);

        $response = $this->postJson($this->webhookUrl, $this->buildStatusPayload('wamid.test123', 'read'));

        $response->assertStatus(200);

        $message->refresh();
        $this->assertEquals(MessageStatus::Read, $message->status);
        $this->assertNotNull($message->read_at);

        Event::assertDispatched(MessageRead::class);
    }

    public function test_handle_updates_message_status_to_failed(): void
    {
        Event::fake([MessageFailed::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
            'waba_message_id' => 'wamid.test123',
        ]);

        $payload = $this->buildStatusPayload('wamid.test123', 'failed', [
            ['code' => 131026, 'title' => 'Message Undeliverable', 'message' => 'Phone not registered'],
        ]);

        $response = $this->postJson($this->webhookUrl, $payload);

        $response->assertStatus(200);

        $message->refresh();
        $this->assertEquals(MessageStatus::Failed, $message->status);
        $this->assertNotNull($message->failed_at);
        $this->assertStringContainsString('Message Undeliverable', $message->getFailureReason());

        Event::assertDispatched(MessageFailed::class);
    }

    public function test_handle_ignores_unknown_message_id(): void
    {
        Event::fake();

        $response = $this->postJson($this->webhookUrl, $this->buildStatusPayload('wamid.unknown', 'sent'));

        $response->assertStatus(200);

        Event::assertNotDispatched(MessageSent::class);
    }

    public function test_handle_ignores_duplicate_status_updates(): void
    {
        Event::fake([MessageSent::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
            'waba_message_id' => 'wamid.test123',
            'sent_at' => now(),
        ]);

        $response = $this->postJson($this->webhookUrl, $this->buildStatusPayload('wamid.test123', 'sent'));

        $response->assertStatus(200);

        // Event should not be dispatched for duplicate status
        Event::assertNotDispatched(MessageSent::class);
    }

    public function test_handle_validates_signature_when_secret_configured(): void
    {
        config(['wba.webhook.secret' => 'test_secret']);

        $payload = json_encode(['entry' => []]);
        $signature = 'sha256='.hash_hmac('sha256', $payload, 'test_secret');

        $response = $this->postJson($this->webhookUrl, json_decode($payload, true), [
            'X-Hub-Signature-256' => $signature,
        ]);

        $response->assertStatus(200);
    }

    public function test_handle_rejects_invalid_signature(): void
    {
        config(['wba.webhook.secret' => 'test_secret']);

        $response = $this->postJson($this->webhookUrl, ['entry' => []], [
            'X-Hub-Signature-256' => 'sha256=invalid_signature',
        ]);

        $response->assertStatus(403);
    }

    public function test_handle_processes_multiple_status_updates(): void
    {
        Event::fake([MessageSent::class, MessageDelivered::class]);

        $message1 = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000001',
            'status' => MessageStatus::Pending,
            'waba_message_id' => 'wamid.test1',
        ]);

        $message2 = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000002',
            'status' => MessageStatus::Sent,
            'waba_message_id' => 'wamid.test2',
            'sent_at' => now(),
        ]);

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => 'business_id',
                    'changes' => [
                        [
                            'field' => 'messages',
                            'value' => [
                                'statuses' => [
                                    ['id' => 'wamid.test1', 'status' => 'sent', 'timestamp' => time()],
                                    ['id' => 'wamid.test2', 'status' => 'delivered', 'timestamp' => time()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson($this->webhookUrl, $payload);

        $response->assertStatus(200);

        $this->assertEquals(MessageStatus::Sent, $message1->fresh()->status);
        $this->assertEquals(MessageStatus::Delivered, $message2->fresh()->status);

        Event::assertDispatched(MessageSent::class);
        Event::assertDispatched(MessageDelivered::class);
    }

    public function test_handle_ignores_non_message_changes(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => 'business_id',
                    'changes' => [
                        [
                            'field' => 'account_update',
                            'value' => ['some' => 'data'],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson($this->webhookUrl, $payload);

        $response->assertStatus(200);
    }

    /**
     * Build a standard status webhook payload.
     */
    protected function buildStatusPayload(string $messageId, string $status, array $errors = []): array
    {
        $statusData = [
            'id' => $messageId,
            'status' => $status,
            'timestamp' => time(),
            'recipient_id' => '966500000000',
        ];

        if (! empty($errors)) {
            $statusData['errors'] = $errors;
        }

        return [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => 'business_id',
                    'changes' => [
                        [
                            'field' => 'messages',
                            'value' => [
                                'messaging_product' => 'whatsapp',
                                'metadata' => [
                                    'display_phone_number' => '966500000000',
                                    'phone_number_id' => 'phone_id',
                                ],
                                'statuses' => [$statusData],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
