<?php

namespace Asimnet\WbaFilament\Models;

use Asimnet\WbaFilament\Enums\HeaderFormat;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Enums\TemplateCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WbaTemplate extends Model
{
    protected $table = 'wba_templates';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'components' => 'array',
            'parameters' => 'array',
            'example_data' => 'array',
            'variable_map' => 'array',
            'category' => TemplateCategory::class,
            'parameter_format' => ParameterFormat::class,
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
            'quality_score_updated_at' => 'datetime',
        ];
    }

    /**
     * Get quality rating color for display
     */
    public function getQualityColor(): string
    {
        return match ($this->quality_score) {
            'GREEN' => 'success',
            'YELLOW' => 'warning',
            'RED' => 'danger',
            default => 'gray',
        };
    }

    /**
     * Check if quality score needs refresh (older than 24 hours)
     */
    public function needsQualityRefresh(): bool
    {
        if (! $this->meta_template_id || $this->status !== 'APPROVED') {
            return false;
        }

        return ! $this->quality_score_updated_at
            || $this->quality_score_updated_at->lt(now()->subDay());
    }

    /**
     * Get messages sent using this template
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WbaMessage::class, 'template_id');
    }

    /**
     * Scope for approved templates
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'APPROVED');
    }

    /**
     * Scope for active templates
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for templates with specific language
     */
    public function scopeLanguage($query, string $language)
    {
        return $query->where('language', $language);
    }

    /**
     * Get parameter placeholders from template components
     */
    public function getParameterPlaceholders(): array
    {
        $placeholders = [];

        foreach ($this->components ?? [] as $component) {
            if ($component['type'] === 'BODY' && isset($component['text'])) {
                preg_match_all('/\{\{([^}]+)\}\}/', $component['text'], $matches);
                $placeholders = array_merge($placeholders, $matches[1] ?? []);
            }
        }

        return array_unique($placeholders);
    }

    /**
     * Get the body component text
     */
    public function getBodyText(): ?string
    {
        $bodyComponent = collect($this->components)->firstWhere('type', 'BODY');

        return $bodyComponent['text'] ?? null;
    }

    /**
     * Get the header component
     */
    public function getHeaderComponent(): ?array
    {
        return collect($this->components)->firstWhere('type', 'HEADER');
    }

    /**
     * Check if template has an image header
     */
    public function hasImageHeader(): bool
    {
        return $this->getHeaderFormat() === 'IMAGE';
    }

    /**
     * Check if template has a document header
     */
    public function hasDocumentHeader(): bool
    {
        return $this->getHeaderFormat() === 'DOCUMENT';
    }

    /**
     * Check if template has a video header
     */
    public function hasVideoHeader(): bool
    {
        return $this->getHeaderFormat() === 'VIDEO';
    }

    /**
     * Check if template has any media header (IMAGE, DOCUMENT, or VIDEO)
     */
    public function hasMediaHeader(): bool
    {
        return in_array($this->getHeaderFormat(), ['IMAGE', 'DOCUMENT', 'VIDEO']);
    }

    /**
     * Check if template has a text header
     */
    public function hasTextHeader(): bool
    {
        return $this->getHeaderFormat() === 'TEXT';
    }

    /**
     * Get the header format (TEXT, IMAGE, VIDEO, DOCUMENT)
     */
    public function getHeaderFormat(): ?string
    {
        $header = $this->getHeaderComponent();

        return $header['format'] ?? null;
    }

    /**
     * Get the HeaderFormat enum for this template.
     */
    public function getHeaderFormatEnum(): ?HeaderFormat
    {
        $format = $this->getHeaderFormat();

        return $format ? HeaderFormat::fromValue($format) : null;
    }

    /**
     * Get accepted MIME types for header based on template format.
     *
     * @return array<string>
     */
    public function getHeaderAcceptedMimeTypes(): array
    {
        $formatEnum = $this->getHeaderFormatEnum();

        return $formatEnum?->getAcceptedMimeTypes() ?? [];
    }

    /**
     * Get maximum file size in KB for header based on template format.
     */
    public function getHeaderMaxFileSizeKb(): int
    {
        $formatEnum = $this->getHeaderFormatEnum();

        return $formatEnum?->getMaxFileSizeKb() ?? 5 * 1024; // Default 5MB
    }

    /**
     * Check if header format requires a filename (for DOCUMENT type).
     */
    public function headerRequiresFilename(): bool
    {
        return $this->getHeaderFormat() === 'DOCUMENT';
    }

    /**
     * Get the footer component text
     */
    public function getFooterText(): ?string
    {
        $footerComponent = collect($this->components)->firstWhere('type', 'FOOTER');

        return $footerComponent['text'] ?? null;
    }

    /**
     * Get button components
     */
    public function getButtons(): array
    {
        $buttonsComponent = collect($this->components)->firstWhere('type', 'BUTTONS');

        return $buttonsComponent['buttons'] ?? [];
    }

    /**
     * Generate preview text with substituted parameters
     */
    public function generatePreview(array $parameters): string
    {
        $text = $this->getBodyText();

        if (! $text) {
            return '';
        }

        // Handle both positional ({{1}}, {{2}}) and named ({{name}}) parameters
        if ($this->parameter_format === ParameterFormat::Positional) {
            $index = 1;
            foreach ($parameters as $value) {
                $text = str_replace("{{{$index}}}", (string) $value, $text);
                $index++;
            }
        } else {
            foreach ($parameters as $key => $value) {
                $text = str_replace("{{{$key}}}", (string) $value, $text);
            }
        }

        return $text;
    }

    /**
     * Check if template is approved and active
     */
    public function isUsable(): bool
    {
        return $this->status === 'APPROVED' && $this->is_active;
    }

    /**
     * Get required parameter count
     */
    public function getRequiredParameterCount(): int
    {
        return count($this->getParameterPlaceholders());
    }

    /**
     * Validate if provided parameters are sufficient
     */
    public function validateParameters(array $parameters): bool
    {
        $required = $this->getRequiredParameterCount();

        return count($parameters) >= $required;
    }
}
