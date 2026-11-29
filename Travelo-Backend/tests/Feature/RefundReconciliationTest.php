<?php

namespace Tests\Feature;

use App\Mail\RefundCompletedMail;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\RefundReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Refunds that never came back from the queue are resolved by asking the
 * gateway. Read-only against Midtrans: reconciliation never issues a refund.
 */
class RefundReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->admin = User::create([
            'firebase_uid' => 'admin-'.uniqid(),
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        $traveller = User::create([
            'firebase_uid' => 'uid-'.uniqid(),
            'name' => 'Traveller',
            'email' => 'traveller-'.uniqid().'@example.com',
        ]);

        $destination = Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
        ]);

        $package = TourPackage::create([
            'destination_id' => $destination->id,
            'title' => 'Bali Trip',
            'price' => 1000000,
            'duration_days' => 3,
            'max_people' => 10,
        ]);

        $this->booking = Booking::create([
            'user_id' => $traveller->id,
            'tour_package_id' => $package->id,
            'booking_date' => now()->addDays(3)->toDateString(),
            'people_count' => 2,
            'subtotal_amount' => 2000000,
            'discount_amount' => 0,
            'total_price' => 2000000,
            'payment_status' => 'paid',
            'booking_status' => 'cancelled',
        ]);

        Payment::create([
            'booking_id' => $this->booking->id,
            'midtrans_order_id' => 'BOOKING-'.$this->booking->id.'-20240101000000-1234',
            'midtrans_transaction_id' => 'txn-refund-1',
            'payment_status' => 'paid',
            'amount' => 2000000,
            'paid_at' => now()->subDays(5),
        ]);
    }

    private function refundRequest(
        string $status = BookingChangeRequest::REFUND_PROCESSING,
        string $updatedAt = '-2 hours'
    ): BookingChangeRequest {
        $change = BookingChangeRequest::create([
            'booking_id' => $this->booking->id,
            'user_id' => $this->booking->user_id,
            'type' => BookingChangeRequest::TYPE_CANCELLATION,
            'status' => BookingChangeRequest::STATUS_APPROVED,
            'original_booking_date' => $this->booking->booking_date?->toDateString(),
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now()->subDays(1),
            'refund_status' => $status,
            'refund_percentage' => 50,
            'refund_amount' => 1000000,
        ]);

        // Simulate a row untouched since the given moment, which is what the
        // min-age guard uses to avoid racing a job that is still running.
        $change->forceFill([
            'updated_at' => now()->parse($updatedAt),
        ])->saveQuietly();

        return $change;
    }

    private function fakeGateway(array $response): void
    {
        $this->mock(MidtransService::class, function (MockInterface $mock) use ($response) {
            $mock->shouldReceive('verifyPayment')->once()->andReturn($response);
        });
    }

    private function gatewayRefunded(): array
    {
        return [
            'status' => 'refunded',
            'raw' => [
                'transaction_status' => 'refunded',
                'refund_amount' => '1000000.00',
                'refund_key' => 'travelo_refund_99',
            ],
        ];
    }

    private function gatewaySettledWithoutRefund(): array
    {
        return [
            'status' => 'settlement',
            'raw' => ['transaction_status' => 'settlement'],
        ];
    }

    // ---------- Reconciliation ----------

    public function test_a_gateway_confirmed_refund_is_marked_refunded_and_emailed(): void
    {
        $change = $this->refundRequest();
        $this->fakeGateway($this->gatewayRefunded());

        $result = app(RefundReconciliationService::class)->reconcileDue();

        $change->refresh();

        $this->assertSame(1, $result['checked']);
        $this->assertSame(1, $result['refunded']);
        $this->assertSame(BookingChangeRequest::REFUND_REFUNDED, $change->refund_status);
        $this->assertSame('travelo_refund_99', $change->refund_reference);
        $this->assertNotNull($change->refunded_at);
        $this->assertNull($change->refund_failure_reason);

        Mail::assertQueued(RefundCompletedMail::class);
        $this->assertDatabaseHas('activity_logs', [
            'description' => 'Booking refund reconciled from gateway',
            'subject_id' => $this->booking->id,
        ]);
    }

    public function test_an_old_processing_refund_with_no_gateway_refund_is_marked_failed(): void
    {
        $change = $this->refundRequest('processing', '-2 days');
        $this->fakeGateway($this->gatewaySettledWithoutRefund());

        $result = app(RefundReconciliationService::class)->reconcileDue();

        $change->refresh();

        $this->assertSame(1, $result['failed']);
        $this->assertSame(BookingChangeRequest::REFUND_FAILED, $change->refund_status);
        $this->assertNull($change->refunded_at);
        $this->assertStringContainsString('Gateway reports no refund', (string) $change->refund_failure_reason);
        Mail::assertNotQueued(RefundCompletedMail::class);
    }

    public function test_a_recent_processing_refund_is_left_alone_even_without_a_gateway_refund(): void
    {
        $change = $this->refundRequest('processing', '-1 hour');
        $this->fakeGateway($this->gatewaySettledWithoutRefund());

        $result = app(RefundReconciliationService::class)->reconcileDue();

        $this->assertSame(1, $result['checked']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(BookingChangeRequest::REFUND_PROCESSING, $change->fresh()->refund_status);
    }

    public function test_rows_touched_more_recently_than_the_minimum_age_are_not_inspected(): void
    {
        $change = $this->refundRequest('processing', '-5 minutes');

        // No gateway expectation: verifyPayment must not be called at all.
        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('verifyPayment');
        });

        $result = app(RefundReconciliationService::class)->reconcileDue(minAgeMinutes: 15);

        $this->assertSame(0, $result['checked']);
        $this->assertSame(BookingChangeRequest::REFUND_PROCESSING, $change->fresh()->refund_status);
    }

    public function test_an_unreachable_gateway_leaves_the_refund_untouched(): void
    {
        $change = $this->refundRequest();

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('verifyPayment')->once()->andThrow(new \RuntimeException('gateway down'));
        });

        $result = app(RefundReconciliationService::class)->reconcileDue();

        $this->assertSame(1, $result['checked']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(BookingChangeRequest::REFUND_PROCESSING, $change->fresh()->refund_status);
        $this->assertNull($change->fresh()->refunded_at);
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $change = $this->refundRequest();
        $this->fakeGateway($this->gatewayRefunded());

        $result = app(RefundReconciliationService::class)->reconcileDue(dryRun: true);

        $this->assertSame(1, $result['refunded']);
        $this->assertSame(BookingChangeRequest::REFUND_PROCESSING, $change->fresh()->refund_status);
        Mail::assertNotQueued(RefundCompletedMail::class);
    }

    public function test_an_already_refunded_row_is_never_touched(): void
    {
        $change = $this->refundRequest('refunded', '-2 days');
        $change->forceFill(['refunded_at' => now()->subDay(), 'refund_reference' => 'BCA-1'])->save();

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('verifyPayment');
        });

        $result = app(RefundReconciliationService::class)->reconcileDue();

        $this->assertSame(0, $result['checked']);
        $this->assertSame('BCA-1', $change->fresh()->refund_reference);
    }

    public function test_the_command_reports_what_it_reconciled(): void
    {
        $this->refundRequest();
        $this->fakeGateway($this->gatewayRefunded());

        $this->artisan('travelo:reconcile-refunds')
            ->expectsOutputToContain('Refunds checked: 1; reconciled: 1')
            ->assertExitCode(0);
    }
}
