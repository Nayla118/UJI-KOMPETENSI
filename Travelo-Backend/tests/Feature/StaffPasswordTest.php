<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The staff edit form is the only place a gate_staff password can be changed.
 * These tests pin the behaviour that matters operationally: a valid password
 * is actually persisted and can be used to sign in, and an invalid one is
 * rejected instead of silently doing nothing.
 */
class StaffPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@example.com',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => Hash::make('admin-password'),
        ]);

        $this->staff = User::create([
            'name' => 'Staf Jogja',
            'email' => 'staf-'.uniqid().'@example.com',
            'role' => User::ROLE_GATE_STAFF,
            'is_active' => true,
            'created_by' => $this->admin->id,
            'password' => Hash::make('temporary-password'),
        ]);

        Destination::create([
            'name' => 'Malioboro',
            'city' => 'Yogyakarta',
            'country' => 'Indonesia',
            'category' => 'budaya',
            'region' => 'Yogyakarta',
        ]);
    }

    public function test_a_valid_password_change_is_saved_and_can_be_used_to_log_in(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.staff.update', $this->staff), [
                'name' => $this->staff->name,
                'email' => $this->staff->email,
                'regions' => ['Yogyakarta'],
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            Hash::check('password-baru-123', $this->staff->fresh()->password),
            'The new password must be stored hashed.'
        );

        $this->post(route('admin.login'), [
            'email' => $this->staff->email,
            'password' => 'password-baru-123',
        ])->assertRedirect(route('staff.scanner'));
    }

    public function test_a_short_password_is_rejected_and_the_old_password_still_works(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.staff.edit', $this->staff))
            ->patch(route('admin.staff.update', $this->staff), [
                'name' => $this->staff->name,
                'email' => $this->staff->email,
                'regions' => ['Yogyakarta'],
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertRedirect(route('admin.staff.edit', $this->staff))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('temporary-password', $this->staff->fresh()->password));
    }

    public function test_a_mismatched_confirmation_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.staff.edit', $this->staff))
            ->patch(route('admin.staff.update', $this->staff), [
                'name' => $this->staff->name,
                'email' => $this->staff->email,
                'regions' => ['Yogyakarta'],
                'password' => 'password-baru-123',
                'password_confirmation' => 'beda-password-123',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('temporary-password', $this->staff->fresh()->password));
    }

    public function test_the_edit_page_explains_why_a_password_was_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.staff.edit', $this->staff))
            ->followingRedirects()
            ->patch(route('admin.staff.update', $this->staff), [
                'name' => $this->staff->name,
                'email' => $this->staff->email,
                'regions' => ['Yogyakarta'],
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertOk()
            ->assertSee('minimal 8 karakter', false);
    }

    public function test_an_admin_can_reset_a_staff_password_without_editing_the_profile(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Reset Password');

        $this->actingAs($this->admin)
            ->patch(route('admin.staff.reset-password', $this->staff))
            ->assertRedirect()
            ->assertSessionHas('temp_password');

        $tempPassword = session('temp_password');

        $this->assertIsString($tempPassword);
        $this->assertTrue(Hash::check($tempPassword, $this->staff->fresh()->password));
    }
}
