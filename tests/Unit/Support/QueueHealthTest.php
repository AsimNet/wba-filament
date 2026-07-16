<?php

namespace Asimnet\WbaFilament\Tests\Unit\Support;

use Asimnet\WbaFilament\Support\QueueHealth;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QueueHealthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(QueueHealth::CACHE_KEY);
    }

    protected function useDatabaseQueue(): void
    {
        config()->set('queue.default', 'database');
        config()->set('queue.connections.database', [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
        ]);

        if (! Schema::hasTable('jobs')) {
            Schema::create('jobs', function ($table) {
                $table->bigIncrements('id');
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }
    }

    protected function insertJob(string $queue, int $ageSeconds, ?int $reservedAt = null): void
    {
        DB::table('jobs')->insert([
            'queue' => $queue,
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => $reservedAt,
            'available_at' => now()->subSeconds($ageSeconds)->getTimestamp(),
            'created_at' => now()->subSeconds($ageSeconds)->getTimestamp(),
        ]);
    }

    public function test_returns_unknown_for_sync_driver(): void
    {
        config()->set('queue.default', 'sync');

        $this->assertSame(QueueHealth::UNKNOWN, QueueHealth::check());
    }

    public function test_returns_unknown_for_redis_driver(): void
    {
        config()->set('queue.default', 'redis');
        config()->set('queue.connections.redis', ['driver' => 'redis']);

        $this->assertSame(QueueHealth::UNKNOWN, QueueHealth::check());
    }

    public function test_returns_unknown_when_jobs_table_is_missing(): void
    {
        config()->set('queue.default', 'database');
        config()->set('queue.connections.database', [
            'driver' => 'database',
            'table' => 'jobs',
        ]);

        $this->assertSame(QueueHealth::UNKNOWN, QueueHealth::check());
    }

    public function test_returns_healthy_when_no_pending_jobs(): void
    {
        $this->useDatabaseQueue();

        $this->assertSame(QueueHealth::HEALTHY, QueueHealth::check());
    }

    public function test_returns_healthy_when_pending_jobs_are_fresh(): void
    {
        $this->useDatabaseQueue();
        $this->insertJob('default', 10);
        $this->insertJob('whatsapp', 30);

        $this->assertSame(QueueHealth::HEALTHY, QueueHealth::check());
    }

    public function test_returns_stale_when_webhook_queue_job_is_old(): void
    {
        $this->useDatabaseQueue();
        $this->insertJob('default', 300);

        $this->assertSame(QueueHealth::STALE, QueueHealth::check());
    }

    public function test_returns_stale_when_send_queue_job_is_old(): void
    {
        $this->useDatabaseQueue();
        $this->insertJob('whatsapp', 300);

        $this->assertSame(QueueHealth::STALE, QueueHealth::check());
    }

    public function test_ignores_old_jobs_on_unrelated_queues(): void
    {
        $this->useDatabaseQueue();
        $this->insertJob('emails', 300);

        $this->assertSame(QueueHealth::HEALTHY, QueueHealth::check());
    }

    public function test_ignores_old_jobs_already_reserved_by_a_worker(): void
    {
        $this->useDatabaseQueue();
        $this->insertJob('default', 300, reservedAt: now()->getTimestamp());

        $this->assertSame(QueueHealth::HEALTHY, QueueHealth::check());
    }

    public function test_respects_custom_wba_queue_connection(): void
    {
        $this->useDatabaseQueue();
        config()->set('queue.default', 'sync');
        config()->set('wba.queue.connection', 'database');
        $this->insertJob('default', 300);

        $this->assertSame(QueueHealth::STALE, QueueHealth::check());
    }

    public function test_respects_configured_webhook_queue_name(): void
    {
        $this->useDatabaseQueue();
        config()->set('wba.webhook.queue', 'wba-webhooks');
        $this->insertJob('wba-webhooks', 300);
        $this->insertJob('default', 300);

        $this->assertSame(QueueHealth::STALE, QueueHealth::check());
    }

    public function test_is_stale_only_for_stale_state(): void
    {
        $this->useDatabaseQueue();

        $this->assertFalse(QueueHealth::isStale());

        Cache::forget(QueueHealth::CACHE_KEY);
        $this->insertJob('default', 300);

        $this->assertTrue(QueueHealth::isStale());
    }

    public function test_status_is_cached(): void
    {
        $this->useDatabaseQueue();

        $this->assertSame(QueueHealth::HEALTHY, QueueHealth::status());

        // A stale job appears, but the cached status is still returned.
        $this->insertJob('default', 300);
        $this->assertSame(QueueHealth::HEALTHY, QueueHealth::status());

        Cache::forget(QueueHealth::CACHE_KEY);
        $this->assertSame(QueueHealth::STALE, QueueHealth::status());
    }

    public function test_default_webhook_delay_is_zero(): void
    {
        $config = require __DIR__.'/../../../config/wba.php';

        $this->assertSame(0, $config['webhook']['delay']);
    }
}
