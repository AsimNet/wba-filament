<?php

namespace Asimnet\WbaFilament;

use Asimnet\WbaFilament\Contracts\LicenseGate;
use Asimnet\WbaFilament\Filament\Pages\ChatCenter;
use Asimnet\WbaFilament\Filament\Pages\WorkingHoursSettings;
use Asimnet\WbaFilament\Filament\Resources\ConnectionResource;
use Asimnet\WbaFilament\Filament\Resources\WbaInteractiveMenuResource;
use Asimnet\WbaFilament\Filament\Resources\WbaMessageResource;
use Asimnet\WbaFilament\Filament\Resources\WbaQuickReplyResource;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Asimnet\WbaFilament\Filament\Widgets\WbaAnalyticsWidget;
use Asimnet\WbaFilament\Filament\Widgets\WbaMessageStatsWidget;
use Asimnet\WbaFilament\Licensing\AllowAllLicenseGate;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;

class WbaPlugin implements Plugin
{
    use EvaluatesClosures;

    protected bool $hasConnectionResource = true;

    protected bool $hasTemplateResource = true;

    protected bool $hasMessageResource = true;

    protected bool $hasQuickReplyResource = true;

    protected bool $hasInteractiveMenuResource = true;

    protected bool $hasChatCenterPage = true;

    protected bool $hasWorkingHoursPage = true;

    protected bool $hasStatsWidget = true;

    protected bool $hasAnalyticsWidget = true;

    protected bool $hasWebhookRoutes = true;

    protected string|Closure|null $navigationGroup = null;

    protected int|Closure $navigationSort = 100;

    protected int $cancellationWindowMinutes = 1;

    protected string $defaultQueue = 'whatsapp';

    protected ?string $credentialsResolver = null;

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
        // Single license check point: when the configured LicenseGate denies,
        // none of the plugin's Filament surfaces are registered. The default
        // gate always allows, so turnkey installs/tests/demos are never blocked.
        if (! static::licenseAllows()) {
            return;
        }

        $resources = [];
        $pages = [];
        $widgets = [];

        if ($this->hasConnectionResource) {
            $resources[] = ConnectionResource::class;
        }

        if ($this->hasTemplateResource) {
            $resources[] = WbaTemplateResource::class;
        }

        if ($this->hasMessageResource) {
            $resources[] = WbaMessageResource::class;
        }

        if ($this->hasQuickReplyResource) {
            $resources[] = WbaQuickReplyResource::class;
        }

        if ($this->hasInteractiveMenuResource) {
            $resources[] = WbaInteractiveMenuResource::class;
        }

        if ($this->hasChatCenterPage) {
            $pages[] = ChatCenter::class;
        }

        if ($this->hasWorkingHoursPage) {
            $pages[] = WorkingHoursSettings::class;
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
     * Enable or disable the connections resource
     */
    public function connections(bool $enabled = true): static
    {
        $this->hasConnectionResource = $enabled;

        return $this;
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
     * Enable or disable the interactive menu resource
     */
    public function interactiveMenuResource(bool $enabled = true): static
    {
        $this->hasInteractiveMenuResource = $enabled;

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
     * Enable or disable the chat center page (shorthand for {@see chatCenterPage()}).
     */
    public function chatCenter(bool $enabled = true): static
    {
        return $this->chatCenterPage($enabled);
    }

    /**
     * Enable or disable the working hours settings page
     */
    public function workingHoursPage(bool $enabled = true): static
    {
        $this->hasWorkingHoursPage = $enabled;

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
     * Enable or disable the webhook route registration.
     *
     * This mirrors the other surface flags for discoverability. The actual
     * route registration is gated by `config('wba.webhook.enabled')` in the
     * service provider (the provider boots once, before per-panel plugin
     * configuration), so hosts disabling webhooks should set that config to
     * false. This flag lets host code read the intended state via the plugin.
     */
    public function webhookRoutes(bool $enabled = true): static
    {
        $this->hasWebhookRoutes = $enabled;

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
     * Check if connections resource is enabled
     */
    public function hasConnectionResource(): bool
    {
        return $this->hasConnectionResource;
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
     * Check if interactive menu resource is enabled
     */
    public function hasInteractiveMenuResource(): bool
    {
        return $this->hasInteractiveMenuResource;
    }

    /**
     * Check if chat center page is enabled
     */
    public function hasChatCenterPage(): bool
    {
        return $this->hasChatCenterPage;
    }

    /**
     * Check if working hours settings page is enabled
     */
    public function hasWorkingHoursPage(): bool
    {
        return $this->hasWorkingHoursPage;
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

    /**
     * Check if webhook route registration is enabled (intended state).
     */
    public function hasWebhookRoutes(): bool
    {
        return $this->hasWebhookRoutes;
    }

    /**
     * Resolve the configured license gate.
     *
     * Falls back to the permissive {@see AllowAllLicenseGate}
     * when the config key is absent, so the binding never breaks (shallow merge).
     */
    public static function licenseGate(): LicenseGate
    {
        return app(LicenseGate::class);
    }

    /**
     * Whether the plugin's gated surfaces should be accessible under the
     * current license. The default gate always allows.
     */
    public static function licenseAllows(): bool
    {
        return static::licenseGate()->allows();
    }
}
