<?php

namespace Asimnet\WbaFilament\Tests\Feature;

use Asimnet\WbaFilament\Filament\Pages\SendMessage;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource;
use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages\ViewWbaTemplate;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\TestCase;
use Filament\Schemas\Schema;

class FormPreviewRenderTest extends TestCase
{
    public function test_forms_declare_custom_columns_so_pages_render_full_width(): void
    {
        // Resource pages force columns(2) on the root schema unless the form
        // declares its own, which would squeeze the CMS layout to half width.
        $this->assertTrue(WbaTemplateResource::form(Schema::make())->hasCustomColumns());
        $this->assertTrue(WbaQuickReplyResource::form(Schema::make())->hasCustomColumns());
        $this->assertTrue(WbaMessageResource::infolist(Schema::make())->hasCustomColumns());
        $this->assertTrue((new ViewWbaTemplate)->infolist(Schema::make())->hasCustomColumns());
    }

    public function test_template_preview_supports_custom_empty_hint(): void
    {
        $html = view('wba-filament::components.template-form-preview', [
            'emptyHint' => 'Pick a template first.',
        ])->render();

        $this->assertStringContainsString('Pick a template first.', $html);
    }

    public function test_send_message_preview_data_substitutes_only_filled_parameters(): void
    {
        $template = new WbaTemplate;
        $template->components = [
            ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hi {{1}}'],
            ['type' => 'BODY', 'text' => 'Hello {{1}}, your order {{2}} is ready.'],
            ['type' => 'FOOTER', 'text' => 'Thanks'],
            ['type' => 'BUTTONS', 'buttons' => [['type' => 'QUICK_REPLY', 'text' => 'OK']]],
        ];
        $template->parameters = [
            ['placeholder' => '{{1}}', 'name' => 'name'],
            ['placeholder' => '{{2}}', 'name' => 'order'],
        ];

        $method = new \ReflectionMethod(SendMessage::class, 'buildPreviewData');
        $data = $method->invoke(new SendMessage, $template, ['Ahmed', '']);

        $this->assertSame('TEXT', $data['headerFormat']);
        $this->assertSame('Hi Ahmed', $data['headerText']);
        $this->assertSame('Hello Ahmed, your order {{2}} is ready.', $data['bodyText']);
        $this->assertSame('Thanks', $data['footerText']);
        $this->assertCount(1, $data['buttons']);

        $empty = $method->invoke(new SendMessage, null, []);
        $this->assertNull($empty['bodyText']);
        $this->assertSame([], $empty['buttons']);
    }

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
