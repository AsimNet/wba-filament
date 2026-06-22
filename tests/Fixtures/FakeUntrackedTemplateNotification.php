<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Illuminate\Notifications\Notification;

/**
 * Non-queued host notification returning an UNTRACKED {@see WbaTemplateMessage}.
 *
 * Models a host whose `wba_*` tables are not in the active schema (e.g. a
 * central-schema OTP flow): the template send must reach the provider directly
 * without creating a WbaMessage row.
 */
class FakeUntrackedTemplateNotification extends Notification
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
            ->connection($this->connection)
            ->buttons([$this->params[0] ?? ''])
            ->tracked(false);
    }
}
