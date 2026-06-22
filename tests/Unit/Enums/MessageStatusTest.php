<?php

namespace Asimnet\WbaFilament\Tests\Unit\Enums;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Tests\TestCase;

class MessageStatusTest extends TestCase
{
    public function test_all_status_values_exist(): void
    {
        $expectedStatuses = [
            'pending',
            'queued',
            'sent',
            'delivered',
            'read',
            'failed',
            'cancelled',
        ];

        $actualStatuses = array_map(fn ($status) => $status->value, MessageStatus::cases());

        foreach ($expectedStatuses as $expected) {
            $this->assertContains($expected, $actualStatuses);
        }
    }

    public function test_get_label_returns_translated_string(): void
    {
        $status = MessageStatus::Pending;

        $label = $status->getLabel();

        $this->assertIsString($label);
        $this->assertNotEmpty($label);
    }

    public function test_get_color_returns_valid_color(): void
    {
        $validColors = ['warning', 'info', 'primary', 'success', 'cyan', 'danger', 'gray'];

        foreach (MessageStatus::cases() as $status) {
            $color = $status->getColor();
            $this->assertContains($color, $validColors, "Status {$status->value} returned invalid color: {$color}");
        }
    }

    public function test_get_icon_returns_heroicon_string(): void
    {
        foreach (MessageStatus::cases() as $status) {
            $icon = $status->getIcon();
            $this->assertStringStartsWith('heroicon-', $icon, "Status {$status->value} returned invalid icon: {$icon}");
        }
    }

    public function test_was_sent_returns_correct_value(): void
    {
        $this->assertFalse(MessageStatus::Pending->wasSent());
        $this->assertFalse(MessageStatus::Queued->wasSent());
        $this->assertTrue(MessageStatus::Sent->wasSent());
        $this->assertTrue(MessageStatus::Delivered->wasSent());
        $this->assertTrue(MessageStatus::Read->wasSent());
        $this->assertFalse(MessageStatus::Failed->wasSent());
        $this->assertFalse(MessageStatus::Cancelled->wasSent());
    }

    public function test_can_be_cancelled_returns_correct_value(): void
    {
        $this->assertTrue(MessageStatus::Pending->canBeCancelled());
        $this->assertTrue(MessageStatus::Queued->canBeCancelled());
        $this->assertFalse(MessageStatus::Sent->canBeCancelled());
        $this->assertFalse(MessageStatus::Delivered->canBeCancelled());
        $this->assertFalse(MessageStatus::Read->canBeCancelled());
        $this->assertFalse(MessageStatus::Failed->canBeCancelled());
        $this->assertFalse(MessageStatus::Cancelled->canBeCancelled());
    }

    public function test_can_be_retried_returns_correct_value(): void
    {
        $this->assertFalse(MessageStatus::Pending->canBeRetried());
        $this->assertFalse(MessageStatus::Queued->canBeRetried());
        $this->assertFalse(MessageStatus::Sent->canBeRetried());
        $this->assertFalse(MessageStatus::Delivered->canBeRetried());
        $this->assertFalse(MessageStatus::Read->canBeRetried());
        $this->assertTrue(MessageStatus::Failed->canBeRetried());
        $this->assertFalse(MessageStatus::Cancelled->canBeRetried());
    }

    public function test_is_final_returns_correct_value(): void
    {
        $this->assertFalse(MessageStatus::Pending->isFinal());
        $this->assertFalse(MessageStatus::Queued->isFinal());
        $this->assertFalse(MessageStatus::Sent->isFinal());
        $this->assertFalse(MessageStatus::Delivered->isFinal());
        $this->assertTrue(MessageStatus::Read->isFinal());
        $this->assertTrue(MessageStatus::Failed->isFinal());
        $this->assertTrue(MessageStatus::Cancelled->isFinal());
    }
}
