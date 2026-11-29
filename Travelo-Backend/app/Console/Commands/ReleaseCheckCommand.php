<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Pre-deploy checklist as code.
 *
 * The last mile of a release is usually a manual list (debug off, HTTPS URL,
 * legal identity filled, worker running, real credentials). Missing one of them
 * fails silently in production, so it is checked here instead of remembered.
 *
 * `--strict` returns exit code 1 when a check fails, which makes it usable in a
 * deploy script. Warnings never fail the build.
 */
class ReleaseCheckCommand extends Command
{
    protected $signature = 'travelo:release-check
        {--json : Print the report as JSON}
        {--strict : Exit non-zero when any check fails}
        {--require-push : Treat missing Firebase push credentials as a failure}';

    protected $description = 'Check production readiness: env, HTTPS URL, mail, queue, Firebase, Midtrans, legal identity, scheduler';

    private const OK = 'ok';

    private const WARN = 'warn';

    private const FAIL = 'fail';

    public function handle(): int
    {
        $checks = $this->checks();

        $summary = [
            'ok' => count(array_filter($checks, fn ($c) => $c['status'] === self::OK)),
            'warn' => count(array_filter($checks, fn ($c) => $c['status'] === self::WARN)),
            'fail' => count(array_filter($checks, fn ($c) => $c['status'] === self::FAIL)),
        ];

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'checks' => $checks,
                'summary' => $summary,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(
                ['Check', 'Status', 'Detail'],
                array_map(fn ($c) => [$c['label'], strtoupper($c['status']), $c['detail']], $checks)
            );

            $this->line("ok: {$summary['ok']} · warn: {$summary['warn']} · fail: {$summary['fail']}");
        }

