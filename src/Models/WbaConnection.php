<?php

namespace Asimnet\WbaFilament\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property string $provider
 * @property bool $is_default
 * @property bool $is_active
 * @property array<string, mixed>|null $credentials
 * @property string|null $phone_number
 * @property string|null $webhook_verify_token
 * @property string|null $webhook_secret
 * @property array<string, mixed>|null $metadata
 */
class WbaConnection extends Model
{
    protected $table = 'wba_connections';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'credentials' => 'encrypted:array',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (WbaConnection $connection): void {
            if ($connection->is_default) {
                $connection->demoteOtherDefaults();
            }
        });
    }

    /**
     * Resolve the connection model class, allowing host overrides via config.
     *
     * @return class-string<WbaConnection>
     */
    public static function resolveModelClass(): string
    {
        $class = config('wba.models.connection', static::class);

        return is_string($class) && class_exists($class) ? $class : static::class;
    }

    /**
     * Get a fresh query builder for the resolved connection model.
     */
    public static function query(): Builder
    {
        $class = static::resolveModelClass();

        return (new $class)->newQuery();
    }

    /**
     * Messages sent through this connection.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WbaMessage::class, 'connection_id');
    }

    /**
     * Scope to active connections.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to the default connection(s).
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Scope to a specific provider key.
     */
    public function scopeProvider($query, string $provider)
    {
        return $query->where('provider', $provider);
    }

    /**
     * Get a single credential value from the decrypted credentials array.
     */
    public function credential(string $key, mixed $default = null): mixed
    {
        return data_get($this->credentials, $key, $default);
    }

    /**
     * Mark this connection as the default, demoting any other defaults.
     */
    public function makeDefault(): void
    {
        if (! $this->is_default) {
            $this->is_default = true;
            $this->save();

            return;
        }

        $this->demoteOtherDefaults();
    }

    /**
     * Resolve the default connection, falling back to the first active one.
     */
    public static function resolveDefault(): ?static
    {
        $query = static::query();

        return $query->clone()->where('is_default', true)->where('is_active', true)->first()
            ?? $query->clone()->where('is_active', true)->first();
    }

    /**
     * Demote every other connection that is currently flagged as default.
     */
    protected function demoteOtherDefaults(): void
    {
        static::query()
            ->whereKeyNot($this->getKey())
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }
}
