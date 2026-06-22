<?php

namespace Asimnet\WbaFilament\Filament\Resources;

use Asimnet\WbaFilament\Filament\Resources\ConnectionResource\Pages;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components as FormInputs;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components as Layout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns as TableColumns;
use Filament\Tables\Filters as TableFilters;
use Filament\Tables\Table;

class ConnectionResource extends Resource
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';

    public static function getModel(): string
    {
        return WbaConnection::resolveModelClass();
    }

    public static function canAccess(): bool
    {
        return WbaAuthorization::canManageConnections();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return WbaAuthorization::canManageConnections();
    }

    public static function getNavigationGroup(): ?string
    {
        return WbaPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return WbaPlugin::get()->getNavigationSort() - 1;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::connections.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('wba-filament::connections.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('wba-filament::connections.plural_model_label');
    }

    /**
     * Provider options keyed by provider key, labelled from config.
     *
     * @return array<string, string>
     */
    protected static function providerOptions(): array
    {
        $options = [];

        foreach (config('wba.providers', []) as $key => $config) {
            $options[$key] = $config['label'] ?? $key;
        }

        return $options;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Layout\Section::make(__('wba-filament::connections.sections.basic_info'))
                ->description(__('wba-filament::connections.sections.basic_info_description'))
                ->schema([
                    FormInputs\TextInput::make('name')
                        ->label(__('wba-filament::connections.fields.name'))
                        ->placeholder(__('wba-filament::connections.fields.name_placeholder'))
                        ->required()
                        ->maxLength(255),

                    FormInputs\Select::make('provider')
                        ->label(__('wba-filament::connections.fields.provider'))
                        ->options(static::providerOptions())
                        ->default(array_key_first(static::providerOptions()) ?? 'meta')
                        ->required()
                        ->live(),

                    FormInputs\TextInput::make('phone_number')
                        ->label(__('wba-filament::connections.fields.phone_number'))
                        ->tel(),

                    FormInputs\Toggle::make('is_active')
                        ->label(__('wba-filament::connections.fields.is_active'))
                        ->default(true),

                    FormInputs\Toggle::make('is_default')
                        ->label(__('wba-filament::connections.fields.is_default'))
                        ->helperText(__('wba-filament::connections.fields.is_default_help'))
                        ->default(false),
                ])->columns(2),

            Layout\Section::make(__('wba-filament::connections.sections.credentials'))
                ->description(__('wba-filament::connections.sections.credentials_description'))
                ->schema([
                    // Meta credentials
                    FormInputs\TextInput::make('credentials.api_url')
                        ->label(__('wba-filament::connections.fields.meta_api_url'))
                        ->placeholder('https://graph.facebook.com/v24.0')
                        ->visible(fn (Get $get): bool => $get('provider') === 'meta'),

                    FormInputs\TextInput::make('credentials.access_token')
                        ->label(__('wba-filament::connections.fields.meta_access_token'))
                        ->password()
                        ->revealable()
                        ->required(fn (Get $get): bool => $get('provider') === 'meta')
                        ->visible(fn (Get $get): bool => $get('provider') === 'meta'),

                    FormInputs\TextInput::make('credentials.phone_number_id')
                        ->label(__('wba-filament::connections.fields.meta_phone_number_id'))
                        ->required(fn (Get $get): bool => $get('provider') === 'meta')
                        ->visible(fn (Get $get): bool => $get('provider') === 'meta'),

                    FormInputs\TextInput::make('credentials.business_account_id')
                        ->label(__('wba-filament::connections.fields.meta_business_account_id'))
                        ->required(fn (Get $get): bool => $get('provider') === 'meta')
                        ->visible(fn (Get $get): bool => $get('provider') === 'meta'),

                    FormInputs\TextInput::make('credentials.app_id')
                        ->label(__('wba-filament::connections.fields.meta_app_id'))
                        ->visible(fn (Get $get): bool => $get('provider') === 'meta'),

                    // Faal credentials
                    FormInputs\TextInput::make('credentials.base_url')
                        ->label(__('wba-filament::connections.fields.faal_base_url'))
                        ->placeholder('https://chat.faal-wa.sa/api')
                        ->visible(fn (Get $get): bool => $get('provider') === 'faal'),

                    FormInputs\TextInput::make('credentials.bearer_token')
                        ->label(__('wba-filament::connections.fields.faal_bearer_token'))
                        ->password()
                        ->revealable()
                        ->required(fn (Get $get): bool => $get('provider') === 'faal')
                        ->visible(fn (Get $get): bool => $get('provider') === 'faal'),

                    FormInputs\TextInput::make('credentials.template_namespace')
                        ->label(__('wba-filament::connections.fields.faal_template_namespace'))
                        ->visible(fn (Get $get): bool => $get('provider') === 'faal'),
                ])->columns(2),

            Layout\Section::make(__('wba-filament::connections.sections.webhook'))
                ->description(__('wba-filament::connections.sections.webhook_description'))
                ->schema([
                    FormInputs\TextInput::make('webhook_verify_token')
                        ->label(__('wba-filament::connections.fields.webhook_verify_token')),

                    FormInputs\TextInput::make('webhook_secret')
                        ->label(__('wba-filament::connections.fields.webhook_secret'))
                        ->password()
                        ->revealable(),
                ])->columns(2)
                ->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TableColumns\TextColumn::make('name')
                    ->label(__('wba-filament::connections.fields.name'))
                    ->searchable()
                    ->sortable(),

                TableColumns\TextColumn::make('provider')
                    ->label(__('wba-filament::connections.fields.provider'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => config("wba.providers.{$state}.label", $state)),

                TableColumns\TextColumn::make('phone_number')
                    ->label(__('wba-filament::connections.fields.phone_number'))
                    ->toggleable(),

                TableColumns\IconColumn::make('is_default')
                    ->label(__('wba-filament::connections.fields.is_default'))
                    ->boolean(),

                TableColumns\IconColumn::make('is_active')
                    ->label(__('wba-filament::connections.fields.is_active'))
                    ->boolean(),

                TableColumns\TextColumn::make('created_at')
                    ->label(__('wba-filament::wba.actions.create'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('is_default', 'desc')
            ->filters([
                TableFilters\SelectFilter::make('provider')
                    ->label(__('wba-filament::connections.fields.provider'))
                    ->options(static::providerOptions()),

                TableFilters\TernaryFilter::make('is_active')
                    ->label(__('wba-filament::connections.fields.is_active')),
            ])
            ->recordActions([
                Action::make('set_default')
                    ->label(__('wba-filament::connections.actions.set_default'))
                    ->icon('heroicon-o-star')
                    ->visible(fn (WbaConnection $record): bool => ! $record->is_default)
                    ->action(function (WbaConnection $record): void {
                        $record->makeDefault();

                        Notification::make()
                            ->success()
                            ->title(__('wba-filament::connections.notifications.default_set'))
                            ->send();
                    }),

                Action::make('test_connection')
                    ->label(__('wba-filament::connections.actions.test_connection'))
                    ->icon('heroicon-o-signal')
                    ->action(function (WbaConnection $record): void {
                        $result = app(WbaProviderManager::class)->forConnection($record)->testConnection();

                        if ($result['success'] ?? false) {
                            Notification::make()
                                ->success()
                                ->title(__('wba-filament::connections.notifications.test_success'))
                                ->body($result['message'] ?? null)
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->danger()
                            ->title(__('wba-filament::connections.notifications.test_failed'))
                            ->body($result['message'] ?? null)
                            ->send();
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading(__('wba-filament::connections.table.empty'))
            ->emptyStateDescription(__('wba-filament::connections.table.empty_description'));
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConnections::route('/'),
            'create' => Pages\CreateConnection::route('/create'),
            'edit' => Pages\EditConnection::route('/{record}/edit'),
        ];
    }
}
