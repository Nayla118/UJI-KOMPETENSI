<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Role access matrix.
 *
 * The legacy `owner` role no longer exists. Managers manage every
 * destination/package/booking, while gate_staff is scoped to the regions in
 * user_regions. This file replaces the old owner-isolation expectations.
 */
class OwnerAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $managerA;

    private User $managerB;

    private User $gateStaff;

    private User $traveller;

    private Destination $destA;

    private Destination $destB;

    private TourPackage $pkgA;

    private TourPackage $pkgB;

    private Booking $bookingA;

    private Booking $bookingB;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = $this->makeUser(User::ROLE_ADMIN, 'admin');
        $this->managerA = $this->makeUser(User::ROLE_MANAGER, 'manager-a');
        $this->managerB = $this->makeUser(User::ROLE_MANAGER, 'manager-b');
        $this->gateStaff = $this->makeUser(User::ROLE_GATE_STAFF, 'gate');
        $this->traveller = $this->makeUser(User::ROLE_TRAVELLER, 'traveller');

        $this->destA = Destination::create([
            'name' => 'Destinasi A',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'category' => 'pantai',
            'region' => 'DKI Jakarta',
        ]);
        $this->destB = Destination::create([
            'name' => 'Destinasi B',
            'city' => 'Bandung',
            'country' => 'Indonesia',
            'category' => 'gunung',
            'region' => 'Jawa Barat',
        ]);

        DB::table('user_regions')->insert([
            'user_id' => $this->gateStaff->id,
            'region' => 'DKI Jakarta',
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->pkgA = TourPackage::create([
            'destination_id' => $this->destA->id,
            'title' => 'Paket A',
            'price' => 500000,
            'duration_days' => 1,
            'max_people' => 5,
        ]);
        $this->pkgB = TourPackage::create([
            'destination_id' => $this->destB->id,
            'title' => 'Paket B',
            'price' => 700000,
            'duration_days' => 2,
            'max_people' => 5,
        ]);

        $this->bookingA = Booking::create([
            'user_id' => $this->traveller->id,
            'tour_package_id' => $this->pkgA->id,
            'booking_date' => now()->toDateString(),
            'people_count' => 2,
            'subtotal_amount' => 1000000,
            'discount_amount' => 0,
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);
        $this->bookingB = Booking::create([
            'user_id' => $this->traveller->id,
            'tour_package_id' => $this->pkgB->id,
            'booking_date' => now()->toDateString(),
            'people_count' => 3,
            'subtotal_amount' => 2100000,
            'discount_amount' => 0,
            'total_price' => 2100000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);
    }

    private function makeUser(string $role, string $suffix): User
    {
        return User::create([
            'firebase_uid' => 'uid-owner-'.$suffix.'-'.uniqid(),
            'name' => ucfirst($suffix),
            'email' => $suffix.'-'.uniqid().'@example.com',
            'role' => $role,
            'is_active' => true,
            'password' => bcrypt('password'),
        ]);
    }

    /** ---------- Login ---------- */
    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $this->post('/admin/login', [
            'email' => $this->admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_manager_login_redirects_to_admin_dashboard(): void
    {
        $this->post('/admin/login', [
            'email' => $this->managerA->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_traveller_cannot_login_to_web_panel(): void
    {
        $this->post('/admin/login', [
            'email' => $this->traveller->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_inactive_manager_cannot_login(): void
    {
        $this->managerA->update(['is_active' => false]);

        $this->post('/admin/login', [
            'email' => $this->managerA->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    /** ---------- Legacy /owner prefix ---------- */
    public function test_legacy_owner_prefix_redirects_manager_to_admin_dashboard(): void
    {
        $this->actingAs($this->managerA)
            ->get('/owner/destinations')
            ->assertRedirect(route('admin.dashboard'));
    }

    /** ---------- Manager: all destinations, packages, bookings ---------- */
    public function test_manager_sees_all_destinations(): void
    {
        $this->actingAs($this->managerA)
            ->get('/admin/destinations')
            ->assertOk()
            ->assertSee('Destinasi A')
            ->assertSee('Destinasi B');
    }

    public function test_manager_can_access_any_destination(): void
    {
        $this->actingAs($this->managerB)
            ->get("/admin/destinations/{$this->destA->id}")
            ->assertOk();
    }

    public function test_manager_sees_all_bookings(): void
    {
        $this->actingAs($this->managerA)
            ->get('/admin/bookings')
            ->assertOk()
            ->assertSee('Paket A')
            ->assertSee('Paket B');
    }

    public function test_manager_can_access_any_booking(): void
    {
        $this->actingAs($this->managerA)
            ->get("/admin/bookings/{$this->bookingB->id}")
            ->assertOk();
    }

    /** ---------- Scanner is gate_staff only ---------- */
    public function test_manager_cannot_open_the_scanner(): void
    {
        $this->actingAs($this->managerA)
            ->get('/admin/scanner')
            ->assertForbidden();
    }

    public function test_gate_staff_can_open_the_staff_scanner_for_own_region(): void
    {
        $this->actingAs($this->gateStaff)
            ->get('/staff/scanner')
            ->assertOk()
            ->assertSee('Destinasi A')
            ->assertDontSee('Destinasi B');
    }

    public function test_traveller_cannot_access_scanner(): void
    {
        $this->actingAs($this->traveller);

        $this->get('/staff/scanner')->assertForbidden();
        $this->get('/admin/scanner')->assertForbidden();
    }

    /** ---------- CSV export ---------- */
    public function test_manager_can_export_bookings_and_reports(): void
    {
        $this->actingAs($this->managerA);

        $this->get('/admin/export/bookings')
            ->assertOk()
            ->assertHeaderContains('Content-Type', 'text/csv');

        $this->get('/admin/reports/export')
            ->assertOk()
            ->assertHeaderContains('Content-Type', 'text/csv');
    }

    public function test_gate_staff_cannot_export_financial_data(): void
    {
        $this->actingAs($this->gateStaff);

        $this->get('/admin/export/bookings')->assertForbidden();
        $this->get('/admin/reports/export')->assertForbidden();
    }

    public function test_admin_can_export_bookings(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/export/bookings')
            ->assertOk()
            ->assertHeaderContains('Content-Type', 'text/csv');
    }
}
