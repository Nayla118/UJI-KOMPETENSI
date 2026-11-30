<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin traveller directory lists travellers only. Staff accounts
 * (admin, manager, gate staff, owner) live on their own screens, so they must
 * never appear in this listing, its export, or its detail/edit URLs.
 */
class AdminUserDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $traveller;

    private User $manager;

    private User $gateStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(User::ROLE_ADMIN, 'Admin Sari');

        $this->traveller = $this->makeUser(User::ROLE_TRAVELLER, 'Traveller Budi');

        $this->manager = $this->makeUser(User::ROLE_MANAGER, 'Manager Citra');

        $this->gateStaff = $this->makeUser(User::ROLE_GATE_STAFF, 'Staff Dewa');
    }

    private function makeUser(string $role, string $name): User
    {
        return User::create([
            'firebase_uid' => 'uid-'.strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'-'.uniqid().'@example.com',
            'role' => $role,
            'password' => bcrypt('synthetic-password'),
        ]);
    }

    public function test_the_directory_lists_travellers_and_nothing_else(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/users')->assertOk();

        $listed = $response->viewData('users')->getCollection()->pluck('id')->all();

        $this->assertSame([$this->traveller->id], $listed);
        $response->assertSee($this->traveller->name);
    }

    public function test_the_total_counts_travellers_only(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/users')->assertOk();

        $this->assertSame(1, $response->viewData('users')->total());
    }

    public function test_searching_never_returns_a_staff_account(): void
    {
        // A staff name that matches the query must not slip through the filter.
        $response = $this->actingAs($this->admin)
            ->get('/admin/users?search=Manager+Citra')
            ->assertOk();

        $this->assertSame(0, $response->viewData('users')->total());
        $response->assertDontSee('text-sm font-semibold text-slate-900">Manager Citra', false);
    }

    public function test_a_traveller_detail_page_still_opens(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/users/'.$this->traveller->id)
            ->assertOk()
            ->assertSee($this->traveller->name);
    }

    public function test_staff_accounts_cannot_be_reached_through_the_directory_urls(): void
    {
        foreach ([$this->manager, $this->gateStaff, $this->admin] as $staff) {
            $this->actingAs($this->admin)
                ->get('/admin/users/'.$staff->id)
                ->assertNotFound();

            $this->actingAs($this->admin)
                ->get('/admin/users/'.$staff->id.'/edit')
                ->assertNotFound();
        }
    }

    public function test_staff_accounts_cannot_be_updated_or_deleted_from_here(): void
    {
        $this->actingAs($this->admin)
            ->patch('/admin/users/'.$this->manager->id, [
                'name' => 'Hijacked',
                'email' => 'hijacked@example.com',
            ])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->delete('/admin/users/'.$this->gateStaff->id)
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $this->manager->id, 'name' => 'Manager Citra']);
        $this->assertDatabaseHas('users', ['id' => $this->gateStaff->id]);
    }

    public function test_the_users_export_contains_travellers_only(): void
    {
        $csv = $this->actingAs($this->admin)
            ->get('/admin/export/users?format=csv')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($this->traveller->name, $csv);
        $this->assertStringNotContainsString($this->manager->name, $csv);
        $this->assertStringNotContainsString($this->gateStaff->name, $csv);
        $this->assertStringNotContainsString($this->admin->name, $csv);
    }
}
