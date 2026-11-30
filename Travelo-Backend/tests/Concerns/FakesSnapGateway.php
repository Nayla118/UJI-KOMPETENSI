<?php

namespace Tests\Concerns;

use App\Services\MidtransService;
use Mockery\MockInterface;

/**
 * Booking creation ends by asking Midtrans Snap for a token. The official SDK
 * does its own cURL, so the call never passes through Laravel's HTTP client and
 * cannot be faked with Http::fake(). Tests that book successfully therefore
 * stub the service instead of reaching the gateway.
 *
 * Without this, those tests only pass on a machine holding sandbox keys, and
 * fail in CI with a 502 when the real request is rejected.
 */
trait FakesSnapGateway
{
    protected function fakeSnapToken(string $token = 'snap-token-test'): void
    {
        $this->mock(MidtransService::class, function (MockInterface $mock) use ($token) {
            $mock->shouldReceive('createSnapToken')->andReturn($token);
        });
    }
}
