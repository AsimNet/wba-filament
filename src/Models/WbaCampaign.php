<?php

namespace Asimnet\WbaFilament\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property int|null $connection_id
 * @property int|null $template_id
 * @property Carbon|null $scheduled_at
 * @property array<string, int>|null $status_counts
 * @property array<string, mixed>|null $filters_snapshot
 * @property int|null $created_by
 */
class WbaCampaign extends Model
{
    protected $table = 'wba_campaigns';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'status_counts' => 'array',
            'filters_snapshot' => 'array',
        ];
    }

    /**
     * Resolve the campaign model class, allowing host overrides via config.
     *
     * @return class-string<WbaCampaign>
     */
    public static function resolveModelClass(): string
    {
        $class = config('wba.models.campaign', static::class);

        return is_string($class) && class_exists($class) ? $class : static::class;
    }

    /**
     * Get a fresh query builder for the resolved campaign model.
     */
    public static function query(): Builder
    {
        $class = static::resolveModelClass();

        return (new $class)->newQuery();
    }

    /**
     * Messages dispatched as part of this campaign.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WbaMessage::class, 'campaign_id');
    }

    /**
     * Connection used to send this campaign.
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(WbaConnection::resolveModelClass(), 'connection_id');
    }

    /**
     * Template used for this campaign.
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(WbaTemplate::class, 'template_id');
    }

    /**
     * Recompute the per-status message counts from the related messages and
     * persist them on the campaign.
     *
     * @return array<string, int>
     */
    public function recomputeStatusCounts(): array
    {
        $counts = $this->messages()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($value) => (int) $value)
            ->all();

        $counts['total'] = array_sum($counts);

        $this->update(['status_counts' => $counts]);

        return $counts;
    }

    /**
     * Apply a single status transition to the persisted per-status counts without
     * re-aggregating every message (the webhook hot path).
     *
     * The delta is driven by the message's REAL transition: `$from` is the status
     * value the message actually held before the change and `$to` the value it
     * holds after. Decrementing `$from` and incrementing `$to` keeps
     * `status_counts` exactly equal to a fresh {@see self::recomputeStatusCounts()}
     * aggregate, because that aggregate is just a GROUP BY over the same final
     * status values. `total` is invariant under any real transition (one message
     * leaves a bucket and enters another), so it is preserved/backfilled rather
     * than incremented.
     *
     * Idempotency + ordering: a no-op transition (`$from === $to`, e.g. a
     * duplicate `delivered`) makes no change; an out-of-order/stale event only
     * ever deltas exactly the move the message field actually made, so counts
     * cannot drift from the aggregate. The read-modify-write runs inside a
     * transaction with a row lock so concurrent webhook workers mutating the same
     * campaign serialize instead of clobbering each other.
     *
     * @return array<string, int>
     */
    public function applyStatusCountDelta(?string $from, ?string $to): array
    {
        if ($from === $to) {
            return $this->status_counts ?? [];
        }

        $connection = $this->getConnection();

        return $connection->transaction(function () use ($connection, $from, $to): array {
            $supportsRowLock = $connection->getDriverName() !== 'sqlite';

            $query = static::query()->whereKey($this->getKey());

            if ($supportsRowLock) {
                $query->lockForUpdate();
            }

            $fresh = $query->first();

            if (! $fresh) {
                return $this->status_counts ?? [];
            }

            $counts = $fresh->status_counts ?? [];
            unset($counts['total']);

            if ($from !== null) {
                $counts[$from] = max(0, (int) ($counts[$from] ?? 0) - 1);

                if ($counts[$from] === 0) {
                    unset($counts[$from]);
                }
            }

            if ($to !== null) {
                $counts[$to] = (int) ($counts[$to] ?? 0) + 1;
            }

            $counts['total'] = array_sum($counts);

            $fresh->update(['status_counts' => $counts]);

            $this->setRawAttributes($fresh->getAttributes(), true);

            return $counts;
        });
    }
}
