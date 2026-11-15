<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ensures dark mode is fully removed from the portal UI for every role:
 * no toggle button, no localStorage/prefers-color-scheme script, and no
 * `dark` class on <html> or <body>.
 */
class PortalNoDarkModeTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $this->actingAs($user, 'web');
    }

    private function assertNoDarkMode(string $response): void
    {
        $this->assertStringNotContainsString('dark-mode-toggle', $response);
        $this->assertStringNotContainsString('dark_mode', $response);
        $this->assertStringNotContainsString('travelo-dark-mode', $response);
        $this->assertStringNotContainsString('prefers-color-scheme', $response);
        $this->assertStringNotContainsString('localStorage', $response);
        $this->assertStringNotContainsString('<html class="dark', $response);
        $this->assertStringNotContainsString('<body class="dark', $response);
        $this->assertStringNotContainsString(' class="dark', $response);
    }

    private function makeUser(string $role, string $suffix): User
    {
        return User::create([
            'firebase_uid' => 'uid-nodark-'.$role.'-'.$suffix.'-'.uniqid(),
            'name' => ucfirst($role).' '.$suffix,
            'email' => $role.'-'.$suffix.'-'.uniqid().'@example.com',
            'role' => $role,
            'is_active' => true,
            'password' => bcrypt('password'),
        ]);
    }

    public function test_admin_page_has_no_dark_mode(): void
    {
        $user = $this->makeUser(User::ROLE_ADMIN, 'admin');
        $this->signIn($user);

        $response = $this->get('/admin');
        $response->assertOk();

        $this->assertNoDarkMode($response->getContent());
    }

    public function test_manager_page_has_no_dark_mode(): void
    {
        $user = $this->makeUser(User::ROLE_MANAGER, 'manager');
        $this->signIn($user);

        $response = $this->get('/admin');
        $response->assertOk();

        $this->assertNoDarkMode($response->getContent());
    }

    public function test_gate_staff_scanner_has_no_dark_mode(): void
    {
        $user = $this->makeUser(User::ROLE_GATE_STAFF, 'gate');
        $this->signIn($user);

        $response = $this->get('/staff/scanner');
        $response->assertOk();

        $this->assertNoDarkMode($response->getContent());
    }

    public function test_admin_layout_has_no_dark_mode_script(): void
    {
        $user = $this->makeUser(User::ROLE_ADMIN, 'adminscript');
        $this->signIn($user);

        $response = $this->get('/admin');
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('applyDarkMode', $content);
        $this->assertStringNotContainsString('matchMedia', $content);
        $this->assertStringNotContainsString('dark-mode-toggle', $content);
    }

    public function test_manager_layout_has_no_dark_mode_script(): void
    {
        $user = $this->makeUser(User::ROLE_MANAGER, 'managerscript');
        $this->signIn($user);

        $response = $this->get('/admin');
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('applyDarkMode', $content);
        $this->assertStringNotContainsString('matchMedia', $content);
        $this->assertStringNotContainsString('dark-mode-toggle', $content);
    }

    public function test_staff_layout_has_no_dark_mode_script(): void
    {
        $user = $this->makeUser(User::ROLE_GATE_STAFF, 'staffscript');
        $this->signIn($user);

        $response = $this->get('/staff/scanner');
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('applyDarkMode', $content);
        $this->assertStringNotContainsString('matchMedia', $content);
        $this->assertStringNotContainsString('dark-mode-toggle', $content);
    }
}
