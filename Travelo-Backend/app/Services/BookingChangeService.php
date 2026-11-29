<?php

namespace App\Services;

use App\Jobs\ProcessAutoRefund;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\TourPackage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Traveller-initiated cancellation with admin approval.
 *
 * A request never mutates the booking. Only an admin approval cancels the
 * booking, and every transition is written to activity_logs.
 *
 * Refund policy is applied at approval time: the snapshot (percentage +
 * amount) is stored on the change request. When TRAVELO_AUTO_REFUND=true and
 * the amount is greater than zero, the refund is queued for automatic
 * processing via Midtrans; otherwise it stays manual and an admin marks it
 * refunded once the money has actually been returned.
 */
class BookingChangeService
{
    public function __construct(
        protected RefundPolicyService $refundPolicy,
        protected AvailabilityService $availability,
    ) {}

    /**
     * Submit a cancellation or reschedule request. A request never mutates the
     * booking; only an admin approval does.
     *
     * @return array{ok: bool, message: string, code?: string, request?: BookingChangeRequest}
     */
    public function request(
        Booking $booking,
        User $user,
        ?string $reason = null,
        string $type = BookingChangeRequest::TYPE_CANCELLATION,
        ?string $requestedDate = null,
        ?string $refundMethod = null
    ): array {
        if (! in_array($type, BookingChangeRequest::TYPES, true)) {
            return $this->fail('This change type is not supported.', 'invalid_type');
        }

        if ((int) $booking->user_id !== (int) $user->id) {
            return $this->fail('You can only change your own booking.', 'forbidden');
        }

        if (in_array($booking->booking_status, ['cancelled', 'completed'], true)) {
            return $this->fail('This booking can no longer be changed.', 'not_changeable');
        }

        if ($booking->payment_status !== 'paid' || $booking->booking_status !== 'confirmed') {
            return $this->fail(
                'Changes are available after your payment is confirmed.',
                'not_paid'
            );
        }

        // Report a past visit before the derived ticket status, because an
        // elapsed visit date also makes the ticket "expired".
        $timezone = (string) config('travelo.ticket.timezone', config('app.timezone'));
        $today = CarbonImmutable::now($timezone)->startOfDay();

        if ($booking->booking_date !== null && $booking->booking_date->lt($today)) {
            return $this->fail('This visit date has already passed.', 'past_visit');
        }

        if ($booking->ticket_usage_status !== Booking::TICKET_UNUSED) {
            return $this->fail('A used or expired ticket can no longer be changed.', 'ticket_finished');
        }

        if ($booking->changeRequests()
            ->where('status', BookingChangeRequest::STATUS_PENDING)
            ->exists()) {
            return $this->fail('You already have a pending request for this booking.', 'pending_exists');
        }

        $targetDate = null;

        if ($type === BookingChangeRequest::TYPE_RESCHEDULE) {
            $reschedule = $this->rescheduleTarget($booking, $requestedDate, $today, $timezone);

            if (! $reschedule['ok']) {
                return $this->fail($reschedule['message'], $reschedule['code']);
            }

            $targetDate = $reschedule['date'];
        }

        $isReschedule = $type === BookingChangeRequest::TYPE_RESCHEDULE;

        $refundMethod = $refundMethod === BookingChangeRequest::REFUND_METHOD_CREDIT
            ? BookingChangeRequest::REFUND_METHOD_CREDIT
            : BookingChangeRequest::REFUND_METHOD_TRANSFER;

        if (! $isReschedule) {
            $limit = (int) config('travelo.refund.max_cancellations_per_year', 3);

            if ($limit > 0) {
                $used = BookingChangeRequest::query()
                    ->where('user_id', $user->id)
                    ->where('type', BookingChangeRequest::TYPE_CANCELLATION)
                    ->whereYear('created_at', $today->year)
                    ->whereIn('status', [
                        BookingChangeRequest::STATUS_PENDING,
                        BookingChangeRequest::STATUS_APPROVED,
                    ])
                    ->count();

                if ($used >= $limit) {
                    return $this->fail(
                        'This account has reached its cancellation limit for '.$today->year.' ('.$limit.' per year).',
                        'cancellation_limit'
                    );
                }
            }
        }

        $request = BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'type' => $type,
            'status' => BookingChangeRequest::STATUS_PENDING,
            'original_booking_date' => $booking->booking_date?->toDateString(),
            'requested_date' => $targetDate?->toDateString(),
            'reason' => $this->cleanText($reason),
            'refund_method' => $isReschedule
                ? BookingChangeRequest::REFUND_METHOD_TRANSFER
                : $refundMethod,
        ]);

        ActivityLog::log(
            $isReschedule ? 'Booking reschedule requested' : 'Booking cancellation requested',
            Booking::class,
            $booking->id,
            User::class,
            $user->id,
            [
                'change_request_id' => $request->id,
                'type' => $request->type,
                'original_booking_date' => $request->original_booking_date?->toDateString(),
                'requested_date' => $request->requested_date?->toDateString(),
            ]
        );

        return [
            'ok' => true,
            'message' => $isReschedule
                ? 'Date change request submitted. Our team will review it shortly.'
                : 'Cancellation request submitted. Our team will review it shortly.',
            'request' => $request->fresh(),
        ];
    }

    /**
     * Validate the target date of a reschedule request against the configured
     * window and the seat count left on that date.
     *
     * @return array{ok: bool, message: string, code: string, date?: CarbonImmutable}
     */
    private function rescheduleTarget(
        Booking $booking,
        ?string $requestedDate,
        CarbonImmutable $today,
        string $timezone
    ): array {
        $requestedDate = trim((string) $requestedDate);

        if ($requestedDate === '') {
            return $this->invalidTarget('Choose the new visit date.', 'missing_date');
        }

        try {
            $target = CarbonImmutable::parse($requestedDate, $timezone)->startOfDay();
        } catch (\Throwable) {
            return $this->invalidTarget('The new visit date is not a valid date.', 'invalid_date');
        }

        if ($booking->booking_date !== null && $target->equalTo($booking->booking_date)) {
            return $this->invalidTarget(
                'The new date is the same as the current visit date.',
                'same_date'
            );
        }

        $minDays = max(0, (int) config('travelo.reschedule.min_days_before', 2));
        $maxDays = max(1, (int) config('travelo.reschedule.max_days_ahead', 365));

        if ($target->lt($today->addDays($minDays))) {
            return $this->invalidTarget(
                'A date change must be made at least '.$minDays.' day(s) before the new visit date.',
                'too_soon'
            );
        }

        if ($target->gt($today->addDays($maxDays))) {
            return $this->invalidTarget(
                'The new visit date is more than '.$maxDays.' day(s) ahead.',
                'too_far'
            );
        }

        $package = $booking->tourPackage;

        if ($package === null) {
            return $this->invalidTarget('The tour package no longer exists.', 'missing_package');
        }

        $availability = $this->availability->forDate(
            $package,
            $target,
            max(1, (int) $booking->people_count)
        );

        if (! $availability['available']) {
            return $this->invalidTarget(
                $availability['message'].' Please choose another date.',
                (string) $availability['reason']
            );
        }

        return ['ok' => true, 'message' => '', 'code' => '', 'date' => $target];
    }

    /**
     * @return array{ok: false, message: string, code: string}
     */
    private function invalidTarget(string $message, string $code): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code];
    }

    /**
     * @return array{ok: bool, message: string, code?: string, request?: BookingChangeRequest}
     */
    public function approve(BookingChangeRequest $change, User $admin, ?string $adminNote = null): array
    {
        $result = DB::transaction(function () use ($change, $admin, $adminNote) {
            $locked = BookingChangeRequest::query()
                ->whereKey($change->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null || ! $locked->isPending()) {
                return $this->fail('This request has already been reviewed.', 'already_reviewed');
            }

            $booking = Booking::query()
                ->whereKey($locked->booking_id)
                ->lockForUpdate()
                ->first();

            if ($booking === null) {
                return $this->fail('The booking no longer exists.', 'missing_booking');
            }

            if ($booking->ticket_usage_status !== Booking::TICKET_UNUSED
                || in_array($booking->booking_status, ['cancelled', 'completed'], true)) {
                return $this->fail('This booking can no longer be changed.', 'not_changeable');
            }

            if ($locked->isReschedule()) {
                return $this->approveReschedule($locked, $booking, $admin, $adminNote);
            }

            $booking->update([
                'booking_status' => 'cancelled',
            ]);

            // Snapshot the refund policy at approval time. The snapshot is the
            // source of truth for how much should be refunded, so a later
            // policy change cannot retroactively alter an approved refund.
            // The request time (not the approval time) drives the grace window.
            $calculation = $this->refundPolicy->calculate(
                $booking,
                null,
                $locked->created_at
            );
            $locked->refund_percentage = $calculation['percentage'];
            $locked->refund_amount = $calculation['refund_amount'];

            $isCreditRefund = $locked->refund_method === BookingChangeRequest::REFUND_METHOD_CREDIT
                && $calculation['eligible'];

            $autoRefund = (bool) config('travelo.refund.auto_refund', false);

            if (! $calculation['eligible'] || $calculation['percentage'] === 0) {
                $locked->refund_status = BookingChangeRequest::REFUND_NOT_APPLICABLE;
            } elseif ($isCreditRefund) {
                // Credit is worth 100% of what was paid, regardless of the day
                // tier, and is issued immediately (no bank transfer step).
                $locked->refund_percentage = 100;
                $locked->refund_amount = round((float) $booking->total_price, 2);
                $locked->refund_status = BookingChangeRequest::REFUND_REFUNDED;
                $locked->refunded_at = now();
                $locked->refund_note = 'Refunded as travel credit';
            } elseif ($autoRefund) {
                $locked->refund_status = BookingChangeRequest::REFUND_PROCESSING;
            } else {
                $locked->refund_status = BookingChangeRequest::REFUND_PENDING;
            }

            if ($isCreditRefund) {
                $credits = app(RefundCreditService::class);

                // Give back credit this booking had already spent, then issue
                // the cancellation value as new credit.
                $credits->restoreForBooking($booking);
                $credit = $credits->issue(
                    $booking->user()->firstOrFail(),
                    (float) $locked->refund_amount,
                    $booking,
                    $locked,
                    'Cancellation refund as travel credit'
                );

                $locked->refund_reference = $credit?->code;
            }

            ActivityLog::log(
                'Booking cancelled by approved request',
                Booking::class,
                $booking->id,
                User::class,
                $admin->id,
                [
                    'change_request_id' => $locked->id,
                    'refund_status' => $locked->refund_status,
                    'refund_percentage' => $locked->refund_percentage,
                    'refund_amount' => $locked->refund_amount,
                    'auto_refund' => $autoRefund,
                ]
            );

            $locked->status = BookingChangeRequest::STATUS_APPROVED;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now();
            $locked->admin_note = $this->cleanText($adminNote);
            $locked->save();

            $shouldAutoRefund = $autoRefund
                && $calculation['eligible']
                && $calculation['refund_amount'] > 0
                && $locked->refund_status === BookingChangeRequest::REFUND_PROCESSING;

            return [
                'ok' => true,
                'message' => $locked->refund_method === BookingChangeRequest::REFUND_METHOD_CREDIT
                    && $locked->refund_status === BookingChangeRequest::REFUND_REFUNDED
                        ? 'Cancellation approved. The refund was issued as travel credit.'
                        : 'Cancellation approved. The booking is cancelled and the refund is marked '
                            .($shouldAutoRefund ? 'processing' : 'pending').'.',
                'request' => $locked->fresh(['booking.tourPackage', 'user']),
                'auto_refund' => $shouldAutoRefund,
            ];
        });

        if ($result['ok'] && isset($result['request'])) {
            app(PushNotificationService::class)->notifyChangeRequest(
                $result['request'],
                BookingChangeRequest::STATUS_APPROVED
            );

            if ($result['request']->isReschedule()) {
                // The old ticket is already invalid at this point, so the email
                // must be sent for the same approval that moved the date.
                app(TravelerMailer::class)->rescheduleApproved($result['request']);
            }

            if (! empty($result['auto_refund'])) {
                ProcessAutoRefund::dispatch($result['request'])->onQueue('refunds');
            }

            // Credit is issued inside the approval transaction; tell the
            // traveller with the same notification the manual path uses.
            $credited = $result['request'];
            if ($credited->refund_method === BookingChangeRequest::REFUND_METHOD_CREDIT
                && $credited->refund_status === BookingChangeRequest::REFUND_REFUNDED
                && $credited->booking !== null) {
                try {
                    app(PushNotificationService::class)->notifyRefundResult(
                        $credited->booking,
                        (float) $credited->refund_amount,
                        true
                    );

                    app(TravelerMailer::class)->refundCompleted(
                        $credited->booking,
                        (float) $credited->refund_amount,
                        $credited->refund_reference,
                        $credited->refunded_at
                    );
                } catch (\Throwable $e) {
                    Log::warning('Travel credit notification failed', [
                        'change_request_id' => $credited->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $result;
    }

    /**
     * @return array{ok: bool, message: string, code?: string, request?: BookingChangeRequest}
     */
    public function reject(BookingChangeRequest $change, User $admin, string $adminNote): array
    {
        $result = DB::transaction(function () use ($change, $admin, $adminNote) {
            $locked = BookingChangeRequest::query()
                ->whereKey($change->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null || ! $locked->isPending()) {
                return $this->fail('This request has already been reviewed.', 'already_reviewed');
            }

            $locked->status = BookingChangeRequest::STATUS_REJECTED;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now();
            $locked->admin_note = $this->cleanText($adminNote);
            $locked->save();

            ActivityLog::log(
                $locked->isReschedule()
                    ? 'Booking reschedule rejected'
                    : 'Booking cancellation rejected',
                Booking::class,
                $locked->booking_id,
                User::class,
                $admin->id,
                [
                    'change_request_id' => $locked->id,
                    'type' => $locked->type,
                    'note' => $locked->admin_note,
                ]
            );

            return [
                'ok' => true,
                'message' => 'Request rejected. The traveller has been notified.',
                'request' => $locked->fresh(['booking.tourPackage', 'user']),
            ];
        });

        if ($result['ok'] && isset($result['request'])) {
            app(PushNotificationService::class)->notifyChangeRequest(
                $result['request'],
                BookingChangeRequest::STATUS_REJECTED
            );
        }

        return $result;
    }

    /**
     * Replace the refund snapshot with an amount an admin decided manually.
     *
     * Needed when the policy tier pays 0% but the operator still chooses to
     * refund (goodwill), or when a partial amount is agreed outside the tier
     * table. Blocked once the money is already moving (processing/refunded) so
     * the audit trail cannot be rewritten after the fact.
     *
     * @return array{ok: bool, message: string, code?: string, request?: BookingChangeRequest}
     */
    public function overrideRefund(
        BookingChangeRequest $change,
        User $admin,
        float $amount,
        ?string $note = null
    ): array {
        if ($change->type !== BookingChangeRequest::TYPE_CANCELLATION
            || $change->status !== BookingChangeRequest::STATUS_APPROVED) {
            return $this->fail('Only an approved cancellation can have its refund adjusted.', 'not_refundable');
        }

        if (in_array($change->refund_status, [
            BookingChangeRequest::REFUND_PROCESSING,
            BookingChangeRequest::REFUND_REFUNDED,
        ], true)) {
            return $this->fail('This refund is already being processed or completed.', 'refund_locked');
        }

        $booking = $change->booking()->first();

        if ($booking === null) {
            return $this->fail('The booking no longer exists.', 'missing_booking');
        }

        $total = round((float) $booking->total_price, 2);
        $amount = round($amount, 2);

        if ($amount < 0 || $amount > $total) {
            return $this->fail(
                'The refund amount must be between 0 and the amount paid.',
                'invalid_amount'
            );
        }

        $before = [
            'refund_percentage' => $change->refund_percentage,
            'refund_amount' => $change->refund_amount,
            'refund_status' => $change->refund_status,
        ];

        $status = $change->refund_status;

        if ($amount <= 0) {
            $status = BookingChangeRequest::REFUND_NOT_APPLICABLE;
        } elseif ($status === BookingChangeRequest::REFUND_NOT_APPLICABLE) {
            $status = BookingChangeRequest::REFUND_PENDING;
        }

        $change->forceFill([
            'refund_amount' => $amount,
            'refund_percentage' => $total > 0 ? (int) round($amount / $total * 100) : 0,
            'refund_status' => $status,
            'refund_note' => $this->cleanText($note) ?? $change->refund_note,
        ])->save();

        ActivityLog::log(
            'Booking refund amount overridden',
            Booking::class,
            $change->booking_id,
            User::class,
            $admin->id,
            [
                'change_request_id' => $change->id,
                'before' => $before,
                'after' => [
                    'refund_percentage' => $change->refund_percentage,
                    'refund_amount' => $change->refund_amount,
                    'refund_status' => $change->refund_status,
                ],
                'note' => $change->refund_note,
            ]
        );

        return [
            'ok' => true,
            'message' => 'Refund amount updated.',
            'request' => $change->fresh(),
        ];
    }

    /**
     * @return array{ok: bool, message: string, code?: string, request?: BookingChangeRequest}
     */
    public function markRefunded(
        BookingChangeRequest $change,
        User $admin,
        ?string $note = null,
        ?string $reference = null
    ): array {
        if ($change->type !== BookingChangeRequest::TYPE_CANCELLATION
            || $change->status !== BookingChangeRequest::STATUS_APPROVED) {
            return $this->fail('Only an approved cancellation can be marked refunded.', 'not_refundable');
        }

        if ($change->refund_status === BookingChangeRequest::REFUND_REFUNDED) {
            return $this->fail('This refund is already marked as refunded.', 'already_refunded');
        }

        // A refund of zero is not a transfer. Requiring a positive snapshot
        // stops an empty "mark as sent" from hiding money that never moved.
        if (round((float) ($change->refund_amount ?? 0), 2) <= 0) {
            return $this->fail(
                'Set a refund amount before marking the money as sent.',
                'missing_amount'
            );
        }

        $change->forceFill([
            'refund_status' => BookingChangeRequest::REFUND_REFUNDED,
            'refunded_at' => now(),
            'refund_note' => $this->cleanText($note) ?? $change->refund_note,
            'refund_reference' => $this->cleanText($reference) ?? $change->refund_reference,
        ])->save();

        ActivityLog::log(
            'Booking refund marked as refunded',
            Booking::class,
            $change->booking_id,
            User::class,
            $admin->id,
            [
                'change_request_id' => $change->id,
                'refund_note' => $change->refund_note,
            ]
        );

        // The manual path is silent otherwise: the traveller would only notice
        // the refund by reopening the booking. Reuse the same notification the
        // automatic path sends, without letting a push failure undo the refund.
        $booking = $change->booking()->first();

        if ($booking !== null) {
            try {
                app(PushNotificationService::class)->notifyRefundResult(
                    $booking,
                    (float) $change->refund_amount,
                    true
                );
            } catch (\Throwable $e) {
                Log::warning('Manual refund push notification failed', [
                    'change_request_id' => $change->id,
                    'booking_id' => $booking->id,
                    'error' => $e->getMessage(),
                ]);
            }

            app(TravelerMailer::class)->refundCompleted(
                $booking,
                (float) $change->refund_amount,
                $change->refund_reference,
                $change->refunded_at
            );
        }

        return [
            'ok' => true,
            'message' => 'Refund marked as refunded.',
            'request' => $change->fresh(),
        ];
    }

    /**
     * Apply an approved date change.
     *
     * Runs inside the caller's transaction, with the change request and the
     * booking already locked. The package row is locked too so a simultaneous
     * booking cannot take the last seat between the check and the update.
     *
     * The ticket version is bumped: every QR or backup code issued for the old
     * date stops working, and the app re-issues a token for the new date the
     * next time the ticket is opened.
     *
     * @return array{ok: bool, message: string, code?: string, request?: BookingChangeRequest}
     */
    private function approveReschedule(
        BookingChangeRequest $locked,
        Booking $booking,
        User $admin,
        ?string $adminNote
    ): array {
        $target = $locked->requested_date;

        if ($target === null) {
            return $this->fail('This request has no target date.', 'missing_date');
        }

        if ($booking->payment_status !== 'paid' || $booking->booking_status !== 'confirmed') {
            return $this->fail(
                'Only a paid, confirmed booking can be moved to another date.',
                'not_changeable'
            );
        }

        $today = CarbonImmutable::now((string) config('travelo.ticket.timezone', config('app.timezone')))
            ->startOfDay();

        if ($target->lt($today)) {
            return $this->fail('The requested visit date has already passed.', 'past_visit');
        }

        $package = TourPackage::query()
            ->whereKey($booking->tour_package_id)
            ->lockForUpdate()
            ->first();

        if ($package === null) {
            return $this->fail('The tour package no longer exists.', 'missing_package');
        }

        $availability = $this->availability->forDate(
            $package,
            $target,
            max(1, (int) $booking->people_count)
        );

        if (! $availability['available']) {
            return $this->fail(
                $availability['message'].' The date change cannot be approved until seats are free.',
                (string) $availability['reason']
            );
        }

        $previousDate = $booking->booking_date?->toDateString();

        $booking->forceFill([
            'booking_date' => $target->toDateString(),
            'ticket_version' => max(1, (int) $booking->ticket_version) + 1,
        ])->save();

        // A date change never moves money, so the refund snapshot stays empty
        // and the refund actions in the admin panel stay hidden.
        $locked->refund_status = BookingChangeRequest::REFUND_NOT_APPLICABLE;
        $locked->refund_percentage = null;
        $locked->refund_amount = null;

        ActivityLog::log(
            'Booking rescheduled by approved request',
            Booking::class,
            $booking->id,
            User::class,
            $admin->id,
            [
                'change_request_id' => $locked->id,
                'from_date' => $previousDate,
                'to_date' => $target->toDateString(),
                'ticket_version' => (int) $booking->ticket_version,
            ]
        );

        $locked->status = BookingChangeRequest::STATUS_APPROVED;
        $locked->reviewed_by = $admin->id;
        $locked->reviewed_at = now();
        $locked->admin_note = $this->cleanText($adminNote);
        $locked->save();

        return [
            'ok' => true,
            'message' => 'Date change approved. The trip now starts on '
                .$target->format('d M Y').' and the previous ticket is no longer valid.',
            'request' => $locked->fresh(['booking.tourPackage', 'user']),
        ];
    }

    private function cleanText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array{ok: false, message: string, code: string}
     */
    private function fail(string $message, string $code): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code];
    }
}
