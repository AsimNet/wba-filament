<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Illuminate\Http\Request;

/**
 * In-memory provider client for tests: returns a controllable template list and
 * records send calls without making any HTTP requests. Tests set
 * {@see self::$templates} and resolve this through a partial-mocked
 * WbaProviderManager.
 */
class FakeProviderClient implements WbaProviderClient
{
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $templates = [];

    public string $name = 'meta';

    public bool $configured = true;

    public bool $webhookVerified = true;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $webhookEvents = [];

    /**
     * Recorded sendTemplateMessage() calls (for asserting the untracked path).
     *
     * @var array<int, array<string, mixed>>
     */
    public array $sentTemplates = [];

    public function getName(): string
    {
        return $this->name;
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function getApprovedTemplates(): array
    {
        return $this->templates;
    }

    public function getTemplateOptions(): array
    {
        $options = [];

        foreach ($this->templates as $template) {
            $name = $template['name'] ?? null;

            if (! $name) {
                continue;
            }

            $language = $template['language'] ?? $template['lang'] ?? 'ar';
            $category = $template['category'] ?? '';

            $options["{$name}|{$language}"] = "{$name} ({$language}) [{$category}]";
        }

        return $options;
    }

    public function sendTemplateMessage(
        string $phone,
        string $templateName,
        string $language,
        array $parameters = [],
        ?array $headerMedia = null,
        array $buttonParameters = []
    ): ?array {
        $this->sentTemplates[] = [
            'phone' => $phone,
            'template' => $templateName,
            'language' => $language,
            'parameters' => $parameters,
            'header_media' => $headerMedia,
            'button_parameters' => $buttonParameters,
        ];

        return ['message_id' => 'fake-template'];
    }

    public function sendTextMessage(string $phone, string $text, ?bool $previewUrl = null): ?array
    {
        return ['message_id' => 'fake-text'];
    }

    public function testConnection(): array
    {
        return ['success' => true, 'message' => 'ok'];
    }

    public function capabilities(): array
    {
        return [
            'text' => true,
            'template' => true,
            'media_header' => true,
            'buttons' => true,
            'template_sync' => true,
            'marketing_mm_lite' => false,
            'subscriber_lookup' => false,
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        return $this->webhookVerified;
    }

    public function parseWebhook(Request $request): array
    {
        return $this->webhookEvents;
    }
}
