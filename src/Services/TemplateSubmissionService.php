<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Exception;

class TemplateSubmissionService
{
    public function __construct(
        protected MetaApiClient $apiClient
    ) {}

    /**
     * Submit a template to Meta for review
     */
    public function submitToMeta(WbaTemplate $template): array
    {
        if (! $this->apiClient->isConfigured()) {
            throw new Exception(__('wba-filament::validation.api.not_configured'));
        }

        $payload = $this->buildPayload($template);

        $response = $this->apiClient->createTemplate($payload);

        if ($response && isset($response['id'])) {
            // Update template with Meta ID and status
            $template->update([
                'meta_template_id' => $response['id'],
                'status' => $response['status'] ?? 'PENDING',
            ]);

            return [
                'success' => true,
                'meta_template_id' => $response['id'],
                'status' => $response['status'] ?? 'PENDING',
            ];
        }

        throw new Exception(__('wba-filament::templates.messages.submit_failed'));
    }

    /**
     * Build the Meta API payload from a WbaTemplate
     */
    public function buildPayload(WbaTemplate $template): array
    {
        $payload = [
            'name' => $template->meta_template_name,
            'language' => $template->language,
            'category' => strtoupper($template->category?->value ?? 'UTILITY'),
        ];

        // Set parameter format
        if ($template->parameter_format) {
            $payload['parameter_format'] = strtolower($template->parameter_format->value);
        }

        // Build components
        $payload['components'] = $this->buildComponents($template);

        return $payload;
    }

    /**
     * Build the components array for Meta API
     */
    protected function buildComponents(WbaTemplate $template): array
    {
        $components = [];

        // Process each stored component
        foreach ($template->components ?? [] as $component) {
            $type = $component['type'] ?? null;

            if ($type === 'HEADER') {
                $headerComponent = $this->buildHeaderComponent($component, $template);
                if ($headerComponent) {
                    $components[] = $headerComponent;
                }
            } elseif ($type === 'BODY') {
                $bodyComponent = $this->buildBodyComponent($component, $template);
                if ($bodyComponent) {
                    $components[] = $bodyComponent;
                }
            } elseif ($type === 'FOOTER') {
                if (! empty($component['text'])) {
                    $components[] = [
                        'type' => 'FOOTER',
                        'text' => $component['text'],
                    ];
                }
            } elseif ($type === 'BUTTONS') {
                $buttonsComponent = $this->buildButtonsComponent($component, $template);
                if ($buttonsComponent) {
                    $components[] = $buttonsComponent;
                }
            }
        }

        return $components;
    }

    /**
     * Build header component for Meta API
     *
     * For media headers (IMAGE, DOCUMENT, VIDEO), the file must be uploaded
     * using Meta's Resumable Upload API to obtain a header_handle.
     */
    protected function buildHeaderComponent(array $component, WbaTemplate $template): ?array
    {
        $format = $component['format'] ?? null;

        if (! $format) {
            return null;
        }

        $headerComponent = [
            'type' => 'HEADER',
            'format' => $format,
        ];

        if ($format === 'TEXT' && ! empty($component['text'])) {
            $headerComponent['text'] = $component['text'];

            // Add example if there are parameters
            $example = $this->buildTextExample($component['text'], $template);
            if ($example) {
                $headerComponent['example'] = $example;
            }
        } elseif (in_array($format, ['IMAGE', 'DOCUMENT', 'VIDEO'])) {
            // Media headers require uploading via Resumable Upload API
            $headerHandle = $this->uploadHeaderMedia($format, $template);
            $headerComponent['example'] = [
                'header_handle' => [$headerHandle],
            ];
        }

        return $headerComponent;
    }

    /**
     * Upload header media using Meta's Resumable Upload API
     *
     * @param  string  $format  The media format (IMAGE, DOCUMENT, VIDEO)
     * @param  WbaTemplate  $template  The template containing example data
     * @return string The file handle to use in template creation
     *
     * @throws Exception If upload fails or app_id is not configured
     */
    protected function uploadHeaderMedia(string $format, WbaTemplate $template): string
    {
        // Check if app_id is configured
        if (! $this->apiClient->hasAppIdConfigured()) {
            throw new Exception(__('wba-filament::validation.api.app_id_required'));
        }

        // Get the media URL from template's example_data or use default
        $mediaUrl = $template->example_data['header_url'] ?? $this->getDefaultMediaExample($format);

        // Determine MIME type based on format
        $mimeType = $this->getMimeTypeForFormat($format, $mediaUrl);

        // Upload using Resumable Upload API
        return $this->apiClient->uploadMediaFromUrlForTemplate($mediaUrl, $mimeType);
    }

