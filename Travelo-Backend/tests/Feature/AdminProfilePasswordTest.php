<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Portal accounts can change their own password. This replaces the old
 * situation where a forgotten password required another person.
 */
class AdminProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $password = 'password-lama'): User
    {
        return User::create([
            'firebase_uid' => 'admin-'.uniqid(),
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@example.com',
            'password' => Hash::make($password),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_the_password_page_loads(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.profile.password.edit'))
            ->assertOk()
            ->assertSee('Ganti password', false)
            ->assertSee('Password saat ini', false);
    }

    public function test_an_account_can_change_its_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru-123', $admin->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['description' => 'Portal password changed']);
    }

    public function test_a_wrong_current_password_is_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'salah',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password-lama', $admin->fresh()->password));
    }

    public function test_the_confirmation_must_match(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru-123',
                'password_confirmation' => 'beda-lagi-123',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_the_new_password_must_be_long_enough_and_different(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-lama',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-lama',
                'password' => 'password-lama',
                'password_confirmation' => 'password-lama',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_a_logged_out_visitor_is_sent_to_login(): void
    {
        $this->get(route('admin.profile.password.edit'))->assertRedirect(route('login'));
    }
}
