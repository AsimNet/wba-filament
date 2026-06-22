<?php

namespace Asimnet\WbaFilament\Filament\Resources;

use Asimnet\WbaFilament\Enums\ParameterTransformer;
use Asimnet\WbaFilament\Enums\TemplateCategory;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\TemplateSubmissionService;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components as FormInputs;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components as Layout;
use Filament\Schemas\Schema;
use Filament\Tables\Columns as TableColumns;
use Filament\Tables\Filters as TableFilters;
use Filament\Tables\Table;

class WbaTemplateResource extends Resource
{
    protected static ?string $model = WbaTemplate::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    public static function canAccess(): bool
    {
        return WbaAuthorization::canManageTemplates();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return WbaAuthorization::canManageTemplates() && MetaApiClient::hasValidConnection();
    }

    public static function getNavigationGroup(): ?string
    {
        return WbaPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return WbaPlugin::get()->getNavigationSort();
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::templates.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('wba-filament::templates.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('wba-filament::templates.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Layout\Section::make(__('wba-filament::templates.sections.basic_info'))
                ->schema([
                    FormInputs\TextInput::make('name')
                        ->label(__('wba-filament::templates.fields.name'))
                        ->required()
                        ->maxLength(255),

                    FormInputs\TextInput::make('meta_template_name')
                        ->label(__('wba-filament::templates.fields.meta_template_name'))
                        ->required()
                        ->regex('/^[a-z][a-z0-9_]*$/')
                        ->helperText(__('wba-filament::templates.fields.meta_template_name_help'))
                        ->placeholder('event_invitation'),

                    FormInputs\Select::make('language')
                        ->label(__('wba-filament::templates.fields.language'))
                        ->options([
                            'ar' => __('wba-filament::wba.languages.ar'),
                            'en' => __('wba-filament::wba.languages.en'),
                        ])
                        ->default('ar')
                        ->required(),

                    FormInputs\Select::make('category')
                        ->label(__('wba-filament::templates.fields.category'))
                        ->options(TemplateCategory::class)
                        ->required(),

                    FormInputs\Select::make('parameter_format')
                        ->label(__('wba-filament::templates.fields.parameter_format'))
                        ->options([
                            'POSITIONAL' => __('wba-filament::templates.fields.parameter_format_positional'),
                            'NAMED' => __('wba-filament::templates.fields.parameter_format_named'),
                        ])
                        ->default('POSITIONAL')
                        ->helperText(__('wba-filament::templates.fields.parameter_format_help'))
                        ->live()
                        ->afterStateUpdated(fn ($state, $set, $get) => static::syncParametersFromText($set, $get)),

                    FormInputs\Select::make('status')
                        ->label(__('wba-filament::templates.fields.status'))
                        ->options([
                            'APPROVED' => __('wba-filament::wba.template_status.approved'),
                            'PENDING' => __('wba-filament::wba.template_status.pending'),
                            'REJECTED' => __('wba-filament::wba.template_status.rejected'),
                        ])
                        ->default('PENDING')
                        ->required()
                        ->hiddenOn('create'),

                    FormInputs\Toggle::make('is_active')
                        ->label(__('wba-filament::templates.fields.is_active'))
                        ->default(false)
                        ->hiddenOn('create'),
                ])->columns(2),

            Layout\Section::make(__('wba-filament::templates.sections.template_content'))
                ->schema([
                    // Header Section
                    FormInputs\Select::make('header_format')
                        ->label(__('wba-filament::templates.fields.header_format'))
                        ->options([
                            '' => __('wba-filament::templates.fields.no_header'),
                            'TEXT' => __('wba-filament::templates.fields.header_text'),
                            'IMAGE' => __('wba-filament::templates.fields.header_image'),
                            'VIDEO' => __('wba-filament::templates.fields.header_video'),
                            'DOCUMENT' => __('wba-filament::templates.fields.header_document'),
                        ])
                        ->default('')
                        ->live()
                        ->columnSpanFull(),

                    FormInputs\TextInput::make('header_text')
                        ->label(__('wba-filament::templates.fields.header_text_content'))
                        ->helperText(__('wba-filament::templates.fields.header_text_help'))
                        ->visible(fn ($get) => $get('header_format') === 'TEXT')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, $set, $get) => static::syncParametersFromText($set, $get))
                        ->columnSpanFull(),

                    // Body Section (Required)
                    FormInputs\Textarea::make('body_text')
                        ->label(__('wba-filament::templates.fields.body'))
                        ->helperText(__('wba-filament::templates.fields.body_help'))
                        ->required()
                        ->rows(4)
                        ->placeholder('مرحباً {{1}}، شكراً لتسجيلك في {{2}}.')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, $set, $get) => static::syncParametersFromText($set, $get))
                        ->columnSpanFull(),

