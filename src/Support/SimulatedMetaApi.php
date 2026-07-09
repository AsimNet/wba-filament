<?php

namespace Asimnet\WbaFilament\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Intercepts every Meta Graph API call with realistic canned responses.
 * Registered by the service provider when wba.simulate is enabled, so the
 * whole plugin can be evaluated or demoed without a Meta Business account.
 */
class SimulatedMetaApi
{
    public static function register(): void
    {
        Http::fake([
            'graph.facebook.com/*' => fn (Request $request) => Http::response(static::respond($request)),
            'lookaside.fbsbx.com/*' => Http::response('simulated-media', 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    public static function fakeWamid(): string
    {
        return 'wamid.SIM'.Str::upper(Str::random(24));
    }

    /**
     * @return array<string, mixed>
     */
    protected static function respond(Request $request): array
    {
        $url = $request->url();
        $method = $request->method();

        if (Str::contains($url, '/message_templates')) {
            return $method === 'POST'
                ? ['id' => 'sim_template_'.Str::lower(Str::random(10)), 'status' => 'PENDING', 'category' => 'UTILITY']
                : ['data' => static::sampleTemplates()];
        }

        if ($method === 'POST' && Str::contains($url, ['/messages', '/marketing_messages'])) {
            $to = $request->data()['to'] ?? '966500000000';

            return [
                'messaging_product' => 'whatsapp',
                'contacts' => [['input' => $to, 'wa_id' => $to]],
                'messages' => [['id' => static::fakeWamid()]],
            ];
        }

        if (Str::contains($url, 'conversation_analytics')) {
            return ['conversation_analytics' => ['data' => static::sampleConversationAnalytics()]];
        }

        if (Str::contains($url, 'template_analytics')) {
            return ['template_analytics' => ['data' => []]];
        }

        if (Str::contains($url, 'analytics')) {
            return ['analytics' => ['data' => static::sampleMessagingAnalytics()]];
        }

        if (Str::contains($url, 'quality_score')) {
            return ['id' => 'sim_template', 'quality_score' => ['score' => 'GREEN']];
        }

        if (Str::contains($url, 'marketing_messages_onboarding_status')) {
            return ['id' => 'sim', 'marketing_messages_onboarding_status' => 'ONBOARDED'];
        }

        if (Str::contains($url, 'marketing_messages_lite_api_status')) {
            return ['id' => 'sim', 'marketing_messages_lite_api_status' => 'ELIGIBLE'];
        }

        if (Str::contains($url, ['/uploads', 'upload:'])) {
            return ['id' => 'upload:sim_'.Str::lower(Str::random(8)), 'h' => '4:sim-media-handle'];
        }

        return [
            'success' => true,
            'id' => 'sim_'.Str::lower(Str::random(8)),
            'url' => 'https://lookaside.fbsbx.com/simulated',
            'mime_type' => 'image/jpeg',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function sampleTemplates(): array
    {
        return [
            [
                'id' => 'sim_1001',
                'name' => 'order_confirmation',
                'status' => 'APPROVED',
                'category' => 'UTILITY',
                'language' => 'ar',
                'components' => [
                    ['type' => 'BODY', 'text' => 'مرحباً {{1}}، تم تأكيد طلبك رقم {{2}} بنجاح.'],
                    ['type' => 'FOOTER', 'text' => 'شكراً لتعاملكم معنا'],
                ],
                'quality_score' => ['score' => 'GREEN'],
            ],
            [
                'id' => 'sim_1002',
                'name' => 'appointment_reminder',
                'status' => 'APPROVED',
                'category' => 'UTILITY',
                'language' => 'en',
                'components' => [
                    ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Appointment reminder'],
                    ['type' => 'BODY', 'text' => 'Hi {{1}}, this is a reminder for your appointment on {{2}}.'],
                    ['type' => 'BUTTONS', 'buttons' => [
                        ['type' => 'QUICK_REPLY', 'text' => 'Confirm'],
                        ['type' => 'QUICK_REPLY', 'text' => 'Reschedule'],
                    ]],
                ],
                'quality_score' => ['score' => 'GREEN'],
            ],
        ];
    }

    /**
     * @return array<int, array<string, int>>
     */
    protected static function sampleMessagingAnalytics(): array
    {
        $points = [];
        $start = now()->subDays(30)->startOfDay();

        for ($i = 0; $i < 30; $i++) {
            $dayStart = $start->copy()->addDays($i);
            $sent = 40 + (($i * 17 + 11) % 60);

            $points[] = [
                'start' => $dayStart->timestamp,
                'end' => $dayStart->copy()->addDay()->timestamp,
                'sent' => $sent,
                'delivered' => (int) round($sent * 0.96),
            ];
        }

        return $points;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function sampleConversationAnalytics(): array
    {
        return [
            ['conversation_category' => 'MARKETING', 'count' => 34],
            ['conversation_category' => 'UTILITY', 'count' => 88],
            ['conversation_category' => 'SERVICE', 'count' => 51],
        ];
    }
}
