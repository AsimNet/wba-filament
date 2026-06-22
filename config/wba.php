<?php

use App\Settings\ServicesSettings;
use Asimnet\WbaFilament\Licensing\AllowAllLicenseGate;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Resolvers\DefaultConnectionResolver;
use Asimnet\WbaFilament\Resolvers\DefaultContactResolver;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Services\MetaApiClient;

return [
    /*
    |--------------------------------------------------------------------------
    | Meta API Configuration
    |--------------------------------------------------------------------------
    |
    | Configure your WhatsApp Business API credentials here. These can also
    | be overridden on a per-tenant basis using the tenant settings resolver.
    |
    */
    'api_url' => env('WBA_API_URL', 'https://graph.facebook.com/v24.0'),
    'app_id' => env('WBA_APP_ID'), // Required for Resumable Upload API (template media headers)
    'business_account_id' => env('WBA_BUSINESS_ACCOUNT_ID'),
    'phone_number_id' => env('WBA_PHONE_NUMBER_ID'),
    'access_token' => env('WBA_ACCESS_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Provider Selection
    |--------------------------------------------------------------------------
    |
    | The package can send through the official Meta API or a compatible
    | provider adapter. Add future providers under `providers` by pointing to
    | a client implementing Contracts\WbaProviderClient.
    |
    */
    'provider' => env('WBA_PROVIDER', 'auto'),

    'providers' => [
        'meta' => [
            'client' => MetaApiClient::class,
            'label' => 'Official WhatsApp Cloud API',
        ],
        'faal' => [
            'client' => FaalApiClient::class,
            'label' => 'Faal',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Overrides
    |--------------------------------------------------------------------------
    |
    | Override the package's Eloquent models with your own subclasses. The
    | replacement class must extend the corresponding package model.
    |
    */
    'models' => [
        'connection' => WbaConnection::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Messageable (recipient) display & search
    |--------------------------------------------------------------------------
    |
    | The message log shows the polymorphic "messageable" a message was linked
    | to. The package stays model-agnostic here:
    |   - name_attribute: the related-model attribute to display/search
    |     (defaults to `name`, present on most notifiable models).
    |   - search: an optional callable `fn ($query, string $search) => $query`
    |     for model-aware recipient search. When null the package applies a
    |     generic morph search over `name_attribute`.
    |
    | Example (host AppServiceProvider::boot):
    |   config(['wba.messageable.name_attribute' => 'full_name']);
    |   config(['wba.messageable.search' => fn ($q, $s) => $q->whereHasMorph(
    |       'messageable', [\App\Models\User::class],
    |       fn ($u) => full_name_filter($u, $s)->orWhere('family_user_id', $s),
    |   )]);
    |
    */
    'messageable' => [
        'name_attribute' => 'name',
        'search' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Contracts (host integration)
    |--------------------------------------------------------------------------
    |
    | Implementations bound for the package's host-integration contracts. The
    | defaults below are permissive and turnkey:
    |   - connection_resolver: honours a connection named on the message,
    |     otherwise the default active connection (WbaConnection::resolveDefault()).
    |   - contact_resolver: $notifiable->routeNotificationFor('wba'), then ->phone.
    |
    | Bind your own class (implementing the matching Contracts\* interface) to
    | customise routing — e.g. HSB bridges a central-login SystemSender to a
    | package connection.
    |
    | CAVEAT: config is shallow-merged when published. If you publish the config
    | file and only want to override one key here, you must keep BOTH keys
    | present (the whole `contracts` array is replaced, not deep-merged), or the
    | omitted key resolves to null and the binding falls back to its default.
    |
    */
    'contracts' => [
        'connection_resolver' => DefaultConnectionResolver::class, // implements Contracts\ConnectionResolver
        'contact_resolver' => DefaultContactResolver::class, // implements Contracts\ContactResolver
    ],

    /*
    |--------------------------------------------------------------------------
    | Faal WhatsApp Provider Configuration
    |--------------------------------------------------------------------------
    |
    | Optional Faal WhatsApp credentials. Faal is WBA-compatible at the package
    | service layer, but uses Faal's own subscriber/template endpoints.
    |
    */
    'faal' => [
        'api_url' => env('WBA_FAAL_API_URL', 'https://chat.faal-wa.sa/api'),
        'bearer_token' => env('WBA_FAAL_BEARER_TOKEN'),
        'template_namespace' => env('WBA_FAAL_TEMPLATE_NAMESPACE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Configure webhook settings for receiving message status updates from Meta.
    |
    */
    'webhook' => [
        'enabled' => env('WBA_WEBHOOK_ENABLED', true),
        'verify_token' => env('WBA_WEBHOOK_VERIFY_TOKEN'),
        'secret' => env('WBA_WEBHOOK_SECRET'),
        'middleware' => ['api'],
        'prefix' => 'api/wba',
        'queue' => env('WBA_WEBHOOK_QUEUE', 'default'), // Queue for async webhook processing
        'delay' => env('WBA_WEBHOOK_DELAY', 60), // Delay in seconds before processing (spreads load)
    ],

    /*
    |--------------------------------------------------------------------------
    | Message Queue Configuration
    |--------------------------------------------------------------------------
    |
    | Configure queue settings for sending messages asynchronously.
    |
    */
    'queue' => [
        'connection' => env('WBA_QUEUE_CONNECTION', 'redis'),
        'queue' => env('WBA_QUEUE_NAME', 'whatsapp'),
        'retry_after' => 90,
        'max_tries' => 3,
        'backoff' => [60, 120, 300], // Seconds between retries
    ],

    /*
    |--------------------------------------------------------------------------
    | Cancellation Window
    |--------------------------------------------------------------------------
    |
    | Time in minutes during which a queued message can be cancelled.
    | After this window expires, the message will be sent.
    |
    */
    'cancellation_window' => env('WBA_CANCELLATION_WINDOW', 1),

    /*
    |--------------------------------------------------------------------------
    | Marketing Messages Lite (MM Lite)
    |--------------------------------------------------------------------------
    |
    | Meta's optimized endpoint for sending marketing WhatsApp messages.
    | When enabled, marketing template messages will be routed through
    | the /marketing_messages endpoint instead of /messages.
    |
    | Before enabling, verify eligibility with: php artisan wba:mm-lite-status
    |
    */
    'mm_lite' => [
        'enabled' => env('WBA_MM_LITE_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Template Caching
    |--------------------------------------------------------------------------
    |
    | Configure caching for Meta templates to reduce API calls.
    |
    */
    'cache' => [
        'enabled' => env('WBA_CACHE_ENABLED', true),
        'ttl' => env('WBA_CACHE_TTL', 3600), // 1 hour
        'prefix' => 'wba_templates_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Configure rate limiting to comply with Meta API limits.
    |
    */
    'rate_limit' => [
        'enabled' => env('WBA_RATE_LIMIT_ENABLED', true),
        'requests_per_second' => env('WBA_RATE_LIMIT_RPS', 30), // ~5 min for 9K messages
        'burst_limit' => env('WBA_RATE_LIMIT_BURST', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenant Configuration
    |--------------------------------------------------------------------------
    |
    | Configure tenant-specific settings for multi-tenant applications.
    |
    */
    'tenant' => [
        'enabled' => env('WBA_TENANT_ENABLED', true),
        'credentials_resolver' => null, // Class that implements CredentialsResolverContract
        'settings_class' => ServicesSettings::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Template Settings
    |--------------------------------------------------------------------------
    |
    | Default settings for template management.
    |
    */
    'templates' => [
        'default_language' => env('WBA_DEFAULT_LANGUAGE', 'ar'),
        'auto_sync' => env('WBA_AUTO_SYNC_TEMPLATES', false),
        'sync_interval' => env('WBA_SYNC_INTERVAL', 3600), // 1 hour
    ],

    /*
    |--------------------------------------------------------------------------
    | Media Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Configure storage settings for header media files (images, documents,
    | videos) uploaded through Filament actions.
    |
    | IMPORTANT: The storage disk must be publicly accessible for Meta API
    | to fetch the files. Use a public disk or cloud storage with public URLs.
    |
    */
    'storage' => [
        // Storage disk for header media uploads
        'disk' => env('WBA_STORAGE_DISK', 'public'),

        // Directory within the disk for storing files
        'directory' => env('WBA_STORAGE_DIRECTORY', 'wba-media'),

        // Enable automatic cleanup of old files (optional)
        'cleanup_enabled' => env('WBA_STORAGE_CLEANUP_ENABLED', false),

        // Days to keep files before cleanup (if enabled)
        'cleanup_days' => env('WBA_STORAGE_CLEANUP_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging Configuration
    |--------------------------------------------------------------------------
    |
    | Configure logging for debugging and monitoring.
    |
    */
    'logging' => [
        'enabled' => env('WBA_LOGGING_ENABLED', true),
        'channel' => env('WBA_LOG_CHANNEL', 'single'),
        'level' => env('WBA_LOG_LEVEL', 'info'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Phone Number Formatting
    |--------------------------------------------------------------------------
    |
    | Configure default country codes for phone number formatting.
    |
    */
    'phone' => [
        'default_country' => env('WBA_DEFAULT_COUNTRY', 'SA'),
        'fallback_countries' => ['SA', 'AE', 'EG', 'AUTO'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Chat Center Contact Resolver
    |--------------------------------------------------------------------------
    |
    | Resolves the display name and avatar shown for a phone number in the Chat
    | Center conversation list. The resolver class must implement
    | Contracts\ContactResolverContract (phone -> contact info).
    |
    | NOTE: This is distinct from `wba.contracts.contact_resolver` above, which
    | resolves a notifiable -> phone for OUTBOUND sends (Contracts\ContactResolver).
    |
    | Example:
    |   'contact_resolver' => \App\Services\UserContactResolver::class,
    |
    */
    'chat' => [
        'contact_resolver' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization Configuration
    |--------------------------------------------------------------------------
    |
    | Configure access control for package features. Set callbacks in your
    | AppServiceProvider to customize who can access each feature.
    |
    | Example in AppServiceProvider::boot():
    |   config(['wba.authorization.access_chat_center' => fn($user) => $user->hasRole('admin')]);
    |   config(['wba.authorization.send_messages' => fn($user) => $user->can('wba.send_messages')]);
    |
    */
    'authorization' => [
        // Who can manage WhatsApp connections
        'manage_connections' => null, // fn ($user) => $user->can('wba.manage_connections')

        // Who can access the Chat Center page
        'access_chat_center' => null, // fn ($user) => $user->hasRole('admin')

        // Who can send messages from Chat Center
        'send_messages' => null, // fn ($user) => $user->can('wba.send_messages')

        // Who can manage templates
        'manage_templates' => null, // fn ($user) => $user->hasPermissionTo('wba.manage_templates')

        // Who can view analytics
        'view_analytics' => null, // fn ($user) => $user->isAdmin()

        // Who can access message history
        'view_messages' => null, // fn ($user) => $user->can('wba.view_messages')
    ],

    /*
    |--------------------------------------------------------------------------
    | Interactive Menu Handlers
    |--------------------------------------------------------------------------
    |
    | Register custom handlers for interactive menu items. Handlers must
    | implement Asimnet\WbaFilament\Contracts\InteractiveMenuHandler.
    |
    | Example:
    |   'interactive_menu_handlers' => [
    |       \App\WbaHandlers\FamilyTreeHandler::class,
    |       \App\WbaHandlers\ServicesHandler::class,
    |   ],
    |
    */
    'interactive_menu_handlers' => [
        // Register your custom handlers here
    ],

    /*
    |--------------------------------------------------------------------------
    | Real-time Configuration
    |--------------------------------------------------------------------------
    |
    | Configure real-time messaging for the Chat Center using Laravel Echo.
    | Set driver to 'echo' for WebSocket support, or 'polling' for fallback.
    |
    */
    'realtime' => [
        'enabled' => env('WBA_REALTIME_ENABLED', true),

        // Driver: 'echo' (uses Laravel Echo/Reverb/Pusher), 'polling' (simple polling)
        'driver' => env('WBA_REALTIME_DRIVER', 'echo'),

        // Polling interval in seconds (used when driver is 'polling')
        'polling_interval' => env('WBA_POLLING_INTERVAL', 5),

        // Channel authorization callbacks (optional)
        // Set these in AppServiceProvider to customize authorization
        'authorize_chat_center' => null, // fn ($user) => $user->can('access-chat-center')
        'authorize_conversation' => null, // fn ($user, $phone) => $user->can('view-conversation', $phone)
    ],

    /*
    |--------------------------------------------------------------------------
    | License Gate (paid plugin)
    |--------------------------------------------------------------------------
    |
    | The package consults a single LicenseGate to decide whether its Filament
    | surfaces are accessible. The default gate ALWAYS allows, so install,
    | tests and demos are never blocked.
    |
    | Bind your own class implementing Contracts\LicenseGate to enforce a real
    | license (Paddle/Cashier or a private Composer registry token). Real
    | fulfillment is a separate effort — only the seam + permissive default
    | ship today.
    |
    */
    'license' => [
        'gate' => AllowAllLicenseGate::class, // implements Contracts\LicenseGate
    ],
];