                    // Footer Section
                    FormInputs\TextInput::make('footer_text')
                        ->label(__('wba-filament::templates.fields.footer'))
                        ->helperText(__('wba-filament::templates.fields.footer_help'))
                        ->maxLength(60)
                        ->columnSpanFull(),

                    // Buttons Section
                    FormInputs\Repeater::make('template_buttons')
                        ->label(__('wba-filament::templates.fields.buttons'))
                        ->schema([
                            FormInputs\Select::make('type')
                                ->label(__('wba-filament::templates.fields.button_type'))
                                ->options([
                                    'QUICK_REPLY' => __('wba-filament::templates.fields.button_quick_reply'),
                                    'URL' => __('wba-filament::templates.fields.button_url'),
                                    'PHONE_NUMBER' => __('wba-filament::templates.fields.button_phone'),
                                ])
                                ->required()
                                ->live(),

                            FormInputs\TextInput::make('text')
                                ->label(__('wba-filament::templates.fields.button_text'))
                                ->required()
                                ->maxLength(25),

                            FormInputs\TextInput::make('url')
                                ->label(__('wba-filament::templates.fields.button_url_value'))
                                ->url()
                                ->visible(fn ($get) => $get('type') === 'URL'),

                            FormInputs\TextInput::make('phone_number')
                                ->label(__('wba-filament::templates.fields.button_phone_value'))
                                ->tel()
                                ->visible(fn ($get) => $get('type') === 'PHONE_NUMBER'),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->maxItems(3)
                        ->addActionLabel(__('wba-filament::templates.actions.add_button'))
                        ->collapsible()
                        ->columnSpanFull(),
                ])
                ->description(__('wba-filament::templates.sections.template_content_description')),

