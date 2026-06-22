<?php

namespace Asimnet\WbaFilament\Contracts;

use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Asimnet\WbaFilament\Messages\WbaTextMessage;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Resolvers\DefaultConnectionResolver;

/**
 * Resolves which {@see WbaConnection} a message should be sent through.
 *
 * The package binds {@see DefaultConnectionResolver}
 * by default (turnkey). A host app binds its own implementation via
 * `config('wba.contracts.connection_resolver')` — e.g. HSB bridges its
 * `SystemSender` flagged for central login to a package connection.
 */
interface ConnectionResolver
{
    /**
     * Resolve a connection by its key.
     *
     * @throws \RuntimeException When no connection matches the key.
     */
    public function byKey(string $key): WbaConnection;

    /**
     * Resolve the connection for a notifiable + message.
     *
     * Implementations typically honour an explicit connection named on the
     * message and otherwise fall back to a default/notifiable-derived connection.
     *
     * @throws \RuntimeException When no connection can be resolved.
     */
    public function resolveFor(object $notifiable, WbaTemplateMessage|WbaTextMessage $message): WbaConnection;
}
