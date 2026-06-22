<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Queued host notification returning a {@see WbaTemplateMessage}.
 *
 * Implements {@see ShouldQueue}, so the channel uses the normal queued send path
 * (the underlying SendWbaMessage job is dispatched, not run inline).
 */
class FakeQueuedTemplateNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected string $template = 'otp_code',
        protected array $params = ['1436'],
    ) {}

    public function via(object $notifiable): array
    {
        return [WbaChannel::class];
    }

    public function toWba(object $notifiable): WbaTemplateMessage
    {
        return WbaTemplateMessage::make($this->template)->params($this->params);
    }
}
