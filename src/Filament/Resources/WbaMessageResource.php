<?php

namespace Asimnet\WbaFilament\Filament\Resources;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource\Pages;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\WbaService;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components as FormInputs;
use Filament\Infolists\Components as InfolistEntries;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components as Layout;
use Filament\Schemas\Schema;
use Filament\Tables\Columns as TableColumns;
use Filament\Tables\Filters as TableFilters;
use Filament\Tables\Table;
use Illuminate\Contracts\Database\Eloquent\Builder;

class WbaMessageResource extends Resource
{
    protected static ?string $model = WbaMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    public static function canAccess(): bool
    {
        return WbaAuthorization::canViewMessages();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return WbaAuthorization::canViewMessages() && MetaApiClient::hasValidConnection();
    }

    public static function getNavigationGroup(): ?string
    {
        return WbaPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return WbaPlugin::get()->getNavigationSort() + 1;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::messages.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('wba-filament::messages.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('wba-filament::messages.plural_model_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Layout\Section::make(__('wba-filament::messages.sections.recipient'))
                    ->schema([
                        InfolistEntries\TextEntry::make('recipient_phone')
                            ->label(__('wba-filament::messages.fields.recipient_phone'))
                            ->copyable(),

                        InfolistEntries\TextEntry::make('template.name')
                            ->label(__('wba-filament::messages.fields.template')),
                    ])->columns(2),

                Layout\Section::make(__('wba-filament::messages.sections.status'))
                    ->schema([
                        InfolistEntries\TextEntry::make('status')
                            ->label(__('wba-filament::messages.fields.status'))
                            ->badge()
                            ->color(fn (MessageStatus $state): string => $state->getColor())
                            ->icon(fn (MessageStatus $state): string => $state->getIcon()),

                        InfolistEntries\TextEntry::make('waba_message_id')
                            ->label(__('wba-filament::messages.fields.waba_message_id'))
                            ->copyable()
                            ->placeholder('-'),
                    ])->columns(2),

                Layout\Section::make(__('wba-filament::messages.sections.timeline'))
                    ->schema([
                        InfolistEntries\TextEntry::make('created_at')
                            ->label(__('wba-filament::messages.fields.created_at'))
                            ->dateTime(),

                        InfolistEntries\TextEntry::make('scheduled_at')
                            ->label(__('wba-filament::messages.fields.scheduled_at'))
                            ->dateTime()
                            ->placeholder('-'),

                        InfolistEntries\TextEntry::make('sent_at')
                            ->label(__('wba-filament::messages.fields.sent_at'))
                            ->dateTime()
                            ->placeholder('-'),

                        InfolistEntries\TextEntry::make('delivered_at')
                            ->label(__('wba-filament::messages.fields.delivered_at'))
                            ->dateTime()
                            ->placeholder('-'),

                        InfolistEntries\TextEntry::make('read_at')
                            ->label(__('wba-filament::messages.fields.read_at'))
                            ->dateTime()
                            ->placeholder('-'),

                        InfolistEntries\TextEntry::make('failed_at')
                            ->label(__('wba-filament::messages.fields.failed_at'))
                            ->dateTime()
                            ->placeholder('-'),
                    ])->columns(3),

                Layout\Section::make(__('wba-filament::messages.sections.content'))
                    ->schema([
                        InfolistEntries\TextEntry::make('parameters')
                            ->label(__('wba-filament::messages.fields.parameters'))
                            ->formatStateUsing(fn ($state) => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                            ->markdown(),
                    ])
                    ->visible(fn (WbaMessage $record) => ! empty($record->parameters)),

                Layout\Section::make(__('wba-filament::messages.fields.failure_reason'))
                    ->schema([
                        InfolistEntries\TextEntry::make('failure_code')
                            ->label(__('wba-filament::messages.fields.failure_code'))
                            ->badge()
                            ->color('danger')
                            ->placeholder('-'),

                        InfolistEntries\TextEntry::make('failure_reason')
                            ->label(__('wba-filament::messages.fields.failure_reason'))
                            ->placeholder(fn (WbaMessage $record): string => $record->getFailureReason() ?? '-'),
                    ])
                    ->columns(2)
                    ->visible(fn (WbaMessage $record) => $record->status === MessageStatus::Failed),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TableColumns\TextColumn::make('id')
                    ->label(__('wba-filament::messages.fields.id'))
                    ->sortable(),

                TableColumns\TextColumn::make('recipient_phone')
                    ->label(__('wba-filament::messages.fields.recipient'))
                    ->searchable()
                    ->copyable(),

                TableColumns\TextColumn::make('messageable.'.static::messageableNameAttribute())
                    ->label(__('wba-filament::messages.fields.recipient'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(query: fn ($query, string $search) => static::applyMessageableSearch($query, $search)),

                TableColumns\TextColumn::make('template.name')
                    ->label(__('wba-filament::messages.fields.template'))
                    ->sortable(),

                TableColumns\TextColumn::make('waba_message_id')
                    ->label(__('wba-filament::messages.fields.waba_message_id'))
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TableColumns\TextColumn::make('last_status_updated_at')
                    ->label(__('wba-filament::messages.fields.last_status_updated_at'))
                    ->dateTime()
                    ->tooltip(__('wba-filament::messages.tooltips.last_status_updated_at'))
                    ->toggleable(),

                TableColumns\TextColumn::make('status')
                    ->label(__('wba-filament::messages.fields.status'))
                    ->badge()
                    ->color(fn (MessageStatus $state): string => $state->getColor())
                    ->icon(fn (MessageStatus $state): string => $state->getIcon()),

                TableColumns\TextColumn::make('failure_code')
                    ->label(__('wba-filament::messages.fields.failure_code'))
                    ->badge()
                    ->color('danger')
                    ->placeholder('-')
                    ->toggleable(),

                TableColumns\TextColumn::make('failure_reason')
                    ->label(__('wba-filament::messages.fields.failure_reason'))
                    ->color('danger')
                    ->wrap()
                    ->limit(60)
                    ->tooltip(fn (WbaMessage $record): ?string => $record->failure_reason)
                    ->placeholder('-')
                    ->toggleable(),

                TableColumns\TextColumn::make('scheduled_at')
                    ->label(__('wba-filament::messages.fields.scheduled_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                TableColumns\TextColumn::make('sent_at')
                    ->label(__('wba-filament::messages.fields.sent_at'))
                    ->dateTime()
                    ->sortable(),

                TableColumns\TextColumn::make('delivered_at')
                    ->label(__('wba-filament::messages.fields.delivered_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TableColumns\TextColumn::make('read_at')
                    ->label(__('wba-filament::messages.fields.read_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TableColumns\TextColumn::make('cancellable_until')
                    ->label(__('wba-filament::messages.fields.cancellable_until'))
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),

                TableColumns\TextColumn::make('created_at')
                    ->label(__('wba-filament::messages.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TableFilters\SelectFilter::make('status')
                    ->label(__('wba-filament::messages.filters.status'))
                    ->options(MessageStatus::class),

                TableFilters\SelectFilter::make('template_id')
                    ->label(__('wba-filament::messages.filters.template'))
                    ->relationship('template', 'name'),

                TableFilters\SelectFilter::make('connection_id')
                    ->label(__('wba-filament::messages.filters.connection'))
                    ->relationship('connection', 'name'),

                TableFilters\SelectFilter::make('campaign_id')
                    ->label(__('wba-filament::messages.filters.campaign'))
                    ->relationship('campaign', 'name'),

                TableFilters\Filter::make('recipient_phone')
                    ->label(__('wba-filament::messages.filters.recipient'))
                    ->form([
                        FormInputs\TextInput::make('value')
                            ->label(__('wba-filament::messages.fields.recipient_phone')),
                    ])
                    ->query(fn ($query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn ($q, $value) => $q->where('recipient_phone', 'ilike', "%{$value}%")
                    )),

                TableFilters\Filter::make('waba_message_id')
                    ->label(__('wba-filament::messages.filters.waba_message_id'))
                    ->form([
                        FormInputs\TextInput::make('value')
                            ->label(__('wba-filament::messages.fields.waba_message_id')),
                    ])
                    ->query(fn ($query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn ($q, $value) => $q->where('waba_message_id', 'ilike', "%{$value}%")
                    )),

                TableFilters\Filter::make('missing_waba_id')
                    ->label(__('wba-filament::messages.filters.missing_waba_id'))
                    ->query(fn ($query) => $query->whereNull('waba_message_id')),

                TableFilters\Filter::make('cancellable')
                    ->label(__('wba-filament::messages.filters.cancellable'))
                    ->query(fn ($query) => $query->cancellable()),

                TableFilters\Filter::make('created_at')
                    ->form([
                        FormInputs\DatePicker::make('from')
                            ->label(__('wba-filament::messages.filters.from')),
                        FormInputs\DatePicker::make('until')
                            ->label(__('wba-filament::messages.filters.until')),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make(),

                    Action::make('cancel')
                        ->label(__('wba-filament::messages.actions.cancel'))
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading(__('wba-filament::wba.confirmations.cancel_message'))
                        ->visible(fn (WbaMessage $record) => $record->canBeCancelled())
                        ->action(function (WbaMessage $record) {
                            if ($record->cancel()) {
                                Notification::make()
                                    ->success()
                                    ->title(__('wba-filament::messages.notifications.cancelled'))
                                    ->send();
                            } else {
                                Notification::make()
                                    ->danger()
                                    ->title(__('wba-filament::messages.notifications.cancel_failed'))
                                    ->send();
                            }
                        }),

                    Action::make('retry')
                        ->label(__('wba-filament::messages.actions.retry'))
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading(__('wba-filament::wba.confirmations.retry_message'))
                        ->visible(fn (WbaMessage $record) => $record->canBeRetried())
                        ->action(function (WbaMessage $record) {
                            app(WbaService::class)->retry($record);

                            Notification::make()
                                ->success()
                                ->title(__('wba-filament::messages.notifications.retry_queued'))
                                ->send();
                        }),

                    Action::make('sync_status')
                        ->label(__('wba-filament::messages.actions.sync_status'))
                        ->icon('heroicon-o-arrow-path-rounded-square')
                        ->visible(fn (WbaMessage $record) => filled($record->waba_message_id))
                        ->action(function (WbaMessage $record) {
                            $updated = self::syncMessageStatus($record);

                            if ($updated) {
                                Notification::make()
                                    ->success()
                                    ->title(__('wba-filament::messages.notifications.status_synced'))
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->danger()
                                ->title(__('wba-filament::messages.notifications.status_sync_not_supported'))
                                ->send();
                        }),

                    Action::make('preview')
                        ->label(__('wba-filament::messages.actions.preview'))
                        ->icon('heroicon-o-eye')
                        ->modalHeading(__('wba-filament::messages.preview.title'))
                        ->modalContent(fn (WbaMessage $record) => view('wba-filament::components.message-preview', [
                            'message' => $record,
                        ])),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('cancel_selected')
                        ->label(__('wba-filament::messages.actions.cancel_selected'))
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $cancelled = 0;
                            foreach ($records as $record) {
                                if ($record->cancel()) {
                                    $cancelled++;
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title(__('wba-filament::messages.notifications.bulk_cancelled', ['count' => $cancelled]))
                                ->send();
                        }),

                    BulkAction::make('sync_selected_statuses')
                        ->label(__('wba-filament::messages.actions.sync_selected_statuses'))
                        ->icon('heroicon-o-arrow-path-rounded-square')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $client = app(MetaApiClient::class);
                            $updated = 0;
                            $attempted = 0;
                            $notSupported = false;

                            foreach ($records as $record) {
                                if (empty($record->waba_message_id)) {
                                    continue;
                                }

                                $attempted++;

                                $result = self::syncMessageStatus($record, $client);

                                if ($result === null) {
                                    $notSupported = true;

                                    continue;
                                }

                                if ($result) {
                                    $updated++;
                                }
                            }

                            $notification = Notification::make()
                                ->title(__('wba-filament::messages.notifications.bulk_status_synced', ['count' => $updated, 'total' => $attempted]));

                            $updated > 0
                                ? $notification->success()
                                : $notification->danger();

                            $notification->send();

                            if ($notSupported) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('wba-filament::messages.notifications.status_sync_not_supported'))
                                    ->send();
                            }
                        }),

                    BulkAction::make('retry_failed')
                        ->label(__('wba-filament::messages.actions.retry_failed'))
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $retried = 0;

                            foreach ($records as $record) {
                                if (! $record->canBeRetried()) {
                                    continue;
                                }

                                $record->update([
                                    'status' => MessageStatus::Pending,
                                    'failed_at' => null,
                                    'cancellable_until' => WbaMessage::calculateCancellableUntil(),
                                ]);

                                SendWbaMessage::dispatch($record);
                                $retried++;
                            }

                            Notification::make()
                                ->title(__('wba-filament::messages.notifications.bulk_retry', ['count' => $retried]))
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->emptyStateHeading(__('wba-filament::messages.table.empty'))
            ->emptyStateDescription(__('wba-filament::messages.table.empty_description'));
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWbaMessages::route('/'),
            'view' => Pages\ViewWbaMessage::route('/{record}'),
        ];
    }

    /**
     * The related-model attribute shown for the polymorphic messageable.
     *
     * Config-driven so the package never hard-codes a host model. Defaults to
     * `name`, which exists on most notifiable models.
     */
    protected static function messageableNameAttribute(): string
    {
        $attribute = config('wba.messageable.name_attribute', 'name');

        return is_string($attribute) && $attribute !== '' ? $attribute : 'name';
    }

    /**
     * Apply the recipient (messageable) search to the messages query.
     *
     * Hosts can plug in model-aware search by binding a callable to
     * `config('wba.messageable.search')` — e.g. HSB searches its `User` model by
     * full name + family id. When no callable is configured the package falls
     * back to a generic morph search over the configured name attribute, so the
     * column stays useful without importing any host model.
     *
     * @param  Builder  $query
     * @return Builder
     */
    protected static function applyMessageableSearch($query, string $search)
    {
        $callback = config('wba.messageable.search');

        if (is_callable($callback)) {
            return $callback($query, $search);
        }

        $attribute = static::messageableNameAttribute();

        return $query->whereHas('messageable', function ($morphQuery) use ($search, $attribute) {
            $morphQuery->where($attribute, 'like', "%{$search}%");
        });
    }

    /**
     * Sync a single message's status from Meta and persist updates.
     */
    protected static function syncMessageStatus(WbaMessage $record, ?MetaApiClient $client = null): ?bool
    {
        if (empty($record->waba_message_id)) {
            return false;
        }

        $client ??= app(MetaApiClient::class);
        $result = $client->getMessageStatus($record->waba_message_id);

        if (! $result || empty($result['status'])) {
            return null;
        }

        $status = strtolower($result['status']);
        $timestamp = isset($result['timestamp'])
            ? Carbon::createFromTimestamp($result['timestamp'])
            : now();

        $payload = [];

        // Persist the WABA message id if Meta returned it
        if (empty($record->waba_message_id) && isset($result['raw']['id'])) {
            $payload['waba_message_id'] = $result['raw']['id'];
        }

        switch ($status) {
            case 'sent':
                $payload += [
                    'status' => MessageStatus::Sent,
                    'sent_at' => $timestamp,
                ];
                break;

            case 'delivered':
                $payload += [
                    'status' => MessageStatus::Delivered,
                    'sent_at' => $record->sent_at ?? $timestamp,
                    'delivered_at' => $timestamp,
                ];
                break;

            case 'read':
                $payload += [
                    'status' => MessageStatus::Read,
                    'sent_at' => $record->sent_at ?? $timestamp,
                    'delivered_at' => $record->delivered_at ?? $timestamp,
                    'read_at' => $timestamp,
                ];
                break;

            case 'failed':
                $failureReason = data_get($result, 'raw.errors.0.title')
                    ?? data_get($result, 'raw.errors.0.details')
                    ?? __('wba-filament::messages.fields.failure_reason');
                $payload += [
                    'status' => MessageStatus::Failed,
                    'failed_at' => $timestamp,
                    'metadata' => array_merge($record->metadata ?? [], [
                        'failure_reason' => $failureReason,
                    ]),
                ];
                break;

            default:
                // Unsupported status
                return false;
        }

        $record->forceFill($payload)->save();

        return true;
    }
}
