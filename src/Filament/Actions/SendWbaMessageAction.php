<?php

namespace Asimnet\WbaFilament\Filament\Actions;

use Asimnet\WbaFilament\Contracts\HasWbaMessages;
use Asimnet\WbaFilament\Enums\HeaderFormat;
use Asimnet\WbaFilament\Facades\Wba;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components as FormInputs;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * Filament action for sending WhatsApp messages from table rows or pages.
 *
 * Usage in a Filament resource:
 *
 * use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageAction;
 *
 * ->actions([
 *     SendWbaMessageAction::make()
 *         ->template(1) // Preselect template
 *         ->headerMediaUsing(fn ($record) => ['type' => 'image', 'url' => $record->getImageUrl()]),
 * ])
 */
class SendWbaMessageAction extends Action
{
    protected ?int $preselectedTemplateId = null;

    protected bool $showPreview = true;

    protected bool $allowScheduling = true;

    protected bool $autoExtractParameters = true;

    protected ?Closure $phoneResolver = null;

    protected ?Closure $parametersResolver = null;

    protected ?Closure $headerMediaResolver = null;

    /**
     * @deprecated Use headerMediaResolver instead
     */
    protected ?Closure $imageUrlResolver = null;

    public static function getDefaultName(): ?string
    {
        return 'send_wba_message';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('wba-filament::integration.actions.send_message'))
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->color('success')
            ->modalHeading(__('wba-filament::integration.modal.heading'))
            ->modalSubmitActionLabel(__('wba-filament::integration.actions.send'))
            ->form(fn (Model $record) => $this->buildForm($record))
            ->action(fn (Model $record, array $data) => $this->sendMessage($record, $data))
            ->visible(fn (Model $record) => $this->canSendMessage($record));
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
     * Show or hide message preview.
     */
    public function showPreview(bool $show = true): static
    {
        $this->showPreview = $show;

        return $this;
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
     * Custom header media resolver callback.
     *
     * The callback should return an array with the following structure:
     * - For IMAGE: ['type' => 'image', 'url' => 'https://...']
     * - For DOCUMENT: ['type' => 'document', 'url' => 'https://...', 'filename' => 'file.pdf']
     * - For VIDEO: ['type' => 'video', 'url' => 'https://...']
     *
     * Or a simple string URL for backward compatibility (treated as image).
     *
     * @param  Closure(Model, ?WbaTemplate): array|string|null  $callback
     */
    public function headerMediaUsing(Closure $callback): static
    {
        $this->headerMediaResolver = $callback;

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

    protected function buildForm(Model $record): array
    {
        $phone = $this->resolvePhone($record);

        $components = [
            FormInputs\TextInput::make('phone')
                ->label(__('wba-filament::integration.fields.phone'))
                ->default($phone)
                ->required()
                ->tel()
                ->disabled($phone !== null)
                ->dehydrated(),

            FormInputs\Select::make('template_id')
                ->label(__('wba-filament::integration.fields.template'))
                ->options(fn () => $this->getTemplateOptions())
                ->default($this->preselectedTemplateId)
                ->searchable()
                ->required()
                ->live()
                ->disabled($this->preselectedTemplateId !== null)
                ->dehydrated(),
        ];

        // Dynamic parameters section
        $components[] = Section::make(__('wba-filament::integration.sections.parameters'))
            ->schema(fn (Get $get) => $this->buildParameterFields($get, $record))
            ->visible(fn (Get $get) => $this->hasTemplateParameters($get));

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
                    ->default(fn () => $this->resolveHeaderUrl($record))
                    ->helperText(__('wba-filament::integration.fields.header_url_helper'))
                    ->visible(fn (Get $get) => empty($get('header_file'))),

                // Filename for document headers
                FormInputs\TextInput::make('header_filename')
                    ->label(__('wba-filament::integration.fields.header_filename'))
                    ->placeholder(__('wba-filament::integration.fields.header_filename_placeholder'))
                    ->visible(fn (Get $get) => $this->templateRequiresFilename($get)),
            ])
            ->visible(fn (Get $get) => $this->templateHasMediaHeader($get));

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

        // Preview section
        if ($this->showPreview) {
            $components[] = FormInputs\Placeholder::make('preview')
                ->label(__('wba-filament::integration.sections.preview'))
                ->content(fn (Get $get) => $this->generatePreview($get))
                ->visible(fn (Get $get) => $get('template_id'));
        }

        return $components;
    }

