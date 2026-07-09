<?php

namespace Asimnet\WbaFilament\Filament\Actions;

use Asimnet\WbaFilament\Contracts\HasWbaMessages;
use Asimnet\WbaFilament\Enums\HeaderFormat;
use Asimnet\WbaFilament\Facades\Wba;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Closure;
use Filament\Actions\BulkAction;
use Filament\Forms\Components as FormInputs;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * Filament bulk action for sending WhatsApp messages to multiple records.
 *
 * Supports parameters from both the selected records AND an owner model (e.g., Event).
 *
 * Usage in a Filament resource:
 *
 * use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageBulkAction;
 *
 * ->bulkActions([
 *     SendWbaMessageBulkAction::make()
 *         ->template(1), // Preselect template
 * ])
 *
 * Usage in a relation manager (with owner model):
 *
 * ->bulkActions([
 *     SendWbaMessageBulkAction::make()
 *         ->ownerRecord(fn () => $this->ownerRecord),
 * ])
 */
class SendWbaMessageBulkAction extends BulkAction
{
    /**
     * Maximum number of parameters supported for dynamic mapping.
     */
    protected const MAX_PARAMETERS = 10;

    protected ?int $preselectedTemplateId = null;

    protected bool $allowScheduling = true;

    protected bool $autoExtractParameters = true;

    protected ?Closure $phoneResolver = null;

    protected ?Closure $parametersResolver = null;

    protected ?Closure $headerMediaResolver = null;

    /**
     * @deprecated Use headerMediaResolver instead
     */
    protected ?Closure $imageUrlResolver = null;

    /**
     * Owner model resolver (e.g., Event in a relation manager context).
     */
    protected ?Closure $ownerRecordResolver = null;

    /**
     * Cached owner model instance.
     */
    protected ?Model $resolvedOwnerRecord = null;

    /**
     * Cached template instances to prevent N+1 queries.
     *
     * @var array<int, WbaTemplate|null>
     */
    protected array $templateCache = [];

    /**
     * Predefined parameter mappings (developer-defined).
     * Format: ['owner.event_title', 'record.user_name', ...]
     */
    protected array $predefinedMappings = [];

    /**
     * Predefined header media configuration.
     */
    protected array|string|null $predefinedHeaderMedia = null;

    /**
     * Predefined image URL.
     *
     * @deprecated Use predefinedHeaderMedia instead
     */
    protected ?string $predefinedImageUrl = null;

    public static function getDefaultName(): ?string
    {
        return 'send_wba_message_bulk';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('wba-filament::integration.actions.send_bulk_message'))
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->color('success')
            ->modalHeading(__('wba-filament::integration.modal.bulk_heading'))
            ->modalDescription(fn (Collection $records) => __('wba-filament::integration.modal.bulk_description', ['count' => $records->count()]))
            ->modalSubmitActionLabel(__('wba-filament::integration.actions.send_all'))
            ->form(fn (Collection $records) => $this->buildForm($records))
            ->action(fn (Collection $records, array $data) => $this->sendMessages($records, $data))
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Preselect a specific template.
     */
    public function template(int $templateId): static
    {
        $this->preselectedTemplateId = $templateId;

        return $this;
    }

    /**
     * Set the owner record for context (e.g., Event in relation manager).
     * Parameters from owner model will be available for mapping.
     *
     * @param  Closure(): ?Model  $callback
     */
    public function ownerRecord(Closure $callback): static
    {
        $this->ownerRecordResolver = $callback;

        return $this;
    }

    /**
     * Predefine parameter mappings (developer-defined).
     * When set with a template, the form becomes a simple confirmation.
     *
     * Format: ['owner.event_title', 'record.user_name', 'owner.event_date']
     * Or with WBA parameters: ['owner.event_title', 'record.user_name']
     *
     * Example:
     * ->template(3)
     * ->parameterMappings([
     *     'owner.event_title',    // First param from Event
     *     'record.user_name',     // Second param from User
     *     'owner.event_date',     // Third param from Event
     * ])
     */
    public function parameterMappings(array $mappings): static
    {
        $this->predefinedMappings = $mappings;

        return $this;
    }

    /**
     * Predefine the header media for templates with media headers.
     *
     * @param  array|string  $media  For IMAGE: ['type' => 'image', 'url' => '...'] or just URL string
     *                               For DOCUMENT: ['type' => 'document', 'url' => '...', 'filename' => '...']
     *                               For VIDEO: ['type' => 'video', 'url' => '...']
     */
    public function headerMedia(array|string $media): static
    {
        $this->predefinedHeaderMedia = $media;

        return $this;
    }

    /**
     * Predefine the image URL for templates with image headers.
     *
     * @deprecated Use headerMedia() instead for full media type support.
     */
    public function imageUrl(string $url): static
    {
        $this->predefinedImageUrl = $url;

        return $this;
    }

