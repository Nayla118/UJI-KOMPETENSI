<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * The release checklist is code, so the last-mile items (debug off, HTTPS,
 * legal identity, queue, credentials) cannot be forgotten silently.
 */
class ReleaseCheckTest extends TestCase
{
    use RefreshDatabase;

    private ?string $firebaseFile = null;

    protected function tearDown(): void
    {
        if ($this->firebaseFile !== null && is_file($this->firebaseFile)) {
            unlink($this->firebaseFile);
        }

        parent::tearDown();
    }

    private function healthyConfig(): void
    {
        $this->firebaseFile = tempnam(sys_get_temp_dir(), 'travelo-fb-');
        file_put_contents($this->firebaseFile, json_encode([
            'type' => 'service_account',
            'project_id' => 'travelo-test',
            'client_email' => 'push@travelo-test.iam.gserviceaccount.com',
            'private_key' => "-----BEGIN PRIVATE KEY-----\nTESTKEY\n-----END PRIVATE KEY-----\n",
        ]));

        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://api.travelo.test',
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'travelo.legal.entity' => 'PT Travelo Nusantara',
            'travelo.legal.email' => 'halo@travelo.test',
            'mail.default' => 'smtp',
            'mail.from.address' => 'noreply@travelo.test',
            'queue.default' => 'database',
            'firebase.projects.app.credentials' => $this->firebaseFile,
            'services.midtrans.server_key' => 'sandbox-server-key',
            'services.midtrans.is_production' => false,
            'travelo.payment.ttl_minutes' => 60,
        ]);
    }

    private function report(array $options = []): array
    {
        Artisan::call('travelo:release-check', array_merge(['--json' => true], $options));

        $decoded = json_decode((string) Artisan::output(), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function statusOf(array $report, string $key): string
    {
        foreach ($report['checks'] ?? [] as $check) {
            if (($check['key'] ?? null) === $key) {
                return (string) $check['status'];
            }
        }

        return 'missing';
    }

    public function test_a_fully_configured_environment_passes_strict_mode(): void
    {
        $this->healthyConfig();

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(0);

        $report = $this->report();

        $this->assertSame(0, $report['summary']['fail'], 'no check should fail: '.json_encode($report['checks']));
        $this->assertSame('ok', $this->statusOf($report, 'app_debug'));
        $this->assertSame('ok', $this->statusOf($report, 'firebase'));
        $this->assertSame('ok', $this->statusOf($report, 'queue'));
    }

    public function test_debug_mode_is_a_failure(): void
    {
        $this->healthyConfig();
        config(['app.debug' => true]);

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->expectsOutputToContain('FAIL APP_DEBUG')
            ->assertExitCode(1);
    }

    public function test_a_non_https_url_is_a_failure(): void
    {
        $this->healthyConfig();
        config(['app.url' => 'http://travelo.test']);

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(1);

        $this->assertSame('fail', $this->statusOf($this->report(), 'app_url'));
    }

    public function test_a_temporary_tunnel_url_only_warns(): void
    {
        $this->healthyConfig();
        config(['app.url' => 'https://abcd.ngrok-free.dev']);

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(0);

        $this->assertSame('warn', $this->statusOf($this->report(), 'app_url'));
    }

    public function test_missing_legal_identity_warns_but_does_not_block(): void
    {
        $this->healthyConfig();
        config(['travelo.legal.entity' => '']);

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(0);

        $this->assertSame('warn', $this->statusOf($this->report(), 'legal_entity'));
    }

    public function test_the_sync_queue_driver_fails_the_check(): void
    {
        $this->healthyConfig();
        config(['queue.default' => 'sync']);

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(1);

        $this->assertSame('fail', $this->statusOf($this->report(), 'queue'));
    }

    public function test_a_log_mail_driver_only_warns(): void
    {
        $this->healthyConfig();
        config(['mail.default' => 'log']);

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(0);

        $this->assertSame('warn', $this->statusOf($this->report(), 'mail'));
    }

    public function test_an_empty_firebase_private_key_warns_by_default(): void
    {
        $this->healthyConfig();
        file_put_contents($this->firebaseFile, json_encode([
            'type' => 'service_account',
            'private_key' => '',
        ]));

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(0);

        $this->assertSame('warn', $this->statusOf($this->report(), 'firebase'));
    }

    public function test_require_push_turns_a_missing_key_into_a_failure(): void
    {
        $this->healthyConfig();
        file_put_contents($this->firebaseFile, json_encode([
            'type' => 'service_account',
            'private_key' => '',
        ]));

        $this->artisan('travelo:release-check', ['--strict' => true, '--require-push' => true])
            ->assertExitCode(1);

        $this->assertSame(
            'fail',
            $this->statusOf($this->report(['--require-push' => true]), 'firebase')
        );
    }

    public function test_a_missing_midtrans_key_fails(): void
    {
        $this->healthyConfig();
        config(['services.midtrans.server_key' => '']);

        $this->artisan('travelo:release-check', ['--strict' => true])
            ->assertExitCode(1);

        $this->assertSame('fail', $this->statusOf($this->report(), 'midtrans'));
    }

    public function test_the_json_report_contains_a_summary(): void
    {
        $this->healthyConfig();

        $report = $this->report();

        $this->assertArrayHasKey('summary', $report);
        $this->assertSame(12, count($report['checks']));
    }
}
