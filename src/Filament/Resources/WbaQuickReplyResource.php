<?php

namespace Asimnet\WbaFilament\Filament\Resources;

use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource\Pages;
use Asimnet\WbaFilament\Models\WbaQuickReply;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Actions\BulkActionGroup;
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
use Illuminate\Database\Eloquent\Builder;

class WbaQuickReplyResource extends Resource
{
    protected static ?string $model = WbaQuickReply::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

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
        return WbaPlugin::get()->getNavigationSort() + 4;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::quick_replies.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('wba-filament::quick_replies.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('wba-filament::quick_replies.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        // Declare custom columns: without this, resource pages force a 2-column
        // root grid and the layout below renders at half the page width.
        return $schema->columns(1)->components([
            Layout\Grid::make(['default' => 1, 'lg' => 3])
                ->schema([
                    // ---- Main editor column ----
                    Layout\Group::make([
                        Layout\Section::make(__('wba-filament::quick_replies.sections.content'))
                            ->icon('heroicon-o-pencil-square')
                            ->schema([
                                FormInputs\TextInput::make('title')
                                    ->label(__('wba-filament::quick_replies.fields.title'))
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder(__('wba-filament::quick_replies.fields.title_placeholder'))
                                    ->extraInputAttributes(['class' => 'text-lg font-semibold'])
                                    ->live(onBlur: true),

                                FormInputs\Textarea::make('content')
                                    ->label(__('wba-filament::quick_replies.fields.content'))
                                    ->required()
                                    ->rows(8)
                                    ->maxLength(4096)
                                    ->placeholder(__('wba-filament::quick_replies.fields.content_placeholder'))
                                    ->helperText(__('wba-filament::quick_replies.fields.content_help'))
                                    ->live(onBlur: true),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 2]),

                    // ---- Sidebar column ----
                    Layout\Group::make([
                        Layout\Section::make(__('wba-filament::quick_replies.sections.settings'))
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                FormInputs\Toggle::make('is_shared')
                                    ->label(__('wba-filament::quick_replies.fields.is_shared'))
                                    ->helperText(__('wba-filament::quick_replies.fields.is_shared_help'))
                                    ->default(false),

                                FormInputs\TextInput::make('sort_order')
                                    ->label(__('wba-filament::quick_replies.fields.sort_order'))
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0),

                                FormInputs\Hidden::make('user_id')
                                    ->default(fn () => auth()->id()),
                            ]),

                        Layout\Section::make(__('wba-filament::quick_replies.sections.live_preview'))
                            ->icon('heroicon-o-device-phone-mobile')
                            ->schema([
                                Layout\View::make('wba-filament::components.quick-reply-form-preview')
                                    ->viewData(fn ($get) => [
                                        'title' => $get('title'),
                                        'content' => $get('content'),
                                    ]),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 1]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TableColumns\TextColumn::make('title')
                    ->label(__('wba-filament::quick_replies.fields.title'))
                    ->searchable()
                    ->sortable(),

                TableColumns\TextColumn::make('content')
                    ->label(__('wba-filament::quick_replies.fields.content'))
                    ->limit(50)
                    ->wrap()
                    ->searchable(),

                TableColumns\IconColumn::make('is_shared')
                    ->label(__('wba-filament::quick_replies.fields.is_shared'))
                    ->boolean()
                    ->trueIcon('heroicon-o-users')
                    ->falseIcon('heroicon-o-user')
                    ->trueColor('success')
                    ->falseColor('gray'),

                TableColumns\TextColumn::make('user.name')
                    ->label(__('wba-filament::quick_replies.fields.owner'))
                    ->sortable()
                    ->toggleable(),

                TableColumns\TextColumn::make('sort_order')
                    ->label(__('wba-filament::quick_replies.fields.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TableColumns\TextColumn::make('created_at')
                    ->label(__('wba-filament::quick_replies.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TableFilters\Filter::make('my_replies')
                    ->label(__('wba-filament::quick_replies.filters.my_replies'))
                    ->query(fn (Builder $query): Builder => $query->where('user_id', auth()->id())),

                TableFilters\Filter::make('shared')
                    ->label(__('wba-filament::quick_replies.filters.shared'))
                    ->query(fn (Builder $query): Builder => $query->where('is_shared', true)),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (WbaQuickReply $record): bool => $record->user_id === auth()->id()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function ($records) {
                            $records->each(function ($record) {
                                if ($record->user_id === auth()->id()) {
                                    $record->delete();
                                }
                            });
                        }),
                ]),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getEloquentQuery(): Builder
    {
        // Show only quick replies available to the current user (own + shared)
        return parent::getEloquentQuery()
            ->availableTo(auth()->id());
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWbaQuickReplies::route('/'),
            'create' => Pages\CreateWbaQuickReply::route('/create'),
            'edit' => Pages\EditWbaQuickReply::route('/{record}/edit'),
        ];
    }
}