    /**
     * Custom header media resolver callback.
     *
     * @param  Closure(Model, ?WbaTemplate): array|string|null  $callback
     */
    public function headerMediaUsing(Closure $callback): static
    {
        $this->headerMediaResolver = $callback;

        return $this;
    }

    /**
     * Check if this action has predefined configuration (one-click mode).
     */
    public function hasPredefinedConfiguration(): bool
    {
        return $this->preselectedTemplateId !== null && ! empty($this->predefinedMappings);
    }

    /**
     * Enable or disable scheduling option.
     */
    public function allowScheduling(bool $allow = true): static
    {
        $this->allowScheduling = $allow;

        return $this;
    }

    /**
     * Enable or disable auto-extraction of parameters from model.
     */
    public function autoExtractParameters(bool $auto = true): static
    {
        $this->autoExtractParameters = $auto;

        return $this;
    }

    /**
     * Custom phone resolver callback.
     *
     * @param  Closure(Model): ?string  $callback
     */
    public function phoneUsing(Closure $callback): static
    {
        $this->phoneResolver = $callback;

        return $this;
    }

    /**
     * Custom parameters resolver callback.
     *
     * @param  Closure(Model, WbaTemplate): array  $callback
     */
    public function parametersUsing(Closure $callback): static
    {
        $this->parametersResolver = $callback;

        return $this;
    }

    /**
     * Custom image URL resolver callback.
     *
     * @deprecated Use headerMediaUsing() instead for full media type support.
     *
     * @param  Closure(Model): ?string  $callback
     */
    public function imageUrlUsing(Closure $callback): static
    {
        $this->imageUrlResolver = $callback;

        return $this;
    }

    /**
     * Get the resolved owner record.
     */
    protected function getOwnerRecord(): ?Model
    {
        if ($this->resolvedOwnerRecord === null && $this->ownerRecordResolver) {
            $this->resolvedOwnerRecord = ($this->ownerRecordResolver)();
        }

        return $this->resolvedOwnerRecord;
    }

    /**
     * Get a cached template instance to prevent N+1 queries.
     */
    protected function getCachedTemplate(mixed $templateId): ?WbaTemplate
    {
        if (empty($templateId)) {
            return null;
        }

        $templateId = (int) $templateId;

        if (! array_key_exists($templateId, $this->templateCache)) {
            $this->templateCache[$templateId] = WbaTemplate::find($templateId);
        }

        return $this->templateCache[$templateId];
    }