            Layout\Section::make(__('wba-filament::templates.sections.parameters'))
                ->schema([
                    FormInputs\Placeholder::make('parameters_info')
                        ->content(__('wba-filament::templates.fields.parameters_auto_info'))
                        ->columnSpanFull(),

                    FormInputs\Repeater::make('parameters')
                        ->label(__('wba-filament::templates.fields.parameters'))
                        ->schema([
                            FormInputs\TextInput::make('placeholder')
                                ->label(__('wba-filament::templates.fields.placeholder'))
                                ->disabled()
                                ->dehydrated(),

                            FormInputs\TextInput::make('name')
                                ->label(__('wba-filament::templates.fields.parameter_name'))
                                ->helperText(__('wba-filament::templates.fields.parameter_name_help'))
                                ->required(),

                            FormInputs\TextInput::make('label')
                                ->label(__('wba-filament::templates.fields.parameter_label'))
                                ->helperText(__('wba-filament::templates.fields.parameter_label_help')),

                            FormInputs\Select::make('source')
                                ->label(__('wba-filament::templates.fields.parameter_source'))
                                ->options([
                                    'dynamic' => __('wba-filament::templates.parameter_source.dynamic'),
                                    'fixed' => __('wba-filament::templates.parameter_source.fixed'),
                                ])
                                ->default('dynamic')
                                ->live()
                                ->helperText(__('wba-filament::templates.fields.parameter_source_help')),

                            // Shows when source = 'fixed'
                            FormInputs\TextInput::make('fixed_value')
                                ->label(__('wba-filament::templates.fields.fixed_value'))
                                ->helperText(__('wba-filament::templates.fields.fixed_value_help'))
                                ->visible(fn ($get) => $get('source') === 'fixed'),

                            // Shows when source = 'dynamic'
                            FormInputs\TextInput::make('model_attribute')
                                ->label(__('wba-filament::templates.fields.model_attribute'))
                                ->helperText(__('wba-filament::templates.fields.model_attribute_help'))
                                ->visible(fn ($get) => ($get('source') ?? 'dynamic') === 'dynamic'),

                            FormInputs\TextInput::make('default_value')
                                ->label(__('wba-filament::templates.fields.default_value'))
                                ->visible(fn ($get) => ($get('source') ?? 'dynamic') === 'dynamic'),

                            FormInputs\Select::make('transformer')
                                ->label(__('wba-filament::templates.fields.transformer'))
                                ->options(ParameterTransformer::options())
                                ->searchable()
                                ->helperText(__('wba-filament::templates.fields.transformer_help')),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->addable(false)
                        ->deletable(false)
                        ->collapsible(),
                ])
                ->description(__('wba-filament::templates.sections.parameters_description')),

            Layout\Section::make(__('wba-filament::templates.sections.variable_map'))
                ->description(__('wba-filament::templates.sections.variable_map_description'))
                ->schema([
                    FormInputs\Repeater::make('variable_map_rows')
                        ->label(__('wba-filament::templates.fields.variable_map'))
                        ->hiddenLabel()
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->dehydrated()
                        ->schema([
                            FormInputs\TextInput::make('placeholder')
                                ->label(__('wba-filament::templates.fields.variable_placeholder'))
                                ->helperText(__('wba-filament::templates.fields.variable_placeholder_help'))
                                ->disabled()
                                ->dehydrated(),

                            FormInputs\Hidden::make('source')
                                ->dehydrated(),

                            FormInputs\TextInput::make('name')
                                ->label(__('wba-filament::templates.fields.variable_name'))
                                ->helperText(__('wba-filament::templates.fields.variable_name_help'))
                                ->dehydrated()
                                ->maxLength(255),

                            FormInputs\TextInput::make('sample')
                                ->label(__('wba-filament::templates.fields.variable_sample'))
                                ->helperText(__('wba-filament::templates.fields.variable_sample_help'))
                                ->dehydrated()
                                ->maxLength(255),
                        ])
                        ->columns(3)
                        ->columnSpanFull(),
                ])
                ->collapsible()
                ->visible(fn (?WbaTemplate $record): bool => $record !== null && ! empty($record->variable_map)),

            Layout\Section::make(__('wba-filament::templates.sections.example_data'))
                ->schema([
                    FormInputs\KeyValue::make('example_data')
                        ->label(__('wba-filament::templates.fields.example_data'))
                        ->keyLabel(__('wba-filament::templates.fields.variable'))
                        ->valueLabel(__('wba-filament::templates.fields.sample_value'))
                        ->addActionLabel(__('wba-filament::wba.actions.create')),
                ])->collapsed(),
        ]);
    }

    /**
     * Extract variable placeholders from text.
     * Supports both positional ({{1}}, {{2}}) and named ({{name}}, {{order_id}}) formats.
     */
    public static function extractVariables(string $text, bool $isNamed = false): array
    {
        if ($isNamed) {
            // Named format: {{first_name}}, {{order_number}}
            preg_match_all('/\{\{([a-z][a-z0-9_]*)\}\}/', $text, $matches);
        } else {
            // Positional format: {{1}}, {{2}}
            preg_match_all('/\{\{(\d+)\}\}/', $text, $matches);
        }

        return array_unique($matches[1] ?? []);
    }

    /**
     * Sync parameters from body_text and header_text.
     */
    public static function syncParametersFromText(callable $set, callable $get): void
    {
        $bodyText = $get('body_text') ?? '';
        $headerText = $get('header_text') ?? '';
        $parameterFormat = $get('parameter_format') ?? 'POSITIONAL';
        $isNamed = $parameterFormat === 'NAMED';

        // Combine text to find all variables
        $combinedText = $headerText.' '.$bodyText;
        $variables = static::extractVariables($combinedText, $isNamed);

        // Sort appropriately
        if ($isNamed) {
            sort($variables, SORT_STRING);
        } else {
            sort($variables, SORT_NUMERIC);
        }

        // Get existing parameters to preserve user edits
        $existingParams = $get('parameters') ?? [];
        $existingByPlaceholder = collect($existingParams)->keyBy('placeholder')->toArray();

        // Build new parameters array
        $newParams = [];
        foreach ($variables as $index => $var) {
            $placeholder = '{{'.$var.'}}';

            if (isset($existingByPlaceholder[$placeholder])) {
                // Preserve existing parameter data
                $newParams[] = $existingByPlaceholder[$placeholder];
            } else {
                // Create new parameter entry
                if ($isNamed) {
                    $newParams[] = [
                        'placeholder' => $placeholder,
                        'name' => $var,
                        'label' => '',
                        'source' => 'dynamic',
                        'model_attribute' => $var,
                        'default_value' => '',
                        'fixed_value' => '',
                        'transformer' => null,
                    ];
                } else {
                    $newParams[] = [
                        'placeholder' => $placeholder,
                        'name' => 'param_'.$var,
                        'label' => __('wba-filament::templates.fields.parameter_default_label', ['number' => $var]),
                        'source' => 'dynamic',
                        'model_attribute' => '',
                        'default_value' => '',
                        'fixed_value' => '',
                        'transformer' => null,
                    ];
                }
            }
        }

        $set('parameters', $newParams);
    }

    /**
     * Transform components array to form fields for editing.
     */
    public static function mutateFormDataBeforeFill(array $data): array
    {
        $components = $data['components'] ?? [];

        // Extract header
        $header = collect($components)->firstWhere('type', 'HEADER');
        if ($header) {
            $data['header_format'] = $header['format'] ?? '';
            $data['header_text'] = $header['text'] ?? '';
        }

        // Extract body
        $body = collect($components)->firstWhere('type', 'BODY');
        if ($body) {
            $data['body_text'] = $body['text'] ?? '';
        }

        // Extract footer
        $footer = collect($components)->firstWhere('type', 'FOOTER');
        if ($footer) {
            $data['footer_text'] = $footer['text'] ?? '';
        }

        // Extract buttons
        $buttons = collect($components)->firstWhere('type', 'BUTTONS');
        if ($buttons && isset($buttons['buttons'])) {
            $data['template_buttons'] = $buttons['buttons'];
        }

        $data['variable_map_rows'] = static::variableMapToRows($data['variable_map'] ?? []);

        return $data;
    }

    /**
     * Convert the keyed variable_map into Repeater rows for editing.
     *
     * @param  array<string, array{name?: string|null, sample?: string|null, source?: string|null}>|null  $variableMap
     * @return array<int, array{placeholder: string, name: string|null, sample: string|null, source: string|null}>
     */
    public static function variableMapToRows(?array $variableMap): array
    {
        $rows = [];

        foreach ($variableMap ?? [] as $placeholder => $entry) {
            $entry = is_array($entry) ? $entry : [];

            $rows[] = [
                'placeholder' => (string) $placeholder,
                'name' => $entry['name'] ?? null,
                'sample' => $entry['sample'] ?? null,
                'source' => $entry['source'] ?? 'body',
            ];
        }

        return $rows;
    }

    /**
     * Convert edited Repeater rows back into the keyed variable_map shape.
     *
     * @param  array<int, array{placeholder?: string, name?: string|null, sample?: string|null, source?: string|null}>|null  $rows
     * @return array<string, array{name: string|null, sample: string|null, source: string}>
     */
    public static function rowsToVariableMap(?array $rows): array
    {
        $map = [];

        foreach ($rows ?? [] as $row) {
            $placeholder = $row['placeholder'] ?? null;

            if (! is_string($placeholder) || $placeholder === '') {
                continue;
            }

            $name = $row['name'] ?? null;
            $sample = $row['sample'] ?? null;

            $map[$placeholder] = [
                'name' => $name === '' ? null : $name,
                'sample' => $sample === '' ? null : $sample,
                'source' => $row['source'] ?? 'body',
            ];
        }

        return $map;
    }

    /**
     * Transform form fields back to components array for saving.
     */
    public static function mutateFormDataBeforeSave(array $data): array
    {
        $components = [];

        // Build header component
        if (! empty($data['header_format'])) {
            $header = [
                'type' => 'HEADER',
                'format' => $data['header_format'],
            ];
            if ($data['header_format'] === 'TEXT' && ! empty($data['header_text'])) {
                $header['text'] = $data['header_text'];
            }
            $components[] = $header;
        }

        // Build body component (required)
        if (! empty($data['body_text'])) {
            $components[] = [
                'type' => 'BODY',
                'text' => $data['body_text'],
            ];
        }

        // Build footer component
        if (! empty($data['footer_text'])) {
            $components[] = [
                'type' => 'FOOTER',
                'text' => $data['footer_text'],
            ];
        }

        // Build buttons component
        if (! empty($data['template_buttons'])) {
            $components[] = [
                'type' => 'BUTTONS',
                'buttons' => $data['template_buttons'],
            ];
        }

        $data['components'] = $components;

        if (array_key_exists('variable_map_rows', $data)) {
            $data['variable_map'] = static::rowsToVariableMap($data['variable_map_rows']);
        }

        // Remove virtual fields
        unset($data['header_format'], $data['header_text'], $data['body_text'], $data['footer_text'], $data['template_buttons'], $data['variable_map_rows']);

        return $data;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TableColumns\TextColumn::make('name')
                    ->label(__('wba-filament::templates.fields.name'))
                    ->searchable()
                    ->sortable(),

                TableColumns\TextColumn::make('meta_template_name')
                    ->label(__('wba-filament::templates.fields.meta_template_name'))
                    ->searchable()
                    ->toggleable(),

                TableColumns\TextColumn::make('language')
                    ->label(__('wba-filament::templates.fields.language'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("wba-filament::wba.languages.{$state}")),

                TableColumns\TextColumn::make('status')
                    ->label(__('wba-filament::templates.fields.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'APPROVED' => 'success',
                        'PENDING' => 'warning',
                        'REJECTED' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => __('wba-filament::wba.template_status.'.strtolower($state))),

                TableColumns\TextColumn::make('quality_score')
                    ->label(__('wba-filament::templates.fields.quality_score'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'GREEN' => 'success',
                        'YELLOW' => 'warning',
                        'RED' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => __('wba-filament::templates.quality_scores.'.strtolower($state ?? 'unknown')))
                    ->tooltip(fn (WbaTemplate $record): ?string => $record->quality_score_updated_at
                        ? __('wba-filament::templates.fields.quality_updated_at', ['date' => $record->quality_score_updated_at->diffForHumans()])
                        : null)
                    ->toggleable(),

                TableColumns\IconColumn::make('is_active')
                    ->label(__('wba-filament::templates.fields.is_active'))
                    ->boolean(),

                TableColumns\TextColumn::make('synced_at')
                    ->label(__('wba-filament::templates.fields.synced_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                TableColumns\TextColumn::make('messages_count')
                    ->label(__('wba-filament::templates.fields.messages_count'))
                    ->counts('messages')
                    ->sortable(),

                TableColumns\TextColumn::make('created_at')
                    ->label(__('wba-filament::templates.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TableFilters\SelectFilter::make('status')
                    ->label(__('wba-filament::templates.filters.status'))
                    ->options([
                        'APPROVED' => __('wba-filament::wba.template_status.approved'),
                        'PENDING' => __('wba-filament::wba.template_status.pending'),
                        'REJECTED' => __('wba-filament::wba.template_status.rejected'),
                    ]),

                TableFilters\SelectFilter::make('category')
                    ->label(__('wba-filament::templates.filters.category'))
                    ->options(TemplateCategory::class),

                TableFilters\SelectFilter::make('language')
                    ->label(__('wba-filament::templates.filters.language'))
                    ->options([
                        'ar' => __('wba-filament::wba.languages.ar'),
                        'en' => __('wba-filament::wba.languages.en'),
                    ]),

                TableFilters\TernaryFilter::make('is_active')
                    ->label(__('wba-filament::templates.filters.is_active')),
            ])
            ->headerActions([
                static::syncTemplatesAction(),
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    Action::make('preview')
                        ->label(__('wba-filament::templates.actions.preview'))
                        ->icon('heroicon-o-eye')
                        ->modalHeading(__('wba-filament::templates.preview.title'))
                        ->modalContent(fn (WbaTemplate $record) => view('wba-filament::components.template-preview', [
                            'template' => $record,
                        ])),
                    Action::make('submit_to_meta')
                        ->label(__('wba-filament::templates.actions.submit_to_meta'))
                        ->icon('heroicon-o-cloud-arrow-up')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading(__('wba-filament::templates.actions.submit_to_meta'))
                        ->modalDescription(__('wba-filament::templates.actions.submit_to_meta_description'))
                        ->visible(fn (WbaTemplate $record) => empty($record->meta_template_id) && $record->status !== 'APPROVED')
                        ->action(function (WbaTemplate $record) {
                            try {
                                $result = app(TemplateSubmissionService::class)->submitToMeta($record);

                                Notification::make()
                                    ->success()
                                    ->title(__('wba-filament::templates.messages.submit_success'))
                                    ->body(__('wba-filament::templates.messages.submit_success_body', [
                                        'status' => $result['status'],
                                    ]))
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('wba-filament::templates.messages.submit_failed'))
                                    ->body($e->getMessage())
                                    ->send();
                            }
                        }),
                    Action::make('refresh_quality')
                        ->label(__('wba-filament::templates.actions.refresh_quality'))
                        ->icon('heroicon-o-arrow-path')
                        ->visible(fn (WbaTemplate $record) => ! empty($record->meta_template_id) && $record->status === 'APPROVED')
                        ->action(function (WbaTemplate $record) {
                            $response = app(MetaApiClient::class)->getTemplateQualityScore($record->meta_template_id);

                            if ($response && isset($response['quality_score'])) {
                                $record->update([
                                    'quality_score' => $response['quality_score']['score'] ?? 'UNKNOWN',
                                    'quality_score_updated_at' => now(),
                                    'status' => $response['status'] ?? $record->status,
                                ]);

                                Notification::make()
                                    ->success()
                                    ->title(__('wba-filament::templates.messages.quality_refreshed'))
                                    ->body(__('wba-filament::templates.quality_scores.'.strtolower($response['quality_score']['score'] ?? 'unknown')))
                                    ->send();
                            } else {
                                Notification::make()
                                    ->warning()
                                    ->title(__('wba-filament::templates.messages.quality_refresh_failed'))
                                    ->send();
                            }
                        }),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading(__('wba-filament::templates.table.empty'))
            ->emptyStateDescription(__('wba-filament::templates.table.empty_description'))
            ->emptyStateActions([
                static::syncTemplatesAction('sync'),
            ]);
    }

    /**
     * The "Sync templates" action: picks a connection (defaults to the default
     * connection) and runs the connection-aware {@see TemplateSyncService::syncFor()},
     * preserving admin-named variables on unchanged templates. Gated by the
     * manage-templates ability.
     */
    public static function syncTemplatesAction(string $name = 'sync_templates'): Action
    {
        return Action::make($name)
            ->label(__('wba-filament::templates.actions.sync'))
            ->icon('heroicon-o-arrow-path')
            ->visible(fn (): bool => WbaAuthorization::canManageTemplates())
            ->schema([
                FormInputs\Select::make('connection_id')
                    ->label(__('wba-filament::templates.actions.sync_connection'))
                    ->helperText(__('wba-filament::templates.actions.sync_connection_help'))
                    ->options(fn (): array => static::connectionOptions())
                    ->default(fn () => WbaConnection::resolveDefault()?->getKey())
                    ->native(false),
            ])
            ->modalHeading(__('wba-filament::templates.actions.sync'))
            ->modalDescription(__('wba-filament::templates.actions.sync_description'))
            ->action(function (array $data): void {
                $service = app(TemplateSyncService::class);

                $connection = isset($data['connection_id'])
                    ? WbaConnection::query()->find($data['connection_id'])
                    : null;

                $connection ??= WbaConnection::resolveDefault();

                if (! $connection instanceof WbaConnection) {
                    Notification::make()
                        ->warning()
                        ->title(__('wba-filament::templates.actions.sync_no_connection'))
                        ->send();

                    return;
                }

                $count = $service->syncFor($connection);

                Notification::make()
                    ->success()
                    ->title(__('wba-filament::wba.notifications.templates_synced', ['count' => $count]))
                    ->send();
            });
    }

    /**
     * Connection options for the sync action, keyed by id.
     *
     * @return array<int, string>
     */
    protected static function connectionOptions(): array
    {
        return WbaConnection::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (WbaConnection $connection): array => [
                $connection->getKey() => $connection->is_default
                    ? __('wba-filament::templates.actions.sync_connection_default', ['name' => $connection->name])
                    : $connection->name,
            ])
            ->all();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWbaTemplates::route('/'),
            'create' => Pages\CreateWbaTemplate::route('/create'),
            'view' => Pages\ViewWbaTemplate::route('/{record}'),
            'edit' => Pages\EditWbaTemplate::route('/{record}/edit'),
        ];
    }
}
