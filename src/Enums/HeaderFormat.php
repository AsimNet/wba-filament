<?php

namespace Asimnet\WbaFilament\Enums;

/**
 * Header format types supported by WhatsApp Business API templates.
 *
 * Each format has specific requirements:
 * - TEXT: Plain text header (max 60 characters)
 * - IMAGE: JPG/PNG images (max 5MB)
 * - DOCUMENT: PDF files (max 100MB) - requires filename
 * - VIDEO: MP4 videos (max 16MB)
 */
enum HeaderFormat: string
{
    case Text = 'TEXT';
    case Image = 'IMAGE';
    case Document = 'DOCUMENT';
    case Video = 'VIDEO';

    /**
     * Get the API type string for this format.
     */
    public function getApiType(): string
    {
        return strtolower($this->value);
    }

    /**
     * Check if this format requires a filename.
     */
    public function requiresFilename(): bool
    {
        return $this === self::Document;
    }

    /**
     * Check if this format is a media type (requires file upload).
     */
    public function isMediaType(): bool
    {
        return in_array($this, [self::Image, self::Document, self::Video]);
    }

    /**
     * Get accepted MIME types for this format.
     *
     * @return array<string>
     */
    public function getAcceptedMimeTypes(): array
    {
        return match ($this) {
            self::Image => ['image/jpeg', 'image/png', 'image/jpg'],
            self::Document => ['application/pdf'],
            self::Video => ['video/mp4'],
            self::Text => [],
        };
    }

    /**
     * Get maximum file size in bytes.
     */
    public function getMaxFileSize(): int
    {
        return match ($this) {
            self::Image => 5 * 1024 * 1024,      // 5 MB
            self::Document => 100 * 1024 * 1024, // 100 MB
            self::Video => 16 * 1024 * 1024,     // 16 MB
            self::Text => 0,
        };
    }

    /**
     * Get maximum file size in kilobytes (for Filament FileUpload).
     */
    public function getMaxFileSizeKb(): int
    {
        return match ($this) {
            self::Image => 5 * 1024,      // 5 MB
            self::Document => 100 * 1024, // 100 MB
            self::Video => 16 * 1024,     // 16 MB
            self::Text => 0,
        };
    }

    /**
     * Get translated label for display.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Text => __('wba-filament::templates.header_formats.text'),
            self::Image => __('wba-filament::templates.header_formats.image'),
            self::Document => __('wba-filament::templates.header_formats.document'),
            self::Video => __('wba-filament::templates.header_formats.video'),
        };
    }

    /**
     * Get icon for this format.
     */
    public function getIcon(): string
    {
        return match ($this) {
            self::Text => 'heroicon-o-chat-bubble-left',
            self::Image => 'heroicon-o-photo',
            self::Document => 'heroicon-o-document-text',
            self::Video => 'heroicon-o-video-camera',
        };
    }

    /**
     * Get allowed file extensions for this format.
     *
     * @return array<string>
     */
    public function getAllowedExtensions(): array
    {
        return match ($this) {
            self::Image => ['jpg', 'jpeg', 'png'],
            self::Document => ['pdf'],
            self::Video => ['mp4'],
            self::Text => [],
        };
    }

    /**
     * Alias for isMediaType() for convenience.
     */
    public function isMedia(): bool
    {
        return $this->isMediaType();
    }

    /**
     * Create from string value with fallback.
     */
    public static function fromValue(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        return self::tryFrom(strtoupper($value));
    }
}
