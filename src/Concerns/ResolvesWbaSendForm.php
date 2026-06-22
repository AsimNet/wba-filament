<?php

namespace Asimnet\WbaFilament\Concerns;

use Asimnet\WbaFilament\Contracts\HasWbaMessages;
use Asimnet\WbaFilament\Enums\HeaderFormat;
use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageAction;
use Asimnet\WbaFilament\Filament\Actions\SendWbaMessageBulkAction;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Closure;
use Filament\Forms\Components as FormInputs;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared form/helper logic for the WBA send actions.
 *
 * Both {@see SendWbaMessageAction} and
 * {@see SendWbaMessageBulkAction} resolve
 * the same connection options, storage configuration, template header metadata
 * and build the same header-media form section. This trait holds that common
 * surface so the two actions stay byte-for-byte in sync.
 *
 * Per-action differences (e.g. the bulk action's cached template lookup, its
 * extra phone attribute, and the two distinct header-file helper texts) are
 * intentionally left to the using classes.
 */
trait ResolvesWbaSendForm
{
    /**
     * Resolve a template instance from its id.
     *
     * Override this to introduce per-action caching; the default performs a
     * direct lookup.
     */
    protected function resolveTemplate(mixed $templateId): ?WbaTemplate
    {
        if (empty($templateId)) {
            return null;
        }

        return WbaTemplate::find($templateId);
    }

    /**
     * Resolve the template selected in the form (from the `template_id` field).
     */
    protected function templateFromGet(Get $get): ?WbaTemplate
    {
        return $this->resolveTemplate($get('template_id'));
    }

    /**
     * Resolve the header-media closure for a record, if configured.
     */
    protected function resolveHeaderMedia(Model $record, ?WbaTemplate $template): array|string|null
    {
        if ($this->headerMediaResolver) {
            return ($this->headerMediaResolver)($record, $template);
        }

        return null;
    }

    /**
     * Resolve the parameters for a record using the configured closure or the
     * model's own {@see HasWbaMessages::getWbaParameters()} implementation.
     *
     * @return array<int|string, mixed>
     */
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
     * Resolve the connection to send through.
     */
    protected function resolveConnection(array $data): ?WbaConnection
    {
        $connectionId = $this->preselectedConnectionId
            ?? ($data['connection_id'] ?? null)
            ?? $this->defaultConnectionId();

        if ($connectionId) {
            $connection = WbaConnection::query()->whereKey($connectionId)->first();
            if ($connection) {
                return $connection;
            }
        }

        return WbaConnection::resolveDefault();
    }

    /**
     * Active connection options for the connection picker.
     *
     * @return array<int, string>
     */
    protected function getConnectionOptions(): array
    {
        return WbaConnection::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (WbaConnection $connection) => [
                $connection->getKey() => $connection->name.' ('.$connection->provider.')',
            ])
            ->toArray();
    }

    /**
     * The default connection id, if one resolves.
     */
    protected function defaultConnectionId(): ?int
    {
        return WbaConnection::resolveDefault()?->getKey();
    }

    /**
     * Approved, active template options for the template picker.
     *
     * @return array<int, string>
     */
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

    /**
     * Check if the selected template has a media header (IMAGE, DOCUMENT, or VIDEO).
     */
    protected function templateHasMediaHeader(Get $get): bool
    {
        return $this->templateFromGet($get)?->hasMediaHeader() ?? false;
    }

    /**
     * Check if the selected template requires a filename (for DOCUMENT headers).
     */
    protected function templateRequiresFilename(Get $get): bool
    {
        return $this->templateFromGet($get)?->headerRequiresFilename() ?? false;
    }

    /**
     * Get the header format for the selected template.
     */
    protected function getTemplateHeaderFormat(Get $get): ?string
    {
        return $this->templateFromGet($get)?->getHeaderFormat();
    }

    /**
     * Get the header format enum for the selected template.
     */
    protected function getTemplateHeaderFormatEnum(Get $get): ?HeaderFormat
    {
        return $this->templateFromGet($get)?->getHeaderFormatEnum();
    }

    /**
     * Get accepted file types for the header upload based on template type.
     *
     * @return array<string>
     */
    protected function getAcceptedFileTypes(Get $get): array
    {
        return $this->getTemplateHeaderFormatEnum($get)?->getAcceptedMimeTypes() ?? [];
    }

    /**
     * Get maximum file size in KB for the header upload.
     */
    protected function getMaxFileSizeKb(Get $get): int
    {
        return $this->getTemplateHeaderFormatEnum($get)?->getMaxFileSizeKb() ?? 5 * 1024; // Default 5MB
    }

    /**
     * Get the label for the header file upload field.
     */
    protected function getHeaderFileLabel(Get $get): string
    {
        return match ($this->getTemplateHeaderFormat($get)) {
            'IMAGE' => __('wba-filament::integration.fields.header_image'),
            'DOCUMENT' => __('wba-filament::integration.fields.header_document'),
            'VIDEO' => __('wba-filament::integration.fields.header_video'),
            default => __('wba-filament::integration.fields.header_file'),
        };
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

    /**
     * Extract a filename from a URL.
     */
    protected function extractFilename(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return $path ? basename($path) : 'document.pdf';
    }

    /**
     * Build the header-media form section shared by both send actions.
     *
     * @param  Closure(): ?string|null  $urlDefault  Optional default resolver for the URL field.
     * @param  Closure(Get): bool|null  $extraVisible  Optional extra predicate AND-ed with the media-header check.
     */
    protected function headerMediaSection(?Closure $urlDefault = null, ?Closure $extraVisible = null): Section
    {
        $urlInput = FormInputs\TextInput::make('header_url')
            ->label(__('wba-filament::integration.fields.header_url'))
            ->url()
            ->placeholder('https://example.com/file.pdf')
            ->helperText(__('wba-filament::integration.fields.header_url_helper'))
            ->visible(fn (Get $get) => empty($get('header_file')));

        if ($urlDefault) {
            $urlInput->default($urlDefault);
        }

        return Section::make(__('wba-filament::integration.sections.header_media'))
            ->schema([
                FormInputs\FileUpload::make('header_file')
                    ->label(fn (Get $get) => $this->getHeaderFileLabel($get))
                    ->disk($this->getStorageDisk())
                    ->directory($this->getStorageDirectory())
                    ->visibility('public')
                    ->acceptedFileTypes(fn (Get $get) => $this->getAcceptedFileTypes($get))
                    ->maxSize(fn (Get $get) => $this->getMaxFileSizeKb($get))
                    ->helperText(fn (Get $get) => $this->getHeaderFileHelperText($get))
                    ->live(),

                $urlInput,

                FormInputs\TextInput::make('header_filename')
                    ->label(__('wba-filament::integration.fields.header_filename'))
                    ->placeholder(__('wba-filament::integration.fields.header_filename_placeholder'))
                    ->visible(fn (Get $get) => $this->templateRequiresFilename($get)),
            ])
            ->visible(fn (Get $get) => $this->templateHasMediaHeader($get) && ($extraVisible === null || $extraVisible($get)));
    }
}
