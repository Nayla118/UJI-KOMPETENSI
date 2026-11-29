<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use Illuminate\Support\Facades\Log;

/**
 * Closes the loop on refunds whose gateway call never came back.
 *
 * `ProcessAutoRefund` marks a refund `refunded` when Midtrans answers
 * successfully. If the request timed out after Midtrans already accepted it, or
 * the job was killed between the gateway call and the database write, the row
 * stays `processing` forever and the traveller never gets a receipt.
 *
 * This service asks Midtrans for the transaction status and resolves those
 * rows without ever issuing a second refund: it only *reads* the gateway, and
 * the refund key remains idempotent if an admin retries later.
 */
class RefundReconciliationService
{
    public function __construct(protected MidtransService $midtrans) {}

    /**
     * @return array{checked: int, refunded: int, failed: int, skipped: int}
     */
    public function reconcileDue(int $minAgeMinutes = 15, int $limit = 25, bool $dryRun = false): array
    {
        $result = ['checked' => 0, 'refunded' => 0, 'failed' => 0, 'skipped' => 0];

        $candidates = BookingChangeRequest::query()
            ->where('type', BookingChangeRequest::TYPE_CANCELLATION)
            ->where('status', BookingChangeRequest::STATUS_APPROVED)
            ->whereNull('refunded_at')
            ->whereIn('refund_status', [
                BookingChangeRequest::REFUND_PROCESSING,
                BookingChangeRequest::REFUND_FAILED,
            ])
            ->where('updated_at', '<=', now()->subMinutes(max(0, $minAgeMinutes)))
            ->orderBy('updated_at')
            ->limit(max(1, $limit))
            ->get();

        foreach ($candidates as $change) {
            $result['checked']++;

            $outcome = $this->inspect($change);

            if ($outcome['state'] === 'refunded') {
                $result['refunded']++;

                if (! $dryRun) {
                    $this->markRefunded($change, $outcome['reference']);
                }

                continue;
            }

            if ($outcome['state'] === 'failed') {
                $result['failed']++;

                if (! $dryRun) {
                    $this->markFailed($change, $outcome['reason']);
                }

                continue;
            }

            $result['skipped']++;
        }

        return $result;
    }

    /**
     * @return array{state: string, reference?: ?string, reason?: string}
     */
    private function inspect(BookingChangeRequest $change): array
    {
        $booking = $change->booking()->with('payment')->first();

        if ($booking === null) {
            return ['state' => 'skip'];
        }

        $orderId = $this->orderIdFor($booking);

        if ($orderId === null) {
            return [
                'state' => 'failed',
                'reason' => 'No Midtrans order id on file to reconcile',
            ];
        }

        try {
            $status = $this->midtrans->verifyPayment($orderId);
        } catch (\Throwable $e) {
            // Gateway unreachable: leave the row alone and try again next run.
            Log::warning('Refund reconciliation: gateway status lookup failed', [
                'change_request_id' => $change->id,
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return ['state' => 'skip'];
        }

        $raw = is_array($status['raw'] ?? null) ? $status['raw'] : [];
        $transactionStatus = strtolower((string) ($raw['transaction_status'] ?? $status['status'] ?? ''));
        $refundAmount = (float) ($raw['refund_amount'] ?? 0);
        $reference = $raw['refund_key']
            ?? $raw['refund_chargeback_id']
            ?? $raw['refund_id']
            ?? null;

        $gatewayRefunded = in_array($transactionStatus, ['refunded', 'partial_refund'], true)
            || $refundAmount > 0;

        if ($gatewayRefunded) {
            return [
                'state' => 'refunded',
                'reference' => is_string($reference) && $reference !== '' ? $reference : null,
            ];
        }

        // The gateway answered and reports no refund. An older row that never
        // moved is a genuine failure the admin must see, not an infinite
        // "processing" limbo. Recent rows are left alone: the refund may still
        // be in flight on the provider side.
        if ($change->updated_at !== null && $change->updated_at->lte(now()->subHours(24))) {
            return [
                'state' => 'failed',
                'reason' => 'Gateway reports no refund after 24 hours (status: '.($transactionStatus !== '' ? $transactionStatus : 'unknown').')',
            ];
        }

        return ['state' => 'skip'];
    }

    private function orderIdFor(Booking $booking): ?string
    {
        $payment = $booking->payment;

        if ($payment === null) {
            return null;
        }

        $candidates = array_merge(
            [$payment->midtrans_order_id],
            is_array($payment->order_history) ? $payment->order_history : []
        );

        foreach (array_reverse(array_filter($candidates)) as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return $candidate;
            }
        }

        return null;
    }

    private function markRefunded(BookingChangeRequest $change, ?string $reference): void
    {
        $change->forceFill([
            'refund_status' => BookingChangeRequest::REFUND_REFUNDED,
            'refunded_at' => $change->refunded_at ?? now(),
            'refund_reference' => $reference ?? $change->refund_reference ?? ('reconciled_'.$change->id),
            'refund_failure_reason' => null,
        ])->save();

        ActivityLog::log(
            'Booking refund reconciled from gateway',
            Booking::class,
            $change->booking_id,
            null,
            null,
            ['change_request_id' => $change->id, 'refund_reference' => $change->refund_reference]
        );

        $booking = $change->booking()->first();

        if ($booking !== null) {
            try {
                app(PushNotificationService::class)->notifyRefundResult(
                    $booking,
                    (float) ($change->refund_amount ?? 0),
                    true
                );
            } catch (\Throwable $e) {
                Log::warning('Refund reconciliation push failed', [
                    'change_request_id' => $change->id,
                    'error' => $e->getMessage(),
                ]);
            }

            app(TravelerMailer::class)->refundCompleted(
                $booking,
                (float) ($change->refund_amount ?? 0),
                $change->refund_reference,
                $change->refunded_at
            );
        }
    }

    private function markFailed(BookingChangeRequest $change, string $reason): void
    {
        $change->forceFill([
            'refund_status' => BookingChangeRequest::REFUND_FAILED,
            'refund_failure_reason' => $reason,
        ])->save();

        Log::warning('Refund reconciliation marked a refund as failed', [
            'change_request_id' => $change->id,
            'reason' => $reason,
        ]);
    }
}
