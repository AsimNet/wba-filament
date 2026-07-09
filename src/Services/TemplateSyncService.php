<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Concerns\HasTenantSupport;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TemplateSyncService
{
    use HasTenantSupport;

    public function __construct(
        protected MetaApiClient $apiClient
    ) {}

    /**
     * Sync templates from Meta Business API
     */
    public function syncFromMeta(): int
    {
        $templates = $this->apiClient->getApprovedTemplates();
        $synced = 0;

        foreach ($templates as $metaTemplate) {
            $this->syncTemplate($metaTemplate);
            $synced++;
        }

        // Clear template cache
        $this->clearCache();

        if (config('wba.logging.enabled', true)) {
            Log::info('WBA: Templates synced from Meta', [
                'count' => $synced,
                'tenant_id' => $this->getTenantId(),
            ]);
        }

        return $synced;
    }

    /**
     * Sync a single template
     */
    protected function syncTemplate(array $metaTemplate): WbaTemplate
    {
        $lookup = [
            'meta_template_name' => $metaTemplate['name'],
            'language' => $metaTemplate['language'],
        ];
        $existingTemplate = WbaTemplate::query()->where($lookup)->first();

        $parameters = $this->extractParameters($metaTemplate);
        $parameterFormat = $this->determineParameterFormat($metaTemplate);

        $data = [
            'status' => $metaTemplate['status'],
            'category' => $metaTemplate['category'] ?? null,
            'parameter_format' => $parameterFormat,
            'components' => $metaTemplate['components'] ?? [],
            'parameters' => $parameters,
            'synced_at' => now(),
        ];

        if (! $existingTemplate || blank($existingTemplate->name)) {
            $data['name'] = $metaTemplate['name'];
        }

        // Save Meta template ID if available
        if (isset($metaTemplate['id'])) {
            $data['meta_template_id'] = $metaTemplate['id'];
        }

        // Save quality score if available
        if (isset($metaTemplate['quality_score'])) {
            $data['quality_score'] = $metaTemplate['quality_score']['score'] ?? 'UNKNOWN';
            $data['quality_score_updated_at'] = now();
        }

        return WbaTemplate::updateOrCreate(
            $lookup,
            $data
        );
    }

    /**
     * Extract parameters from template components
     */
    protected function extractParameters(array $metaTemplate): array
    {
        $parameters = [];

        foreach ($metaTemplate['components'] ?? [] as $component) {
            if ($component['type'] !== 'BODY' || ! isset($component['text'])) {
                continue;
            }

            // Check for named parameters ({{variable_name}})
            preg_match_all('/\{\{([a-zA-Z_][a-zA-Z0-9_]*)\}\}/', $component['text'], $namedMatches);

            // Check for positional parameters ({{1}}, {{2}})
            preg_match_all('/\{\{(\d+)\}\}/', $component['text'], $positionalMatches);

            if (! empty($namedMatches[1])) {
                foreach ($namedMatches[1] as $index => $name) {
                    $parameters[] = [
                        'name' => $name,
                        'placeholder' => "{{{$name}}}",
                        'index' => $index,
                        'format' => 'NAMED',
                    ];
                }
            } elseif (! empty($positionalMatches[1])) {
                foreach ($positionalMatches[1] as $index => $position) {
                    $parameters[] = [
                        'name' => "param_{$position}",
                        'placeholder' => "{{{$position}}}",
                        'index' => $index,
                        'position' => (int) $position,
                        'format' => 'POSITIONAL',
                    ];
                }
            }

            // Also get example data if available
            $exampleData = $component['example']['body_text'] ?? [];
            foreach ($parameters as $index => &$param) {
                if (isset($exampleData[$index])) {
                    $param['example'] = $exampleData[$index];
                }
            }
        }

        return $parameters;
    }

    /**
     * Determine the parameter format from template
     */
    protected function determineParameterFormat(array $metaTemplate): ParameterFormat
    {
        foreach ($metaTemplate['components'] ?? [] as $component) {
            if ($component['type'] !== 'BODY' || ! isset($component['text'])) {
                continue;
            }

            // Check if component has explicit parameter format
            if (isset($component['parameter_format'])) {
                return ParameterFormat::tryFrom(strtoupper($component['parameter_format']))
                    ?? ParameterFormat::Positional;
            }

            // Check for named parameters pattern
            if (preg_match('/\{\{[a-zA-Z_][a-zA-Z0-9_]*\}\}/', $component['text'])) {
                return ParameterFormat::Named;
            }
        }

        return ParameterFormat::Positional;
    }

    /**
     * Get template options for select fields
     */
    public function getTemplateOptions(): array
    {
        $cacheKey = $this->getTenantCacheKey('template_options');

        if (config('wba.cache.enabled', true)) {
            $ttl = config('wba.cache.ttl', 3600);

            return Cache::remember($cacheKey, $ttl, function () {
                return $this->buildTemplateOptions();
            });
        }

        return $this->buildTemplateOptions();
    }

    /**
     * Build template options array
     */
    protected function buildTemplateOptions(): array
    {
        return WbaTemplate::active()
            ->approved()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (WbaTemplate $template) => [
                $template->id => "{$template->name} ({$template->language})",
            ])
            ->toArray();
    }

    /**
     * Clear template cache
     */
    public function clearCache(): void
    {
        $cacheKey = $this->getTenantCacheKey('template_options');
        Cache::forget($cacheKey);
    }

    /**
     * Get a specific template by Meta name and language
     */
    public function getTemplateByMetaName(string $metaTemplateName, string $language): ?WbaTemplate
    {
        return WbaTemplate::where('meta_template_name', $metaTemplateName)
            ->where('language', $language)
            ->first();
    }

    /**
     * Validate if a template exists and is usable
     */
    public function validateTemplate(int $templateId): bool
    {
        $template = WbaTemplate::find($templateId);

        if (! $template) {
            return false;
        }

        return $template->isUsable();
    }
}