        if ($this->option('strict') && $summary['fail'] > 0) {
            foreach ($checks as $check) {
                if ($check['status'] === self::FAIL) {
                    $this->error("FAIL {$check['label']}: {$check['detail']}");
                }
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{key: string, label: string, status: string, detail: string}>
     */
    private function checks(): array
    {
        return [
            $this->appEnvironment(),
            $this->debugMode(),
            $this->appUrl(),
            $this->appKey(),
            $this->legalIdentity(),
            $this->mail(),
            $this->queue(),
            $this->firebase(),
            $this->midtrans(),
            $this->paymentWindow(),
            $this->scheduler(),
            $this->publicStorage(),
        ];
    }

    /** @return array{key: string, label: string, status: string, detail: string} */
    private function check(string $key, string $label, string $status, string $detail): array
    {
        return ['key' => $key, 'label' => $label, 'status' => $status, 'detail' => $detail];
    }

    private function appEnvironment(): array
    {
        $env = (string) config('app.env');

        return $this->check(
            'app_env',
            'APP_ENV',
            $env === 'production' ? self::OK : self::WARN,
            $env === 'production' ? 'production' : "{$env} (set APP_ENV=production before going live)"
        );
    }

    private function debugMode(): array
    {
        $debug = (bool) config('app.debug');

        return $this->check(
            'app_debug',
            'APP_DEBUG',
            $debug ? self::FAIL : self::OK,
            $debug ? 'true — stack traces and env values would leak to users' : 'false'
        );
    }

    private function appUrl(): array
    {
        $url = (string) config('app.url');

        if ($url === '') {
            return $this->check('app_url', 'APP_URL', self::FAIL, 'empty');
        }

        if (! str_starts_with($url, 'https://')) {
            return $this->check('app_url', 'APP_URL', self::FAIL, "{$url} (must be https://)");
        }

        foreach (['ngrok', 'localhost', '127.0.0.1'] as $temporary) {
            if (str_contains($url, $temporary)) {
                return $this->check(
                    'app_url',
                    'APP_URL',
                    self::WARN,
                    "{$url} looks temporary ({$temporary}); emails and payment redirects will break when it changes"
                );
            }
        }

        return $this->check('app_url', 'APP_URL', self::OK, $url);
    }

    private function appKey(): array
    {
        $key = (string) config('app.key');

        return $this->check(
            'app_key',
            'APP_KEY',
            $key === '' ? self::FAIL : self::OK,
            $key === '' ? 'missing — run php artisan key:generate' : 'set'
        );
    }

    private function legalIdentity(): array
    {
        $entity = trim((string) config('travelo.legal.entity'));
        $email = trim((string) config('travelo.legal.email')) ?: trim((string) config('mail.from.address'));

        if ($entity === '') {
            return $this->check(
                'legal_entity',
                'Legal identity',
                self::WARN,
                'TRAVELO_LEGAL_ENTITY is empty — /terms and /privacy fall back to the app name'
            );
        }

        if ($email === '') {
            return $this->check('legal_entity', 'Legal identity', self::WARN, 'no contact email for the legal pages');
        }

        return $this->check('legal_entity', 'Legal identity', self::OK, "{$entity} · {$email}");
    }

    private function mail(): array
    {
        $driver = (string) config('mail.default');
        $from = (string) config('mail.from.address');

        if (in_array($driver, ['log', 'array'], true)) {
            return $this->check(
                'mail',
                'Mail',
                self::WARN,
                "driver={$driver} — transactional email is written to logs, not delivered"
            );
        }

        if ($from === '') {
            return $this->check('mail', 'Mail', self::WARN, "driver={$driver} but MAIL_FROM_ADDRESS is empty");
        }

        return $this->check('mail', 'Mail', self::OK, "driver={$driver} · from={$from}");
    }

    private function queue(): array
    {
        $driver = (string) config('queue.default');

        if ($driver === 'sync') {
            return $this->check(
                'queue',
                'Queue',
                self::FAIL,
                'sync — refund jobs and emails run inline; a gateway timeout blocks the webhook'
            );
        }

        return $this->check(
            'queue',
            'Queue',
            self::OK,
            "{$driver} — keep a worker running: queue:work --queue=refunds,default"
        );
    }

    private function firebase(): array
    {
        $path = (string) config('firebase.projects.app.credentials', '');

        if ($path === '' || ! is_file($path)) {
            return $this->check(
                'firebase',
                'Firebase push',
                $this->option('require-push') ? self::FAIL : self::WARN,
                'service account file not found — push notifications are skipped'
            );
        }

        $json = json_decode((string) file_get_contents($path), true);
        $key = is_array($json) ? ($json['private_key'] ?? null) : null;

        if (! is_string($key) || ! str_contains($key, 'BEGIN PRIVATE KEY')) {
            return $this->check(
                'firebase',
                'Firebase push',
                $this->option('require-push') ? self::FAIL : self::WARN,
                'private_key is empty or invalid — push notifications are skipped'
            );
        }

        return $this->check('firebase', 'Firebase push', self::OK, 'service account ready');
    }

    private function midtrans(): array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $production = (bool) config('services.midtrans.is_production', false);

        if ($serverKey === '') {
            return $this->check('midtrans', 'Midtrans', self::FAIL, 'MIDTRANS_SERVER_KEY is empty — payments cannot be created or refunded');
        }

        return $this->check(
            'midtrans',
            'Midtrans',
            self::OK,
            ($production ? 'production' : 'sandbox').' · server key set'
        );
    }

    private function paymentWindow(): array
    {
        $ttl = (int) config('travelo.payment.ttl_minutes', 60);

        if ($ttl < 5 || $ttl > 1440) {
            return $this->check('payment_ttl', 'Payment window', self::WARN, "{$ttl} minutes is outside the sane 5–1440 range");
        }

        return $this->check('payment_ttl', 'Payment window', self::OK, "{$ttl} minutes");
    }

    private function scheduler(): array
    {
        $expected = [
            'travelo:expire-unpaid-bookings',
            'travelo:reconcile-refunds',
        ];

        $commands = collect(app(Schedule::class)->events())
            ->map(fn ($event) => (string) $event->command)
            ->implode("\n");

        $missing = array_values(array_filter(
            $expected,
            fn ($name) => ! str_contains($commands, $name)
        ));

        if ($missing !== []) {
            return $this->check('scheduler', 'Scheduler', self::WARN, 'not registered: '.implode(', ', $missing));
        }

        return $this->check(
            'scheduler',
            'Scheduler',
            self::OK,
            'run cron: * * * * * php artisan schedule:run'
        );
    }

    private function publicStorage(): array
    {
        $link = public_path('storage');

        return $this->check(
            'storage_link',
            'Public storage',
            is_dir($link) || is_link($link) ? self::OK : self::WARN,
            is_dir($link) || is_link($link) ? 'linked' : 'missing — run php artisan storage:link'
        );
    }
}
