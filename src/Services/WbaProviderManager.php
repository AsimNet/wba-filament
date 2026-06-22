<?php

namespace Asimnet\WbaFilament\Services;

use Asimnet\WbaFilament\Contracts\WbaProviderClient;
use Asimnet\WbaFilament\Models\WbaConnection;
use InvalidArgumentException;

class WbaProviderManager
{
    /**
     * @var array<string, WbaProviderClient>
     */
    protected array $resolvedProviders = [];

    public function defaultProviderName(): string
    {
        $configuredProvider = (string) config('wba.provider', 'auto');

        if ($configuredProvider !== 'auto') {
            return $configuredProvider;
        }

        return $this->providerNameFromDefaultBroadcastSender() ?? 'meta';
    }

    protected function providerNameFromDefaultBroadcastSender(): ?string
    {
        $senderModel = 'App\\Models\\BroadcastChannelSender';

        if (! class_exists($senderModel)) {
            return null;
        }

        try {
            $sender = $senderModel::query()
                ->forMedium('WBA')
                ->active()
                ->default()
                ->first();

            if (! $sender) {
                $sender = $senderModel::query()
                    ->forMedium('WBA')
                    ->active()
                    ->first();
            }

            return match ($sender?->driver) {
                'faal_whatsapp' => 'faal',
                'wba' => 'meta',
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    public function default(): WbaProviderClient
    {
        return $this->driver($this->defaultProviderName());
    }

    public function driver(?string $name = null): WbaProviderClient
    {
        $name ??= $this->defaultProviderName();

        if (isset($this->resolvedProviders[$name])) {
            return $this->resolvedProviders[$name];
        }

        $client = $this->makeClient($name);

        return $this->resolvedProviders[$name] = $client;
    }

    /**
     * Resolve and instantiate a provider client class from the config registry.
     *
     * Throws a clear exception when the provider key is unknown/blank or the
     * configured class does not implement the provider contract.
     */
    protected function makeClient(string $name): WbaProviderClient
    {
        if (trim($name) === '') {
            throw new InvalidArgumentException('WBA provider name is required.');
        }

        $providers = config('wba.providers', []);
        $providerConfig = $providers[$name] ?? null;

        if (! is_array($providerConfig) || empty($providerConfig['client'])) {
            throw new InvalidArgumentException("WBA provider [{$name}] is not configured.");
        }

        $clientClass = $providerConfig['client'];
        $client = app($clientClass);

        if (! $client instanceof WbaProviderClient) {
            throw new InvalidArgumentException("WBA provider [{$name}] client must implement ".WbaProviderClient::class.'.');
        }

        return $client;
    }

    /**
     * Resolve a provider client bound to a specific connection's credentials.
     *
     * Builds a client keyed by the connection's provider (from the
     * `wba.providers` config map) and hydrates a CLONE of it from the
     * connection. Cloning isolates per-connection state: because the provider
     * clients are registered as scoped singletons, two connections resolved
     * within one request/worker would otherwise share — and clobber — the same
     * instance's credentials. The clients hold only scalar credentials plus the
     * bound connection (overwritten on the clone) and use the Http/Cache facades
     * with no per-instance handle, so a shallow clone is safe.
     */
    public function forConnection(WbaConnection $connection): WbaProviderClient
    {
        $client = $this->makeClient((string) $connection->provider);

        if (method_exists($client, 'forConnection')) {
            $client = (clone $client)->forConnection($connection);
        }

        return $client;
    }

    /**
     * The configured provider registry, keyed by provider name.
     *
     * Mirrors the `wba.providers` config map (client class + label) and drives
     * connection forms and provider pickers.
     *
     * @return array<string, array{client: class-string<WbaProviderClient>, label: string}>
     */
    public function registry(): array
    {
        $registry = [];

        foreach (config('wba.providers', []) as $name => $config) {
            if (! is_array($config) || empty($config['client'])) {
                continue;
            }

            $registry[$name] = [
                'client' => $config['client'],
                'label' => $config['label'] ?? $name,
            ];
        }

        return $registry;
    }

    /**
     * Capabilities for a provider by name, resolved through the registry.
     *
     * @return array<string, bool>
     */
    public function capabilitiesFor(string $provider): array
    {
        return $this->driver($provider)->capabilities();
    }

    /**
     * Resolve the provider for a stored template. Falls back to the configured default.
     */
    public function forTemplate(?array $templateMetadata): WbaProviderClient
    {
        return $this->driver($templateMetadata['provider'] ?? $this->defaultProviderName());
    }

    /**
     * @return array<string, WbaProviderClient>
     */
    public function configuredProviders(): array
    {
        $providers = [];

        foreach (array_keys(config('wba.providers', [])) as $name) {
            $provider = $this->driver($name);
            if ($provider->isConfigured()) {
                $providers[$name] = $provider;
            }
        }

        return $providers;
    }
}
