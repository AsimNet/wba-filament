<?php

namespace Asimnet\WbaFilament\Resolvers;

use Asimnet\WbaFilament\Contracts\ConnectionResolver;
use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Asimnet\WbaFilament\Messages\WbaTextMessage;
use Asimnet\WbaFilament\Models\WbaConnection;
use RuntimeException;

/**
 * Permissive turnkey {@see ConnectionResolver}.
 *
 * - {@see resolveFor()} uses the connection named on the message when present,
 *   otherwise {@see WbaConnection::resolveDefault()}.
 * - {@see byKey()} matches the connection `name`, falling back to the primary
 *   key when the given key is numeric (so ids work too).
 *
 * Hosts that need richer routing (e.g. HSB bridging a central-login
 * `SystemSender`) bind their own implementation via
 * `config('wba.contracts.connection_resolver')`.
 */
class DefaultConnectionResolver implements ConnectionResolver
{
    public function byKey(string $key): WbaConnection
    {
        $connection = WbaConnection::query()->where('name', $key)->first();

        if (! $connection && is_numeric($key)) {
            $connection = WbaConnection::query()->whereKey($key)->first();
        }

        if (! $connection) {
            throw new RuntimeException(
                "No WBA connection found for key [{$key}]."
            );
        }

        return $connection;
    }

    public function resolveFor(object $notifiable, WbaTemplateMessage|WbaTextMessage $message): WbaConnection
    {
        $key = $message->getConnection();

        if ($key !== null && $key !== '') {
            return $this->byKey($key);
        }

        $connection = WbaConnection::resolveDefault();

        if (! $connection) {
            throw new RuntimeException(
                'No default WBA connection is configured. Create an active connection or bind a custom '.ConnectionResolver::class.'.'
            );
        }

        return $connection;
    }
}
