<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The scanner is an operational screen for admins and gate staff only.
 *
 * Managers do not hold tickets.redeem, and travellers must never be able
 * to load the scanner. Gate staff use /staff/scanner, scoped by region.
 */
class TicketScannerUiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $suffix = '', array $overrides = []): User
    {
        return User::create(array_merge([
            'firebase_uid' => 'uid-scanner-'.$suffix.'-'.uniqid(),
            'name' => 'Scanner User '.$suffix,
            'email' => 'scanner-'.$suffix.'-'.uniqid().'@example.com',
            'role' => $role,
            'password' => bcrypt('synthetic-password'),
        ], $overrides));
    }

    public function test_guest_is_redirected_to_the_admin_login(): void
    {
        // Laravel's auth middleware uses the named `login` route, which is a
        // short redirect to the actual /admin/login form.
        $this->get('/admin/scanner')
            ->assertRedirect(route('login'));
    }

    public function test_traveller_cannot_open_the_scanner(): void
    {
        $traveller = $this->makeUser(User::ROLE_TRAVELLER, 'traveller');

        $this->actingAs($traveller)
            ->get('/admin/scanner')
            ->assertForbidden();
    }

    public function test_manager_cannot_open_the_scanner(): void
    {
        $manager = $this->makeUser(User::ROLE_MANAGER, 'manager');

        $this->actingAs($manager)
            ->get('/admin/scanner')
            ->assertForbidden();
    }

    public function test_gate_staff_sees_the_scanner_for_their_regions(): void
    {
        $destination = Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
            'region' => 'Bali',
        ]);

        $staff = $this->makeUser(User::ROLE_GATE_STAFF, 'gate');
        DB::table('user_regions')->insert([
            'user_id' => $staff->id,
            'region' => $destination->region,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->actingAs($staff)
            ->get('/staff/scanner')
            ->assertOk()
            ->assertSee('Camera scanner')
            ->assertSee('Camera starts automatically')
            ->assertSee('Take QR photo')
            ->assertSee('Scan QR image')
            ->assertSee('Not today')
            ->assertSee('Backup code / token')
            ->assertSee('id="scanner-result"', false)
            ->assertSee('aria-labelledby="scanner-result-title"', false)
            ->assertSee('id="scanner-result-next"', false)
            ->assertSee('Bali')
            ->assertDontSee('Customers');
    }

    public function test_gate_staff_without_regions_sees_an_explicit_warning(): void
    {
        $staff = $this->makeUser(User::ROLE_GATE_STAFF, 'no-region');

        $this->actingAs($staff)
            ->get('/staff/scanner')
            ->assertOk()
            ->assertSee('No destinations assigned');
    }

    public function test_admin_can_open_the_scanner_for_all_destinations(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'admin');

        $this->actingAs($admin)
            ->get('/admin/scanner')
            ->assertOk()
            ->assertSee('All destinations');
    }

    public function test_manager_login_lands_on_the_admin_dashboard(): void
    {
        $manager = $this->makeUser(User::ROLE_MANAGER, 'login', [
            'is_active' => true,
            'password' => bcrypt('synthetic-password'),
        ]);

        $this->post('/admin/login', [
            'email' => $manager->email,
            'password' => 'synthetic-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($manager);
    }

    public function test_admin_login_still_lands_on_the_dashboard(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'login-admin');

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'synthetic-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }
}
