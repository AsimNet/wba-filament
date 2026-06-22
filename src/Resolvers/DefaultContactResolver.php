<?php

namespace Asimnet\WbaFilament\Resolvers;

use Asimnet\WbaFilament\Contracts\ContactResolver;

/**
 * Permissive turnkey {@see ContactResolver}.
 *
 * - {@see phoneFor()} prefers `$notifiable->routeNotificationFor('wba')` (the
 *   Laravel notification routing convention), then `$notifiable->phone`.
 * - {@see nameFor()} reads `$notifiable->name` when present.
 *
 * Hosts bind their own via `config('wba.contracts.contact_resolver')` when their
 * notifiables expose contact data differently.
 */
class DefaultContactResolver implements ContactResolver
{
    public function phoneFor(object $notifiable): ?string
    {
        if (method_exists($notifiable, 'routeNotificationFor')) {
            $route = $notifiable->routeNotificationFor('wba');

            if (! empty($route)) {
                return (string) $route;
            }
        }

        $phone = $notifiable->phone ?? null;

        return $phone !== null ? (string) $phone : null;
    }

    public function nameFor(object $notifiable): ?string
    {
        $name = $notifiable->name ?? null;

        return $name !== null ? (string) $name : null;
    }
}
