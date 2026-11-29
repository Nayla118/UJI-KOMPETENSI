<?php

namespace Tests\Feature;

use App\Mail\BookingPaidMail;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The receipt email carries a real PDF invoice so the traveller keeps an
 * offline record. A rendering failure must fall back to an email without the
 * attachment instead of losing the receipt entirely.
 */
class InvoiceEmailAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private TourPackage $package;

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
            'title' => 'Bali Escape',
            'price' => 500000,
            'duration_days' => 2,
            'max_people' => 10,
        ]);
    }

    private function booking(string $paymentStatus = 'paid'): Booking
    {
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(7)->toDateString(),
            'people_count' => 2,
            'adult_count' => 2,
            'subtotal_amount' => 1000000,
            'total_price' => 1000000,
            'payment_status' => $paymentStatus,
            'booking_status' => $paymentStatus === 'paid' ? 'confirmed' : 'pending',
        ]);

        if ($paymentStatus === 'paid') {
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
        }

        return $booking->fresh(['tourPackage.destination', 'payment', 'user']);
    }

    public function test_a_paid_receipt_attaches_the_pdf_invoice(): void
    {
        $booking = $this->booking();

        $attachments = (new BookingPaidMail($booking))->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame('application/pdf', $attachments[0]->mime);
        $this->assertStringContainsString('invoice-INV-', $attachments[0]->as);
        $this->assertStringEndsWith('.pdf', $attachments[0]->as);
    }

    public function test_an_unpaid_booking_is_not_attached(): void
    {
        $booking = $this->booking('pending');

        $this->assertCount(0, (new BookingPaidMail($booking))->attachments());
    }
}
