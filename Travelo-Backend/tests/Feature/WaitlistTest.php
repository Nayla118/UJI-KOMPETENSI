<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\FakesSnapGateway;
use Tests\TestCase;

/**
 * Waitlist for full dates: joining never reserves a seat, the sweep only
 * notifies when real capacity is free again, and an actual booking converts
 * the entry so nobody keeps getting notified.
 */
class WaitlistTest extends TestCase
{
    use FakesSnapGateway;
    use RefreshDatabase;

    private User $user;

    private TourPackage $package;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'firebase_uid' => 'uid-'.uniqid(),
            'name' => 'Traveller',
            'email' => 'traveller-'.uniqid().'@example.com',
        ]);

        $destination = Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
        ]);

        $this->package = TourPackage::create([
            'destination_id' => $destination->id,
            'title' => 'Bali Trip',
            'price' => 500000,
            'duration_days' => 2,
            'max_people' => 2,
        ]);

        $this->date = now()->addDays(5)->toDateString();
    }

    private function fillDate(): void
    {
        Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => $this->date,
            'people_count' => 2,
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);
    }

    public function test_a_traveller_can_join_the_waitlist_for_a_full_date(): void
    {
        $this->fillDate();
        Sanctum::actingAs($this->user);

        $this->postJson('/api/waitlist', [
            'tour_package_id' => $this->package->id,
            'date' => $this->date,
            'people_count' => 1,
        ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', WaitlistEntry::STATUS_WAITING);

        $this->assertDatabaseHas('waitlist_entries', [
            'tour_package_id' => $this->package->id,
            'user_id' => $this->user->id,
            'status' => WaitlistEntry::STATUS_WAITING,
        ]);
    }

    public function test_joining_an_available_date_is_rejected(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/waitlist', [
            'tour_package_id' => $this->package->id,
            'date' => $this->date,
            'people_count' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'available');

        $this->assertDatabaseCount('waitlist_entries', 0);
    }

    public function test_rejoining_updates_the_party_size_instead_of_duplicating(): void
    {
        $this->fillDate();
        Sanctum::actingAs($this->user);

        foreach ([1, 2] as $people) {
            $this->postJson('/api/waitlist', [
                'tour_package_id' => $this->package->id,
                'date' => $this->date,
                'people_count' => $people,
            ])->assertStatus(201);
        }

        $this->assertDatabaseCount('waitlist_entries', 1);
        $this->assertSame(2, (int) WaitlistEntry::sole()->people_count);
    }

    public function test_a_traveller_can_cancel_their_entry(): void
    {
        $this->fillDate();
        Sanctum::actingAs($this->user);

        $id = $this->postJson('/api/waitlist', [
            'tour_package_id' => $this->package->id,
            'date' => $this->date,
            'people_count' => 1,
        ])->json('data.id');

        $this->deleteJson('/api/waitlist/'.$id)->assertOk();

        $this->assertSame(
            WaitlistEntry::STATUS_CANCELLED,
            WaitlistEntry::find($id)->status
        );
    }

    public function test_the_sweep_notifies_once_seats_are_free_and_skips_full_dates(): void
    {
        $this->fillDate();

        $entry = WaitlistEntry::create([
            'tour_package_id' => $this->package->id,
            'user_id' => $this->user->id,
            'date' => $this->date,
            'people_count' => 1,
            'status' => WaitlistEntry::STATUS_WAITING,
        ]);

        // Still full: nothing happens.
        $this->artisan('travelo:notify-waitlist')->assertExitCode(0);
        $this->assertSame(WaitlistEntry::STATUS_WAITING, $entry->fresh()->status);
        $this->assertNull($entry->fresh()->notified_at);

        // Release the seats by cancelling the booking.
        Booking::query()->update(['booking_status' => 'cancelled']);

        $this->artisan('travelo:notify-waitlist')->assertExitCode(0);

        $entry->refresh();
        $this->assertSame(WaitlistEntry::STATUS_NOTIFIED, $entry->status);
        $this->assertNotNull($entry->notified_at);
    }

    public function test_the_dry_run_changes_nothing(): void
    {
        $this->fillDate();

        $entry = WaitlistEntry::create([
            'tour_package_id' => $this->package->id,
            'user_id' => $this->user->id,
            'date' => $this->date,
            'people_count' => 1,
            'status' => WaitlistEntry::STATUS_WAITING,
        ]);

        Booking::query()->update(['booking_status' => 'cancelled']);

        $this->artisan('travelo:notify-waitlist', ['--dry-run' => true])
            ->expectsOutputToContain('would notify')
            ->assertExitCode(0);

        $this->assertSame(WaitlistEntry::STATUS_WAITING, $entry->fresh()->status);
        $this->assertNull($entry->fresh()->notified_at);
    }

    public function test_booking_the_date_converts_the_entry(): void
    {
        $this->fillDate();
        $this->fakeSnapToken();
        Sanctum::actingAs($this->user);

        $entry = WaitlistEntry::create([
            'tour_package_id' => $this->package->id,
            'user_id' => $this->user->id,
            'date' => $this->date,
            'people_count' => 1,
            'status' => WaitlistEntry::STATUS_WAITING,
        ]);

        // Free one seat so the booking can be created.
        Booking::query()->update(['booking_status' => 'cancelled']);

        $this->postJson('/api/bookings', [
            'tour_package_id' => $this->package->id,
            'booking_date' => $this->date,
            'people_count' => 1,
        ])->assertStatus(201);

        $this->assertSame(WaitlistEntry::STATUS_CONVERTED, $entry->fresh()->status);
    }

    public function test_the_waitlist_is_scheduled(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'travelo:notify-waitlist'));

        $this->assertNotNull($event, 'notify-waitlist is not scheduled');
        $this->assertSame('*/15 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_the_endpoint_lists_only_active_entries(): void
    {
        $entry = WaitlistEntry::create([
            'tour_package_id' => $this->package->id,
            'user_id' => $this->user->id,
            'date' => $this->date,
            'people_count' => 1,
            'status' => WaitlistEntry::STATUS_WAITING,
        ]);

        WaitlistEntry::create([
            'tour_package_id' => $this->package->id,
            'user_id' => $this->user->id,
            'date' => now()->addDays(9)->toDateString(),
            'people_count' => 1,
            'status' => WaitlistEntry::STATUS_CANCELLED,
        ]);

        Sanctum::actingAs($this->user);

        $this->getJson('/api/waitlist')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $entry->id)
            ->assertJsonPath('data.0.tour_package_title', 'Bali Trip');
    }
}
