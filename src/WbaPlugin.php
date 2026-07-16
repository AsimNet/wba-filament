<?php

namespace Asimnet\WbaFilament;

use Asimnet\WbaFilament\Filament\Pages\ChatCenter;
use Asimnet\WbaFilament\Filament\Pages\SendMessage;
use Asimnet\WbaFilament\Filament\Pages\Setup;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource;
use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Asimnet\WbaFilament\Filament\Widgets\WbaAnalyticsWidget;
use Asimnet\WbaFilament\Filament\Widgets\WbaMessageStatsWidget;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use LogicException;

class WbaPlugin implements Plugin
{
    use EvaluatesClosures;

    protected bool $hasTemplateResource = true;

    protected bool $hasMessageResource = true;

    protected bool $hasQuickReplyResource = true;

    protected bool $hasSendMessagePage = true;

    protected bool $hasChatCenterPage = true;

    protected bool $hasSetupPage = true;

    protected bool $hasStatsWidget = true;

    protected bool $hasAnalyticsWidget = true;

    protected string|Closure|null $navigationGroup = null;

    protected int|Closure $navigationSort = 100;

    protected int $cancellationWindowMinutes = 1;

    protected string $defaultQueue = 'whatsapp';

    protected ?string $credentialsResolver = null;

    protected bool|Closure $authorized = true;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'wba-filament';
    }

    public function register(Panel $panel): void
    {
        if ($this->credentialsResolver !== null) {
            config(['wba.tenant.credentials_resolver' => $this->credentialsResolver]);
        }

        if ($this->panelHasId($panel)) {
            $this->registerComponents($panel);

            return;
        }

        // Panel::resources() / pages() / widgets() resolve the panel's component
        // cache path, which requires the panel id, so calling them before ->id()
        // throws "A panel has been registered without an `id()`.". When the plugin
        // is registered before ->id(), defer component registration until the
        // panel is configured — Panel::id() calls configure() immediately after
        // the id is assigned, so the components are still registered well before
        // Filament registers the panel's routes.
        $dispose = null;

        $dispose = Panel::configureUsing(function (Panel $configuredPanel) use ($panel, &$dispose): void {
            if ($configuredPanel !== $panel) {
                return;
            }

            $this->registerComponents($configuredPanel);

            if ($dispose !== null) {
                ($dispose)();
                $dispose = null;
            }
        });
    }

    /**
     * Determine whether the panel has been assigned an id yet.
     */
    protected function panelHasId(Panel $panel): bool
    {
        try {
            $panel->getId();

            return true;
        } catch (LogicException) {
            return false;
        }
    }

    /**
     * Register the plugin's resources, pages and widgets on the panel.
     */
    protected function registerComponents(Panel $panel): void
    {
        $resources = [];
        $pages = [];
        $widgets = [];

        if ($this->hasTemplateResource) {
            $resources[] = WbaTemplateResource::class;
        }

        if ($this->hasMessageResource) {
            $resources[] = WbaMessageResource::class;
        }

        if ($this->hasQuickReplyResource) {
            $resources[] = WbaQuickReplyResource::class;
        }

        if ($this->hasSendMessagePage) {
            $pages[] = SendMessage::class;
        }

        if ($this->hasChatCenterPage) {
            $pages[] = ChatCenter::class;
        }

        if ($this->hasSetupPage) {
            $pages[] = Setup::class;
        }

        if ($this->hasStatsWidget) {
            $widgets[] = WbaMessageStatsWidget::class;
        }

        if ($this->hasAnalyticsWidget) {
            $widgets[] = WbaAnalyticsWidget::class;
        }

        $panel
            ->resources($resources)
            ->pages($pages)
            ->widgets($widgets);
    }

    public function boot(Panel $panel): void
    {
        // Additional initialization after registration
    }

    /**
     * Enable or disable the template resource
     */
    public function templateResource(bool $enabled = true): static
    {
        $this->hasTemplateResource = $enabled;

        return $this;
    }

    /**
     * Enable or disable the message resource
     */
    public function messageResource(bool $enabled = true): static
    {
        $this->hasMessageResource = $enabled;

        return $this;
    }

    /**
     * Enable or disable the quick reply resource
     */
    public function quickReplyResource(bool $enabled = true): static
    {
        $this->hasQuickReplyResource = $enabled;

        return $this;
    }

    /**
     * Enable or disable the send message page
     */
    public function sendMessagePage(bool $enabled = true): static
    {
        $this->hasSendMessagePage = $enabled;

        return $this;
    }

    /**
     * Enable or disable the chat center page
     */
    public function chatCenterPage(bool $enabled = true): static
    {
        $this->hasChatCenterPage = $enabled;

        return $this;
    }

    /**
     * Enable or disable the setup page
     */
    public function setupPage(bool $enabled = true): static
    {
        $this->hasSetupPage = $enabled;

        return $this;
    }

    /**
     * Enable or disable the stats widget
     */
    public function statsWidget(bool $enabled = true): static
    {
        $this->hasStatsWidget = $enabled;

        return $this;
    }

    /**
     * Enable or disable the analytics widget (Meta API analytics)
     */
    public function analyticsWidget(bool $enabled = true): static
    {
        $this->hasAnalyticsWidget = $enabled;

        return $this;
    }

    /**
     * Set the navigation group
     */
    public function navigationGroup(string|Closure|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    /**
     * Set the navigation sort order
     */
    public function navigationSort(int|Closure $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    /**
     * Set the cancellation window in minutes
     */
    public function cancellationWindow(int $minutes): static
    {
        $this->cancellationWindowMinutes = $minutes;

        return $this;
    }

    /**
     * Set the default queue name
     */
    public function defaultQueue(string $queue): static
    {
        $this->defaultQueue = $queue;

        return $this;
    }

    /**
     * Set the credentials resolver class
     */
    public function credentialsResolver(?string $resolverClass): static
    {
        $this->credentialsResolver = $resolverClass;

        return $this;
    }

    /**
     * Gate every WBA surface (resources, pages, widgets) behind a callback,
     * e.g. ->authorize(fn () => auth()->user()?->can('manage-whatsapp')).
     * Defaults to true so a fresh install works out of the box.
     */
    public function authorize(bool|Closure $callback): static
    {
        $this->authorized = $callback;

        return $this;
    }

    public function isAuthorized(): bool
    {
        return (bool) $this->evaluate($this->authorized);
    }

    /**
     * Get the navigation group
     */
    public function getNavigationGroup(): ?string
    {
        $group = $this->evaluate($this->navigationGroup);

        return $group ?? __('wba-filament::wba.navigation_group');
    }

    /**
     * Get the navigation sort order
     */
    public function getNavigationSort(): int
    {
        return $this->evaluate($this->navigationSort);
    }

    /**
     * Get the cancellation window in minutes
     */
    public function getCancellationWindowMinutes(): int
    {
        return $this->cancellationWindowMinutes;
    }

    /**
     * Get the default queue name
     */
    public function getDefaultQueue(): string
    {
        return $this->defaultQueue;
    }

    /**
     * Get the credentials resolver class
     */
    public function getCredentialsResolver(): ?string
    {
        return $this->credentialsResolver;
    }

    /**
     * Check if template resource is enabled
     */
    public function hasTemplateResource(): bool
    {
        return $this->hasTemplateResource;
    }

    /**
     * Check if message resource is enabled
     */
    public function hasMessageResource(): bool
    {
        return $this->hasMessageResource;
    }

    /**
     * Check if quick reply resource is enabled
     */
    public function hasQuickReplyResource(): bool
    {
        return $this->hasQuickReplyResource;
    }

    /**
     * Check if send message page is enabled
     */
    public function hasSendMessagePage(): bool
    {
        return $this->hasSendMessagePage;
    }

    /**
     * Check if chat center page is enabled
     */
    public function hasChatCenterPage(): bool
    {
        return $this->hasChatCenterPage;
    }

    /**
     * Check if the setup page is enabled
     */
    public function hasSetupPage(): bool
    {
        return $this->hasSetupPage;
    }

    /**
     * Check if stats widget is enabled
     */
    public function hasStatsWidget(): bool
    {
        return $this->hasStatsWidget;
    }

    /**
     * Check if analytics widget is enabled
     */
    public function hasAnalyticsWidget(): bool
    {
        return $this->hasAnalyticsWidget;
    }
}
