<?php

namespace Asimnet\WbaFilament\Filament\Widgets;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class WbaMessageStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return WbaPlugin::get()->isAuthorized() && WbaPlugin::get()->hasStatsWidget();
    }

    protected function getStats(): array
    {
        $cacheKey = 'wba_message_stats_'.now()->format('Y-m-d-H');
        $cacheTtl = 300; // 5 minutes

        $stats = Cache::remember($cacheKey, $cacheTtl, function () {
            return $this->calculateStats();
        });

        return [
            Stat::make(__('wba-filament::wba.stats.total_messages'), $stats['total'])
                ->description(__('wba-filament::wba.stats.total_description'))
                ->descriptionIcon('heroicon-o-chat-bubble-left-right')
                ->color('gray'),

            Stat::make(__('wba-filament::wba.stats.sent_today'), $stats['sent_today'])
                ->description(__('wba-filament::wba.stats.sent_today_description'))
                ->descriptionIcon('heroicon-o-paper-airplane')
                ->color('success')
                ->chart($stats['sent_chart']),

            Stat::make(__('wba-filament::wba.stats.delivered'), $stats['delivered'])
                ->description($this->formatPercentage($stats['delivered'], $stats['total']).' '.__('wba-filament::wba.stats.delivery_rate'))
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('info'),

            Stat::make(__('wba-filament::wba.stats.read'), $stats['read'])
                ->description($this->formatPercentage($stats['read'], $stats['total']).' '.__('wba-filament::wba.stats.read_rate'))
                ->descriptionIcon('heroicon-o-eye')
                ->color('primary'),

            Stat::make(__('wba-filament::wba.stats.failed'), $stats['failed'])
                ->description($this->formatPercentage($stats['failed'], $stats['total']).' '.__('wba-filament::wba.stats.failure_rate'))
                ->descriptionIcon('heroicon-o-x-circle')
                ->color($stats['failed'] > 0 ? 'danger' : 'success'),

            Stat::make(__('wba-filament::wba.stats.pending'), $stats['pending'])
                ->description(__('wba-filament::wba.stats.pending_description'))
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),
        ];
    }

    protected function calculateStats(): array
    {
        $total = WbaMessage::count();
        $today = now()->startOfDay();

        // Status counts
        $statusCounts = WbaMessage::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Sent today
        $sentToday = WbaMessage::whereDate('sent_at', $today)->count();

        // Chart data for last 7 days
        $sentChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->startOfDay();
            $sentChart[] = WbaMessage::whereDate('sent_at', $date)->count();
        }

        return [
            'total' => $total,
            'sent_today' => $sentToday,
            'delivered' => $statusCounts[MessageStatus::Delivered->value] ?? 0,
            'read' => $statusCounts[MessageStatus::Read->value] ?? 0,
            'failed' => $statusCounts[MessageStatus::Failed->value] ?? 0,
            'pending' => ($statusCounts[MessageStatus::Pending->value] ?? 0) + ($statusCounts[MessageStatus::Queued->value] ?? 0),
            'sent_chart' => $sentChart,
        ];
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
        return '60s';
    }
}
