<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\RefundCredit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Travel credit: issue, spend FIFO, restore, and expire.
 *
 * Credit is issued at 100% of the amount paid when the traveller chooses
 * "credit" instead of a bank transfer. Every mutation runs in a transaction
 * with row locks so two concurrent bookings cannot spend the same balance.
 */
class RefundCreditService
{
    public function validMonths(): int
    {
        return max(1, (int) config('travelo.refund.credit_valid_months', 6));
    }

    public function issue(
        User $user,
        float $amount,
        ?Booking $booking = null,
        ?BookingChangeRequest $change = null,
        ?string $note = null
    ): ?RefundCredit {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $amount, $booking, $change, $note) {
            $credit = RefundCredit::create([
                'user_id' => $user->id,
                'booking_id' => $booking?->id,
                'change_request_id' => $change?->id,
                'code' => $this->nextCode(),
                'amount' => $amount,
                'remaining_amount' => $amount,
                'status' => RefundCredit::STATUS_ACTIVE,
                'expires_at' => now()->addMonths($this->validMonths()),
                'note' => $note,
            ]);

            ActivityLog::log(
                'Travel credit issued',
                Booking::class,
                $booking?->id,
                User::class,
                $user->id,
                [
                    'credit_id' => $credit->id,
                    'code' => $credit->code,
                    'amount' => $amount,
                ]
            );

            return $credit;
        });
    }

    /**
     * Balance the traveller can spend right now.
     */
    public function balance(User $user): float
    {
        return round((float) RefundCredit::query()
            ->where('user_id', $user->id)
            ->where('status', RefundCredit::STATUS_ACTIVE)
            ->where('remaining_amount', '>', 0)
            ->where('expires_at', '>', now())
            ->sum('remaining_amount'), 2);
    }

    /**
     * Spend up to `$amount`, oldest credit first.
     *
     * @return array{used: float, credits: array<int, int>}
     */
    public function consume(User $user, float $amount, ?Booking $booking = null): array
    {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            return ['used' => 0.0, 'credits' => []];
        }

        return DB::transaction(function () use ($user, $amount, $booking) {
            $credits = RefundCredit::query()
                ->where('user_id', $user->id)
                ->where('status', RefundCredit::STATUS_ACTIVE)
                ->where('remaining_amount', '>', 0)
                ->where('expires_at', '>', now())
                ->orderBy('expires_at')
                ->lockForUpdate()
                ->get();

            $remaining = $amount;
            $used = 0.0;
            $touched = [];

            foreach ($credits as $credit) {
                if ($remaining <= 0) {
                    break;
                }

                $take = min($remaining, (float) $credit->remaining_amount);
                $newRemaining = round((float) $credit->remaining_amount - $take, 2);

                $credit->forceFill([
                    'remaining_amount' => $newRemaining,
                    'status' => $newRemaining <= 0
                        ? RefundCredit::STATUS_USED
                        : RefundCredit::STATUS_ACTIVE,
                ])->save();

                $used += $take;
                $remaining = round($remaining - $take, 2);
                $touched[] = $credit->id;
            }

            if ($used > 0) {
                ActivityLog::log(
                    'Travel credit used',
                    Booking::class,
                    $booking?->id,
                    User::class,
                    $user->id,
                    [
                        'amount' => $used,
                        'credit_ids' => $touched,
                    ]
                );
            }

            return ['used' => round($used, 2), 'credits' => $touched];
        });
    }

    /**
     * Give back the credit a cancelled or expired booking had consumed.
     */
    public function restoreForBooking(Booking $booking, string $reason = 'Booking cancelled'): float
    {
        $amount = round((float) $booking->credit_amount, 2);

        if ($amount <= 0) {
            return 0.0;
        }

        $this->issue(
            $booking->user()->firstOrFail(),
            $amount,
            $booking,
            null,
            $reason
        );

        $booking->forceFill(['credit_amount' => 0])->save();

        return $amount;
    }

    /**
     * Mark stale credit as expired. Returns the number of rows changed.
     */
    public function expireStale(): int
    {
        return RefundCredit::query()
            ->where('status', RefundCredit::STATUS_ACTIVE)
            ->where('expires_at', '<=', now())
            ->update(['status' => RefundCredit::STATUS_EXPIRED]);
    }

    private function nextCode(): string
    {
        $prefix = 'CRD-'.now()->format('Ym').'-';

        $last = RefundCredit::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('code');

        $sequence = $last === null ? 1 : ((int) substr($last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }
}
