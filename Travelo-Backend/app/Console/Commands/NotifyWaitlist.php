<?php

namespace App\Console\Commands;

use App\Models\WaitlistEntry;
use App\Services\AvailabilityService;
use App\Services\PushNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tell travellers on the waitlist that their date has room again.
 *
 * Seats are released from several paths (cancellation, payment expiry,
 * reschedule approval, a raised capacity), so this sweep checks the real
 * remaining seats instead of hooking every release path. Notification is
 * best-effort: the entry is marked notified even when push is not configured,
 * because the traveller can also see it in the app.
 */
class NotifyWaitlist extends Command
{
    protected $signature = 'travelo:notify-waitlist
        {--dry-run : Report who would be notified without changing anything}
        {--limit=100 : Maximum entries to process per run}';

    protected $description = 'Notify waitlisted travellers when their date has enough seats again';

    public function handle(AvailabilityService $availability, PushNotificationService $push): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(1, (int) $this->option('limit'));

        $entries = WaitlistEntry::query()
            ->with(['user:id,name', 'tourPackage:id,title,destination_id,max_people'])
            ->where('status', WaitlistEntry::STATUS_WAITING)
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->limit($limit)
            ->get();

        $notified = 0;
        $skipped = 0;

        foreach ($entries as $entry) {
            if ($entry->tourPackage === null) {
                $skipped++;

                continue;
            }

            $state = $availability->forDate(
                $entry->tourPackage,
                $entry->date->toDateString(),
                (int) $entry->people_count
            );

            if (! $state['available']) {
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $this->line(sprintf(
                    '[dry-run] would notify user %d for %s on %s (%d people)',
                    $entry->user_id,
                    $entry->tourPackage->title,
                    $entry->date->toDateString(),
                    (int) $entry->people_count
                ));
                $notified++;

                continue;
            }

            DB::transaction(function () use ($entry) {
                $entry->forceFill([
                    'status' => WaitlistEntry::STATUS_NOTIFIED,
                    'notified_at' => now(),
                ])->save();
            });

            if ($entry->user !== null) {
                $push->sendToUser(
                    $entry->user,
                    'Seats are available again',
                    sprintf(
                        '%s on %s now has room for %d traveller(s). Book before it fills again.',
                        $entry->tourPackage->title,
                        $entry->date->toDateString(),
                        (int) $entry->people_count
                    ),
                    [
                        'type' => 'waitlist_available',
                        'tour_package_id' => (string) $entry->tour_package_id,
                        'date' => $entry->date->toDateString(),
                    ]
                );
            }

            $notified++;
        }

        $this->info(sprintf(
            '%s%d waitlist entr%s notified, %d still waiting.',
            $dryRun ? '[dry-run] ' : '',
            $notified,
            $notified === 1 ? 'y' : 'ies',
            $skipped
        ));

        return self::SUCCESS;
    }
}
