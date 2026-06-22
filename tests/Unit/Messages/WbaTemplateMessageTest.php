<?php

namespace Asimnet\WbaFilament\Tests\Unit\Messages;

use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use PHPUnit\Framework\TestCase;

class WbaTemplateMessageTest extends TestCase
{
    public function test_make_defaults_to_arabic_language_and_null_connection(): void
    {
        $message = WbaTemplateMessage::make('otp_code');

        $this->assertSame('otp_code', $message->getTemplate());
        $this->assertSame('ar', $message->getLanguage());
        $this->assertNull($message->getConnection());
        $this->assertSame([], $message->getParams());
        $this->assertNull($message->getHeaderMedia());
        $this->assertNull($message->getButtons());
        $this->assertTrue($message->isTracked());
    }

    public function test_tracked_flag_can_be_toggled_off_and_back_on(): void
    {
        $message = WbaTemplateMessage::make('otp_code');

        $this->assertSame($message, $message->tracked(false));
        $this->assertFalse($message->isTracked());

        $message->tracked();
        $this->assertTrue($message->isTracked());
    }

    public function test_fluent_setters_assign_and_return_self(): void
    {
        $message = WbaTemplateMessage::make('welcome')
            ->language('en')
            ->params(['CODE' => '1436'])
            ->connection('faal-primary')
            ->headerMedia(['type' => 'image', 'url' => 'https://example.test/a.jpg'])
            ->buttons(['1436']);

        $this->assertInstanceOf(WbaTemplateMessage::class, $message);
        $this->assertSame('welcome', $message->getTemplate());
        $this->assertSame('en', $message->getLanguage());
        $this->assertSame(['CODE' => '1436'], $message->getParams());
        $this->assertSame('faal-primary', $message->getConnection());
        $this->assertSame(['type' => 'image', 'url' => 'https://example.test/a.jpg'], $message->getHeaderMedia());
        $this->assertSame(['1436'], $message->getButtons());
    }

    public function test_setters_are_chainable_and_return_same_instance(): void
    {
        $message = WbaTemplateMessage::make('x');

        $this->assertSame($message, $message->language('ar'));
        $this->assertSame($message, $message->params([]));
        $this->assertSame($message, $message->connection(null));
        $this->assertSame($message, $message->headerMedia(null));
        $this->assertSame($message, $message->buttons(null));
    }

    public function test_to_metadata_is_empty_without_media_or_buttons(): void
    {
        $this->assertSame([], WbaTemplateMessage::make('x')->toMetadata());
    }

    public function test_to_metadata_maps_header_media_and_buttons(): void
    {
        $metadata = WbaTemplateMessage::make('x')
            ->headerMedia(['type' => 'document', 'url' => 'https://example.test/a.pdf', 'filename' => 'a.pdf'])
            ->buttons(['SAVE'])
            ->toMetadata();

        $this->assertSame('document', $metadata['header_type']);
        $this->assertSame('https://example.test/a.pdf', $metadata['header_url']);
        $this->assertSame('a.pdf', $metadata['header_filename']);
        $this->assertSame(['SAVE'], $metadata['button_parameters']);
    }
}
