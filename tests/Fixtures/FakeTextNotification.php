<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Asimnet\WbaFilament\Messages\WbaTextMessage;
use Illuminate\Notifications\Notification;

/**
 * Non-queued host notification returning a {@see WbaTextMessage}.
 */
class FakeTextNotification extends Notification
{
    public function __construct(
        protected string $text = 'Hello from the package',
    ) {}

    public function via(object $notifiable): array
    {
        return [WbaChannel::class];
    }

    public function toWba(object $notifiable): WbaTextMessage
    {
        return WbaTextMessage::make($this->text);
    }
}
