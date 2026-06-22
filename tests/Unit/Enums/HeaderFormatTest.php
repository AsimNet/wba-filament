<?php

namespace Asimnet\WbaFilament\Tests\Unit\Enums;

use Asimnet\WbaFilament\Enums\HeaderFormat;
use Asimnet\WbaFilament\Tests\TestCase;

class HeaderFormatTest extends TestCase
{
    public function test_get_api_type_returns_lowercase_value(): void
    {
        $this->assertEquals('text', HeaderFormat::Text->getApiType());
        $this->assertEquals('image', HeaderFormat::Image->getApiType());
        $this->assertEquals('document', HeaderFormat::Document->getApiType());
        $this->assertEquals('video', HeaderFormat::Video->getApiType());
    }

    public function test_requires_filename_returns_true_only_for_document(): void
    {
        $this->assertFalse(HeaderFormat::Text->requiresFilename());
        $this->assertFalse(HeaderFormat::Image->requiresFilename());
        $this->assertTrue(HeaderFormat::Document->requiresFilename());
        $this->assertFalse(HeaderFormat::Video->requiresFilename());
    }

    public function test_from_value_returns_correct_enum(): void
    {
        $this->assertEquals(HeaderFormat::Text, HeaderFormat::fromValue('TEXT'));
        $this->assertEquals(HeaderFormat::Image, HeaderFormat::fromValue('IMAGE'));
        $this->assertEquals(HeaderFormat::Document, HeaderFormat::fromValue('DOCUMENT'));
        $this->assertEquals(HeaderFormat::Video, HeaderFormat::fromValue('VIDEO'));
    }

    public function test_from_value_returns_null_for_invalid_value(): void
    {
        $this->assertNull(HeaderFormat::fromValue('INVALID'));
        $this->assertNull(HeaderFormat::fromValue(''));
    }

    public function test_from_value_handles_case_insensitivity(): void
    {
        // fromValue converts to uppercase internally
        $this->assertEquals(HeaderFormat::Text, HeaderFormat::fromValue('text'));
        $this->assertEquals(HeaderFormat::Image, HeaderFormat::fromValue('image'));
        $this->assertEquals(HeaderFormat::Document, HeaderFormat::fromValue('document'));
        $this->assertEquals(HeaderFormat::Video, HeaderFormat::fromValue('video'));
    }

    public function test_get_accepted_mime_types_returns_correct_types_for_image(): void
    {
        $mimeTypes = HeaderFormat::Image->getAcceptedMimeTypes();

        $this->assertContains('image/jpeg', $mimeTypes);
        $this->assertContains('image/png', $mimeTypes);
    }

    public function test_get_accepted_mime_types_returns_correct_types_for_document(): void
    {
        $mimeTypes = HeaderFormat::Document->getAcceptedMimeTypes();

        $this->assertContains('application/pdf', $mimeTypes);
    }

    public function test_get_accepted_mime_types_returns_correct_types_for_video(): void
    {
        $mimeTypes = HeaderFormat::Video->getAcceptedMimeTypes();

        $this->assertContains('video/mp4', $mimeTypes);
    }

    public function test_get_max_file_size_kb_returns_correct_values(): void
    {
        // Image: 5 MB = 5 * 1024 KB
        $this->assertEquals(5 * 1024, HeaderFormat::Image->getMaxFileSizeKb());

        // Document: 100 MB = 100 * 1024 KB
        $this->assertEquals(100 * 1024, HeaderFormat::Document->getMaxFileSizeKb());

        // Video: 16 MB = 16 * 1024 KB
        $this->assertEquals(16 * 1024, HeaderFormat::Video->getMaxFileSizeKb());
    }

    public function test_get_allowed_extensions_returns_correct_values(): void
    {
        $this->assertContains('jpg', HeaderFormat::Image->getAllowedExtensions());
        $this->assertContains('png', HeaderFormat::Image->getAllowedExtensions());

        $this->assertContains('pdf', HeaderFormat::Document->getAllowedExtensions());

        $this->assertContains('mp4', HeaderFormat::Video->getAllowedExtensions());
    }

    public function test_is_media_returns_correct_values(): void
    {
        $this->assertFalse(HeaderFormat::Text->isMedia());
        $this->assertTrue(HeaderFormat::Image->isMedia());
        $this->assertTrue(HeaderFormat::Document->isMedia());
        $this->assertTrue(HeaderFormat::Video->isMedia());
    }
}
