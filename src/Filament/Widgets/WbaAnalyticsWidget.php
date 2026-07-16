<?php

namespace Asimnet\WbaFilament\Filament\Widgets;

use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class WbaAnalyticsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 11;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return WbaPlugin::get()->isAuthorized() && WbaPlugin::get()->hasAnalyticsWidget();
    }

    protected function getStats(): array
    {
        $cacheKey = 'wba_meta_analytics_'.now()->format('Y-m-d-H');
        $cacheTtl = 900; // 15 minutes

        $analytics = Cache::remember($cacheKey, $cacheTtl, function () {
            return $this->fetchAnalytics();
        });

        if (empty($analytics)) {
            return [
                Stat::make(__('wba-filament::analytics.no_data'), '-')
                    ->description(__('wba-filament::analytics.no_data_description'))
                    ->descriptionIcon('heroicon-o-exclamation-triangle')
                    ->color('warning'),
            ];
        }

        return [
            Stat::make(__('wba-filament::analytics.messages_sent'), number_format($analytics['sent'] ?? 0))
                ->description(__('wba-filament::analytics.last_30_days'))
                ->descriptionIcon('heroicon-o-paper-airplane')
                ->color('success')
                ->chart($analytics['sent_chart'] ?? []),

            Stat::make(__('wba-filament::analytics.messages_delivered'), number_format($analytics['delivered'] ?? 0))
                ->description($this->formatPercentage($analytics['delivered'] ?? 0, $analytics['sent'] ?? 0).' '.__('wba-filament::analytics.delivery_rate'))
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('info'),

            Stat::make(__('wba-filament::analytics.total_conversations'), number_format($analytics['conversations'] ?? 0))
                ->description(__('wba-filament::analytics.last_30_days'))
                ->descriptionIcon('heroicon-o-chat-bubble-left-right')
                ->color('primary'),

            Stat::make(__('wba-filament::analytics.marketing_conversations'), number_format($analytics['marketing_conversations'] ?? 0))
                ->description(__('wba-filament::analytics.marketing_description'))
                ->descriptionIcon('heroicon-o-megaphone')
                ->color('warning'),

            Stat::make(__('wba-filament::analytics.utility_conversations'), number_format($analytics['utility_conversations'] ?? 0))
                ->description(__('wba-filament::analytics.utility_description'))
                ->descriptionIcon('heroicon-o-wrench-screwdriver')
                ->color('gray'),

            Stat::make(__('wba-filament::analytics.service_conversations'), number_format($analytics['service_conversations'] ?? 0))
                ->description(__('wba-filament::analytics.service_description'))
                ->descriptionIcon('heroicon-o-lifebuoy')
                ->color('success'),
        ];
    }

    protected function fetchAnalytics(): array
    {
        $apiClient = app(MetaApiClient::class);

        if (! $apiClient->isConfigured()) {
            return [];
        }

        $end = now()->timestamp;
        $start = now()->subDays(30)->timestamp;

        // Fetch messaging analytics
        $messagingData = $apiClient->getMessagingAnalytics((string) $start, (string) $end, 'DAY');

        // Fetch conversation analytics
        $conversationData = $apiClient->getConversationAnalytics((string) $start, (string) $end, 'MONTHLY', ['conversation_category']);

        $result = [
            'sent' => 0,
            'delivered' => 0,
            'sent_chart' => [],
            'conversations' => 0,
            'marketing_conversations' => 0,
            'utility_conversations' => 0,
            'service_conversations' => 0,
        ];

        // Process messaging data
        if ($messagingData) {
            foreach ($messagingData as $dataPoint) {
                $result['sent'] += $dataPoint['sent'] ?? 0;
                $result['delivered'] += $dataPoint['delivered'] ?? 0;
                $result['sent_chart'][] = $dataPoint['sent'] ?? 0;
            }
        }

        // Process conversation data
        if ($conversationData) {
            foreach ($conversationData as $dataPoint) {
                $category = $dataPoint['conversation_category'] ?? null;
                $count = $dataPoint['count'] ?? 0;

                $result['conversations'] += $count;

                match ($category) {
                    'MARKETING' => $result['marketing_conversations'] += $count,
                    'UTILITY' => $result['utility_conversations'] += $count,
                    'SERVICE' => $result['service_conversations'] += $count,
                    'AUTHENTICATION' => $result['utility_conversations'] += $count,
                    default => null,
                };
            }
        }

        return $result;
    }

    protected function formatPercentage(int $value, int $total): string
    {
        if ($total === 0) {
            return '0%';
        }

        return round(($value / $total) * 100, 1).'%';
    }

    protected function getPollingInterval(): ?string
    {
        return '300s'; // 5 minutes
    }
}
