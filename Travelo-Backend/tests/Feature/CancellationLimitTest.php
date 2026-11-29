<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\BookingChangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Business rule from the owner: one account may cancel at most three times per
 * calendar year. Rejected requests do not consume the quota, and date changes
 * are not limited.
 */
class CancellationLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private TourPackage $package;

    protected function setUp(): void
    {
        parent::setUp();

        config(['travelo.refund.max_cancellations_per_year' => 3]);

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
            'max_people' => 10,
        ]);
    }

    private function paidBooking(): Booking
    {
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(10)->toDateString(),
            'people_count' => 1,
            'adult_count' => 1,
            'subtotal_amount' => 500000,
            'total_price' => 500000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'midtrans_order_id' => 'BOOKING-'.$booking->id.'-20260101000000-1234',
            'midtrans_transaction_id' => 'txn-'.uniqid(),
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'transaction_status' => 'settlement',
            'amount' => 500000,
            'paid_at' => now(),
        ]);

        return $booking;
    }

    private function cancel(Booking $booking): array
    {
        return app(BookingChangeService::class)->request(
            $booking,
            $this->user,
            'Change of plans'
        );
    }

    public function test_three_cancellations_per_year_are_allowed_and_the_fourth_is_refused(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $result = $this->cancel($this->paidBooking());
            $this->assertTrue($result['ok'], 'cancellation '.($i + 1).' should be allowed');
        }

        $fourth = $this->cancel($this->paidBooking());

        $this->assertFalse($fourth['ok']);
        $this->assertSame('cancellation_limit', $fourth['code']);
        $this->assertStringContainsString('3 per year', $fourth['message']);
    }

    public function test_rejected_cancellations_do_not_consume_the_quota(): void
    {
        $booking = $this->paidBooking();

        BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $this->user->id,
            'type' => BookingChangeRequest::TYPE_CANCELLATION,
            'status' => BookingChangeRequest::STATUS_REJECTED,
            'original_booking_date' => $booking->booking_date->toDateString(),
            'reason' => 'old request',
        ]);

        $result = $this->cancel($this->paidBooking());

        $this->assertTrue($result['ok']);
    }

    public function test_requests_from_a_previous_year_do_not_count(): void
    {
        $booking = $this->paidBooking();
        $lastYear = now()->subYear()->startOfYear()->addMonth();

        BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $this->user->id,
            'type' => BookingChangeRequest::TYPE_CANCELLATION,
            'status' => BookingChangeRequest::STATUS_APPROVED,
            'original_booking_date' => $booking->booking_date->toDateString(),
            'reason' => 'last year',
            'created_at' => $lastYear,
            'updated_at' => $lastYear,
        ]);

        $result = $this->cancel($this->paidBooking());

        $this->assertTrue($result['ok']);
    }

    public function test_date_changes_are_not_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $result = $this->cancel($this->paidBooking());
            $this->assertTrue($result['ok']);
        }

        $booking = $this->paidBooking();
        $result = app(BookingChangeService::class)->request(
            $booking,
            $this->user,
            'Move my trip',
            BookingChangeRequest::TYPE_RESCHEDULE,
            now()->addDays(20)->toDateString()
        );

        $this->assertTrue($result['ok'], 'reschedule must not be blocked by the cancellation cap');
    }

    public function test_the_cap_can_be_disabled(): void
    {
        config(['travelo.refund.max_cancellations_per_year' => 0]);

        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue($this->cancel($this->paidBooking())['ok']);
        }
    }
}
