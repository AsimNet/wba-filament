<?php

namespace Asimnet\WbaFilament;

use Asimnet\WbaFilament\Console\MmLiteStatusCommand;
use Asimnet\WbaFilament\Contracts\ConnectionResolver;
use Asimnet\WbaFilament\Contracts\ContactResolver;
use Asimnet\WbaFilament\Contracts\LicenseGate;
use Asimnet\WbaFilament\Http\Controllers\WebhookController;
use Asimnet\WbaFilament\Licensing\AllowAllLicenseGate;
use Asimnet\WbaFilament\Resolvers\DefaultConnectionResolver;
use Asimnet\WbaFilament\Resolvers\DefaultContactResolver;
use Asimnet\WbaFilament\Services\FaalApiClient;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Services\WbaService;
use Asimnet\WbaFilament\Support\InteractiveMenuHandlerRegistry;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class WbaServiceProvider extends PackageServiceProvider
{
    public static string $name = 'wba-filament';

    public static string $viewNamespace = 'wba-filament';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile('wba')
            ->hasMigrations([
                'create_wba_connections_table',
                'create_wba_templates_table',
                'create_wba_messages_table',
                'create_wba_campaigns_table',
                'create_wba_conversations_table',
                'add_read_at_to_wba_conversations_table',
                'create_wba_reactions_table',
                'create_wba_quick_replies_table',
                'create_wba_interactive_menus_table',
                'create_wba_working_hours_table',
            ])
            ->hasTranslations()
            ->hasViews(static::$viewNamespace)
            ->hasCommands([
                MmLiteStatusCommand::class,
            ])
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->askToStarRepoOnGitHub('asimnet/wba-filament');
            });
    }

    public function packageRegistered(): void
    {
        // Use scoped binding instead of singleton to ensure credentials are
        // loaded fresh for each request. This is critical for multi-tenancy
        // where tenant context may change between requests.
        $this->app->scoped(MetaApiClient::class, function ($app) {
            return new MetaApiClient;
        });

        $this->app->scoped(FaalApiClient::class, function ($app) {
            return new FaalApiClient;
        });

        $this->app->scoped(WbaProviderManager::class, function ($app) {
            return new WbaProviderManager;
        });

        $this->app->scoped(TemplateSyncService::class, function ($app) {
            return new TemplateSyncService($app->make(WbaProviderManager::class));
        });

        $this->app->scoped(WbaService::class, function ($app) {
            return new WbaService(
                $app->make(TemplateSyncService::class),
                $app->make(WbaProviderManager::class),
            );
        });

        // Host-integration contracts. Resolve the configured implementation,
        // falling back to the package's permissive default so the binding never
        // breaks even when the published config omits the key (shallow merge).
        $this->app->bind(ConnectionResolver::class, function ($app) {
            return $app->make(config('wba.contracts.connection_resolver') ?: DefaultConnectionResolver::class);
        });

        $this->app->bind(ContactResolver::class, function ($app) {
            return $app->make(config('wba.contracts.contact_resolver') ?: DefaultContactResolver::class);
        });

        // License gate. Defaults to the permissive AllowAllLicenseGate so the
        // package is turnkey (never blocks install/tests/demos). Real Paddle or
        // private-registry fulfillment binds its own gate via config.
        $this->app->bind(LicenseGate::class, function ($app) {
            return $app->make(config('wba.license.gate') ?: AllowAllLicenseGate::class);
        });

        // Registry for interactive menu handlers
        $this->app->singleton(InteractiveMenuHandlerRegistry::class, function ($app) {
            return new InteractiveMenuHandlerRegistry;
        });
    }

    public function packageBooted(): void
    {
        $this->registerWebhookRoutes();
        $this->registerBroadcastChannels();
        $this->registerAssets();
        $this->registerRateLimiters();
    }

    /**
     * Register rate limiters for WhatsApp API.
     *
     * Meta WhatsApp Business API has rate limits that vary by tier.
     * Default: 30 messages/second (~5 min for 9K messages)
     * Configurable via wba.rate_limit.requests_per_second
     */
    protected function registerRateLimiters(): void
    {
        if (! config('wba.rate_limit.enabled', true)) {
            return;
        }

        RateLimiter::for('whatsapp-api', function (object $job) {
            $perSecond = config('wba.rate_limit.requests_per_second', 50);

            return Limit::perSecond($perSecond);
        });
    }

    protected function registerWebhookRoutes(): void
    {
        if (! config('wba.webhook.enabled', true)) {
            return;
        }

        Route::middleware(config('wba.webhook.middleware', ['api']))
            ->prefix(config('wba.webhook.prefix', 'api/wba'))
            ->group(function () {
                // Connection-scoped routes (preferred). Each connection registers
                // its own webhook URL with its provider so verify/parse use that
                // connection's provider + secret.
                Route::get('webhook/{connection}', [WebhookController::class, 'verifyConnection'])
                    ->name('wba.webhook.connection.verify');

                Route::post('webhook/{connection}', [WebhookController::class, 'handleConnection'])
                    ->name('wba.webhook.connection');

                // Legacy non-scoped routes (back-compat): use the default provider
                // and config-level verify token/secret.
                Route::get('webhook', [WebhookController::class, 'verify'])
                    ->name('wba.webhook.verify');

                Route::post('webhook', [WebhookController::class, 'handle'])
                    ->name('wba.webhook');
            });
    }

    protected function registerBroadcastChannels(): void
    {
        if (! config('wba.realtime.enabled', true)) {
            return;
        }

        // Chat center channel - for refreshing chat list
        Broadcast::channel('wba.chat-center', function ($user) {
            // Customize authorization in host app via config callback
            $callback = config('wba.realtime.authorize_chat_center');

            if (is_callable($callback)) {
                return $callback($user);
            }

            // Default: any authenticated user can listen
            return $user !== null;
        });

        // Conversation-specific channel - for real-time messages in a conversation
        Broadcast::channel('wba.conversation.{phone}', function ($user, $phone) {
            // Customize authorization in host app via config callback
            $callback = config('wba.realtime.authorize_conversation');

            if (is_callable($callback)) {
                return $callback($user, $phone);
            }

            // Default: any authenticated user can listen
            return $user !== null;
        });
    }

    protected function registerAssets(): void
    {
        FilamentAsset::register([
            Css::make('wba', __DIR__.'/../resources/css/wba.css'),
        ], 'asimnet/wba-filament');
    }
}
