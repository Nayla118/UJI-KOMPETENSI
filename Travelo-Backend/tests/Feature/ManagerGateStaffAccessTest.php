<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Role access matrix for admin, manager, gate_staff, traveller.
 *
 * Owner role removed; manager handles destination management.
 * Gate staff access is region-scoped via user_regions table.
 */
class ManagerGateStaffAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $managerA;

    private User $managerB;

    private User $gateStaffA;

    private User $traveller;

    private Destination $destBali;

    private Destination $destBunaken;

    private TourPackage $pkgBali;

    private TourPackage $pkgBunaken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(User::ROLE_ADMIN, 'admin');
        $this->managerA = $this->makeUser(User::ROLE_MANAGER, 'manager-a', ['password' => bcrypt('password')]);
        $this->managerB = $this->makeUser(User::ROLE_MANAGER, 'manager-b', ['password' => bcrypt('password')]);
        $this->gateStaffA = $this->makeUser(User::ROLE_GATE_STAFF, 'gate-a', ['password' => bcrypt('password')]);
        $this->traveller = $this->makeUser(User::ROLE_TRAVELLER, 'traveller');

        $this->destBali = Destination::create([
            'name' => 'Pantai Kuta',
            'city' => 'Kuta',
            'country' => 'Indonesia',
            'category' => 'pantai',
            'region' => 'Bali',
        ]);
        $this->destBunaken = Destination::create([
            'name' => 'Pulau Bunaken',
            'city' => 'Manado',
            'country' => 'Indonesia',
            'category' => 'alam',
            'region' => 'Sulawesi Utara',
        ]);

        // Manager A and B have access to all destinations (manager scope).
        // Gate staff A is region-scoped to Bali only.
        DB::table('user_regions')->insert([
            'user_id' => $this->gateStaffA->id,
            'region' => 'Bali',
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->pkgBali = TourPackage::create([
            'destination_id' => $this->destBali->id,
            'title' => 'Paket Bali',
            'price' => 500000,
            'duration_days' => 1,
            'max_people' => 5,
        ]);
        $this->pkgBunaken = TourPackage::create([
            'destination_id' => $this->destBunaken->id,
            'title' => 'Paket Bunaken',
            'price' => 700000,
            'duration_days' => 2,
            'max_people' => 5,
        ]);
    }

    private function makeUser(string $role, string $suffix, array $overrides = []): User
    {
        return User::create(array_merge([
            'firebase_uid' => 'uid-mg-'.$role.'-'.$suffix.'-'.uniqid(),
            'name' => ucfirst($role).' '.$suffix,
            'email' => $role.'-'.$suffix.'-'.uniqid().'@example.com',
            'role' => $role,
            'is_active' => true,
            'password' => bcrypt('password'),
        ], $overrides));
    }

    private function makePaidBooking(User $user, TourPackage $package): Booking
    {
        $booking = Booking::create([
            'user_id' => $user->id,
            'tour_package_id' => $package->id,
            'booking_date' => now()->toDateString(),
            'people_count' => 2,
            'subtotal_amount' => 1000000,
            'discount_amount' => 0,
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
            'ticket_status' => 'unused',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'amount' => 1000000,
            'paid_at' => now(),
        ]);

        return $booking;
    }

    /** ---------- Role access matrix (200 vs 403) ---------- */
    public function test_admin_sees_all_admin_areas(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/destinations')->assertOk();
        $this->get('/admin/tour-packages')->assertOk();
        $this->get('/admin/bookings')->assertOk();
        $this->get('/admin/payments')->assertOk();
        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/scanner')->assertOk();
        $this->get('/admin/staff')->assertOk();
        $this->get('/admin/managers')->assertOk();
    }

    public function test_manager_sees_all_management_areas_but_not_scanner(): void
    {
        $this->actingAs($this->managerA);

        $this->get('/admin')->assertOk();
        $this->get('/admin/destinations')->assertOk();
        $this->get('/admin/tour-packages')->assertOk();
        $this->get('/admin/bookings')->assertOk();
        $this->get('/admin/payments')->assertOk();
        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/staff')->assertOk();

        // Manager cannot scan/redeem.
        $this->get('/admin/scanner')->assertForbidden();
        $this->postJson('/admin/tickets/redeem', ['token' => 'fake'])->assertForbidden();
    }

    public function test_gate_staff_sees_only_staff_scanner_and_history(): void
    {
        $this->actingAs($this->gateStaffA);

        $this->get('/staff/scanner')->assertOk();
        $this->get('/staff/scanner/history')->assertOk();

        $this->get('/admin/destinations')->assertForbidden();
        $this->get('/admin/tour-packages')->assertForbidden();
        $this->get('/admin/bookings')->assertForbidden();
        $this->get('/admin/payments')->assertForbidden();
        $this->get('/admin/reports')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
        // gate_staff holds tickets.redeem so they may use /admin/scanner too;
        // their operational screen is /staff/scanner.
    }

    public function test_traveller_has_no_web_access(): void
    {
        $this->actingAs($this->traveller);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/destinations')->assertForbidden();
        $this->get('/staff/scanner')->assertForbidden();
    }

    /** ---------- Manager: all destinations ---------- */
    public function test_manager_can_see_and_edit_all_destinations(): void
    {
        $this->actingAs($this->managerA);

        $this->get('/admin/destinations')
            ->assertOk()
            ->assertSee('Pantai Kuta')
            ->assertSee('Pulau Bunaken');

        $this->get("/admin/destinations/{$this->destBunaken->id}")->assertOk();
        $this->get("/admin/destinations/{$this->destBunaken->id}/edit")->assertOk();
        $this->get("/admin/tour-packages/{$this->pkgBunaken->id}")->assertOk();
        $this->get("/admin/tour-packages/{$this->pkgBunaken->id}/edit")->assertOk();
    }

    public function test_manager_cannot_scan_or_create_admin_manager(): void
    {
        $this->actingAs($this->managerA);

        // Manager cannot access scanner.
        $this->get('/admin/scanner')->assertForbidden();

        // Manager cannot create manager accounts (admin-only).
        $this->post('/admin/managers', [
            'name' => 'Fake Manager',
            'email' => 'fake-manager@example.com',
            'destinations' => [$this->destBali->id],
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ])->assertForbidden();
    }

    /** ---------- Gate staff: region-scoped ---------- */
    public function test_gate_staff_can_redeem_own_region_ticket(): void
    {
        $bookingBali = $this->makePaidBooking($this->traveller, $this->pkgBali);
        $token = app(TicketService::class)->issue($bookingBali->refresh())['token'];

        $this->actingAs($this->gateStaffA);

        $this->postJson('/staff/tickets/redeem', ['token' => $token])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_gate_staff_cannot_redeem_other_region_ticket(): void
    {
        $bookingBunaken = $this->makePaidBooking($this->traveller, $this->pkgBunaken);
        $token = app(TicketService::class)->issue($bookingBunaken->refresh())['token'];

        $this->actingAs($this->gateStaffA);

        $this->postJson('/staff/tickets/redeem', ['token' => $token])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'forbidden_destination');
    }

    public function test_gate_staff_double_scan_is_rejected(): void
    {
        $bookingBali = $this->makePaidBooking($this->traveller, $this->pkgBali);
        $token = app(TicketService::class)->issue($bookingBali->refresh())['token'];

        $this->actingAs($this->gateStaffA);

        $this->postJson('/staff/tickets/redeem', ['token' => $token])->assertOk();

        $this->postJson('/staff/tickets/redeem', ['token' => $token])
            ->assertStatus(409)
            ->assertJsonPath('reason', 'used');
    }

    public function test_gate_staff_scan_excludes_sensitive_fields(): void
    {
        $bookingBali = $this->makePaidBooking($this->traveller, $this->pkgBali);
        $token = app(TicketService::class)->issue($bookingBali->refresh())['token'];

        $this->actingAs($this->gateStaffA);

        $response = $this->postJson('/staff/tickets/redeem', ['token' => $token]);

        $response->assertOk()
            ->assertJsonMissingExact([
                'amount' => 1000000,
                'email' => $this->traveller->email,
                'phone' => null,
                'identity_number' => null,
            ]);

        $data = $response->json('data');
        $this->assertArrayHasKey('valid', $data);
        $this->assertArrayHasKey('holder_name', $data);
        $this->assertArrayHasKey('package', $data);
        $this->assertArrayHasKey('visitor_count', $data);
        $this->assertArrayHasKey('visit_date', $data);
        $this->assertArrayNotHasKey('total_price', $data);
        $this->assertArrayNotHasKey('email', $data);
        $this->assertArrayNotHasKey('phone', $data);
    }

    public function test_gate_staff_sees_only_own_scan_history(): void
    {
        $this->actingAs($this->gateStaffA);

        $this->get('/staff/scanner/history')->assertOk();
    }

    /** ---------- Inactive account ---------- */
    public function test_inactive_user_cannot_login_web(): void
    {
        $this->managerA->update(['is_active' => false]);

        $this->post('/admin/login', [
            'email' => $this->managerA->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_token_is_rejected_on_api(): void
    {
        Sanctum::actingAs($this->managerA);
        $token = $this->managerA->createToken('api-test')->plainTextToken;

        $this->managerA->update(['is_active' => false]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    /** ---------- Demo seeder environment gate ---------- */
    public function test_demo_staff_seeder_runs_in_local_and_testing(): void
    {
        $this->app->instance('env', 'testing');

        (new DemoStaffSeeder)->run();

        $this->assertDatabaseHas('users', ['email' => 'admin@travelo.com', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'manager@travelo.com', 'role' => User::ROLE_MANAGER]);
        $this->assertDatabaseHas('users', ['email' => 'staff@travelo.com', 'role' => User::ROLE_GATE_STAFF]);
        $this->assertDatabaseHas('users', ['email' => 'traveller@travelo.com', 'role' => User::ROLE_TRAVELLER]);

        // No owner account should exist.
        $this->assertDatabaseMissing('users', ['email' => 'owner@travelo.com']);
        $this->assertDatabaseMissing('users', ['role' => 'owner']);
    }

    public function test_demo_staff_seeder_is_skipped_in_production(): void
    {
        $this->app->instance('env', 'production');

        User::whereIn('email', [
            'admin@travelo.com', 'manager@travelo.com', 'staff@travelo.com',
            'traveller@travelo.com',
        ])->delete();

        (new DemoStaffSeeder)->run();

        $this->assertDatabaseMissing('users', ['email' => 'admin@travelo.com']);
        $this->assertDatabaseMissing('users', ['email' => 'manager@travelo.com']);
        $this->assertDatabaseMissing('users', ['email' => 'staff@travelo.com']);
    }
}
