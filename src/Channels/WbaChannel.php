<?php

namespace Asimnet\WbaFilament\Channels;

use Asimnet\WbaFilament\Contracts\ConnectionResolver;
use Asimnet\WbaFilament\Contracts\ContactResolver;
use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Asimnet\WbaFilament\Messages\WbaTextMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Services\WbaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Laravel notification channel that delivers WhatsApp messages through the package.
 *
 * Host notifications opt in by returning `WbaChannel::class` from `via()` and
 * implementing `toWba($notifiable): WbaTemplateMessage|WbaTextMessage`.
 *
 * Connection and contact resolution are delegated to the config-bound
 * {@see ConnectionResolver} / {@see ContactResolver} (permissive defaults ship
 * with the package), so a host can override routing without touching the channel.
 *
 * Latency contract: when the notification does NOT implement {@see ShouldQueue}
 * the message is sent INLINE (synchronously, in-request). This is what the OTP
 * path relies on — the notification is dispatched in the login request and must
 * reach the provider immediately. Queued notifications use the normal queued
 * send path.
 */
class WbaChannel
{
    public function __construct(
        protected WbaService $service,
        protected ConnectionResolver $connectionResolver,
        protected ContactResolver $contactResolver,
    ) {}

    /**
     * Send the given notification.
     *
     * @return WbaMessage|null The tracked message for template sends; null for
     *                         free-form text (which has no template row to link).
     */
    public function send(object $notifiable, Notification $notification): ?WbaMessage
    {
        if (! method_exists($notification, 'toWba')) {
            throw new RuntimeException(
                'Notification ['.$notification::class.'] must define a toWba() method to use '.self::class.'.'
            );
        }

        $message = $notification->toWba($notifiable);

        if (! $message instanceof WbaTemplateMessage && ! $message instanceof WbaTextMessage) {
            throw new RuntimeException(
                'toWba() on ['.$notification::class.'] must return a '.WbaTemplateMessage::class.' or '.WbaTextMessage::class.'.'
            );
        }

        $phone = $this->contactResolver->phoneFor($notifiable);

        if (empty($phone)) {
            Log::warning('WBA notification skipped: no phone resolved for notifiable.', [
                'notification' => $notification::class,
                'notifiable' => $notifiable::class,
                'notifiable_id' => $notifiable->id ?? $notifiable->getKey() ?? null,
            ]);

            return null;
        }

        $connection = $this->connectionResolver->resolveFor($notifiable, $message);

        return $this->service->sendMessage($connection, $phone, $message, [
            'inline' => ! ($notification instanceof ShouldQueue),
        ]);
    }
}
