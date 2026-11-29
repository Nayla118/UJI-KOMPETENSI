<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reports whether the queue is being drained.
 *
 * A missing worker is silent: jobs pile up in the `jobs` table and an approved
 * refund stays `processing` forever. This command makes that visible before it
 * matters, and `--strict` turns it into a deploy/healthcheck gate.
 */
class QueueStatusCommand extends Command
{
    protected $signature = 'travelo:queue-status
        {--json : Print the report as JSON}
        {--strict : Exit non-zero when jobs wait beyond the thresholds or a job failed}
        {--max-pending=25 : Highest number of waiting jobs allowed in strict mode}
        {--max-age=900 : Highest age, in seconds, of the oldest waiting job allowed in strict mode}';

    protected $description = 'Report pending and failed queue jobs so a stopped worker is noticed early';

    private const WORKER_HINT = 'php artisan queue:work --queue=refunds,default --tries=3';

    public function handle(): int
    {
        $connection = (string) config('queue.default');
        $driver = (string) config("queue.connections.{$connection}.driver", $connection);

        $report = [
            'connection' => $connection,
            'driver' => $driver,
            'checked' => false,
            'pending' => 0,
            'pending_by_queue' => [],
            'oldest_pending_age_seconds' => null,
            'failed' => 0,
            'latest_failed_at' => null,
            'problems' => [],
        ];

        if ($driver === 'database') {
            $report = $this->readDatabase($connection, $report);
        }

        $maxPending = max(0, (int) $this->option('max-pending'));
        $maxAge = max(0, (int) $this->option('max-age'));

        if ($report['checked']) {
            if ($report['pending'] > $maxPending) {
                $report['problems'][] = "{$report['pending']} job(s) waiting (limit {$maxPending}). Start a worker: ".self::WORKER_HINT;
            }

            if ($report['oldest_pending_age_seconds'] !== null
                && $report['oldest_pending_age_seconds'] > $maxAge) {
                $report['problems'][] = 'Oldest waiting job is '
                    .$this->humanAge($report['oldest_pending_age_seconds'])
                    ." old (limit {$this->humanAge($maxAge)}). Is the worker still running?";
            }

            if ($report['failed'] > 0) {
                $report['problems'][] = "{$report['failed']} failed job(s) need review: php artisan queue:failed";
            }
        }

        if ($this->option('json')) {
            $this->line((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->renderPlain($report);
        }

        if ($this->option('strict') && $report['problems'] !== []) {
            foreach ($report['problems'] as $problem) {
                $this->error($problem);
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, mixed>
     */
    private function readDatabase(string $connection, array $report): array
    {
        $jobsTable = (string) config("queue.connections.{$connection}.table", 'jobs');

        if (! Schema::hasTable($jobsTable)) {
            $report['problems'][] = "Queue table '{$jobsTable}' does not exist. Run: php artisan migrate";

            return $report;
        }

        $report['checked'] = true;

        $rows = DB::table($jobsTable)->select(['queue', 'created_at'])->get();

        $report['pending'] = $rows->count();
        $report['pending_by_queue'] = $rows
            ->groupBy(fn ($row) => (string) ($row->queue ?? 'default'))
            ->map(fn ($group) => $group->count())
            ->sortKeys()
            ->all();

        $oldest = $rows
            ->map(fn ($row) => $this->ageInSeconds($row->created_at))
            ->filter(fn ($age) => $age !== null)
            ->max();

        $report['oldest_pending_age_seconds'] = $oldest === null ? null : (int) $oldest;

        $failedTable = (string) config('queue.failed.table', 'failed_jobs');

        if (Schema::hasTable($failedTable)) {
            $report['failed'] = (int) DB::table($failedTable)->count();
            $report['latest_failed_at'] = DB::table($failedTable)->max('failed_at');
        } else {
            $report['problems'][] = "Failed jobs table '{$failedTable}' does not exist. Run: php artisan migrate";
        }

        return $report;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function renderPlain(array $report): void
    {
        $this->info('Queue status');
        $this->line("  Connection : {$report['connection']} ({$report['driver']})");

        if (! $report['checked']) {
            $this->line('  Pending    : not inspected (only the database driver is counted)');

            return;
        }

        $this->line("  Pending    : {$report['pending']}");

        foreach ($report['pending_by_queue'] as $queue => $count) {
            $this->line("               - {$queue}: {$count}");
        }

        $this->line('  Oldest     : '
            .($report['oldest_pending_age_seconds'] === null
                ? 'none waiting'
                : $this->humanAge($report['oldest_pending_age_seconds']).' old'));

        $this->line("  Failed     : {$report['failed']}"
            .($report['latest_failed_at'] ? " (last: {$report['latest_failed_at']})" : ''));

        $this->line('  Worker     : '.self::WORKER_HINT);

        if ($report['problems'] === []) {
            $this->info('  Result     : healthy');

            return;
        }

        foreach ($report['problems'] as $problem) {
            $this->warn("  Problem    : {$problem}");
        }
    }

    private function ageInSeconds(mixed $createdAt): ?int
    {
        if ($createdAt === null || $createdAt === '') {
            return null;
        }

        try {
            // The database queue stores Unix timestamps (integers), while a
            // custom table may store datetime strings; accept both.
            $created = is_numeric($createdAt)
                ? CarbonImmutable::createFromTimestamp((int) $createdAt)
                : CarbonImmutable::parse((string) $createdAt);

            return max(0, $created->diffInSeconds(CarbonImmutable::now()));
        } catch (\Throwable) {
            return null;
        }
    }

    private function humanAge(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds}s";
        }

        if ($seconds < 3600) {
            return intdiv($seconds, 60).'m';
        }

        if ($seconds < 86400) {
            return intdiv($seconds, 3600).'h';
        }

        return intdiv($seconds, 86400).'d';
    }
}
