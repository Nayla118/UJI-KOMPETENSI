<?php

namespace Tests\Feature;

use App\Mail\BookingPaidMail;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Day-of trip information (visit time, meeting point, operator contact).
 *
 * Travellers ask "where do I meet, when, and who do I call" on the day itself,
 * so the data has to reach the package page, the invoice/e-ticket, and the
 * confirmation email — and older packages without it must keep rendering.
 */
class TripInfoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'firebase_uid' => 'admin-'.uniqid(),
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->destination = Destination::create([
            'name' => 'Bromo',
            'city' => 'Malang',
            'country' => 'Indonesia',
        ]);
    }

    private function tripInfo(): array
    {
        return [
            'visit_time' => '08:00 - 10:00',
            'meeting_point' => 'Penanjakan Viewpoint Gate',
            'operator_name' => 'Pak Budi',
            'operator_phone' => '+62 812 3456 7890',
        ];
    }

    private function createPackage(array $overrides = []): TourPackage
    {
        return TourPackage::create(array_merge([
            'destination_id' => $this->destination->id,
            'title' => 'Bromo Sunrise',
            'price' => 500000,
            'duration_days' => 1,
            'max_people' => 10,
        ], $overrides));
    }

    public function test_admin_can_store_trip_info_when_creating_a_package(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.tour-packages.store'), array_merge([
            'destination_id' => $this->destination->id,
            'title' => 'Bromo Midnight',
            'price' => 450000,
            'duration_days' => 1,
            'max_people' => 8,
        ], $this->tripInfo()))->assertRedirect();

        $this->assertDatabaseHas('tour_packages', [
            'title' => 'Bromo Midnight',
            'visit_time' => '08:00 - 10:00',
            'meeting_point' => 'Penanjakan Viewpoint Gate',
            'operator_name' => 'Pak Budi',
            'operator_phone' => '+62 812 3456 7890',
        ]);
    }

    public function test_admin_can_update_and_clear_trip_info(): void
    {
        $package = $this->createPackage($this->tripInfo());

        $this->actingAs($this->admin);

        $this->put(route('admin.tour-packages.update', $package), [
            'destination_id' => $this->destination->id,
            'title' => $package->title,
            'price' => 500000,
            'duration_days' => 1,
            'max_people' => 10,
            'visit_time' => '06:00',
            'operator_name' => '',
        ])->assertRedirect();

        $package->refresh();

        $this->assertSame('06:00', $package->visit_time);
        $this->assertNull($package->operator_name);
        // Untouched fields stay as they were.
        $this->assertSame('Penanjakan Viewpoint Gate', $package->meeting_point);
    }

    public function test_trip_info_is_length_validated(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.tour-packages.store'), array_merge([
            'destination_id' => $this->destination->id,
            'title' => 'Too long',
            'price' => 100000,
            'duration_days' => 1,
            'max_people' => 2,
        ], [
            'visit_time' => str_repeat('x', 51),
            'operator_phone' => str_repeat('9', 51),
        ]))->assertSessionHasErrors(['visit_time', 'operator_phone']);

        $this->assertDatabaseMissing('tour_packages', ['title' => 'Too long']);
    }

    public function test_the_public_package_endpoint_returns_trip_info(): void
    {
        $package = $this->createPackage($this->tripInfo());

        $this->getJson('/api/tour-packages/'.$package->id)
            ->assertOk()
            ->assertJsonPath('data.visit_time', '08:00 - 10:00')
            ->assertJsonPath('data.meeting_point', 'Penanjakan Viewpoint Gate')
            ->assertJsonPath('data.operator_name', 'Pak Budi')
            ->assertJsonPath('data.operator_phone', '+62 812 3456 7890');
    }

    public function test_the_invoice_and_e_ticket_show_trip_info(): void
    {
        $package = $this->createPackage($this->tripInfo());
        $booking = $this->paidBooking($package);

        $html = app(InvoiceService::class)->renderHtml($booking);

        $this->assertStringContainsString('Jam kunjungan', $html);
        $this->assertStringContainsString('08:00 - 10:00', $html);
        $this->assertStringContainsString('Titik kumpul', $html);
        $this->assertStringContainsString('Penanjakan Viewpoint Gate', $html);
        $this->assertStringContainsString('Pak Budi', $html);
        $this->assertStringContainsString('+62 812 3456 7890', $html);
    }

    public function test_the_receipt_email_carries_trip_info(): void
    {
        Mail::fake();

        $package = $this->createPackage($this->tripInfo());
        $booking = $this->paidBooking($package);

        $html = (new BookingPaidMail($booking))->render();

        $this->assertStringContainsString('08:00 - 10:00', $html);
        $this->assertStringContainsString('Penanjakan Viewpoint Gate', $html);
        $this->assertStringContainsString('Pak Budi', $html);
    }

    public function test_packages_without_trip_info_still_render(): void
    {
        $package = $this->createPackage();
        $booking = $this->paidBooking($package);

        $html = app(InvoiceService::class)->renderHtml($booking);

        $this->assertStringNotContainsString('Jam kunjungan', $html);
        $this->assertStringNotContainsString('Titik kumpul', $html);
        $this->assertStringContainsString('Bromo Sunrise', $html);
    }

    private function paidBooking(TourPackage $package): Booking
    {
        $user = User::create([
            'firebase_uid' => 'uid-'.uniqid(),
            'name' => 'Traveller',
            'email' => 'traveller-'.uniqid().'@example.com',
        ]);

        $booking = Booking::create([
            'user_id' => $user->id,
            'tour_package_id' => $package->id,
            'booking_date' => now()->addDays(3)->toDateString(),
            'people_count' => 2,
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

        return $booking->fresh(['tourPackage.destination', 'payment', 'user', 'visitors']);
    }
}
