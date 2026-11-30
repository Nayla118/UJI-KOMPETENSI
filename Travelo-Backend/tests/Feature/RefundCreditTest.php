<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\RefundCredit;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\BookingChangeService;
use App\Services\RefundCreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\FakesSnapGateway;
use Tests\TestCase;

/**
 * Travel credit: issued at 100% when the traveller chooses credit instead of a
 * transfer, spendable on any booking, restored when that booking is cancelled
 * or expires, and expired after the configured months.
 */
class RefundCreditTest extends TestCase
{
    use FakesSnapGateway;
    use RefreshDatabase;

    private User $user;

    private User $admin;

    private TourPackage $package;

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
            'title' => 'Bali Escape',
            'price' => 500000,
            'duration_days' => 2,
            'max_people' => 10,
        ]);
    }

    private function paidBooking(int $daysAhead = 10): Booking
    {
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays($daysAhead)->toDateString(),
            'people_count' => 2,
            'adult_count' => 2,
            'subtotal_amount' => 1000000,
            'total_price' => 1000000,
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
            'amount' => 1000000,
            'paid_at' => now(),
        ]);

        return $booking;
    }

    private function creditFor(float $amount = 1000000): RefundCredit
    {
        return app(RefundCreditService::class)->issue(
            $this->user,
            $amount,
            note: 'Test credit'
        );
    }

    public function test_an_approved_credit_refund_is_issued_at_full_value(): void
    {
        // Tomorrow's trip would only pay 50% as a transfer, but credit pays 100%.
        $booking = $this->paidBooking(1);
        $service = app(BookingChangeService::class);

        $request = $service->request(
            $booking,
            $this->user,
            'Change of plans',
            BookingChangeRequest::TYPE_CANCELLATION,
            null,
            BookingChangeRequest::REFUND_METHOD_CREDIT
        );

        $this->assertTrue($request['ok']);

        $result = $service->approve($request['request'], $this->admin);

        $this->assertTrue($result['ok']);

        $change = $request['request']->fresh();
        $this->assertSame(BookingChangeRequest::REFUND_REFUNDED, $change->refund_status);
        $this->assertSame(100, $change->refund_percentage);
        $this->assertNotNull($change->refunded_at);
        $this->assertNotNull($change->refund_reference);

        $credit = RefundCredit::query()->where('change_request_id', $change->id)->sole();
        $this->assertEquals(1000000, (float) $credit->amount);
        $this->assertEquals(1000000, (float) $credit->remaining_amount);
        $this->assertSame(RefundCredit::STATUS_ACTIVE, $credit->status);
        $this->assertTrue($credit->expires_at->between(
            now()->addMonths(6)->subDay(),
            now()->addMonths(6)->addDay()
        ));

        $this->assertEquals(1000000, app(RefundCreditService::class)->balance($this->user));
    }

    public function test_credit_can_pay_for_a_new_booking(): void
    {
        $this->creditFor(300000);

        $this->fakeSnapToken();
        Sanctum::actingAs($this->user);

        $this->postJson('/api/bookings', [
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(9)->toDateString(),
            'people_count' => 1,
            'adult_count' => 1,
            'use_credit' => true,
        ])->assertStatus(201);

        $booking = Booking::query()->where('user_id', $this->user->id)->sole();

        $this->assertEquals(300000, (float) $booking->credit_amount);
        $this->assertEquals(200000, (float) $booking->total_price);
        $this->assertEquals(0, app(RefundCreditService::class)->balance($this->user));
    }

    public function test_credit_larger_than_the_booking_leaves_a_balance(): void
    {
        $this->creditFor(800000);

        $this->fakeSnapToken();
        Sanctum::actingAs($this->user);

        $this->postJson('/api/bookings', [
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(9)->toDateString(),
            'people_count' => 1,
            'adult_count' => 1,
            'use_credit' => true,
        ])->assertStatus(201);

        $booking = Booking::query()->where('user_id', $this->user->id)->sole();

        $this->assertEquals(500000, (float) $booking->credit_amount);
        $this->assertEquals(0, (float) $booking->total_price);
        $this->assertEquals(300000, app(RefundCreditService::class)->balance($this->user));
    }

    public function test_credit_and_a_promo_code_cannot_be_combined(): void
    {
        $this->creditFor(500000);

        Sanctum::actingAs($this->user);

        $this->postJson('/api/bookings', [
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(9)->toDateString(),
            'people_count' => 1,
            'promo_code' => 'ANYCODE',
            'use_credit' => true,
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->assertDatabaseCount('bookings', 0);
        $this->assertEquals(500000, app(RefundCreditService::class)->balance($this->user));
    }

    public function test_expiring_an_unpaid_booking_returns_the_credit(): void
    {
        $this->creditFor(500000);

        $this->fakeSnapToken();
        Sanctum::actingAs($this->user);

        $this->postJson('/api/bookings', [
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(9)->toDateString(),
            'people_count' => 1,
            'use_credit' => true,
        ])->assertStatus(201);

        $booking = Booking::query()->where('user_id', $this->user->id)->sole();
        $this->assertEquals(0, app(RefundCreditService::class)->balance($this->user));

        $booking->update(['payment_expires_at' => now()->subMinute()]);

        $this->artisan('travelo:expire-unpaid-bookings')->assertExitCode(0);

        $this->assertSame('cancelled', $booking->fresh()->booking_status);
        $this->assertEquals(500000, app(RefundCreditService::class)->balance($this->user));
    }

    public function test_the_balance_endpoint_lists_active_credit(): void
    {
        $credit = $this->creditFor(250000);

        Sanctum::actingAs($this->user);

        $this->getJson('/api/credits')
            ->assertOk()
            ->assertJsonPath('data.balance', 250000)
            ->assertJsonPath('data.credits.0.code', $credit->code)
            ->assertJsonPath('data.valid_months', 6);
    }

    public function test_stale_credit_is_expired_by_the_command(): void
    {
        $credit = $this->creditFor(250000);
        $credit->forceFill(['expires_at' => now()->subDay()])->save();

        $this->artisan('travelo:expire-credits')->assertExitCode(0);

        $this->assertSame(RefundCredit::STATUS_EXPIRED, $credit->fresh()->status);
        $this->assertEquals(0, app(RefundCreditService::class)->balance($this->user));
    }

    public function test_cancelling_a_credit_paid_booking_restores_the_credit(): void
    {
        $this->creditFor(1000000);

        $this->fakeSnapToken();
        Sanctum::actingAs($this->user);

        $this->postJson('/api/bookings', [
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(9)->toDateString(),
            'people_count' => 1,
            'use_credit' => true,
        ])->assertStatus(201);

        $booking = Booking::query()->where('user_id', $this->user->id)->sole();
        $this->assertEquals(500000, (float) $booking->credit_amount);

        // The booking was fully paid with credit, so no gateway cash exists.
        $booking->update([
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        Payment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'midtrans_order_id' => 'BOOKING-'.$booking->id.'-credit',
                'midtrans_transaction_id' => 'txn-'.uniqid(),
                'payment_method' => 'credit',
                'payment_status' => 'paid',
                'transaction_status' => 'settlement',
                'amount' => 0,
                'paid_at' => now(),
            ]
        );

        $service = app(BookingChangeService::class);
        $request = $service->request(
            $booking,
            $this->user,
            'Cancel',
            BookingChangeRequest::TYPE_CANCELLATION,
            null,
            BookingChangeRequest::REFUND_METHOD_CREDIT
        );

        $this->assertTrue($service->approve($request['request'], $this->admin)['ok']);

        // The 500.000 spent on the booking is restored; the cash refund is
        // zero because the booking was paid entirely with credit.
        $this->assertEquals(1000000, app(RefundCreditService::class)->balance($this->user));
    }
}
