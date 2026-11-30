<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Creating a gate staff account asks the admin/manager for the password
 * directly, instead of generating a temporary one that had to be copied from
 * the screen after the fact.
 */
class StaffCreationPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => Hash::make('admin-password'),
        ]);

        $this->manager = User::create([
            'name' => 'Manager',
            'email' => 'manager@example.com',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
            'created_by' => $this->admin->id,
            'password' => Hash::make('manager-password'),
        ]);

        Destination::create([
            'name' => 'Malioboro',
            'city' => 'Yogyakarta',
            'country' => 'Indonesia',
            'category' => 'budaya',
            'region' => 'Yogyakarta',
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Staf Gerbang',
            'email' => 'staf@example.com',
            'phone' => '08123456789',
            'regions' => ['Yogyakarta'],
            'password' => 'password-staf-123',
            'password_confirmation' => 'password-staf-123',
        ], $override);
    }

    public function test_the_create_form_has_password_fields(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.staff.create'))
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Minimal 8 karakter');
    }

    public function test_staff_is_created_with_the_password_typed_by_the_admin(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.staff.store'), $this->payload())
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('temp_password')
            ->assertSessionHas('success');

        $staff = User::query()->where('email', 'staf@example.com')->firstOrFail();

        $this->assertSame(User::ROLE_GATE_STAFF, $staff->role);
        $this->assertTrue(Hash::check('password-staf-123', $staff->password));
        $this->assertSame([], $staff->regionNames()->diff(['Yogyakarta'])->all());

        // The new account can sign in right away with that password.
        $this->post(route('admin.login'), [
            'email' => 'staf@example.com',
            'password' => 'password-staf-123',
        ])->assertRedirect(route('staff.scanner'));
    }

    public function test_a_missing_password_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.staff.create'))
            ->post(route('admin.staff.store'), $this->payload([
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertRedirect(route('admin.staff.create'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'staf@example.com']);
    }

    public function test_a_short_password_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.staff.create'))
            ->post(route('admin.staff.store'), $this->payload([
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ]))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'staf@example.com']);
    }

    public function test_a_mismatched_confirmation_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.staff.create'))
            ->post(route('admin.staff.store'), $this->payload([
                'password_confirmation' => 'beda-password-123',
            ]))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'staf@example.com']);
    }

    public function test_a_manager_can_create_staff_with_a_password_too(): void
    {
        $this->actingAs($this->manager)
            ->post(route('admin.staff.store'), $this->payload(['email' => 'staf-manager@example.com']))
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasNoErrors();

        $staff = User::query()->where('email', 'staf-manager@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('password-staf-123', $staff->password));
        $this->assertSame($this->manager->id, $staff->created_by);
    }
}