    protected function buildParameterFields(Get $get, Model $record): array
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return [];
        }

        $template = WbaTemplate::find($templateId);
        if (! $template || empty($template->parameters)) {
            return [];
        }

        $extractedParams = $this->autoExtractParameters
            ? $this->resolveParameters($record, $template)
            : [];

        return collect($template->parameters)
            ->map(function (array $param, int $index) use ($extractedParams) {
                $key = $param['name'] ?? $index;
                $defaultValue = $extractedParams[$key] ?? $extractedParams[$index] ?? $param['default_value'] ?? '';

                return FormInputs\TextInput::make("parameters.{$index}")
                    ->label($param['name'] ?? __('wba-filament::integration.fields.parameter', ['number' => $index + 1]))
                    ->placeholder($param['placeholder'] ?? '')
                    ->default($defaultValue)
                    ->required();
            })
            ->toArray();
    }

    protected function sendMessage(Model $record, array $data): void
    {
        try {
            $phone = $data['phone'];
            $templateId = $data['template_id'];
            $parameters = array_values($data['parameters'] ?? []);
            $scheduledAt = ($data['schedule'] ?? false) ? ($data['scheduled_at'] ?? null) : null;

            // Build header media metadata
            $metadata = $this->buildHeaderMetadata($data, $templateId);

            // Always use facade directly to avoid parameter duplication
            // The form already contains the extracted/edited parameters
            Wba::send(
                phone: $phone,
                templateId: $templateId,
                parameters: $parameters,
                scheduledAt: $scheduledAt ? new \DateTime($scheduledAt) : null,
                messageable: $record,
                metadata: $metadata,
            );

            Notification::make()
                ->success()
                ->title(__('wba-filament::integration.notifications.message_queued'))
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::integration.notifications.send_failed'))
                ->body($e->getMessage())
                ->send();
        }
    }

    /**
     * Build header metadata from form data.
     */
    protected function buildHeaderMetadata(array $data, int $templateId): array
    {
        $template = WbaTemplate::find($templateId);
        if (! $template || ! $template->hasMediaHeader()) {
            return [];
        }

        $headerFormat = $template->getHeaderFormat();
        $headerType = strtolower($headerFormat);
        $metadata = [];

        // Check if file was uploaded
        $headerFile = $data['header_file'] ?? null;
        $headerUrl = $data['header_url'] ?? null;

        if ($headerFile) {
            // Get URL from uploaded file
            $url = Storage::disk($this->getStorageDisk())->url($headerFile);
            $metadata = [
                'header_type' => $headerType,
                'header_url' => $url,
            ];

            // Add filename for documents
            if ($headerFormat === 'DOCUMENT') {
                $metadata['header_filename'] = $data['header_filename'] ?? basename($headerFile);
            }
        } elseif ($headerUrl) {
            // Use the provided URL
            $metadata = [
                'header_type' => $headerType,
                'header_url' => $headerUrl,
            ];

            // Add filename for documents
            if ($headerFormat === 'DOCUMENT') {
                $metadata['header_filename'] = $data['header_filename'] ?? $this->extractFilename($headerUrl);
            }
        }

        return $metadata;
    }

    /**
     * Extract filename from URL.
     */
    protected function extractFilename(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return $path ? basename($path) : 'document.pdf';
    }

    protected function canSendMessage(Model $record): bool
    {
        $phone = $this->resolvePhone($record);

        return ! empty($phone);
    }

    protected function resolvePhone(Model $record): ?string
    {
        if ($this->phoneResolver) {
            return ($this->phoneResolver)($record);
        }

        if ($record instanceof HasWbaMessages) {
            return $record->getWbaPhone();
        }

        // Fallback to common phone attribute names
        foreach (['phone', 'mobile', 'whatsapp', 'phone_number'] as $attr) {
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
     * Resolve header URL from record for form default value.
     */
    protected function resolveHeaderUrl(Model $record): ?string
    {
        $templateId = $this->preselectedTemplateId;
        $template = $templateId ? WbaTemplate::find($templateId) : null;

        $media = $this->resolveHeaderMedia($record, $template);

        if (is_string($media)) {
            return $media;
        }

        if (is_array($media) && isset($media['url'])) {
            return $media['url'];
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

    protected function hasTemplateParameters(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = WbaTemplate::find($templateId);

        return $template && ! empty($template->parameters);
    }

    protected function templateHasImageHeader(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = WbaTemplate::find($templateId);

        return $template?->hasImageHeader() ?? false;
    }

    /**
     * Check if the selected template has a media header (IMAGE, DOCUMENT, or VIDEO).
     */
    protected function templateHasMediaHeader(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = WbaTemplate::find($templateId);

        return $template?->hasMediaHeader() ?? false;
    }

    /**
     * Check if the selected template requires a filename (for DOCUMENT headers).
     */
    protected function templateRequiresFilename(Get $get): bool
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return false;
        }

        $template = WbaTemplate::find($templateId);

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

        $template = WbaTemplate::find($templateId);

        return $template?->getHeaderFormat();
    }

    /**
     * Get the header format enum for the selected template.
     */
    protected function getTemplateHeaderFormatEnum(Get $get): ?HeaderFormat
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return null;
        }

        $template = WbaTemplate::find($templateId);

        return $template?->getHeaderFormatEnum();
    }

    /**
     * Get accepted file types for the header upload based on template type.
     *
     * @return array<string>
     */
    protected function getAcceptedFileTypes(Get $get): array
    {
        $formatEnum = $this->getTemplateHeaderFormatEnum($get);

        return $formatEnum?->getAcceptedMimeTypes() ?? [];
    }

    /**
     * Get maximum file size in KB for the header upload.
     */
    protected function getMaxFileSizeKb(Get $get): int
    {
        $formatEnum = $this->getTemplateHeaderFormatEnum($get);

        return $formatEnum?->getMaxFileSizeKb() ?? 5 * 1024; // Default 5MB
    }

    /**
     * Get the label for the header file upload field.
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
     * Get helper text for the header file upload field.
     */
    protected function getHeaderFileHelperText(Get $get): string
    {
        $formatEnum = $this->getTemplateHeaderFormatEnum($get);

        if (! $formatEnum) {
            return '';
        }

        $mimeTypes = implode(', ', $formatEnum->getAcceptedMimeTypes());
        $maxSize = $this->formatFileSize($formatEnum->getMaxFileSize());

        return __('wba-filament::integration.fields.header_file_helper', [
            'types' => $mimeTypes,
            'size' => $maxSize,
        ]);
    }

    /**
     * Format file size in human readable format.
     */
    protected function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024)).' MB';
        }

        return round($bytes / 1024).' KB';
    }

    /**
     * Get the storage disk for header media files.
     */
    protected function getStorageDisk(): string
    {
        return config('wba.storage.disk', 'public');
    }

    /**
     * Get the storage directory for header media files.
     */
    protected function getStorageDirectory(): string
    {
        return config('wba.storage.directory', 'wba-media');
    }

    protected function generatePreview(Get $get): HtmlString
    {
        $templateId = $get('template_id');
        if (! $templateId) {
            return new HtmlString('<span class="text-gray-400">'.__('wba-filament::integration.preview.select_template').'</span>');
        }

        $template = WbaTemplate::find($templateId);
        if (! $template) {
            return new HtmlString('<span class="text-gray-400">'.__('wba-filament::integration.preview.template_not_found').'</span>');
        }

        $parameters = array_values($get('parameters') ?? []);
        $preview = $template->generatePreview($parameters);

        return new HtmlString(
            '<div class="wba-template-body-preview">'.e($preview).'</div>'
        );
    }
}
