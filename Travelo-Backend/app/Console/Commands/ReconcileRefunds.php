<?php

namespace App\Console\Commands;

use App\Services\RefundReconciliationService;
use Illuminate\Console\Command;

class ReconcileRefunds extends Command
{
    protected $signature = 'travelo:reconcile-refunds
        {--min-age=15 : Only inspect refunds untouched for this many minutes}
        {--limit=25 : Highest number of refunds to inspect per run}
        {--dry-run : Report what would change without writing anything}';

    protected $description = 'Ask Midtrans for the status of refunds stuck in processing or failed, and resolve them';

    public function handle(RefundReconciliationService $refunds): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $result = $refunds->reconcileDue(
            (int) $this->option('min-age'),
            (int) $this->option('limit'),
            $dryRun
        );

        $this->info(
            'Refunds checked: '.$result['checked']
            .'; reconciled: '.$result['refunded']
            .'; marked failed: '.$result['failed']
            .'; skipped: '.$result['skipped']
            .($dryRun ? ' (dry run: nothing written)' : '').'.'
        );

        return self::SUCCESS;
    }
}
