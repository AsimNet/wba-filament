<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Concerns\HasTenantSupport;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TemplateSyncService
{
    use HasTenantSupport;

    public function __construct(
        protected WbaProviderManager $providerManager,
    ) {}

    /**
     * Sync approved templates for a specific connection.
     *
     * This is the canonical, connection-aware entry point. It fetches the
     * connection provider's approved templates and upserts each one while
     * preserving admin-named variables (see {@see self::buildVariableMap()}).
     */
    public function syncFor(WbaConnection $connection): int
    {
        $provider = $this->providerManager->forConnection($connection);

        return $this->syncTemplatesFrom(
            $provider->getApprovedTemplates(),
            $provider->getName(),
            $connection,
        );
    }

    /**
     * Sync templates from the configured default WBA provider.
     */
    public function syncFromMeta(): int
    {
        return $this->syncFromProvider($this->providerManager->defaultProviderName());
    }

    public function syncFromProvider(?string $providerName = null): int
    {
        $provider = $this->providerManager->driver($providerName);

        return $this->syncTemplatesFrom(
            $provider->getApprovedTemplates(),
            $provider->getName(),
        );
    }

    /**
     * Backward-compatible explicit Faal sync helper.
     */
    public function syncFromFaal(): int
    {
        return $this->syncFromProvider('faal');
    }

    /**
     * Upsert a set of provider templates and return how many were synced.
     *
     * @param  array<int, array<string, mixed>>  $templates
     */
    protected function syncTemplatesFrom(array $templates, string $provider, ?WbaConnection $connection = null): int
    {
        $synced = 0;

        foreach ($templates as $template) {
            $this->syncProviderTemplate($template, $provider, $connection);
            $synced++;
        }

        $this->clearCache();

        if (config('wba.logging.enabled', true)) {
            Log::info('WBA: Templates synced from provider', [
                'provider' => $provider,
                'connection_id' => $connection?->getKey(),
                'count' => $synced,
                'tenant_id' => $this->getTenantId(),
            ]);
        }

        return $synced;
    }

    protected function syncProviderTemplate(array $providerTemplate, string $provider, ?WbaConnection $connection = null): WbaTemplate
    {
        $name = $providerTemplate['name'] ?? null;
        if (! $name) {
            throw new \InvalidArgumentException("WBA provider [{$provider}] template is missing name.");
        }

        $language = $providerTemplate['language'] ?? $providerTemplate['lang'] ?? config('wba.templates.default_language', 'ar');

        $components = $this->normalizeComponentsInput($providerTemplate, $name);

        $lookup = [
            'meta_template_name' => $name,
            'language' => $language,
        ];
        $existingTemplate = WbaTemplate::query()->where($lookup)->first();

        $contentHash = $this->computeContentHash($components, $providerTemplate);

        $data = [
            'status' => strtoupper((string) ($providerTemplate['status'] ?? $providerTemplate['review_status'] ?? 'APPROVED')),
            'category' => $providerTemplate['category'] ?? null,
            'parameter_format' => $this->determineParameterFormat(['components' => $components]),
            'components' => $components,
            'parameters' => $this->extractParameters(['components' => $components]),
            'example_data' => array_filter([
                'provider' => $provider,
                'namespace' => $providerTemplate['namespace'] ?? null,
                'params' => $providerTemplate['params'] ?? null,
            ]),
            'content_hash' => $contentHash,
            'variable_map' => $this->resolveVariableMap($existingTemplate, $components, $providerTemplate, $contentHash),
            'is_active' => true,
            'synced_at' => now(),
        ];

        if (! $existingTemplate || blank($existingTemplate->name)) {
            $data['name'] = $providerTemplate['display_name'] ?? $name;
        }

        if (isset($providerTemplate['id'])) {
            $data['meta_template_id'] = $providerTemplate['id'];
        }

        if (isset($providerTemplate['quality_score'])) {
            $data['quality_score'] = is_array($providerTemplate['quality_score'])
                ? ($providerTemplate['quality_score']['score'] ?? 'UNKNOWN')
                : $providerTemplate['quality_score'];
            $data['quality_score_updated_at'] = now();
        }

        return WbaTemplate::updateOrCreate($lookup, $data);
    }

    /**
     * Resolve the variable_map to persist according to the preservation rules.
     *
     * - Unchanged existing template (same content_hash): preserve the stored
     *   variable_map VERBATIM (never reset friendly names / samples).
     * - New template: derive a fresh map (names + samples null).
     * - Changed template (hash differs): re-derive placeholders, but merge in
     *   still-applicable entries from the old map by placeholder key; drop only
     *   placeholders that no longer exist; new placeholders get null names.
     *
     * @param  array<int, array<string, mixed>>  $components
     * @param  array<string, mixed>  $providerTemplate
     * @return array<string, array{name: string|null, sample: string|null, source: string}>
     */
    protected function resolveVariableMap(?WbaTemplate $existingTemplate, array $components, array $providerTemplate, string $contentHash): array
    {
        $derived = $this->buildVariableMap($components, $providerTemplate);

        if (! $existingTemplate) {
            return $derived;
        }

        $existingMap = is_array($existingTemplate->variable_map) ? $existingTemplate->variable_map : [];

        if ($existingTemplate->content_hash === $contentHash && $existingMap !== []) {
            return $existingMap;
        }

        return $this->mergeVariableMaps($derived, $existingMap);
    }

    /**
     * Merge previously-named entries into a freshly derived map.
     *
     * Surviving placeholders keep their old friendly name + sample; removed
     * placeholders are dropped; new placeholders keep their null defaults.
     * The derived `source` always wins so a placeholder that moved between
     * body/header/button is re-classified correctly.
     *
     * @param  array<string, array{name: string|null, sample: string|null, source: string}>  $derived
     * @param  array<string, mixed>  $existingMap
     * @return array<string, array{name: string|null, sample: string|null, source: string}>
     */
    protected function mergeVariableMaps(array $derived, array $existingMap): array
    {
        foreach ($derived as $key => $entry) {
            $previous = $existingMap[$key] ?? null;

            if (! is_array($previous)) {
                continue;
            }

            $derived[$key]['name'] = $previous['name'] ?? $entry['name'];
            $derived[$key]['sample'] = $previous['sample'] ?? $entry['sample'];
        }

        return $derived;
    }

    /**
     * Derive the placeholder map for a template's components / provider params.
     *
     * Keys are the template placeholders:
     *  - Meta positional ({{1}}, {{2}}) or named ({{name}}) tokens found in
     *    HEADER/BODY component text, plus dynamic URL button placeholders.
     *  - Faal `params[].label` values (e.g. CODE) when the provider exposes them.
     *
     * @param  array<int, array<string, mixed>>  $components
     * @param  array<string, mixed>  $providerTemplate
     * @return array<string, array{name: string|null, sample: string|null, source: string}>
     */
    protected function buildVariableMap(array $components, array $providerTemplate): array
    {
        $map = [];

        foreach ($components as $component) {
            $type = strtoupper((string) ($component['type'] ?? ''));

            if (in_array($type, ['BODY', 'HEADER'], true) && isset($component['text'])) {
                $source = $type === 'HEADER' ? 'header' : 'body';

                foreach ($this->extractPlaceholderKeys((string) $component['text']) as $key) {
                    $map[$key] ??= ['name' => null, 'sample' => null, 'source' => $source];
                }
            }

            if ($type === 'BUTTONS') {
                foreach ($component['buttons'] ?? [] as $button) {
                    $url = (string) ($button['url'] ?? '');

                    foreach ($this->extractPlaceholderKeys($url) as $key) {
                        $map[$key] ??= ['name' => null, 'sample' => null, 'source' => 'button'];
                    }
                }
            }
        }

        foreach ($providerTemplate['params'] ?? [] as $param) {
            $label = is_array($param) ? ($param['label'] ?? null) : $param;

            if (! is_string($label) || trim($label) === '') {
                continue;
            }

            $map[$label] ??= ['name' => null, 'sample' => null, 'source' => 'body'];
        }

        return $map;
    }

    /**
     * Extract placeholder tokens ({{...}}) from a string, preserving order.
     *
     * @return array<int, string>
     */
    protected function extractPlaceholderKeys(string $text): array
    {
        preg_match_all('/\{\{\s*([^}]+?)\s*\}\}/', $text, $matches);

        return array_values(array_unique(array_map('trim', $matches[1] ?? [])));
    }

    /**
     * Compute a stable hash over a template's meaningful content.
     *
     * Canonicalization (so semantically-equal templates hash equal even when
     * components are reordered or array keys are ordered differently):
     *   1. Each component is reduced to its meaningful fields — type (upper),
     *      format (upper), text, and a normalized button list ({type, text,
     *      url, phone_number}); empty fields are dropped.
     *   2. Components are sorted by a deterministic signature.
     *   3. The provider param labels (Faal) are folded in, sorted, so a param
     *      change re-derives the hash.
     *   4. The structure is recursively key-sorted and json-encoded with
     *      unescaped unicode/slashes, then sha1-hashed.
     *
     * @param  array<int, array<string, mixed>>  $components
     * @param  array<string, mixed>  $providerTemplate
     */
    protected function computeContentHash(array $components, array $providerTemplate): string
    {
        $normalizedComponents = array_map(
            fn (array $component): array => $this->canonicalizeComponent($component),
            $components,
        );

        usort(
            $normalizedComponents,
            fn (array $a, array $b): int => json_encode($a) <=> json_encode($b),
        );

        $paramLabels = collect($providerTemplate['params'] ?? [])
            ->map(fn ($param) => is_array($param) ? ($param['label'] ?? null) : $param)
            ->filter(fn ($label) => is_string($label) && trim($label) !== '')
            ->map(fn (string $label): string => trim($label))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $canonical = [
            'components' => $normalizedComponents,
            'params' => $paramLabels,
        ];

        $this->ksortRecursive($canonical);

        return sha1((string) json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Reduce a single component to its meaningful, canonical fields.
     *
     * @param  array<string, mixed>  $component
     * @return array<string, mixed>
     */
    protected function canonicalizeComponent(array $component): array
    {
        $canonical = [
            'type' => strtoupper((string) ($component['type'] ?? '')),
        ];

        if (isset($component['format']) && $component['format'] !== '') {
            $canonical['format'] = strtoupper((string) $component['format']);
        }

        if (isset($component['text']) && $component['text'] !== '') {
            $canonical['text'] = (string) $component['text'];
        }

        if (! empty($component['buttons']) && is_array($component['buttons'])) {
            $canonical['buttons'] = array_map(function ($button): array {
                return array_filter([
                    'type' => isset($button['type']) ? strtoupper((string) $button['type']) : null,
                    'text' => $button['text'] ?? null,
                    'url' => $button['url'] ?? null,
                    'phone_number' => $button['phone_number'] ?? null,
                ], fn ($value) => $value !== null && $value !== '');
            }, $component['buttons']);
        }

        return $canonical;
    }

    /**
     * Recursively sort array keys in place for deterministic encoding.
     */
    protected function ksortRecursive(array &$array): void
    {
        foreach ($array as &$value) {
            if (is_array($value)) {
                $this->ksortRecursive($value);
            }
        }
        unset($value);

        ksort($array);
    }

    /**
     * Build the components array from a provider template payload, falling back
     * to a synthetic BODY component when the provider omits structured ones.
     *
     * @param  array<string, mixed>  $providerTemplate
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeComponentsInput(array $providerTemplate, string $name): array
    {
        $components = $providerTemplate['components'] ?? [];

        if (! empty($components)) {
            return $components;
        }

        $bodyText = $providerTemplate['body']
            ?? $providerTemplate['text']
            ?? $providerTemplate['content']
            ?? $name;

        return [[
            'type' => 'BODY',
            'text' => (string) $bodyText,
        ]];
    }

    /**
     * Sync a single template
     */
    protected function syncTemplate(array $metaTemplate): WbaTemplate
    {
        return $this->syncProviderTemplate($metaTemplate, 'meta');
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
