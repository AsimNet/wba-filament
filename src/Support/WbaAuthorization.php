<?php

namespace Asimnet\WbaFilament\Support;

use Illuminate\Contracts\Auth\Authenticatable;

class WbaAuthorization
{
    /**
     * Check if the user can access the Chat Center.
     */
    public static function canAccessChatCenter(?Authenticatable $user = null): bool
    {
        return self::check('access_chat_center', $user);
    }

    /**
     * Check if the user can send messages.
     */
    public static function canSendMessages(?Authenticatable $user = null): bool
    {
        return self::check('send_messages', $user);
    }

    /**
     * Check if the user can manage connections.
     */
    public static function canManageConnections(?Authenticatable $user = null): bool
    {
        return self::check('manage_connections', $user);
    }

    /**
     * Check if the user can manage templates.
     */
    public static function canManageTemplates(?Authenticatable $user = null): bool
    {
        return self::check('manage_templates', $user);
    }

    /**
     * Check if the user can view analytics.
     */
    public static function canViewAnalytics(?Authenticatable $user = null): bool
    {
        return self::check('view_analytics', $user);
    }

    /**
     * Check if the user can view messages.
     */
    public static function canViewMessages(?Authenticatable $user = null): bool
    {
        return self::check('view_messages', $user);
    }

    /**
     * Check authorization for a specific ability.
     */
    public static function check(string $ability, ?Authenticatable $user = null): bool
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return false;
        }

        $value = config("wba.authorization.{$ability}");

        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return $user->can($value);
        }

        if (is_callable($value)) {
            return (bool) $value($user);
        }

        return true;
    }
}
