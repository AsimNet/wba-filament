<?php

namespace Asimnet\WbaFilament\Support;

use Asimnet\WbaFilament\Contracts\InteractiveMenuHandler;
use Illuminate\Support\Collection;

/**
 * Registry for interactive menu handlers.
 *
 * Manages registration and retrieval of custom handlers.
 */
class InteractiveMenuHandlerRegistry
{
    /**
     * Registered handlers indexed by their ID.
     *
     * @var array<string, class-string<InteractiveMenuHandler>>
     */
    protected array $handlers = [];

    /**
     * Handler instances cache.
     *
     * @var array<string, InteractiveMenuHandler>
     */
    protected array $instances = [];

    public function __construct()
    {
        $this->loadFromConfig();
    }

    /**
     * Load handlers from configuration.
     */
    protected function loadFromConfig(): void
    {
        $handlers = config('wba.interactive_menu_handlers', []);

        foreach ($handlers as $handlerClass) {
            $this->register($handlerClass);
        }
    }

    /**
     * Register a handler class.
     *
     * @param  class-string<InteractiveMenuHandler>  $handlerClass
     */
    public function register(string $handlerClass): self
    {
        if (! is_subclass_of($handlerClass, InteractiveMenuHandler::class)) {
            throw new \InvalidArgumentException(
                "Handler class {$handlerClass} must implement ".InteractiveMenuHandler::class
            );
        }

        $id = $handlerClass::getId();
        $this->handlers[$id] = $handlerClass;

        return $this;
    }

    /**
     * Get a handler instance by ID.
     */
    public function get(string $id): ?InteractiveMenuHandler
    {
        if (! isset($this->handlers[$id])) {
            return null;
        }

        if (! isset($this->instances[$id])) {
            $this->instances[$id] = app($this->handlers[$id]);
        }

        return $this->instances[$id];
    }

    /**
     * Get a handler instance by class name.
     */
    public function getByClass(string $handlerClass): ?InteractiveMenuHandler
    {
        if (! is_subclass_of($handlerClass, InteractiveMenuHandler::class)) {
            return null;
        }

        $id = $handlerClass::getId();

        // Register if not already registered
        if (! isset($this->handlers[$id])) {
            $this->register($handlerClass);
        }

        return $this->get($id);
    }

    /**
     * Check if a handler is registered.
     */
    public function has(string $id): bool
    {
        return isset($this->handlers[$id]);
    }

    /**
     * Get all registered handlers.
     *
     * @return Collection<string, InteractiveMenuHandler>
     */
    public function all(): Collection
    {
        return collect($this->handlers)->map(fn ($class, $id) => $this->get($id));
    }

    /**
     * Get all handlers as options for select fields.
     *
     * @return array<string, string>
     */
    public function getOptions(): array
    {
        $options = [];

        foreach ($this->handlers as $id => $class) {
            $options[$class] = $class::getDisplayName();
        }

        return $options;
    }

    /**
     * Get all handlers with their descriptions.
     *
     * @return array<string, array{id: string, name: string, description: string, class: string}>
     */
    public function getHandlersInfo(): array
    {
        $info = [];

        foreach ($this->handlers as $id => $class) {
            $info[$id] = [
                'id' => $id,
                'name' => $class::getDisplayName(),
                'description' => $class::getDescription(),
                'class' => $class,
            ];
        }

        return $info;
    }
}
