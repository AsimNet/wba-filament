<?php

namespace Asimnet\WbaFilament\Filament\Resources;

use Asimnet\WbaFilament\Filament\Resources\WbaInteractiveMenuResource\Pages;
use Asimnet\WbaFilament\Models\WbaInteractiveMenu;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components as FormInputs;
use Filament\Resources\Resource;
use Filament\Schemas\Components as Layout;
use Filament\Schemas\Schema;
use Filament\Tables\Columns as TableColumns;
use Filament\Tables\Filters as TableFilters;
use Filament\Tables\Table;

class WbaInteractiveMenuResource extends Resource
{
    protected static ?string $model = WbaInteractiveMenu::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    public static function shouldRegisterNavigation(): bool
    {
        return WbaPlugin::get()->isAuthorized() && MetaApiClient::hasValidConnection() && WbaAuthorization::canAccessChatCenter();
    }

    public static function canAccess(): bool
    {
        return WbaPlugin::get()->isAuthorized() && parent::canAccess();
    }

    public static function getNavigationGroup(): ?string
    {
        return WbaPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return WbaPlugin::get()->getNavigationSort() + 5;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::interactive_menus.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('wba-filament::interactive_menus.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('wba-filament::interactive_menus.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Layout\Section::make(__('wba-filament::interactive_menus.sections.basic_info'))
                ->schema([
                    FormInputs\TextInput::make('name')
                        ->label(__('wba-filament::interactive_menus.fields.name'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255)
                        ->placeholder(__('wba-filament::interactive_menus.fields.name_placeholder')),

                    FormInputs\Select::make('type')
                        ->label(__('wba-filament::interactive_menus.fields.type'))
                        ->options([
                            'buttons' => __('wba-filament::interactive_menus.types.buttons'),
                            'list' => __('wba-filament::interactive_menus.types.list'),
                        ])
                        ->default('buttons')
                        ->required()
                        ->live()
                        ->helperText(__('wba-filament::interactive_menus.fields.type_help')),

                    FormInputs\Textarea::make('body_text')
                        ->label(__('wba-filament::interactive_menus.fields.body_text'))
                        ->required()
                        ->rows(3)
                        ->maxLength(1024)
                        ->placeholder(__('wba-filament::interactive_menus.fields.body_text_placeholder')),

                    FormInputs\TextInput::make('header_text')
                        ->label(__('wba-filament::interactive_menus.fields.header_text'))
                        ->maxLength(60)
                        ->placeholder(__('wba-filament::interactive_menus.fields.header_text_placeholder')),

                    FormInputs\TextInput::make('footer_text')
                        ->label(__('wba-filament::interactive_menus.fields.footer_text'))
                        ->maxLength(60)
                        ->placeholder(__('wba-filament::interactive_menus.fields.footer_text_placeholder')),

                    FormInputs\TextInput::make('button_text')
                        ->label(__('wba-filament::interactive_menus.fields.button_text'))
                        ->maxLength(20)
                        ->placeholder(__('wba-filament::interactive_menus.fields.button_text_placeholder'))
                        ->helperText(__('wba-filament::interactive_menus.fields.button_text_help'))
                        ->visible(fn ($get) => $get('type') === 'list'),

                    FormInputs\Toggle::make('is_welcome_menu')
                        ->label(__('wba-filament::interactive_menus.fields.is_welcome_menu'))
                        ->helperText(__('wba-filament::interactive_menus.fields.is_welcome_menu_help'))
                        ->default(false),

                    FormInputs\Toggle::make('is_active')
                        ->label(__('wba-filament::interactive_menus.fields.is_active'))
                        ->default(true),

                    FormInputs\TextInput::make('sort_order')
                        ->label(__('wba-filament::interactive_menus.fields.sort_order'))
                        ->numeric()
                        ->default(0)
                        ->minValue(0),
                ])->columns(2),

            Layout\Section::make(__('wba-filament::interactive_menus.sections.menu_items'))
                ->schema([
                    FormInputs\Repeater::make('items')
                        ->relationship()
                        ->label('')
                        ->schema([
                            FormInputs\TextInput::make('item_id')
                                ->label(__('wba-filament::interactive_menus.fields.item_id'))
                                ->required()
                                ->maxLength(200)
                                ->placeholder('btn_1'),

                            FormInputs\TextInput::make('title')
                                ->label(__('wba-filament::interactive_menus.fields.item_title'))
                                ->required()
                                ->maxLength(24)
                                ->placeholder(__('wba-filament::interactive_menus.fields.item_title_placeholder')),

                            FormInputs\TextInput::make('description')
                                ->label(__('wba-filament::interactive_menus.fields.item_description'))
                                ->maxLength(72)
                                ->placeholder(__('wba-filament::interactive_menus.fields.item_description_placeholder'))
                                ->visible(fn ($get) => $get('../../type') === 'list'),

                            FormInputs\Select::make('action_type')
                                ->label(__('wba-filament::interactive_menus.fields.action_type'))
                                ->options([
                                    'text' => __('wba-filament::interactive_menus.action_types.text'),
                                    'url' => __('wba-filament::interactive_menus.action_types.url'),
                                    'whatsapp' => __('wba-filament::interactive_menus.action_types.whatsapp'),
                                    'callback' => __('wba-filament::interactive_menus.action_types.callback'),
                                ])
                                ->default('text')
                                ->required()
                                ->live(),

                            FormInputs\Textarea::make('action_value')
                                ->label(__('wba-filament::interactive_menus.fields.action_value'))
                                ->rows(2)
                                ->placeholder(fn ($get) => match ($get('action_type')) {
                                    'text' => __('wba-filament::interactive_menus.fields.action_value_text_placeholder'),
                                    'url' => __('wba-filament::interactive_menus.fields.action_value_url_placeholder'),
                                    'whatsapp' => __('wba-filament::interactive_menus.fields.action_value_whatsapp_placeholder'),
                                    default => '',
                                })
                                ->visible(fn ($get) => in_array($get('action_type'), ['text', 'url', 'whatsapp'])),

                            FormInputs\TextInput::make('action_handler')
                                ->label(__('wba-filament::interactive_menus.fields.action_handler'))
                                ->placeholder('App\\WbaHandlers\\MyHandler')
                                ->visible(fn ($get) => $get('action_type') === 'callback'),

                            FormInputs\Hidden::make('sort_order')
                                ->default(fn ($get) => 0),
                        ])
                        ->columns(2)
                        ->reorderable('sort_order')
                        ->orderColumn('sort_order')
                        ->maxItems(fn ($get) => $get('type') === 'buttons' ? 3 : 10)
                        ->addActionLabel(__('wba-filament::interactive_menus.actions.add_item'))
                        ->defaultItems(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TableColumns\TextColumn::make('name')
                    ->label(__('wba-filament::interactive_menus.fields.name'))
                    ->searchable()
                    ->sortable(),

                TableColumns\TextColumn::make('type')
                    ->label(__('wba-filament::interactive_menus.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'buttons' => __('wba-filament::interactive_menus.types.buttons'),
                        'list' => __('wba-filament::interactive_menus.types.list'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'buttons' => 'primary',
                        'list' => 'success',
                        default => 'gray',
                    }),

                TableColumns\TextColumn::make('items_count')
                    ->label(__('wba-filament::interactive_menus.fields.items_count'))
                    ->counts('items')
                    ->badge()
                    ->color('gray'),

                TableColumns\IconColumn::make('is_welcome_menu')
                    ->label(__('wba-filament::interactive_menus.fields.is_welcome_menu'))
                    ->boolean()
                    ->trueIcon('heroicon-o-star')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray'),

                TableColumns\IconColumn::make('is_active')
                    ->label(__('wba-filament::interactive_menus.fields.is_active'))
                    ->boolean(),

                TableColumns\TextColumn::make('created_at')
                    ->label(__('wba-filament::interactive_menus.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TableFilters\SelectFilter::make('type')
                    ->label(__('wba-filament::interactive_menus.fields.type'))
                    ->options([
                        'buttons' => __('wba-filament::interactive_menus.types.buttons'),
                        'list' => __('wba-filament::interactive_menus.types.list'),
                    ]),

                TableFilters\TernaryFilter::make('is_welcome_menu')
                    ->label(__('wba-filament::interactive_menus.fields.is_welcome_menu')),

                TableFilters\TernaryFilter::make('is_active')
                    ->label(__('wba-filament::interactive_menus.fields.is_active')),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWbaInteractiveMenus::route('/'),
            'create' => Pages\CreateWbaInteractiveMenu::route('/create'),
            'edit' => Pages\EditWbaInteractiveMenu::route('/{record}/edit'),
        ];
    }
}
