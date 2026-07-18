<?php

namespace Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages;

use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Filament\Actions;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;

class ViewWbaTemplate extends ViewRecord
{
    protected static string $resource = WbaTemplateResource::class;

    public int $analyticsPeriod = 7;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('enableAnalytics')
                ->label(__('wba-filament::analytics.enable_insights'))
                ->icon('heroicon-o-chart-bar')
                ->color('warning')
                ->visible(fn () => $this->shouldShowEnableAnalyticsButton())
                ->requiresConfirmation()
                ->modalHeading(__('wba-filament::analytics.enable_insights'))
                ->modalDescription(__('wba-filament::analytics.enable_insights_confirm'))
                ->action(function () {
                    $this->enableTemplateAnalytics();
                }),
            Actions\EditAction::make(),
        ];
    }

    protected function shouldShowEnableAnalyticsButton(): bool
    {
        if (! $this->record->meta_template_id) {
            return false;
        }

        $analytics = $this->getTemplateAnalytics();

        return isset($analytics['_insights_not_enabled']);
    }

    public function enableTemplateAnalytics(): void
    {
        $apiClient = app(MetaApiClient::class);

        if ($apiClient->enableTemplateAnalytics()) {
            // Clear all period caches
            foreach ([7, 14, 30] as $days) {
                $cacheKey = 'wba_template_analytics_'.$this->record->id.'_'.$days.'d_'.now()->format('Y-m-d');
                Cache::forget($cacheKey);
            }

            Notification::make()
                ->title(__('wba-filament::analytics.insights_enabled'))
                ->success()
                ->send();

            // Refresh the page
            $this->redirect(static::getUrl(['record' => $this->record]));
        } else {
            Notification::make()
                ->title(__('wba-filament::analytics.insights_enable_failed'))
                ->body(__('wba-filament::analytics.insights_enable_failed_hint'))
                ->danger()
                ->send();
        }
    }

    public function updateAnalyticsPeriod(int $period): void
    {
        $this->analyticsPeriod = $period;
    }

    public function infolist(Schema $schema): Schema
    {
        // Declare custom columns: without this, resource pages force a 2-column
        // root grid and the layout below renders at half the page width.
        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->schema([
                    // ---- Main column: rendered template + analytics ----
                    Group::make([
                        Section::make(__('wba-filament::templates.preview.title'))
                            ->icon('heroicon-o-device-phone-mobile')
                            ->schema([
                                View::make('wba-filament::components.template-form-preview')
                                    ->viewData(fn () => [
                                        ...$this->getTemplatePreviewData(),
                                        'emptyHint' => __('wba-filament::templates.preview.no_content'),
                                    ]),
                            ]),

                        Section::make(__('wba-filament::analytics.template_analytics'))
                            ->description(__('wba-filament::analytics.periods.last_7_days'))
                            ->icon('heroicon-o-chart-bar')
                            ->schema(fn (): array => $this->getAnalyticsSchema())
                            ->collapsible()
                            ->visible(fn () => $this->hasTemplateAnalytics()),
                    ])->columnSpan(['default' => 1, 'lg' => 2]),

                    // ---- Sidebar column: template details ----
                    Group::make([
                        Section::make(__('wba-filament::templates.sections.details'))
                            ->icon('heroicon-o-identification')
                            ->schema([
                                TextEntry::make('name')
                                    ->label(__('wba-filament::templates.fields.name'))
                                    ->weight('bold'),

                                TextEntry::make('meta_template_name')
                                    ->label(__('wba-filament::templates.fields.meta_template_name'))
                                    ->fontFamily('mono')
                                    ->copyable(),

                                TextEntry::make('language')
                                    ->label(__('wba-filament::templates.fields.language'))
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => __("wba-filament::wba.languages.{$state}")),

                                TextEntry::make('category')
                                    ->label(__('wba-filament::templates.fields.category'))
                                    ->badge()
                                    ->placeholder('-'),

                                TextEntry::make('status')
                                    ->label(__('wba-filament::templates.fields.status'))
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'APPROVED' => 'success',
                                        'PENDING' => 'warning',
                                        'REJECTED' => 'danger',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => __('wba-filament::wba.template_status.'.strtolower($state))),

                                TextEntry::make('quality_score')
                                    ->label(__('wba-filament::templates.fields.quality_score'))
                                    ->badge()
                                    ->color(fn (?string $state): string => match ($state) {
                                        'GREEN' => 'success',
                                        'YELLOW' => 'warning',
                                        'RED' => 'danger',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (?string $state): string => __('wba-filament::templates.quality_scores.'.strtolower($state ?? 'unknown')))
                                    ->placeholder(__('wba-filament::templates.quality_scores.unknown')),

                                IconEntry::make('is_active')
                                    ->label(__('wba-filament::templates.fields.is_active'))
                                    ->boolean(),
                            ]),

                        Section::make(__('wba-filament::templates.sections.usage_stats'))
                            ->icon('heroicon-o-clock')
                            ->schema([
                                TextEntry::make('messages_count')
                                    ->label(__('wba-filament::templates.fields.messages_count'))
                                    ->state(fn (): string => number_format($this->record->messages()->count())),

                                TextEntry::make('synced_at')
                                    ->label(__('wba-filament::templates.fields.synced_at'))
                                    ->dateTime()
                                    ->placeholder('-'),

                                TextEntry::make('created_at')
                                    ->label(__('wba-filament::templates.fields.created_at'))
                                    ->dateTime(),

                                TextEntry::make('updated_at')
                                    ->label(__('wba-filament::templates.fields.updated_at'))
                                    ->dateTime(),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 1]),
                ]),
        ]);
    }

    /**
     * Build the WhatsApp preview view data from the record's Meta components.
     *
     * @return array<string, mixed>
     */
    protected function getTemplatePreviewData(): array
    {
        $components = collect($this->record->components ?? []);
        $header = $components->firstWhere('type', 'HEADER');

        return [
            'headerFormat' => $header['format'] ?? null,
            'headerText' => $header['text'] ?? null,
            'bodyText' => $components->firstWhere('type', 'BODY')['text'] ?? null,
            'footerText' => $components->firstWhere('type', 'FOOTER')['text'] ?? null,
            'buttons' => $components->firstWhere('type', 'BUTTONS')['buttons'] ?? [],
        ];
    }

    protected function hasTemplateAnalytics(): bool
    {
        return ! empty($this->record->meta_template_id);
    }

    protected function getAnalyticsSchema(): array
    {
        $analytics = $this->getTemplateAnalytics();

        // Check if Template Insights is not enabled
        if (isset($analytics['_insights_not_enabled'])) {
            return [
                TextEntry::make('insights_warning')
                    ->hiddenLabel()
                    ->state(new HtmlString(
                        '<div class="rounded-lg border border-warning-300 bg-warning-50 p-4 dark:border-warning-600 dark:bg-warning-950">'.
                        '<div class="flex items-center gap-2">'.
                        '<x-heroicon-o-exclamation-triangle class="h-5 w-5 text-warning-500" />'.
                        '<span class="font-medium text-warning-800 dark:text-warning-200">'.
                        __('wba-filament::analytics.insights_not_enabled').
                        '</span>'.
                        '</div>'.
                        '<p class="mt-2 text-sm text-warning-700 dark:text-warning-300">'.
                        __('wba-filament::analytics.insights_not_enabled_hint').
                        '</p>'.
                        '</div>'
                    )),
            ];
        }

        if (empty($analytics)) {
            return [
                TextEntry::make('no_analytics')
                    ->hiddenLabel()
                    ->state(new HtmlString(
                        '<div class="rounded-lg border border-gray-300 bg-gray-50 p-4 dark:border-gray-600 dark:bg-gray-800">'.
                        '<span class="text-gray-600 dark:text-gray-400">'.
                        __('wba-filament::analytics.no_template_analytics').
                        '</span>'.
                        '</div>'
                    )),
            ];
        }

        // Calculate rates
        $sent = $analytics['sent'] ?? 0;
        $delivered = $analytics['delivered'] ?? 0;
        $read = $analytics['read'] ?? 0;
        $clicked = $analytics['clicked'] ?? 0;

        $deliveryRate = $sent > 0 ? round(($delivered / $sent) * 100, 1) : 0;
        $readRate = $delivered > 0 ? round(($read / $delivered) * 100, 1) : 0;
        $clickRate = $read > 0 ? round(($clicked / $read) * 100, 1) : 0;

        return [
            // Info about data source
            $this->getAnalyticsInfoAlert(),

            // Main stats grid
            Grid::make(4)
                ->schema([
                    TextEntry::make('sent')
                        ->label(__('wba-filament::analytics.template_sent'))
                        ->state(number_format($sent))
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success'),
                    TextEntry::make('delivered')
                        ->label(__('wba-filament::analytics.template_delivered'))
                        ->state(number_format($delivered))
                        ->icon('heroicon-o-check-circle')
                        ->color('info')
                        ->helperText($deliveryRate.'%'),
                    TextEntry::make('read')
                        ->label(__('wba-filament::analytics.template_read'))
                        ->state(number_format($read))
                        ->icon('heroicon-o-eye')
                        ->color('primary')
                        ->helperText($readRate.'%'),
                    TextEntry::make('clicked')
                        ->label(__('wba-filament::analytics.template_clicked'))
                        ->state(number_format($clicked))
                        ->icon('heroicon-o-cursor-arrow-rays')
                        ->color('warning')
                        ->helperText($clickRate.'%'),
                ]),

            // Rates section
            Section::make(__('wba-filament::analytics.conversion_rates'))
                ->schema([
                    Grid::make(3)
                        ->schema([
                            $this->getRateEntry('delivery_rate', $deliveryRate, 'success'),
                            $this->getRateEntry('read_rate', $readRate, 'info'),
                            $this->getRateEntry('click_rate', $clickRate, 'warning'),
                        ]),
                ])
                ->collapsed()
                ->collapsible(),
        ];
    }

    protected function getAnalyticsInfoAlert(): Component
    {
        $periodLabel = match ($this->analyticsPeriod) {
            7 => __('wba-filament::analytics.periods.last_7_days'),
            14 => __('wba-filament::analytics.periods.last_14_days'),
            30 => __('wba-filament::analytics.periods.last_30_days'),
            default => __('wba-filament::analytics.periods.last_7_days'),
        };

        return TextEntry::make('info_alert')
            ->hiddenLabel()
            ->state(new HtmlString(
                '<div class="rounded-lg border border-info-300 bg-info-50 p-3 dark:border-info-600 dark:bg-info-950">'.
                '<div class="text-sm text-info-800 dark:text-info-200">'.
                '<strong>'.__('wba-filament::analytics.data_source').':</strong> '.
                __('wba-filament::analytics.data_from_meta').' · '.
                '<span class="text-primary-600 dark:text-primary-400">'.$periodLabel.'</span>'.
                '<br><span class="text-info-600 dark:text-info-400 text-xs">'.
                __('wba-filament::analytics.data_cached_note').
                '</span>'.
                '</div>'.
                '</div>'
            ));
    }

    protected function getRateEntry(string $key, float $rate, string $color): TextEntry
    {
        $progressBar = $this->getProgressBarHtml($rate, $color);

        return TextEntry::make($key)
            ->label(__('wba-filament::analytics.'.$key))
            ->state(new HtmlString(
                '<div class="flex items-center gap-3">'.
                '<span class="font-bold text-lg">'.$rate.'%</span>'.
                $progressBar.
                '</div>'
            ))
            ->columnSpan(1);
    }

    protected function getProgressBarHtml(float $percentage, string $color): string
    {
        $bgColors = [
            'success' => 'bg-success-500',
            'info' => 'bg-info-500',
            'warning' => 'bg-warning-500',
            'primary' => 'bg-primary-500',
            'danger' => 'bg-danger-500',
        ];

        $bgColor = $bgColors[$color] ?? 'bg-gray-500';

        return '<div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">'.
            '<div class="h-full '.$bgColor.' transition-all duration-300" style="width: '.min($percentage, 100).'%"></div>'.
            '</div>';
    }

    protected function getTemplateAnalytics(): array
    {
        if (! $this->record->meta_template_id) {
            return [];
        }

        $cacheKey = 'wba_template_analytics_'.$this->record->id.'_'.$this->analyticsPeriod.'d_'.now()->format('Y-m-d');
        $cacheTtl = 3600; // 1 hour

        return Cache::remember($cacheKey, $cacheTtl, function () {
            $apiClient = app(MetaApiClient::class);

            if (! $apiClient->isConfigured()) {
                return [];
            }

            $end = now()->timestamp;
            // Use selected period (default 7 days)
            // Note: Longer periods may hit API pagination limits (~25 data points)
            $start = now()->subDays($this->analyticsPeriod)->timestamp;

            $data = $apiClient->getTemplateAnalytics(
                (string) $start,
                (string) $end,
                [$this->record->meta_template_id],
                'DAILY'
            );

            if (empty($data)) {
                return [];
            }

            // Aggregate analytics for this template
            // API returns: [{ data_points: [{ sent, delivered, read, clicked }] }]
            $result = [
                'sent' => 0,
                'delivered' => 0,
                'read' => 0,
                'clicked' => 0,
            ];

            foreach ($data as $item) {
                // Each item contains data_points array with the actual metrics
                foreach ($item['data_points'] ?? [] as $dataPoint) {
                    $result['sent'] += $dataPoint['sent'] ?? 0;
                    $result['delivered'] += $dataPoint['delivered'] ?? 0;
                    $result['read'] += $dataPoint['read'] ?? 0;

                    // Handle clicked as array of button clicks
                    // Each item may have a 'count' field for quick_reply buttons
                    // cta_url buttons don't have a count field, so we count occurrences
                    if (isset($dataPoint['clicked']) && is_array($dataPoint['clicked'])) {
                        foreach ($dataPoint['clicked'] as $click) {
                            $result['clicked'] += $click['count'] ?? 1;
                        }
                    } elseif (isset($dataPoint['clicked']) && is_numeric($dataPoint['clicked'])) {
                        // Fallback for simple numeric clicked value
                        $result['clicked'] += $dataPoint['clicked'];
                    }
                }
            }

            return $result;
        });
    }
}
