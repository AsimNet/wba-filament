<?php

namespace Asimnet\WbaFilament\Tests\Unit\Models;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Events\MessageCancelled;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Event;

class WbaMessageTest extends TestCase
{
    protected WbaTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->template = WbaTemplate::create([
            'name' => 'Test Template',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
            'parameter_format' => ParameterFormat::Positional,
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, your order {{2}} is ready'],
            ],
        ]);
    }

    public function test_can_create_message(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'parameters' => ['John', '#12345'],
        ]);

        $this->assertDatabaseHas('wba_messages', [
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => 'pending',
        ]);
    }

    public function test_belongs_to_template_relationship(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
        ]);

        $this->assertEquals($this->template->id, $message->template->id);
        $this->assertEquals('Test Template', $message->template->name);
    }

    public function test_scope_status_filters_correctly(): void
    {
        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000001',
            'status' => MessageStatus::Pending,
        ]);

        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000002',
            'status' => MessageStatus::Sent,
        ]);

        $pending = WbaMessage::status(MessageStatus::Pending)->get();

        $this->assertCount(1, $pending);
    }

    public function test_scope_pending_filters_correctly(): void
    {
        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000001',
            'status' => MessageStatus::Pending,
        ]);

        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000002',
            'status' => MessageStatus::Sent,
        ]);

        $pending = WbaMessage::pending()->get();

        $this->assertCount(1, $pending);
        $this->assertEquals('966500000001', $pending->first()->recipient_phone);
    }

    public function test_scope_failed_filters_correctly(): void
    {
        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000001',
            'status' => MessageStatus::Failed,
        ]);

        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000002',
            'status' => MessageStatus::Sent,
        ]);

        $failed = WbaMessage::failed()->get();

        $this->assertCount(1, $failed);
    }

    public function test_scope_cancellable_filters_correctly(): void
    {
        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000001',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->addMinutes(5),
        ]);

        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000002',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->subMinutes(5),
        ]);

        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000003',
            'status' => MessageStatus::Sent,
            'cancellable_until' => now()->addMinutes(5),
        ]);

        $cancellable = WbaMessage::cancellable()->get();

        $this->assertCount(1, $cancellable);
        $this->assertEquals('966500000001', $cancellable->first()->recipient_phone);
    }

    public function test_scope_recipient_filters_correctly(): void
    {
        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000001',
            'status' => MessageStatus::Pending,
        ]);

        WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000002',
            'status' => MessageStatus::Pending,
        ]);

        $messages = WbaMessage::recipient('966500000001')->get();

        $this->assertCount(1, $messages);
    }

    public function test_can_be_cancelled_returns_true_for_pending_within_window(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->addMinutes(5),
        ]);

        $this->assertTrue($message->canBeCancelled());
    }

    public function test_can_be_cancelled_returns_false_for_sent_message(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
            'cancellable_until' => now()->addMinutes(5),
        ]);

        $this->assertFalse($message->canBeCancelled());
    }

    public function test_can_be_cancelled_returns_false_after_window_expires(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->subMinutes(5),
        ]);

        $this->assertFalse($message->canBeCancelled());
    }

    public function test_cancel_updates_status_and_fires_event(): void
    {
        Event::fake([MessageCancelled::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->addMinutes(5),
        ]);

        $result = $message->cancel();

        $this->assertTrue($result);
        $this->assertEquals(MessageStatus::Cancelled, $message->fresh()->status);
        $this->assertNotNull($message->fresh()->cancelled_at);

        Event::assertDispatched(MessageCancelled::class);
    }

    public function test_cancel_returns_false_when_not_cancellable(): void
    {
        Event::fake([MessageCancelled::class]);

        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
        ]);

        $result = $message->cancel();

        $this->assertFalse($result);
        $this->assertEquals(MessageStatus::Sent, $message->fresh()->status);

        Event::assertNotDispatched(MessageCancelled::class);
    }

    public function test_can_be_retried_returns_true_for_failed(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Failed,
        ]);

        $this->assertTrue($message->canBeRetried());
    }

    public function test_can_be_retried_returns_false_for_sent(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
        ]);

        $this->assertFalse($message->canBeRetried());
    }

    public function test_get_failure_reason_returns_reason_from_metadata(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Failed,
            'metadata' => ['failure_reason' => 'Invalid phone number'],
        ]);

        $this->assertEquals('Invalid phone number', $message->getFailureReason());
    }

    public function test_get_failure_reason_returns_null_when_not_set(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Failed,
        ]);

        $this->assertNull($message->getFailureReason());
    }

    public function test_set_failure_reason_updates_metadata(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Failed,
        ]);

        $message->setFailureReason('Rate limit exceeded');

        $this->assertEquals('Rate limit exceeded', $message->fresh()->getFailureReason());
    }

    public function test_get_preview_returns_template_preview_with_parameters(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'parameters' => ['Ahmed', '#99999'],
        ]);

        $preview = $message->getPreview();

        $this->assertEquals('Hello Ahmed, your order #99999 is ready', $preview);
    }

    public function test_was_delivered_returns_true_for_delivered(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Delivered,
        ]);

        $this->assertTrue($message->wasDelivered());
    }

    public function test_was_delivered_returns_true_for_read(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Read,
        ]);

        $this->assertTrue($message->wasDelivered());
    }

    public function test_was_delivered_returns_false_for_sent(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
        ]);

        $this->assertFalse($message->wasDelivered());
    }

    public function test_was_read_returns_true_only_for_read_status(): void
    {
        $readMessage = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000001',
            'status' => MessageStatus::Read,
        ]);

        $deliveredMessage = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000002',
            'status' => MessageStatus::Delivered,
        ]);

        $this->assertTrue($readMessage->wasRead());
        $this->assertFalse($deliveredMessage->wasRead());
    }

    public function test_mark_as_sent_updates_status_and_timestamp(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
        ]);

        $message->markAsSent('waba_123456');

        $message->refresh();

        $this->assertEquals(MessageStatus::Sent, $message->status);
        $this->assertEquals('waba_123456', $message->waba_message_id);
        $this->assertNotNull($message->sent_at);
    }

    public function test_mark_as_delivered_updates_status_and_timestamp(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Sent,
        ]);

        $message->markAsDelivered();

        $message->refresh();

        $this->assertEquals(MessageStatus::Delivered, $message->status);
        $this->assertNotNull($message->delivered_at);
    }

    public function test_mark_as_read_updates_status_and_timestamp(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Delivered,
        ]);

        $message->markAsRead();

        $message->refresh();

        $this->assertEquals(MessageStatus::Read, $message->status);
        $this->assertNotNull($message->read_at);
    }

    public function test_mark_as_failed_updates_status_and_sets_reason(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
        ]);

        $message->markAsFailed('Connection timeout');

        $message->refresh();

        $this->assertEquals(MessageStatus::Failed, $message->status);
        $this->assertNotNull($message->failed_at);
        $this->assertEquals('Connection timeout', $message->getFailureReason());
    }

    public function test_get_cancellation_time_remaining(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->addSeconds(30),
        ]);

        $remaining = $message->getCancellationTimeRemaining();

        $this->assertGreaterThan(0, $remaining);
        $this->assertLessThanOrEqual(30, $remaining);
    }

    public function test_get_cancellation_time_remaining_returns_null_when_expired(): void
    {
        $message = WbaMessage::create([
            'template_id' => $this->template->id,
            'recipient_phone' => '966500000000',
            'status' => MessageStatus::Pending,
            'cancellable_until' => now()->subMinutes(5),
        ]);

        $this->assertNull($message->getCancellationTimeRemaining());
    }

    public function test_calculate_cancellable_until_uses_config(): void
    {
        config(['wba.cancellation_window' => 5]);

        $cancellableUntil = WbaMessage::calculateCancellableUntil();

        // Should be approximately 5 minutes from now (with some tolerance)
        $expectedMin = now()->addMinutes(4);
        $expectedMax = now()->addMinutes(6);

        $this->assertTrue(
            $cancellableUntil->gte($expectedMin) && $cancellableUntil->lte($expectedMax),
            'Cancellable until should be approximately 5 minutes from now'
        );
    }
}
