<?php

namespace Asimnet\WbaFilament\Tests\Unit\Models;

use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Enums\TemplateCategory;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\TestCase;

class WbaTemplateTest extends TestCase
{
    public function test_can_create_template(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test Template',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'category' => TemplateCategory::Marketing,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('wba_templates', [
            'name' => 'Test Template',
            'meta_template_name' => 'test_template',
        ]);
    }

    public function test_scope_approved_filters_correctly(): void
    {
        WbaTemplate::create([
            'name' => 'Approved Template',
            'meta_template_name' => 'approved',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        WbaTemplate::create([
            'name' => 'Pending Template',
            'meta_template_name' => 'pending',
            'language' => 'ar',
            'status' => 'PENDING',
            'is_active' => true,
        ]);

        $approved = WbaTemplate::approved()->get();

        $this->assertCount(1, $approved);
        $this->assertEquals('Approved Template', $approved->first()->name);
    }

    public function test_scope_active_filters_correctly(): void
    {
        WbaTemplate::create([
            'name' => 'Active Template',
            'meta_template_name' => 'active',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        WbaTemplate::create([
            'name' => 'Inactive Template',
            'meta_template_name' => 'inactive',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => false,
        ]);

        $active = WbaTemplate::active()->get();

        $this->assertCount(1, $active);
        $this->assertEquals('Active Template', $active->first()->name);
    }

    public function test_scope_language_filters_correctly(): void
    {
        WbaTemplate::create([
            'name' => 'Arabic Template',
            'meta_template_name' => 'arabic',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        WbaTemplate::create([
            'name' => 'English Template',
            'meta_template_name' => 'english',
            'language' => 'en',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        $arabic = WbaTemplate::language('ar')->get();

        $this->assertCount(1, $arabic);
        $this->assertEquals('Arabic Template', $arabic->first()->name);
    }

    public function test_get_body_text_returns_body_component(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'HEADER', 'text' => 'Header'],
                ['type' => 'BODY', 'text' => 'This is the body text'],
                ['type' => 'FOOTER', 'text' => 'Footer'],
            ],
        ]);

        $this->assertEquals('This is the body text', $template->getBodyText());
    }

    public function test_get_parameter_placeholders_extracts_placeholders(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, your order {{2}} is ready'],
            ],
        ]);

        $placeholders = $template->getParameterPlaceholders();

        $this->assertCount(2, $placeholders);
        $this->assertContains('1', $placeholders);
        $this->assertContains('2', $placeholders);
    }

    public function test_generate_preview_with_positional_parameters(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Positional,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, your order {{2}} is ready'],
            ],
        ]);

        $preview = $template->generatePreview(['John', '#12345']);

        $this->assertEquals('Hello John, your order #12345 is ready', $preview);
    }

    public function test_generate_preview_with_named_parameters(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Named,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{name}}, your order {{order_id}} is ready'],
            ],
        ]);

        $preview = $template->generatePreview(['name' => 'John', 'order_id' => '#12345']);

        $this->assertEquals('Hello John, your order #12345 is ready', $preview);
    }

    public function test_is_usable_returns_true_for_approved_active_template(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        $this->assertTrue($template->isUsable());
    }

    public function test_is_usable_returns_false_for_pending_template(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'PENDING',
            'is_active' => true,
        ]);

        $this->assertFalse($template->isUsable());
    }

    public function test_is_usable_returns_false_for_inactive_template(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => false,
        ]);

        $this->assertFalse($template->isUsable());
    }

    public function test_validate_parameters_returns_true_with_sufficient_params(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, your order {{2}} is ready'],
            ],
        ]);

        $this->assertTrue($template->validateParameters(['John', '#12345']));
    }

    public function test_validate_parameters_returns_false_with_insufficient_params(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, your order {{2}} is ready'],
            ],
        ]);

        $this->assertFalse($template->validateParameters(['John']));
    }

    public function test_has_many_messages_relationship(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        WbaMessage::create([
            'template_id' => $template->id,
            'recipient_phone' => '966500000001',
            'status' => 'pending',
        ]);

        WbaMessage::create([
            'template_id' => $template->id,
            'recipient_phone' => '966500000002',
            'status' => 'sent',
        ]);

        $this->assertCount(2, $template->messages);
    }

    public function test_get_header_component(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Welcome!'],
                ['type' => 'BODY', 'text' => 'Body text'],
            ],
        ]);

        $header = $template->getHeaderComponent();

        $this->assertEquals('HEADER', $header['type']);
        $this->assertEquals('Welcome!', $header['text']);
    }

    public function test_get_footer_text(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Body text'],
                ['type' => 'FOOTER', 'text' => 'Thank you!'],
            ],
        ]);

        $this->assertEquals('Thank you!', $template->getFooterText());
    }

    public function test_get_buttons(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Body text'],
                [
                    'type' => 'BUTTONS',
                    'buttons' => [
                        ['type' => 'URL', 'text' => 'Visit', 'url' => 'https://example.com'],
                        ['type' => 'PHONE_NUMBER', 'text' => 'Call', 'phone_number' => '+1234567890'],
                    ],
                ],
            ],
        ]);

        $buttons = $template->getButtons();

        $this->assertCount(2, $buttons);
        $this->assertEquals('URL', $buttons[0]['type']);
        $this->assertEquals('PHONE_NUMBER', $buttons[1]['type']);
    }
}
