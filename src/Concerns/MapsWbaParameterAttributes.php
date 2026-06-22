<?php

namespace Asimnet\WbaFilament\Concerns;

use Asimnet\WbaFilament\Attributes\WbaParameter;
use Asimnet\WbaFilament\Jobs\SendBulkWbaMessagesJob;
use Illuminate\Database\Eloquent\Model;
use ReflectionClass;
use ReflectionMethod;

/**
 * Resolves and caches the {@see WbaParameter} attribute map for a model class.
 *
 * The bulk send action and {@see SendBulkWbaMessagesJob}
 * previously built a fresh {@see ReflectionClass} and re-scanned every public
 * method for {@see WbaParameter} attributes once per parameter per record. This
 * concern computes that map once per model class (cached statically by class
 * name) and reuses it for every record, leaving behavior identical.
 */
trait MapsWbaParameterAttributes
{
    /**
     * Cached WbaParameter attribute maps keyed by model class name.
     *
     * @var array<class-string, array<string, array{method: string, attribute: WbaParameter}>>
     */
    protected static array $wbaParameterMaps = [];

    /**
     * Cached schema column existence checks keyed by "table.column".
     *
     * @var array<string, bool>
     */
    protected static array $wbaHasColumnCache = [];

    /**
     * Get the WbaParameter attribute map for a model, computed once per class.
     *
     * Maps each parameter key (name or position, stringified) to the declaring
     * public method name and the attribute instance.
     *
     * @return array<string, array{method: string, attribute: WbaParameter}>
     */
    protected function wbaParameterMap(Model $model): array
    {
        $class = $model::class;

        if (! array_key_exists($class, static::$wbaParameterMaps)) {
            $map = [];

            $reflection = new ReflectionClass($model);

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $attributes = $method->getAttributes(WbaParameter::class);
                if (empty($attributes)) {
                    continue;
                }

                $attribute = $attributes[0]->newInstance();
                $key = (string) $attribute->getKey();

                if (! array_key_exists($key, $map)) {
                    $map[$key] = [
                        'method' => $method->getName(),
                        'attribute' => $attribute,
                    ];
                }
            }

            static::$wbaParameterMaps[$class] = $map;
        }

        return static::$wbaParameterMaps[$class];
    }

    /**
     * Whether the model declares a WbaParameter whose key strictly matches.
     *
     * Mirrors the original `getKey() === $key` comparison, so a positional
     * (integer-keyed) parameter never matches a string lookup.
     */
    protected function hasWbaParameter(Model $model, string $key): bool
    {
        $entry = $this->wbaParameterMap($model)[$key] ?? null;

        return $entry !== null && $entry['attribute']->getKey() === $key;
    }

    /**
     * Resolve the value of the WbaParameter matching the given key, if any.
     *
     * Returns null when the model has no strictly-matching parameter; callers
     * fall back to plain model attributes in that case.
     */
    protected function resolveWbaParameterValue(Model $model, string $key): ?string
    {
        $entry = $this->wbaParameterMap($model)[$key] ?? null;

        if ($entry === null || $entry['attribute']->getKey() !== $key) {
            return null;
        }

        return (string) $model->{$entry['method']}();
    }

    /**
     * Check (with per-table caching) whether a column exists on the model's table.
     */
    protected function wbaModelHasColumn(Model $model, string $column): bool
    {
        $cacheKey = $model->getTable().'.'.$column;

        if (! array_key_exists($cacheKey, static::$wbaHasColumnCache)) {
            try {
                static::$wbaHasColumnCache[$cacheKey] = $model->getConnection()
                    ->getSchemaBuilder()
                    ->hasColumn($model->getTable(), $column);
            } catch (\Exception) {
                static::$wbaHasColumnCache[$cacheKey] = false;
            }
        }

        return static::$wbaHasColumnCache[$cacheKey];
    }
}