    /**
     * Get MIME type based on header format and URL
     */
    protected function getMimeTypeForFormat(string $format, string $url): string
    {
        // Try to detect from URL extension first
        $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));

        return match (true) {
            $extension === 'jpg' || $extension === 'jpeg' => 'image/jpeg',
            $extension === 'png' => 'image/png',
            $extension === 'gif' => 'image/gif',
            $extension === 'webp' => 'image/webp',
            $extension === 'pdf' => 'application/pdf',
            $extension === 'mp4' => 'video/mp4',
            $extension === '3gp' => 'video/3gpp',
            // Fall back to format-based defaults
            $format === 'IMAGE' => 'image/jpeg',
            $format === 'DOCUMENT' => 'application/pdf',
            $format === 'VIDEO' => 'video/mp4',
            default => 'application/octet-stream',
        };
    }

    /**
     * Get default example URL for media headers
     */
    protected function getDefaultMediaExample(string $format): string
    {
        return match ($format) {
            'IMAGE' => 'https://www.w3schools.com/css/img_5terre.jpg',
            'DOCUMENT' => 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf',
            'VIDEO' => 'https://www.w3schools.com/html/mov_bbb.mp4',
            default => 'https://www.w3schools.com/css/img_5terre.jpg',
        };
    }

    /**
     * Build body component for Meta API
     */
    protected function buildBodyComponent(array $component, WbaTemplate $template): ?array
    {
        if (empty($component['text'])) {
            return null;
        }

        $bodyComponent = [
            'type' => 'BODY',
            'text' => $component['text'],
        ];

        // Add example parameters
        $example = $this->buildTextExample($component['text'], $template);
        if ($example) {
            $bodyComponent['example'] = $example;
        }

        return $bodyComponent;
    }

    /**
     * Build text example for Meta API based on parameter format
     */
    protected function buildTextExample(string $text, WbaTemplate $template): ?array
    {
        $parameters = $template->parameters ?? [];

        if (empty($parameters)) {
            return null;
        }

        $isNamed = $template->parameter_format === ParameterFormat::Named;

        if ($isNamed) {
            // Named parameters format
            $namedParams = [];
            foreach ($parameters as $param) {
                $paramName = $param['name'] ?? $param['placeholder'] ?? '';
                // Remove {{ }} from name if present
                $paramName = trim(str_replace(['{{', '}}'], '', $paramName));

                $namedParams[] = [
                    'param_name' => $paramName,
                    'example' => $param['default_value'] ?? $param['label'] ?? $paramName,
                ];
            }

            return ['body_text_named_params' => $namedParams];
        } else {
            // Positional parameters format
            $positionalExamples = [];
            foreach ($parameters as $param) {
                $positionalExamples[] = $param['default_value'] ?? $param['label'] ?? 'example';
            }

            return ['body_text' => [$positionalExamples]];
        }
    }

    /**
     * Build buttons component for Meta API
     */
    protected function buildButtonsComponent(array $component, WbaTemplate $template): ?array
    {
        $buttons = $component['buttons'] ?? [];

        if (empty($buttons)) {
            return null;
        }

        $metaButtons = [];

        foreach ($buttons as $button) {
            $type = $button['type'] ?? 'QUICK_REPLY';
            $text = $button['text'] ?? '';

            $metaButton = [
                'type' => $type,
                'text' => $text,
            ];

            if ($type === 'URL' && ! empty($button['url'])) {
                $url = $button['url'];
                $metaButton['url'] = $url;

                // Check if URL has dynamic suffix (contains {{1}} etc)
                if (preg_match('/\{\{\d+\}\}/', $url)) {
                    // Add example for dynamic URL suffix
                    $metaButton['example'] = [$button['url_suffix_example'] ?? 'example123'];
                }
            } elseif ($type === 'PHONE_NUMBER' && ! empty($button['phone_number'])) {
                $metaButton['phone_number'] = $button['phone_number'];
            }

            $metaButtons[] = $metaButton;
        }

        return [
            'type' => 'BUTTONS',
            'buttons' => $metaButtons,
        ];
    }
}
