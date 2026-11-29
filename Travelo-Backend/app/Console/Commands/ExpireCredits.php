<?php

namespace App\Console\Commands;

use App\Services\RefundCreditService;
use Illuminate\Console\Command;

/**
 * Expire travel credit that passed its validity window. Expired credit is kept
 * for history but can no longer be spent.
 */
class ExpireCredits extends Command
{
    protected $signature = 'travelo:expire-credits';

    protected $description = 'Mark expired travel credit as expired';

    public function handle(RefundCreditService $credits): int
    {
        $expired = $credits->expireStale();

        $this->info("Travel credit expired: {$expired}.");

        return self::SUCCESS;
    }
}
