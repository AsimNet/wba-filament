<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Illuminate\Notifications\Notification;

/**
 * Notification that routes to {@see WbaChannel} but does NOT define toWba(),
 * used to assert the channel's hard requirement.
 */
class FakeInvalidNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return [WbaChannel::class];
    }
}
