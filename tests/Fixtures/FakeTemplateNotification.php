<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Illuminate\Notifications\Notification;

/**
 * Non-queued host notification returning a {@see WbaTemplateMessage}.
 *
 * Models the OTP shape: dispatched in-request, must send INLINE (not queued).
 */
class FakeTemplateNotification extends Notification
{
    public function __construct(
        protected string $template = 'otp_code',
        protected string $language = 'ar',
        protected array $params = ['1436'],
        protected ?string $connection = null,
    ) {}

    public function via(object $notifiable): array
    {
        return [WbaChannel::class];
    }

    public function toWba(object $notifiable): WbaTemplateMessage
    {
        return WbaTemplateMessage::make($this->template)
            ->language($this->language)
            ->params($this->params)
            ->connection($this->connection);
    }
}
