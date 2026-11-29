<?php

namespace Tests\Feature;

use App\Mail\BookingPaidMail;
use App\Mail\BookingRescheduledMail;
use App\Mail\RefundCompletedMail;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\BookingChangeService;
use App\Services\MidtransService;
use App\Services\TicketService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Transactional email for travellers.
 *
 * Every message is queued and best-effort: it must never change a payment, a
 * date change, or a refund, and a replayed webhook must not mail twice.
 */
class TravelerEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $admin;

    private TourPackage $package;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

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
    }

    private function booking(string $paymentStatus = 'paid', string $bookingStatus = 'confirmed'): Booking
    {
        return Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(10)->toDateString(),
            'people_count' => 2,
            'total_price' => 2000000,
            'payment_status' => $paymentStatus,
            'booking_status' => $bookingStatus,
        ]);
    }

    private function settle(Booking $booking): void
    {
        $notification = [
            'order_id' => 'BOOKING-'.$booking->id.'-20240101000000-1234',
            'transaction_id' => 'txn-'.uniqid(),
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'gross_amount' => (string) (int) $booking->total_price,
            'status_code' => '200',
        ];

        app(MidtransService::class)->syncBookingPaymentStatus($booking, $notification);
    }

    private function approvedCancellation(Booking $booking): BookingChangeRequest
    {
        return BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $this->user->id,
            'type' => BookingChangeRequest::TYPE_CANCELLATION,
            'status' => BookingChangeRequest::STATUS_APPROVED,
            'original_booking_date' => $booking->booking_date?->toDateString(),
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
            'refund_status' => BookingChangeRequest::REFUND_PENDING,
            'refund_percentage' => 50,
            'refund_amount' => 1000000,
        ]);
    }

    // ---------- Receipt ----------

    public function test_a_settled_payment_queues_one_receipt_email(): void
    {
        $booking = $this->booking('pending', 'pending');

        $this->settle($booking);

        Mail::assertQueued(BookingPaidMail::class, function (BookingPaidMail $mail) {
            return $mail->hasTo($this->user->email);
        });
        Mail::assertQueuedCount(1);
    }

    public function test_the_receipt_email_is_not_queued_twice_for_a_replayed_webhook(): void
    {
        $booking = $this->booking('pending', 'pending');

        $this->settle($booking);
        $this->settle($booking);

        Mail::assertQueuedCount(1);
    }

    public function test_the_receipt_contains_the_reference_date_and_amount(): void
    {
        $booking = $this->booking('pending', 'pending');
        $this->settle($booking);

        Mail::assertQueued(BookingPaidMail::class, function (BookingPaidMail $mail) use ($booking) {
            $html = $mail->render();

            return str_contains($html, 'TRV-')
                && str_contains($html, 'Bali Trip')
                && str_contains($html, 'IDR 2.000.000')
                && str_contains($html, $booking->booking_date->format('d M Y'));
        });
    }

    public function test_the_receipt_does_not_leak_a_ticket_token(): void
    {
        $booking = $this->booking('pending', 'pending');
        $this->settle($booking);

        Mail::assertQueued(BookingPaidMail::class, function (BookingPaidMail $mail) use ($booking) {
            $html = $mail->render();
            $reference = app(TicketService::class)->reference($booking);

            // The reference label may appear, but never the signed token that
            // starts with it (reference + '.' + signature) or a manual code.
            return str_contains($html, $reference)
                && ! str_contains($html, $reference.'.')
                && preg_match('/TRV-\d{6}-[A-Z0-9]{4}/', $html) !== 1;
        });
    }

    public function test_the_email_renders_in_indonesian_too(): void
    {
        $this->app->setLocale('id');

        $booking = $this->booking('pending', 'pending');
        $this->settle($booking);

        Mail::assertQueued(BookingPaidMail::class, function (BookingPaidMail $mail) {
            $html = $mail->render();

            return str_contains($html, 'Booking dikonfirmasi')
                && str_contains($html, 'Total dibayar');
        });
    }

    public function test_emails_are_silenced_when_notifications_are_disabled(): void
    {
        config(['travelo.email.notifications' => false]);

        $this->settle($this->booking('pending', 'pending'));

        Mail::assertNotQueued(BookingPaidMail::class);
        Mail::assertNothingQueued();
    }

    public function test_a_user_without_a_usable_address_is_skipped_safely(): void
    {
        $this->user->forceFill(['email' => ''])->save();

        $booking = $this->booking('pending', 'pending');
        $this->settle($booking);

        $this->assertSame('paid', $booking->fresh()->payment_status);
        Mail::assertNothingQueued();
    }

    // ---------- Date change ----------

    public function test_an_approved_date_change_sends_a_reschedule_email_with_the_new_date(): void
    {
        $booking = $this->booking();
        $newDate = now()->addDays(20)->toDateString();

        $change = BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $this->user->id,
            'type' => BookingChangeRequest::TYPE_RESCHEDULE,
            'status' => BookingChangeRequest::STATUS_PENDING,
            'original_booking_date' => $booking->booking_date?->toDateString(),
            'requested_date' => $newDate,
            'reason' => 'Work trip moved',
        ]);

        $result = app(BookingChangeService::class)->approve($change, $this->admin, 'Seats confirmed');

        $this->assertTrue($result['ok']);

        Mail::assertQueued(BookingRescheduledMail::class, function (BookingRescheduledMail $mail) use ($newDate) {
            $html = $mail->render();

            return $mail->hasTo($this->user->email)
                && str_contains($html, Carbon::parse($newDate)->format('d M Y'))
                && str_contains($html, 're-issued');
        });
    }

    public function test_a_rejected_date_change_sends_no_email(): void
    {
        $booking = $this->booking();

        $change = BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $this->user->id,
            'type' => BookingChangeRequest::TYPE_RESCHEDULE,
            'status' => BookingChangeRequest::STATUS_PENDING,
            'original_booking_date' => $booking->booking_date?->toDateString(),
            'requested_date' => now()->addDays(20)->toDateString(),
        ]);

        app(BookingChangeService::class)->reject($change, $this->admin, 'No guide available');

        Mail::assertNotQueued(BookingRescheduledMail::class);
    }

    // ---------- Refund ----------

    public function test_marking_a_refund_as_sent_emails_the_traveller(): void
    {
        $booking = $this->booking();
        $change = $this->approvedCancellation($booking);

        app(BookingChangeService::class)->markRefunded(
            $change,
            $this->admin,
            'Transferred via BCA',
            'BCA-REF-9911'
        );

        Mail::assertQueued(RefundCompletedMail::class, function (RefundCompletedMail $mail) {
            $html = $mail->render();

            return $mail->hasTo($this->user->email)
                && str_contains($html, 'IDR 1.000.000')
                && str_contains($html, 'BCA-REF-9911');
        });
    }

    public function test_the_refund_email_is_not_sent_for_a_zero_refund(): void
    {
        $booking = $this->booking();
        $change = $this->approvedCancellation($booking);
        $change->forceFill(['refund_amount' => 0])->save();

        $result = app(BookingChangeService::class)->markRefunded($change, $this->admin, 'No money moved');

        $this->assertFalse($result['ok']);
        Mail::assertNotQueued(RefundCompletedMail::class);
    }

    public function test_paid_booking_payment_rows_are_untouched_by_email_failures(): void
    {
        config(['travelo.email.notifications' => true]);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $booking = $this->booking('pending', 'pending');
        $this->settle($booking);

        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->assertSame('confirmed', $booking->fresh()->booking_status);
        $this->assertSame('paid', Payment::where('booking_id', $booking->id)->value('payment_status'));
    }
}
