<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The PDF invoice is a real binary document rendered from the same template as
 * the HTML invoice, so download and print output cannot drift apart.
 */
class InvoicePdfTest extends TestCase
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

    private function paidBooking(): Booking
    {
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(8)->toDateString(),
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

    public function test_a_paid_booking_downloads_a_real_pdf(): void
    {
        $booking = $this->paidBooking();
        Sanctum::actingAs($this->user);

        $response = $this->get('/api/bookings/'.$booking->id.'/invoice.pdf');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        $body = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $body);
        $this->assertStringContainsString('invoice-', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_another_traveller_cannot_download_the_pdf(): void
    {
        $booking = $this->paidBooking();

        $other = User::create([
            'firebase_uid' => 'uid-'.uniqid(),
            'name' => 'Other',
            'email' => 'other-'.uniqid().'@example.com',
        ]);

        Sanctum::actingAs($other);

        $this->get('/api/bookings/'.$booking->id.'/invoice.pdf')->assertNotFound();
    }

    public function test_an_unpaid_booking_has_no_pdf(): void
    {
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(8)->toDateString(),
            'people_count' => 1,
            'total_price' => 500000,
            'payment_status' => 'pending',
            'booking_status' => 'pending',
        ]);

        Sanctum::actingAs($this->user);

        $this->get('/api/bookings/'.$booking->id.'/invoice.pdf')->assertStatus(409);
    }
}
