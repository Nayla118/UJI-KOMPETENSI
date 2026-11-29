<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * A stopped queue worker must be visible without reading the database by hand.
 * These tests pin the counts, the thresholds, and the exit code used by a
 * deploy healthcheck (--strict).
 */
class QueueStatusTest extends TestCase
{
    use RefreshDatabase;

    private function pushJob(string $queue = 'default', ?string $createdAt = null): void
    {
        DB::table('jobs')->insert([
            'queue' => $queue,
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->getTimestamp(),
            'created_at' => $createdAt === null
                ? now()->getTimestamp()
                : now()->subSeconds((int) $createdAt)->getTimestamp(),
        ]);
    }

    private function failJob(): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'refunds',
            'payload' => '{}',
            'exception' => 'RuntimeException: boom',
            'failed_at' => now(),
        ]);
    }

    public function test_an_idle_queue_is_reported_as_healthy(): void
    {
        config(['queue.default' => 'database']);

        $this->artisan('travelo:queue-status', ['--strict' => true])
            ->expectsOutputToContain('Pending    : 0')
            ->expectsOutputToContain('healthy')
            ->assertExitCode(0);
    }

    public function test_pending_jobs_are_counted_per_queue(): void
    {
        config(['queue.default' => 'database']);

        $this->pushJob('refunds');
        $this->pushJob('refunds');
        $this->pushJob('default');

        $this->artisan('travelo:queue-status', ['--json' => true])->assertExitCode(0);

        $report = $this->report();

        $this->assertSame(3, $report['pending']);
        $this->assertSame(['default' => 1, 'refunds' => 2], $report['pending_by_queue']);
        $this->assertSame(0, $report['failed']);
    }

    /**
     * @return array<string, mixed>
     */
    private function report(): array
    {
        Artisan::call('travelo:queue-status', ['--json' => true]);

        $decoded = json_decode((string) Artisan::output(), true);

        return is_array($decoded) ? $decoded : [];
    }

    public function test_strict_mode_fails_when_the_backlog_exceeds_the_limit(): void
    {
        config(['queue.default' => 'database']);

        $this->pushJob('refunds');
        $this->pushJob('refunds');

        $this->artisan('travelo:queue-status', [
            '--strict' => true,
            '--max-pending' => 1,
        ])
            ->expectsOutputToContain('2 job(s) waiting (limit 1)')
            ->assertExitCode(1);
    }

    public function test_strict_mode_fails_when_the_oldest_job_is_too_old(): void
    {
        config(['queue.default' => 'database']);

        $this->pushJob('refunds', createdAt: '600');

        $this->artisan('travelo:queue-status', [
            '--strict' => true,
            '--max-age' => 60,
        ])
            ->expectsOutputToContain('Oldest waiting job is 10m old')
            ->assertExitCode(1);
    }

    public function test_strict_mode_fails_when_a_job_failed(): void
    {
        config(['queue.default' => 'database']);

        $this->failJob();

        $this->artisan('travelo:queue-status', [
            '--strict' => true,
        ])
            ->expectsOutputToContain('1 failed job(s) need review')
            ->assertExitCode(1);
    }

    public function test_the_report_is_informational_without_strict_mode(): void
    {
        config(['queue.default' => 'database']);

        $this->pushJob('refunds');
        $this->failJob();

        $this->artisan('travelo:queue-status', ['--max-pending' => 0])
            ->expectsOutputToContain('Problem    :')
            ->assertExitCode(0);
    }

    public function test_a_non_database_driver_is_reported_without_counting(): void
    {
        config(['queue.default' => 'sync']);

        $this->artisan('travelo:queue-status', ['--strict' => true])
            ->expectsOutputToContain('not inspected')
            ->assertExitCode(0);
    }
}
