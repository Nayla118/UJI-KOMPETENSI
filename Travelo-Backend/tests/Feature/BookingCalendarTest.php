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
 * The .ics calendar file puts the visit on the traveller's calendar with the
 * meeting point and operator, so the day-of details survive without the app.
 */
class BookingCalendarTest extends TestCase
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
            'name' => 'Bromo',
            'city' => 'Malang',
            'country' => 'Indonesia',
        ]);

        $this->package = TourPackage::create([
            'destination_id' => $destination->id,
            'title' => 'Bromo Sunrise',
            'price' => 500000,
            'child_price' => 300000,
            'visit_time' => '08:00 - 10:00',
            'meeting_point' => 'Penanjakan Gate',
            'operator_name' => 'Pak Budi',
            'operator_phone' => '+62 812 0000 1111',
            'duration_days' => 1,
            'max_people' => 10,
        ]);
    }

    private function paidBooking(?User $user = null): Booking
    {
        $owner = $user ?? $this->user;

        $booking = Booking::create([
            'user_id' => $owner->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(6)->toDateString(),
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

    public function test_the_calendar_file_has_the_visit_and_day_of_details(): void
    {
        $booking = $this->paidBooking();
        Sanctum::actingAs($this->user);

        $response = $this->get('/api/bookings/'.$booking->id.'/calendar.ics');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/calendar; charset=UTF-8');

        $body = $response->getContent();

        $this->assertStringContainsString('BEGIN:VCALENDAR', $body);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:'.$booking->booking_date->format('Ymd'), $body);
        $this->assertStringContainsString('DTEND;VALUE=DATE:'.$booking->booking_date->copy()->addDay()->format('Ymd'), $body);
        $this->assertStringContainsString('SUMMARY:Bromo Sunrise', $body);
        $this->assertStringContainsString('Penanjakan Gate', $body);
        $this->assertStringContainsString('Jam kunjungan: 08:00 - 10:00', $body);
        $this->assertStringContainsString('Operator: Pak Budi', $body);
        $this->assertStringContainsString('END:VCALENDAR', $body);
    }

    public function test_another_traveller_cannot_download_the_calendar(): void
    {
        $booking = $this->paidBooking();

        $other = User::create([
            'firebase_uid' => 'uid-'.uniqid(),
            'name' => 'Other',
            'email' => 'other-'.uniqid().'@example.com',
        ]);

        Sanctum::actingAs($other);

        $this->get('/api/bookings/'.$booking->id.'/calendar.ics')->assertNotFound();
    }

    public function test_an_unpaid_booking_has_no_calendar(): void
    {
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(6)->toDateString(),
            'people_count' => 1,
            'total_price' => 500000,
            'payment_status' => 'pending',
            'booking_status' => 'pending',
        ]);

        Sanctum::actingAs($this->user);

        $this->get('/api/bookings/'.$booking->id.'/calendar.ics')->assertStatus(409);
    }

    public function test_commas_and_semicolons_are_escaped(): void
    {
        $this->package->update([
            'title' => 'Bromo, Sunrise; Tour',
            'meeting_point' => 'Gate A, Terminal 1',
        ]);

        $booking = $this->paidBooking();
        Sanctum::actingAs($this->user);

        $body = $this->get('/api/bookings/'.$booking->id.'/calendar.ics')->getContent();

        $this->assertStringContainsString('SUMMARY:Bromo\\, Sunrise\\; Tour', $body);
        $this->assertStringContainsString('Gate A\\, Terminal 1', $body);
    }
}