    protected function buildForm(Collection $records): array
    {
        $validRecords = $this->filterValidRecords($records);
        $invalidCount = $records->count() - $validRecords->count();

        // Cache field options for use in parameter fields
        $sampleRecord = $records->first();
        $ownerRecord = $this->getOwnerRecord();

        $components = [];

        // Warning for records without phone
        if ($invalidCount > 0) {
            $components[] = FormInputs\Placeholder::make('warning')
                ->label('')
                ->content(new HtmlString(
                    '<div class="p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-700">'.
                    '<div class="flex items-center gap-2">'.
                    '<svg class="w-5 h-5 text-yellow-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>'.
                    '<span class="text-yellow-800 dark:text-yellow-200">'.
                    __('wba-filament::integration.warnings.records_without_phone', ['count' => $invalidCount]).
                    '</span></div></div>'
                ));
        }

        // ONE-CLICK MODE: When template and mappings are predefined
        if ($this->hasPredefinedConfiguration()) {
            return $this->buildPredefinedForm($records, $components, $validRecords->count());
        }

        // FULL MODE: Template selection and parameter mapping
        $fieldOptions = $this->getAllFieldOptions($sampleRecord, $ownerRecord);

        // Template selection
        $components[] = FormInputs\Select::make('template_id')
            ->label(__('wba-filament::integration.fields.template'))
            ->options(fn () => $this->getTemplateOptions())
            ->default($this->preselectedTemplateId)
            ->searchable()
            ->required()
            ->live()
            ->disabled($this->preselectedTemplateId !== null)
            ->dehydrated();

        // Pre-defined parameter mapping fields (solves Livewire property binding issue)
        // Fields are shown/hidden based on template parameter count
        // Each parameter has a source toggle (dynamic/fixed) and corresponding input
        $parameterFields = [];
        for ($i = 0; $i < self::MAX_PARAMETERS; $i++) {
            $parameterFields[] = Grid::make(2)
                ->schema([
                    // Source selector: dynamic (from model) or fixed (free text)
                    FormInputs\Select::make("param_{$i}_source")
                        ->label(fn (Get $get) => $this->getParameterLabel($get, $i))
                        ->options([
                            'dynamic' => __('wba-filament::templates.fields.parameter_source_dynamic'),
                            'fixed' => __('wba-filament::templates.fields.parameter_source_fixed'),
                        ])
                        ->default(fn (Get $get) => $this->getParameterSourceDefault($get, $i))
                        ->selectablePlaceholder(false)
                        ->live()
                        ->visible(fn (Get $get) => $this->isParameterVisible($get, $i))
                        ->dehydrated(fn (Get $get) => $this->isParameterVisible($get, $i)),

                    // Dynamic value: select from model attributes
                    FormInputs\Select::make("param_{$i}")
                        ->label(__('wba-filament::integration.fields.value'))
                        ->options($fieldOptions)
                        ->default(fn (Get $get) => $this->getParameterDefault($get, $i, $sampleRecord, $ownerRecord))
                        ->searchable()
                        ->required(fn (Get $get) => $this->isParameterVisible($get, $i) && $get("param_{$i}_source") !== 'fixed')
                        ->visible(fn (Get $get) => $this->isParameterVisible($get, $i) && $get("param_{$i}_source") !== 'fixed')
                        ->dehydrated(fn (Get $get) => $this->isParameterVisible($get, $i) && $get("param_{$i}_source") !== 'fixed'),

                    // Fixed value: free text input
                    FormInputs\TextInput::make("param_{$i}_fixed")
                        ->label(__('wba-filament::templates.fields.fixed_value'))
                        ->placeholder(__('wba-filament::integration.fields.enter_fixed_value'))
                        ->required(fn (Get $get) => $this->isParameterVisible($get, $i) && $get("param_{$i}_source") === 'fixed')
                        ->visible(fn (Get $get) => $this->isParameterVisible($get, $i) && $get("param_{$i}_source") === 'fixed')
                        ->dehydrated(fn (Get $get) => $this->isParameterVisible($get, $i) && $get("param_{$i}_source") === 'fixed'),
                ])
                ->visible(fn (Get $get) => $this->isParameterVisible($get, $i));
        }

        $components[] = Section::make(__('wba-filament::integration.sections.parameters'))
            ->schema($parameterFields)
            ->visible(fn (Get $get) => $this->templateHasParameters($get));

        // Header media section for templates with media headers (IMAGE, DOCUMENT, VIDEO)
        $components[] = Section::make(__('wba-filament::integration.sections.header_media'))
            ->schema([
                // File upload field
                FormInputs\FileUpload::make('header_file')
                    ->label(fn (Get $get) => $this->getHeaderFileLabel($get))
                    ->disk($this->getStorageDisk())
                    ->directory($this->getStorageDirectory())
                    ->visibility('public')
                    ->acceptedFileTypes(fn (Get $get) => $this->getAcceptedFileTypes($get))
                    ->maxSize(fn (Get $get) => $this->getMaxFileSizeKb($get))
                    ->helperText(fn (Get $get) => $this->getHeaderFileHelperText($get))
                    ->live(),

                // Or URL input (alternative)
                FormInputs\TextInput::make('header_url')
                    ->label(__('wba-filament::integration.fields.header_url'))
                    ->url()
                    ->placeholder('https://example.com/file.pdf')
                    ->helperText(__('wba-filament::integration.fields.header_url_helper'))
                    ->visible(fn (Get $get) => empty($get('header_file'))),

                // Filename for document headers
                FormInputs\TextInput::make('header_filename')
                    ->label(__('wba-filament::integration.fields.header_filename'))
                    ->placeholder(__('wba-filament::integration.fields.header_filename_placeholder'))
                    ->visible(fn (Get $get) => $this->templateRequiresFilename($get)),
            ])
            ->visible(fn (Get $get) => $this->templateHasMediaHeader($get) && ! $this->predefinedHeaderMedia && ! $this->headerMediaResolver);

        // Scheduling section
        if ($this->allowScheduling) {
            $components[] = Section::make(__('wba-filament::integration.sections.scheduling'))
                ->schema([
                    FormInputs\Toggle::make('schedule')
                        ->label(__('wba-filament::integration.fields.schedule'))
                        ->live(),

                    FormInputs\DateTimePicker::make('scheduled_at')
                        ->label(__('wba-filament::integration.fields.scheduled_at'))
                        ->minDate(now())
                        ->visible(fn (Get $get) => $get('schedule')),
                ]);
        }

        return $components;
    }

