<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\TourPackageDateAvailability;
use App\Models\User;
use App\Services\BookingChangeService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A date change is a request that an admin approves.
 *
 * Until approval the booking keeps its original date. Approval needs free
 * seats on the target date, bumps the ticket version (so every QR issued for
 * the old date stops working), and never moves money.
 */
class RescheduleRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $admin;

    private TourPackage $package;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'firebase_uid' => 'uid-'.uniqid(),
            'name' => 'Traveller',
            'email' => 'traveller-'.uniqid().'@example.com',
        ]);

        $this->admin = User::create([
            'firebase_uid' => 'admin-'.uniqid(),
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        $destination = Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
        ]);

        $this->package = TourPackage::create([
            'destination_id' => $destination->id,
            'title' => 'Bali Trip',
            'price' => 1000000,
            'duration_days' => 3,
            'max_people' => 10,
        ]);

        $this->booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => $this->date(10),
            'people_count' => 2,
            'total_price' => 2000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);
    }

    private function date(int $days): string
    {
        return now()->addDays($days)->toDateString();
    }

    private function submit(array $payload)
    {
        Sanctum::actingAs($this->user);

        return $this->postJson("/api/bookings/{$this->booking->id}/change-requests", $payload);
    }

    private function approve(BookingChangeRequest $change)
    {
        return $this->actingAs($this->admin)
            ->patch(route('admin.change-requests.approve', $change), [
                'admin_note' => 'Approved by test',
            ]);
    }

    // ---------- Submission ----------

    public function test_traveller_can_request_a_date_change_without_moving_the_booking(): void
    {
        $target = $this->date(20);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $target,
            'reason' => 'Work trip moved',
        ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'reschedule')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.requested_date', $target);

        $change = BookingChangeRequest::query()->firstOrFail();

        $this->assertSame($target, $change->requested_date?->toDateString());
        $this->assertSame($this->date(10), $change->original_booking_date?->toDateString());

        // Requesting alone must not move anything.
        $this->assertSame($this->date(10), $this->booking->fresh()->booking_date->toDateString());
        $this->assertSame(1, (int) $this->booking->fresh()->ticket_version);

        $this->assertDatabaseHas('activity_logs', [
            'description' => 'Booking reschedule requested',
            'subject_id' => $this->booking->id,
        ]);
    }

    public function test_a_date_change_requires_a_target_date(): void
    {
        $this->submit(['type' => 'reschedule'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('requested_date');

        $this->assertDatabaseCount('booking_change_requests', 0);
    }

    public function test_the_new_date_must_differ_from_the_current_date(): void
    {
        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(10),
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'same_date');
    }

    public function test_the_new_date_must_respect_the_minimum_notice_window(): void
    {
        config(['travelo.reschedule.min_days_before' => 2]);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(1),
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'too_soon');
    }

    public function test_the_new_date_cannot_be_beyond_the_booking_window(): void
    {
        config(['travelo.reschedule.max_days_ahead' => 90]);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(200),
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'too_far');
    }

    public function test_a_full_date_cannot_be_requested(): void
    {
        TourPackageDateAvailability::create([
            'tour_package_id' => $this->package->id,
            'date' => $this->date(20),
            'capacity' => 1,
        ]);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'full');
    }

    public function test_a_closed_date_cannot_be_requested(): void
    {
        TourPackageDateAvailability::create([
            'tour_package_id' => $this->package->id,
            'date' => $this->date(20),
            'capacity' => 10,
            'is_closed' => true,
        ]);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'closed');
    }

    public function test_unpaid_booking_cannot_request_a_date_change(): void
    {
        $this->booking->update([
            'payment_status' => 'pending',
            'booking_status' => 'pending',
        ]);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'not_paid');
    }

    public function test_a_used_ticket_cannot_be_rescheduled(): void
    {
        $this->booking->update(['ticket_status' => Booking::TICKET_USED]);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'ticket_finished');
    }

    // ---------- Approval / rejection ----------

    public function test_admin_approval_moves_the_booking_and_keeps_the_payment(): void
    {
        $target = $this->date(20);

        $this->submit(['type' => 'reschedule', 'requested_date' => $target])->assertStatus(201);
        $change = BookingChangeRequest::query()->firstOrFail();

        $this->approve($change)->assertRedirect();

        $booking = $this->booking->fresh();
        $change->refresh();

        $this->assertSame($target, $booking->booking_date->toDateString());
        $this->assertSame('confirmed', $booking->booking_status);
        $this->assertSame('paid', $booking->payment_status);
        $this->assertSame(2, (int) $booking->ticket_version);

        $this->assertSame(BookingChangeRequest::STATUS_APPROVED, $change->status);
        $this->assertSame(BookingChangeRequest::REFUND_NOT_APPLICABLE, $change->refund_status);
        $this->assertNull($change->refund_amount);
        $this->assertSame($this->admin->id, $change->reviewed_by);

        $this->assertDatabaseHas('activity_logs', [
            'description' => 'Booking rescheduled by approved request',
            'subject_id' => $booking->id,
        ]);
    }

    public function test_approving_a_date_change_invalidates_the_previous_ticket(): void
    {
        $tickets = app(TicketService::class);
        $oldToken = $tickets->issue($this->booking)['token'];
        $oldPayload = $tickets->verifyToken($oldToken);

        $this->assertNotNull($oldPayload);

        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])->assertStatus(201);

        $this->approve(BookingChangeRequest::query()->firstOrFail())->assertRedirect();

        $evaluation = $tickets->evaluate($this->booking->fresh(), $oldPayload);

        $this->assertFalse($evaluation['authentic']);
        $this->assertSame(TicketService::REASON_INVALID_TOKEN, $evaluation['reason']);
    }

    public function test_approval_fails_when_the_new_date_filled_up_after_the_request(): void
    {
        $target = $this->date(20);

        $this->submit(['type' => 'reschedule', 'requested_date' => $target])->assertStatus(201);
        $change = BookingChangeRequest::query()->firstOrFail();

        // Someone else takes every remaining seat while the request waits.
        Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => $target,
            'people_count' => 9,
            'total_price' => 9000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        $this->approve($change)->assertSessionHasErrors('change_request');

        $this->assertSame($this->date(10), $this->booking->fresh()->booking_date->toDateString());
        $this->assertSame(BookingChangeRequest::STATUS_PENDING, $change->fresh()->status);
        $this->assertSame(1, (int) $this->booking->fresh()->ticket_version);
    }

    public function test_approval_fails_when_the_new_date_has_passed(): void
    {
        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])->assertStatus(201);

        $change = BookingChangeRequest::query()->firstOrFail();
        $change->forceFill(['requested_date' => $this->date(-1)])->save();

        $this->approve($change)->assertSessionHasErrors('change_request');

        $this->assertSame($this->date(10), $this->booking->fresh()->booking_date->toDateString());
    }

    public function test_rejection_keeps_the_original_date(): void
    {
        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])->assertStatus(201);

        $change = BookingChangeRequest::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->patch(route('admin.change-requests.reject', $change), [
                'admin_note' => 'No seats with the requested guide.',
            ])
            ->assertRedirect();

        $change->refresh();

        $this->assertSame(BookingChangeRequest::STATUS_REJECTED, $change->status);
        $this->assertSame($this->date(10), $this->booking->fresh()->booking_date->toDateString());
        $this->assertSame(1, (int) $this->booking->fresh()->ticket_version);
    }

    public function test_a_reschedule_cannot_be_marked_as_refunded(): void
    {
        $this->submit([
            'type' => 'reschedule',
            'requested_date' => $this->date(20),
        ])->assertStatus(201);

        $change = BookingChangeRequest::query()->firstOrFail();
        $this->approve($change)->assertRedirect();

        $result = app(BookingChangeService::class)->markRefunded(
            $change->fresh(),
            $this->admin,
            'Not a refund'
        );

        $this->assertFalse($result['ok']);
        $this->assertSame('not_refundable', $result['code']);
    }
}
