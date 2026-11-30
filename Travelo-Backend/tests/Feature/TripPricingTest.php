<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PromoCode;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PromoService;
use App\Services\TripPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\FakesSnapGateway;
use Tests\TestCase;

/**
 * Party pricing: adults pay the package price, children use the optional child
 * rate (falling back to the adult price) and infants are free unless a rate is
 * configured. people_count stays the quota-consuming total.
 */
class TripPricingTest extends TestCase
{
    use FakesSnapGateway;
    use RefreshDatabase;

    private User $user;

    private Destination $destination;

    private TourPackage $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'firebase_uid' => 'uid-'.uniqid(),
            'name' => 'Traveller',
            'email' => 'traveller-'.uniqid().'@example.com',
        ]);

        $this->destination = Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
        ]);

        $this->package = TourPackage::create([
            'destination_id' => $this->destination->id,
            'title' => 'Bali Family',
            'price' => 500000,
            'child_price' => 300000,
            'infant_price' => 0,
            'duration_days' => 2,
            'max_people' => 10,
        ]);
    }

    private function date(): string
    {
        return now()->addDays(3)->toDateString();
    }

    private function book(array $payload)
    {
        // A successful booking asks Snap for a token; keep it off the network.
        $this->fakeSnapToken();
        Sanctum::actingAs($this->user);

        return $this->postJson('/api/bookings', array_merge([
            'tour_package_id' => $this->package->id,
            'booking_date' => $this->date(),
        ], $payload));
    }

    public function test_the_split_drives_the_total(): void
    {
        $this->book([
            'people_count' => 4,
            'adult_count' => 2,
            'child_count' => 1,
            'infant_count' => 1,
        ])->assertStatus(201)->assertJsonPath('success', true);

        $booking = Booking::query()->where('user_id', $this->user->id)->sole();

        // 2 x 500.000 + 1 x 300.000 + 1 x 0
        $this->assertEquals(1300000, (float) $booking->total_price);
        $this->assertSame(2, (int) $booking->adult_count);
        $this->assertSame(1, (int) $booking->child_count);
        $this->assertSame(1, (int) $booking->infant_count);
        $this->assertSame(4, (int) $booking->people_count);
    }

    public function test_no_split_keeps_the_old_all_adult_price(): void
    {
        $this->book(['people_count' => 3])->assertStatus(201);

        $booking = Booking::query()->where('user_id', $this->user->id)->sole();

        $this->assertEquals(1500000, (float) $booking->total_price);
        $this->assertSame(3, (int) $booking->adult_count);
        $this->assertSame(0, (int) $booking->child_count);
    }

    public function test_a_split_that_does_not_add_up_is_rejected(): void
    {
        $this->book([
            'people_count' => 4,
            'adult_count' => 2,
            'child_count' => 1,
            'infant_count' => 0,
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_at_least_one_adult_is_required(): void
    {
        $this->book([
            'people_count' => 2,
            'adult_count' => 0,
            'child_count' => 2,
            'infant_count' => 0,
        ])->assertStatus(422);
    }

    public function test_children_fall_back_to_the_adult_price_when_no_rate_is_set(): void
    {
        $this->package->update(['child_price' => null, 'infant_price' => null]);

        $pricing = app(TripPricingService::class);

        $this->assertEquals(500000, $pricing->unitPrices($this->package)['child']);
        $this->assertEquals(0, $pricing->unitPrices($this->package)['infant']);
        $this->assertEquals(1000000, $pricing->subtotal($this->package, 1, 1, 0));
        $this->assertEquals(500000, $pricing->subtotal($this->package, 1, 0, 1));
    }

    public function test_infant_rate_is_charged_when_configured(): void
    {
        $this->package->update(['infant_price' => 50000]);

        $this->assertEquals(550000, app(TripPricingService::class)
            ->subtotal($this->package, 1, 0, 1));
    }

    public function test_promos_apply_to_the_tiered_subtotal(): void
    {
        $promo = PromoCode::create([
            'code' => 'FAMILY10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'is_active' => true,
        ]);

        $promos = app(PromoService::class);

        $this->assertEquals(1300000, $promos->subtotal($this->package, 4, 2, 1, 1));

        $result = $promos->validate('FAMILY10', $this->user, $this->package, 4, $this->date(), false, 2, 1, 1);

        $this->assertTrue($result['ok']);
        $this->assertEquals(1300000, $result['subtotal']);
        $this->assertEquals(130000, $result['discount']);
        $this->assertSame($promo->id, $result['promo']->id);
    }

    public function test_the_invoice_breaks_down_the_party(): void
    {
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => $this->date(),
            'people_count' => 3,
            'adult_count' => 1,
            'child_count' => 1,
            'infant_count' => 1,
            'subtotal_amount' => 800000,
            'total_price' => 800000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        $html = app(InvoiceService::class)->renderHtml($booking);

        $this->assertStringContainsString('Dewasa', $html);
        $this->assertStringContainsString('Anak', $html);
        $this->assertStringContainsString('Bayi', $html);
        $this->assertStringContainsString('1 x Rp 500.000', $html);
        $this->assertStringContainsString('1 x Rp 300.000', $html);
    }

    public function test_legacy_bookings_without_counts_price_as_before(): void
    {
        // Old rows were backfilled to adult_count = people_count by the
        // migration; the invoice must not invent a child line.
        $booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => $this->date(),
            'people_count' => 2,
            'adult_count' => 2,
            'subtotal_amount' => 1000000,
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        $html = app(InvoiceService::class)->renderHtml($booking);

        $this->assertStringContainsString('2 x Rp 500.000', $html);
        $this->assertStringNotContainsString('Anak', $html);
    }
}
