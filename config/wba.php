<?php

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
    | Simulation Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, no real Meta API calls are made: every Graph API request
    | is intercepted and answered with realistic sample data (fake wamids,
    | sample templates, sample analytics), and missing credentials are filled
    | with placeholders. Combine with the `wba:simulate-activity` command to
    | generate incoming chat traffic through the real webhook pipeline.
    | Intended for demos and evaluation — never enable in production.
    |
    */
    'simulate' => env('WBA_SIMULATE', false),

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

        // Signature validation is skipped when no secret is set — except in
        // production, where unsigned webhooks are rejected unless you
        // explicitly opt in here. Set WBA_WEBHOOK_SECRET to your Meta app
        // secret instead of enabling this.
        'allow_unsigned' => env('WBA_WEBHOOK_ALLOW_UNSIGNED', false),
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
        // Queue connection for send jobs. Null uses the host app's default
        // connection; set to 'redis' (with Horizon) for production scale.
        'connection' => env('WBA_QUEUE_CONNECTION'),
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

        // Class implementing \Asimnet\WbaFilament\Contracts\CredentialsResolverContract.
        // Resolves API credentials per request/tenant. Can also be set via
        // WbaPlugin::make()->credentialsResolver(MyResolver::class).
        'credentials_resolver' => null,

        // Optional settings object (e.g. a Spatie settings class) exposing
        // whatsappMetaApiUrl / whatsappMetaAppId / whatsappMetaBusinessAccountId /
        // whatsappMetaPhoneNumberId / whatsappMetaAccessToken properties.
        // Only consulted when no credentials_resolver is configured.
        'settings_class' => null,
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
    | Contact Resolver
    |--------------------------------------------------------------------------
    |
    | Configure a contact resolver to display user names and avatars in the
    | Chat Center. The resolver class must implement ContactResolverContract.
    |
    | Example:
    |   'contact_resolver' => \App\Services\UserContactResolver::class,
    |
    */
    'contact_resolver' => null,

    /*
    |--------------------------------------------------------------------------
    | Contact Name Attribute
    |--------------------------------------------------------------------------
    |
    | Attribute on the related (morphed) model that is displayed and searched
    | as the recipient name in the message log, e.g. 'name' or 'full_name'.
    |
    */
    'contact_name_attribute' => 'name',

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

        // Driver: 'polling' works everywhere with no extra setup (Livewire
        // wire:poll); switch to 'echo' when the host has Laravel Echo with
        // Reverb or Pusher configured for true WebSocket updates.
        'driver' => env('WBA_REALTIME_DRIVER', 'polling'),

        // Polling interval in seconds (used when driver is 'polling')
        'polling_interval' => env('WBA_POLLING_INTERVAL', 5),

        // Channel authorization callbacks (optional)
        // Set these in AppServiceProvider to customize authorization
        'authorize_chat_center' => null, // fn ($user) => $user->can('access-chat-center')
        'authorize_conversation' => null, // fn ($user, $phone) => $user->can('view-conversation', $phone)
    ],
];
