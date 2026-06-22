<?php

namespace Asimnet\WbaFilament\Contracts;

use Asimnet\WbaFilament\Resolvers\DefaultContactResolver;

/**
 * Resolves the WhatsApp phone (and optional display name) for a notifiable.
 *
 * This is the notifiable -> contact direction used when sending. It is distinct
 * from {@see ContactResolverContract}, which is the phone -> contact-info
 * direction used to enrich the Chat Center.
 *
 * The package binds {@see DefaultContactResolver}
 * by default (turnkey: `routeNotificationFor('wba')` then `->phone`). A host app
 * binds its own via `config('wba.contracts.contact_resolver')`.
 */
interface ContactResolver
{
    /**
     * Resolve the recipient phone number for a notifiable, or null when none.
     */
    public function phoneFor(object $notifiable): ?string;

    /**
     * Resolve a display name for a notifiable, or null when none.
     */
    public function nameFor(object $notifiable): ?string;
}