    /**
     * Build a simplified form for one-click mode (predefined template + mappings).
     */
    protected function buildPredefinedForm(Collection $records, array $components, int $validCount): array
    {
        $template = $this->getCachedTemplate($this->preselectedTemplateId);
        $templateName = $template?->name ?? __('wba-filament::integration.preview.template_not_found');

        // Hidden field for template_id
        $components[] = FormInputs\Hidden::make('template_id')
            ->default($this->preselectedTemplateId);

        // Show confirmation message with template info
        $components[] = FormInputs\Placeholder::make('confirmation')
            ->label('')
            ->content(new HtmlString(
                '<div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-700">'.
                '<div class="flex items-center gap-3">'.
                '<svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'.
                '<div>'.
                '<p class="font-semibold text-green-800 dark:text-green-200">'.__('wba-filament::integration.one_click.ready_to_send').'</p>'.
                '<p class="text-sm text-green-600 dark:text-green-300">'.
                __('wba-filament::integration.one_click.template').': <strong>'.$templateName.'</strong><br>'.
                __('wba-filament::integration.one_click.recipients').': <strong>'.$validCount.'</strong>'.
                '</p>'.
                '</div>'.
                '</div>'.
                '</div>'
            ));

        // Show preview of what will be sent (using first record as sample)
        if ($template && $records->isNotEmpty()) {
            $sampleRecord = $records->first();
            $ownerRecord = $this->getOwnerRecord();
            $sampleParams = $this->resolvePredefinedParameters($sampleRecord, $ownerRecord);
            $preview = $template->generatePreview($sampleParams);

            $components[] = Section::make(__('wba-filament::integration.one_click.preview_sample'))
                ->schema([
                    FormInputs\Placeholder::make('preview_content')
                        ->label('')
                        ->content(new HtmlString(
                            '<div class="wba-template-body-preview">'.e($preview).'</div>'
                        )),
                ])
                ->collapsed();
        }

        // Scheduling section (still available in one-click mode)
        if ($this->allowScheduling) {
            $components[] = Section::make(__('wba-filament::integration.sections.scheduling'))
                ->schema([
                    FormInputs\Toggle::make('schedule')
                        ->label(__('wba-filament::integration.fields.schedule'))
                        ->live(),

                    FormInputs\DateTimePicker::make('scheduled_at')
                        ->label(__('wba-filament::integration.fields.scheduled_at'))
                        ->minDate(now())
                        ->visible(fn (Get $get) => $get('schedule')),
                ]);
        }

        return $components;
    }

    /**
     * Resolve parameters using predefined mappings.
     */
    protected function resolvePredefinedParameters(Model $record, ?Model $ownerRecord): array
    {
        $parameters = [];
        foreach ($this->predefinedMappings as $fieldKey) {
            $parameters[] = $this->resolveFieldValue($record, $ownerRecord, $fieldKey);
        }

        return $parameters;
    }

