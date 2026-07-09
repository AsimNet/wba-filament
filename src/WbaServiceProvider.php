<?php

namespace Asimnet\WbaFilament;

use Asimnet\WbaFilament\Console\MmLiteStatusCommand;
use Asimnet\WbaFilament\Console\SimulateActivityCommand;
use Asimnet\WbaFilament\Http\Controllers\WebhookController;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Services\WbaService;
use Asimnet\WbaFilament\Support\InteractiveMenuHandlerRegistry;
use Asimnet\WbaFilament\Support\SimulatedMetaApi;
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
                'create_wba_templates_table',
                'create_wba_messages_table',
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
                SimulateActivityCommand::class,
            ])
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations();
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

        $this->app->scoped(TemplateSyncService::class, function ($app) {
            return new TemplateSyncService($app->make(MetaApiClient::class));
        });

        $this->app->scoped(WbaService::class, function ($app) {
            return new WbaService(
                $app->make(MetaApiClient::class),
                $app->make(TemplateSyncService::class)
            );
        });

        // Registry for interactive menu handlers
        $this->app->singleton(InteractiveMenuHandlerRegistry::class, function ($app) {
            return new InteractiveMenuHandlerRegistry;
        });
    }

    public function packageBooted(): void
    {
        if (config('wba.simulate', false)) {
            SimulatedMetaApi::register();
        }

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
            $perSecond = config('wba.rate_limit.requests_per_second', 30);

            return Limit::perSecond($perSecond);
        });
    }

    protected function registerWebhookRoutes(): void
    {
        if (config('wba.webhook.enabled', true)) {
            Route::middleware(config('wba.webhook.middleware', ['api']))
                ->prefix(config('wba.webhook.prefix', 'api/wba'))
                ->group(function () {
                    // GET for Meta webhook verification
                    Route::get('webhook', [WebhookController::class, 'verify'])
                        ->name('wba.webhook.verify');

                    // POST for webhook events
                    Route::post('webhook', [WebhookController::class, 'handle'])
                        ->name('wba.webhook');
                });
        }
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
