<?php

namespace Asimnet\WbaFilament\Console;

use Asimnet\WbaFilament\Jobs\ProcessWbaWebhookJob;
use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Support\SimulatedMetaApi;
use Illuminate\Console\Command;

class SimulateActivityCommand extends Command
{
    protected $signature = 'wba:simulate-activity
                            {--messages=5 : Number of incoming messages to generate}
                            {--phone= : Use a fixed sender phone number}
                            {--statuses : Also advance delivery statuses of recent outgoing messages}';

    protected $description = 'Generate simulated WhatsApp activity through the real webhook pipeline (requires WBA_SIMULATE=true)';

    protected const SAMPLE_SENDERS = [
        'أحمد العتيبي',
        'نورة القحطاني',
        'خالد الحربي',
        'سارة المطيري',
        'Mohammed Ali',
        'Fatimah Hassan',
    ];

    protected const SAMPLE_TEXTS = [
        'السلام عليكم، أريد الاستفسار عن خدماتكم',
        'هل يمكن تحديث بياناتي؟',
        'شكراً جزيلاً على التواصل',
        'متى موعد الفعالية القادمة؟',
        'أرغب في تسجيل أبنائي في النشاط',
        'Hello, I have a question about my order',
        'Can you send me the details please?',
        'Thank you!',
        'Is the office open tomorrow?',
    ];

    protected const SAMPLE_REPLIES = [
        'Thanks for reaching out! How can we help you today?',
        "We've received your message — a team member will follow up shortly.",
        'Sure! Let me check that for you right away.',
        'You can find all the details on our website. Anything else I can help with?',
        'Great question — the next event is on Saturday at 5 PM. See you there! 🎉',
    ];

    public function handle(): int
    {
        if (! config('wba.simulate', false)) {
            $this->error('Simulation mode is disabled. Set WBA_SIMULATE=true first — and never on a production database.');

            return self::FAILURE;
        }

        $count = max(1, (int) $this->option('messages'));
        $replies = 0;

        for ($i = 0; $i < $count; $i++) {
            $phone = $this->option('phone') ?: $this->randomPhone();
            $name = self::SAMPLE_SENDERS[array_rand(self::SAMPLE_SENDERS)];
            $text = self::SAMPLE_TEXTS[array_rand(self::SAMPLE_TEXTS)];

            ProcessWbaWebhookJob::dispatchSync($this->incomingMessagePayload($phone, $name, $text));

            // Answer every other chat with a canned agent reply so the
            // conversation view reads like a live inbox, not a void.
            if ($i % 2 === 1) {
                $this->simulateAgentReply($phone);
                $replies++;
            }
        }

        $this->info("Generated {$count} incoming message(s) and {$replies} agent replies through the webhook pipeline.");

        if ($this->option('statuses')) {
            $advanced = $this->advanceOutgoingStatuses();
            $this->info("Advanced delivery status for {$advanced} outgoing message(s).");
        }

        return self::SUCCESS;
    }

    protected function randomPhone(): string
    {
        return '9665'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    }

    /** Store an outgoing agent reply in the conversation, as the chat center would. */
    protected function simulateAgentReply(string $phone): void
    {
        WbaConversation::create([
            'waba_message_id' => SimulatedMetaApi::fakeWamid(),
            'phone' => $phone,
            'direction' => 'outgoing',
            'type' => 'text',
            'body' => self::SAMPLE_REPLIES[array_rand(self::SAMPLE_REPLIES)],
            'status' => 'delivered',
            'message_timestamp' => now(),
        ]);
    }

    /**
     * Build a Meta-shaped incoming text message webhook payload.
     *
     * @return array<string, mixed>
     */
    protected function incomingMessagePayload(string $phone, string $name, string $text): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '000000000000000',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '966500000000',
                            'phone_number_id' => '000000000000000',
                        ],
                        'contacts' => [[
                            'profile' => ['name' => $name],
                            'wa_id' => $phone,
                        ]],
                        'messages' => [[
                            'from' => $phone,
                            'id' => SimulatedMetaApi::fakeWamid(),
                            'timestamp' => (string) now()->timestamp,
                            'type' => 'text',
                            'text' => ['body' => $text],
                        ]],
                    ],
                ]],
            ]],
        ];
    }

    /**
     * Push recent outgoing messages one delivery status forward
     * (sent → delivered → read) through the webhook pipeline.
     */
    protected function advanceOutgoingStatuses(): int
    {
        $next = ['sent' => 'delivered', 'delivered' => 'read'];
        $advanced = 0;

        WbaMessage::query()
            ->whereNotNull('waba_message_id')
            ->whereIn('status', array_keys($next))
            ->latest('id')
            ->limit(20)
            ->get()
            ->each(function (WbaMessage $message) use ($next, &$advanced) {
                $status = $next[$message->status->value] ?? null;

                if (! $status) {
                    return;
                }

                ProcessWbaWebhookJob::dispatchSync($this->statusUpdatePayload($message, $status));
                $advanced++;
            });

        return $advanced;
    }

    /**
     * @return array<string, mixed>
     */
    protected function statusUpdatePayload(WbaMessage $message, string $status): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '000000000000000',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '966500000000',
                            'phone_number_id' => '000000000000000',
                        ],
                        'statuses' => [[
                            'id' => $message->waba_message_id,
                            'status' => $status,
                            'timestamp' => (string) now()->timestamp,
                            'recipient_id' => $message->recipient_phone,
                        ]],
                    ],
                ]],
            ]],
        ];
    }
}