    /**
     * Get the label for a parameter field based on selected template.
     */
    protected function getParameterLabel(Get $get, int $index): string
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return __('wba-filament::integration.fields.parameter', ['number' => $index + 1]);
        }

        $template = $this->getCachedTemplate($templateId);
        if (! $template || empty($template->parameters)) {
            return __('wba-filament::integration.fields.parameter', ['number' => $index + 1]);
        }

        $params = $template->parameters;
        if (! isset($params[$index])) {
            return __('wba-filament::integration.fields.parameter', ['number' => $index + 1]);
        }

        $param = $params[$index];

        return $param['label'] ?? $param['name'] ?? $param['placeholder'] ?? __('wba-filament::integration.fields.parameter', ['number' => $index + 1]);
    }

    /**
     * Get the default value for a parameter field based on selected template.
     * Tries to auto-match with WbaParameter attributes from both record and owner models.
     */
    protected function getParameterDefault(Get $get, int $index, ?Model $sampleRecord, ?Model $ownerRecord): ?string
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return null;
        }

        $template = $this->getCachedTemplate($templateId);
        if (! $template || empty($template->parameters)) {
            return null;
        }

        $params = $template->parameters;
        if (! isset($params[$index])) {
            return null;
        }

        $paramName = $params[$index]['name'] ?? null;
        if (! $paramName) {
            return null;
        }

        // Try to find matching WbaParameter in record model first
        if ($sampleRecord instanceof HasWbaMessages) {
            $recordKey = $this->findWbaParameterKey($sampleRecord, $paramName);
            if ($recordKey) {
                return "record.{$recordKey}";
            }
        }

        // Try to find in owner model
        if ($ownerRecord instanceof HasWbaMessages) {
            $ownerKey = $this->findWbaParameterKey($ownerRecord, $paramName);
            if ($ownerKey) {
                return "owner.{$ownerKey}";
            }
        }

        // Fallback: check if paramName matches a record field
        if ($sampleRecord) {
            $fillable = $sampleRecord->getFillable();
            if (in_array($paramName, $fillable) || in_array($paramName, ['id', 'name', 'email', 'phone', 'created_at'])) {
                return "record.{$paramName}";
            }
        }

        // Fallback: check if paramName matches an owner field
        if ($ownerRecord) {
            $fillable = $ownerRecord->getFillable();
            if (in_array($paramName, $fillable) || in_array($paramName, ['id', 'title', 'name', 'created_at'])) {
                return "owner.{$paramName}";
            }
        }

        return null;
    }

    /**
     * Get the default source (dynamic/fixed) for a parameter based on template config.
     */
    protected function getParameterSourceDefault(Get $get, int $index): string
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return 'dynamic';
        }

        $template = $this->getCachedTemplate($templateId);
        if (! $template || empty($template->parameters)) {
            return 'dynamic';
        }

        $params = $template->parameters;
        if (! isset($params[$index])) {
            return 'dynamic';
        }

        // If template has predefined source, use it
        return $params[$index]['source'] ?? 'dynamic';
    }

    /**
     * Find WbaParameter key by name in a model.
     */
    protected function findWbaParameterKey(Model $model, string $paramName): ?string
    {
        if (! $model instanceof HasWbaMessages) {
            return null;
        }

        $reflection = new \ReflectionClass($model);

        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $attributes = $method->getAttributes(\Asimnet\WbaFilament\Attributes\WbaParameter::class);
            if (! empty($attributes)) {
                $wbaParam = $attributes[0]->newInstance();
                if ($wbaParam->getKey() === $paramName) {
                    return $paramName;
                }
            }
        }

        return null;
    }

    /**
     * Check if a parameter field should be visible based on template parameter count.
     */
    protected function isParameterVisible(Get $get, int $index): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = $this->getCachedTemplate($templateId);
        if (! $template || empty($template->parameters)) {
            return false;
        }

        return $index < count($template->parameters);
    }

    /**
     * Threshold for using background job instead of synchronous processing.
     * Records above this count will be processed in a background job.
     */
    protected const BACKGROUND_JOB_THRESHOLD = 10;

    protected function sendMessages(Collection $records, array $data): void
    {
        $templateId = $data['template_id'] ?? $this->preselectedTemplateId;
        $scheduledAt = ($data['schedule'] ?? false) ? ($data['scheduled_at'] ?? null) : null;
        $template = $this->getCachedTemplate($templateId) ?? WbaTemplate::findOrFail($templateId);
        $ownerRecord = $this->getOwnerRecord();

        // Build global header media from form or predefined
        $globalHeaderMedia = $this->buildHeaderMediaFromFormData($data, $template);

        // Use predefined mappings if available, otherwise collect from form
        // Each mapping is an array with 'source' and 'value' keys
        $paramMappings = [];
        if (! empty($this->predefinedMappings)) {
            // Convert legacy predefined mappings to new format (all dynamic)
            foreach ($this->predefinedMappings as $mapping) {
                $paramMappings[] = ['source' => 'dynamic', 'value' => $mapping];
            }
        } else {
            $paramCount = count($template->parameters ?? []);
            for ($i = 0; $i < $paramCount; $i++) {
                $source = $data["param_{$i}_source"] ?? 'dynamic';
                if ($source === 'fixed') {
                    // Use the fixed value directly
                    $paramMappings[] = [
                        'source' => 'fixed',
                        'value' => $data["param_{$i}_fixed"] ?? '',
                    ];
                } else {
                    // Use dynamic field mapping
                    $paramMappings[] = [
                        'source' => 'dynamic',
                        'value' => $data["param_{$i}"] ?? null,
                    ];
                }
            }
        }

        $validRecords = $this->filterValidRecords($records);
        $validCount = $validRecords->count();

        // For large batches, dispatch to background job
        if ($validCount > self::BACKGROUND_JOB_THRESHOLD) {
            $this->dispatchBackgroundJob(
                $validRecords,
                $templateId,
                $paramMappings,
                $scheduledAt,
                $globalHeaderMedia,
                $ownerRecord
            );

            return;
        }

        // For small batches, process synchronously (existing behavior)
        $this->processSynchronously(
            $validRecords,
            $templateId,
            $paramMappings,
            $scheduledAt,
            $globalHeaderMedia,
            $ownerRecord
        );
    }

    /**
     * Dispatch a background job for large batches.
     */
    protected function dispatchBackgroundJob(
        Collection $records,
        int $templateId,
        array $paramMappings,
        ?string $scheduledAt,
        array|string|null $headerMedia,
        ?Model $ownerRecord
    ): void {
        $recordIds = $records->pluck('id')->toArray();
        $modelClass = get_class($records->first());

        \Asimnet\WbaFilament\Jobs\SendBulkWbaMessagesJob::dispatch(
            modelClass: $modelClass,
            recordIds: $recordIds,
            templateId: $templateId,
            paramMappings: $paramMappings,
            scheduledAt: $scheduledAt,
            headerMedia: $headerMedia,
            ownerModelClass: $ownerRecord ? get_class($ownerRecord) : null,
            ownerModelId: $ownerRecord?->getKey(),
            userId: auth()->id(),
        );

        Notification::make()
            ->success()
            ->title(__('wba-filament::integration.notifications.bulk_background_queued', ['count' => count($recordIds)]))
            ->body(__('wba-filament::integration.notifications.bulk_background_body'))
            ->send();
    }

    /**
     * Process messages synchronously for small batches.
     */
    protected function processSynchronously(
        Collection $records,
        int $templateId,
        array $paramMappings,
        ?string $scheduledAt,
        array|string|null $globalHeaderMedia,
        ?Model $ownerRecord
    ): void {
        $sentCount = 0;
        $failedCount = 0;
        $template = $this->getCachedTemplate($templateId);

        foreach ($records as $record) {
            try {
                $phone = $this->resolvePhone($record);

                // Resolve parameters using the selected mappings
                $parameters = [];
                foreach ($paramMappings as $mapping) {
                    if (($mapping['source'] ?? 'dynamic') === 'fixed') {
                        // Use fixed value directly
                        $parameters[] = $mapping['value'] ?? '';
                    } else {
                        // Resolve dynamic value from record/owner
                        $parameters[] = $this->resolveFieldValue($record, $ownerRecord, $mapping['value']);
                    }
                }

                // Resolve header media for this record
                $recordHeaderMedia = $this->resolveHeaderMedia($record, $template) ?? $globalHeaderMedia;

                // Build metadata
                $metadata = $this->buildHeaderMetadata($recordHeaderMedia, $template);

                // Always use facade directly to avoid duplication
                Wba::send(
                    phone: $phone,
                    templateId: $templateId,
                    parameters: $parameters,
                    scheduledAt: $scheduledAt ? new \DateTime($scheduledAt) : null,
                    messageable: $record,
                    metadata: $metadata,
                );

                $sentCount++;
            } catch (\Exception $e) {
                $failedCount++;
                Log::error('WBA Bulk Send Failed', [
                    'record_id' => $record->getKey(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($sentCount > 0) {
            Notification::make()
                ->success()
                ->title(__('wba-filament::integration.notifications.bulk_queued', ['count' => $sentCount]))
                ->send();
        }

        if ($failedCount > 0) {
            Notification::make()
                ->warning()
                ->title(__('wba-filament::integration.notifications.bulk_failed', ['count' => $failedCount]))
                ->send();
        }
    }

    protected function filterValidRecords(Collection $records): Collection
    {
        return $records->filter(fn (Model $record) => ! empty($this->resolvePhone($record)));
    }

    protected function resolvePhone(Model $record): ?string
    {
        if ($this->phoneResolver) {
            return ($this->phoneResolver)($record);
        }

        if ($record instanceof HasWbaMessages) {
            return $record->getWbaPhone();
        }

        foreach (['phone', 'mobile', 'whatsapp', 'phone_number', 'international_phone'] as $attr) {
            if (! empty($record->{$attr})) {
                return $record->{$attr};
            }
        }

        return null;
    }

    protected function resolveParameters(Model $record, WbaTemplate $template): array
    {
        if ($this->parametersResolver) {
            return ($this->parametersResolver)($record, $template);
        }

        if ($record instanceof HasWbaMessages && method_exists($record, 'getWbaParameters')) {
            return $record->getWbaParameters($template);
        }

        return [];
    }

    /**
     * Resolve header media from record.
     */
    protected function resolveHeaderMedia(Model $record, ?WbaTemplate $template): array|string|null
    {
        if ($this->headerMediaResolver) {
            return ($this->headerMediaResolver)($record, $template);
        }

        // Fall back to deprecated imageUrlResolver
        if ($this->imageUrlResolver) {
            return ($this->imageUrlResolver)($record);
        }

        return null;
    }

    /**
     * @deprecated Use resolveHeaderMedia instead
     */
    protected function resolveImageUrl(Model $record): ?string
    {
        if ($this->imageUrlResolver) {
            return ($this->imageUrlResolver)($record);
        }

        return null;
    }

    /**
     * Build header metadata from header media configuration.
     */
    protected function buildHeaderMetadata(array|string|null $headerMedia, ?WbaTemplate $template): array
    {
        if (empty($headerMedia)) {
            return [];
        }

        $headerFormat = $template?->getHeaderFormat();
        $headerType = $headerFormat ? strtolower($headerFormat) : 'image';

        // Simple string = legacy image URL
        if (is_string($headerMedia)) {
            return ['header_type' => $headerType, 'header_url' => $headerMedia];
        }

        $metadata = [
            'header_type' => $headerMedia['type'] ?? $headerType,
            'header_url' => $headerMedia['url'] ?? null,
        ];

        if (isset($headerMedia['filename'])) {
            $metadata['header_filename'] = $headerMedia['filename'];
        }

        return array_filter($metadata);
    }

    /**
     * Build header media configuration from form data.
     */
    protected function buildHeaderMediaFromFormData(array $data, ?WbaTemplate $template): array|string|null
    {
        // Check predefined header media first
        if ($this->predefinedHeaderMedia) {
            return $this->predefinedHeaderMedia;
        }

        // Legacy: check predefined image URL
        if ($this->predefinedImageUrl) {
            return $this->predefinedImageUrl;
        }

        // Check if file was uploaded
        $headerFile = $data['header_file'] ?? null;
        $headerUrl = $data['header_url'] ?? null;
        $headerFilename = $data['header_filename'] ?? null;

        if (! $template || ! $template->hasMediaHeader()) {
            return null;
        }

        $headerFormat = $template->getHeaderFormat();
        $headerType = strtolower($headerFormat);

        if ($headerFile) {
            // Filament 4 FileUpload returns an array of paths, extract the first one
            // يمكن أن يعيد Filament 4 مصفوفة من المسارات، نستخرج الأول
            if (is_array($headerFile)) {
                $headerFile = reset($headerFile) ?: null;
            }

            if (! $headerFile) {
                return null;
            }

            $disk = $this->getStorageDisk();
            $url = Storage::disk($disk)->url($headerFile);

            Log::debug('WBA: Header file upload URL generated', [
                'path' => $headerFile,
                'disk' => $disk,
                'url' => $url,
            ]);

            $result = [
                'type' => $headerType,
                'url' => $url,
            ];

            if ($headerFormat === 'DOCUMENT') {
                $result['filename'] = $headerFilename ?? basename($headerFile);
            }

            return $result;
        }

        if ($headerUrl) {
            $result = [
                'type' => $headerType,
                'url' => $headerUrl,
            ];

            if ($headerFormat === 'DOCUMENT') {
                $result['filename'] = $headerFilename ?? $this->extractFilename($headerUrl);
            }

            return $result;
        }

        return null;
    }

    /**
     * Extract filename from URL.
     */
    protected function extractFilename(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return $path ? basename($path) : 'document.pdf';
    }

    protected function getTemplateOptions(): array
    {
        return WbaTemplate::active()
            ->approved()
            ->get()
            ->mapWithKeys(fn (WbaTemplate $template) => [
                $template->id => "{$template->name} ({$template->language})",
            ])
            ->toArray();
    }

    protected function templateHasImageHeader(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = $this->getCachedTemplate($templateId);

        return $template?->hasImageHeader() ?? false;
    }

    /**
     * Check if template has any media header (IMAGE, DOCUMENT, or VIDEO).
     */
    protected function templateHasMediaHeader(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = $this->getCachedTemplate($templateId);

        return $template?->hasMediaHeader() ?? false;
    }

    /**
     * Check if template requires a filename (DOCUMENT header type).
     */
    protected function templateRequiresFilename(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = $this->getCachedTemplate($templateId);

        return $template?->headerRequiresFilename() ?? false;
    }

    /**
     * Get the header format for the selected template.
     */
    protected function getTemplateHeaderFormat(Get $get): ?string
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return null;
        }

        $template = $this->getCachedTemplate($templateId);

        return $template?->getHeaderFormat();
    }

    /**
     * Get the HeaderFormat enum for the selected template.
     */
    protected function getTemplateHeaderFormatEnum(Get $get): ?HeaderFormat
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return null;
        }

        $template = $this->getCachedTemplate($templateId);

        return $template?->getHeaderFormatEnum();
    }

    /**
     * Get accepted file types based on template header format.
     */
    protected function getAcceptedFileTypes(Get $get): array
    {
        $formatEnum = $this->getTemplateHeaderFormatEnum($get);

        return $formatEnum?->getAcceptedMimeTypes() ?? [];
    }

    /**
     * Get max file size in KB based on template header format.
     */
    protected function getMaxFileSizeKb(Get $get): int
    {
        $formatEnum = $this->getTemplateHeaderFormatEnum($get);

        return $formatEnum?->getMaxFileSizeKb() ?? (5 * 1024); // Default 5MB
    }

    /**
     * Get label for header file upload field.
     */
    protected function getHeaderFileLabel(Get $get): string
    {
        $format = $this->getTemplateHeaderFormat($get);

        return match ($format) {
            'IMAGE' => __('wba-filament::integration.fields.header_image'),
            'DOCUMENT' => __('wba-filament::integration.fields.header_document'),
            'VIDEO' => __('wba-filament::integration.fields.header_video'),
            default => __('wba-filament::integration.fields.header_file'),
        };
    }

    /**
     * Get helper text for header file upload field.
     */
    protected function getHeaderFileHelperText(Get $get): string
    {
        $formatEnum = $this->getTemplateHeaderFormatEnum($get);
        if (! $formatEnum) {
            return '';
        }

        $maxSizeKb = $formatEnum->getMaxFileSizeKb();
        $maxSizeMb = $this->formatFileSize($maxSizeKb);
        $extensions = implode(', ', $formatEnum->getAllowedExtensions());

        return __('wba-filament::integration.fields.header_file_helper', [
            'extensions' => $extensions,
            'max_size' => $maxSizeMb,
        ]);
    }

    /**
     * Format file size from KB to human readable.
     */
    protected function formatFileSize(int $sizeKb): string
    {
        if ($sizeKb >= 1024) {
            return round($sizeKb / 1024, 1).' MB';
        }

        return $sizeKb.' KB';
    }

    /**
     * Get the storage disk for header media uploads.
     */
    protected function getStorageDisk(): string
    {
        return config('wba.storage.disk', 'public');
    }

    /**
     * Get the storage directory for header media uploads.
     */
    protected function getStorageDirectory(): string
    {
        return config('wba.storage.directory', 'wba-media');
    }

    protected function templateHasParameters(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = $this->getCachedTemplate($templateId);

        return $template && ! empty($template->parameters);
    }

    /**
     * Get all field options from both record and owner models.
     * Returns grouped options with prefixed keys.
     */
    protected function getAllFieldOptions(?Model $record, ?Model $ownerRecord): array
    {
        $options = [];

        // Add owner model fields first (if available)
        if ($ownerRecord) {
            $ownerOptions = $this->getModelFieldOptions($ownerRecord, 'owner');
            if (! empty($ownerOptions)) {
                $ownerLabel = $this->getModelDisplayLabel($ownerRecord);
                foreach ($ownerOptions as $key => $label) {
                    $options[$key] = "📋 [{$ownerLabel}] {$label}";
                }
            }
        }

        // Add record model fields
        if ($record) {
            $recordOptions = $this->getModelFieldOptions($record, 'record');
            if (! empty($recordOptions)) {
                $recordLabel = $this->getModelDisplayLabel($record);
                foreach ($recordOptions as $key => $label) {
                    $options[$key] = "👤 [{$recordLabel}] {$label}";
                }
            }
        }

        return $options;
    }

    /**
     * Get field options for a single model with prefix.
     */
    protected function getModelFieldOptions(Model $model, string $prefix): array
    {
        $options = [];

        // Add WBA parameters first (with descriptive labels)
        if ($model instanceof HasWbaMessages) {
            $reflection = new \ReflectionClass($model);

            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $attributes = $method->getAttributes(\Asimnet\WbaFilament\Attributes\WbaParameter::class);
                if (! empty($attributes)) {
                    $wbaParam = $attributes[0]->newInstance();
                    $key = "{$prefix}.{$wbaParam->getKey()}";
                    $label = $wbaParam->label ?? $wbaParam->name ?? $method->getName();
                    $options[$key] = "⚡ {$label}";
                }
            }
        }

        // Add model fillable fields
        $fillable = $model->getFillable();
        foreach ($fillable as $field) {
            $key = "{$prefix}.{$field}";
            if (! isset($options[$key])) {
                $options[$key] = $field;
            }
        }

        // Add common attributes based on model type
        $commonAttrs = ['id', 'name', 'title', 'email', 'phone', 'created_at', 'updated_at'];
        foreach ($commonAttrs as $attr) {
            $key = "{$prefix}.{$attr}";
            if (! isset($options[$key])) {
                try {
                    if ($model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), $attr)) {
                        $options[$key] = $attr;
                    }
                } catch (\Exception $e) {
                    // Ignore schema check errors
                }
            }
        }

        return $options;
    }

    /**
     * Get a human-readable label for a model (for parameter grouping).
     */
    protected function getModelDisplayLabel(Model $model): string
    {
        $className = class_basename($model);

        // Try to translate
        $translationKey = 'wba-filament::integration.models.'.strtolower($className);
        $translated = __($translationKey);

        // If translation exists, use it; otherwise use class name
        return $translated !== $translationKey ? $translated : $className;
    }

    /**
     * Resolve field value from either record or owner model.
     */
    protected function resolveFieldValue(Model $record, ?Model $ownerRecord, string $fieldKey): string
    {
        // Parse the prefix (owner. or record.)
        if (str_starts_with($fieldKey, 'owner.')) {
            $actualKey = substr($fieldKey, 6);
            $model = $ownerRecord;
        } elseif (str_starts_with($fieldKey, 'record.')) {
            $actualKey = substr($fieldKey, 7);
            $model = $record;
        } else {
            // Legacy: no prefix, assume record
            $actualKey = $fieldKey;
            $model = $record;
        }

        if (! $model) {
            return '';
        }

        // Check if it's a WBA parameter
        if ($model instanceof HasWbaMessages) {
            $reflection = new \ReflectionClass($model);

            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $attributes = $method->getAttributes(\Asimnet\WbaFilament\Attributes\WbaParameter::class);
                if (! empty($attributes)) {
                    $wbaParam = $attributes[0]->newInstance();
                    if ($wbaParam->getKey() === $actualKey) {
                        return (string) $method->invoke($model);
                    }
                }
            }
        }

        // Fallback to model attribute
        return (string) ($model->{$actualKey} ?? '');
    }
}
