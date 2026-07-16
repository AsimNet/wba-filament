<?php

declare(strict_types=1);

namespace Asimnet\WbaFilament\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Best-effort detection of a missing queue worker.
 *
 * Webhook payloads are acknowledged with a 200 and then processed on the
 * queue. Without a running worker the inbox silently stays empty while jobs
 * pile up. This helper inspects the `jobs` table (database driver only) and
 * reports whether pending jobs on the WBA queues look abandoned.
 */
class QueueHealth
{
    public const HEALTHY = 'healthy';

    public const STALE = 'stale';

    public const UNKNOWN = 'unknown';

    /**
     * Pending jobs older than this (seconds) mean the worker looks dead.
     */
    public const STALE_AFTER_SECONDS = 120;

    /**
     * How long (seconds) to cache the check, to avoid a DB query per poll.
     */
    public const CACHE_SECONDS = 30;

    public const CACHE_KEY = 'wba:queue-health';

    /**
     * Cached tri-state status: healthy | stale | unknown. Never throws.
     */
    public static function status(): string
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): string => self::check());
        } catch (Throwable) {
            // Cache store misconfigured — fall back to the uncached check.
            return self::check();
        }
    }

    /**
     * Whether the "queue worker not running" warning should be shown.
     */
    public static function isStale(): bool
    {
        return self::status() === self::STALE;
    }

    /**
     * Uncached tri-state check. Only the database queue driver can be
     * inspected; anything else (sync, redis, sqs, missing table, any
     * exception) yields "unknown".
     */
    public static function check(): string
    {
        try {
            $connection = config('wba.queue.connection') ?: config('queue.default');

            if (! is_string($connection) || $connection === '') {
                return self::UNKNOWN;
            }

            $driver = config("queue.connections.{$connection}.driver");

            if ($driver !== 'database') {
                return self::UNKNOWN;
            }

            $table = config("queue.connections.{$connection}.table", 'jobs');
            $database = config("queue.connections.{$connection}.connection");

            $queues = array_values(array_unique(array_filter([
                config('wba.webhook.queue', 'default'),
                config('wba.queue.queue', 'whatsapp'),
                'wba-bulk',
            ], fn ($queue) => is_string($queue) && $queue !== '')));

            $threshold = now()->subSeconds(self::STALE_AFTER_SECONDS)->getTimestamp();

            $hasAbandonedJobs = DB::connection($database)
                ->table($table)
                ->whereIn('queue', $queues)
                ->whereNull('reserved_at')
                ->where('available_at', '<=', $threshold)
                ->exists();

            return $hasAbandonedJobs ? self::STALE : self::HEALTHY;
        } catch (Throwable) {
            return self::UNKNOWN;
        }
    }
}
