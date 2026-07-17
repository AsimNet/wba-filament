<?php

namespace Asimnet\WbaFilament\Tests\Feature;

use Asimnet\WbaFilament\Tests\TestCase;

class FormPreviewRenderTest extends TestCase
{
    public function test_quick_reply_preview_renders_with_formatting(): void
    {
        $html = view('wba-filament::components.quick-reply-form-preview', [
            'title' => 'Greeting',
            'content' => "Hello *world* and _friends_",
        ])->render();

        $this->assertStringContainsString('Greeting', $html);
        $this->assertStringContainsString('<strong>world</strong>', $html);
        $this->assertStringContainsString('<em>friends</em>', $html);
    }

    public function test_quick_reply_preview_renders_empty_state(): void
    {
        $html = view('wba-filament::components.quick-reply-form-preview', [
            'title' => null,
            'content' => null,
        ])->render();

        $this->assertStringContainsString('Start typing', $html);
    }

    public function test_template_preview_highlights_placeholders_and_buttons(): void
    {
        $html = view('wba-filament::components.template-form-preview', [
            'headerFormat' => 'TEXT',
            'headerText' => 'Welcome {{1}}',
            'bodyText' => "Hi {{first_name}}, your order {{order_id}} is *ready*.",
            'footerText' => 'Reply STOP to opt out',
            'buttons' => [
                ['type' => 'URL', 'text' => 'Track order'],
                ['type' => 'QUICK_REPLY', 'text' => 'Thanks'],
            ],
        ])->render();

        $this->assertStringContainsString('wba-fp-var', $html);
        $this->assertStringContainsString('{{first_name}}', $html);
        $this->assertStringContainsString('<strong>ready</strong>', $html);
        $this->assertStringContainsString('Track order', $html);
        $this->assertStringContainsString('Reply STOP to opt out', $html);
    }

    public function test_template_preview_renders_media_header_and_empty_state(): void
    {
        $media = view('wba-filament::components.template-form-preview', [
            'headerFormat' => 'IMAGE',
            'bodyText' => null,
            'buttons' => [],
        ])->render();
        $this->assertStringContainsString('wba-fp-media', $media);

        $empty = view('wba-filament::components.template-form-preview', [
            'headerFormat' => null,
            'headerText' => null,
            'bodyText' => null,
            'footerText' => null,
            'buttons' => [],
        ])->render();
        $this->assertStringContainsString('wba-fp-empty', $empty);
    }
}
