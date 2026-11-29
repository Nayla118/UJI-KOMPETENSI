<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/**
 * The three scheduled commands release seats, purge expired identity
 * documents, and remind travellers. Losing one of them is silent (nothing
 * fails, the work simply stops), so the registration itself is pinned here.
 */
class SchedulerTest extends TestCase
{
    private function find(string $needle): ?Event
    {
        foreach (app(Schedule::class)->events() as $event) {
            // The registered command string includes the PHP binary and
            // "artisan", so match the artisan command name only.
            if (str_contains((string) $event->command, $needle)) {
                return $event;
            }
        }

        return null;
    }

    public function test_the_overdue_payment_sweep_runs_every_minute_without_overlapping(): void
    {
        $event = $this->find('travelo:expire-unpaid-bookings');

        $this->assertNotNull($event, 'expire-unpaid-bookings is not scheduled');
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping, 'the sweep must not stack runs');
    }

    public function test_identity_documents_are_purged_daily(): void
    {
        $event = $this->find('travelo:purge-identity-documents');

        $this->assertNotNull($event, 'purge-identity-documents is not scheduled');
        $this->assertSame('0 2 * * *', $event->expression);
    }

    public function test_trip_reminders_are_sent_every_morning(): void
    {
        $event = $this->find('travelo:send-trip-reminders');

        $this->assertNotNull($event, 'send-trip-reminders is not scheduled');
        $this->assertSame('0 9 * * *', $event->expression);
    }

    public function test_stuck_refunds_are_reconciled_every_half_hour(): void
    {
        $event = $this->find('travelo:reconcile-refunds');

        $this->assertNotNull($event, 'reconcile-refunds is not scheduled');
        $this->assertSame('*/30 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping, 'reconciliation must not stack runs');
    }
}
