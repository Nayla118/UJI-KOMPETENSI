<?php

namespace App\Services;

use App\Mail\BookingPaidMail;
use App\Mail\BookingRescheduledMail;
use App\Mail\RefundCompletedMail;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Traveller-facing transactional email.
 *
 * Every message is queued so a slow SMTP provider can never delay a payment
 * webhook or an admin approval. Sending is best-effort: an unconfigured mail
 * driver, a missing address, or a transport error is logged and never changes
 * the booking, the payment, or the refund state.
 */
class TravelerMailer
{
    public function bookingPaid(Booking $booking): void
    {
        $booking->loadMissing(['user', 'tourPackage.destination', 'payment']);

        $this->send(
            $booking->user,
            new BookingPaidMail($booking),
            'booking_paid',
            $booking->id
        );
    }

    public function rescheduleApproved(BookingChangeRequest $change): void
    {
        $change->loadMissing(['booking.user', 'booking.tourPackage.destination', 'user']);

        $booking = $change->booking;

        if ($booking === null) {
            return;
        }

        $this->send(
            $booking->user,
            new BookingRescheduledMail($change),
            'booking_rescheduled',
            $booking->id
        );
    }

    public function refundCompleted(
        Booking $booking,
        float $amount,
        ?string $reference = null,
        ?CarbonInterface $refundedAt = null
    ): void {
        $booking->loadMissing(['user', 'tourPackage.destination']);

        $this->send(
            $booking->user,
            new RefundCompletedMail($booking, $amount, $reference, $refundedAt ?? now()),
            'refund_completed',
            $booking->id
        );
    }

    private function send(?User $user, Mailable $mail, string $context, ?int $bookingId): void
    {
        if (! (bool) config('travelo.email.notifications', true)) {
            return;
        }

        $email = trim((string) ($user?->email ?? ''));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Log::info('Traveller email skipped: no usable address', [
                'context' => $context,
                'booking_id' => $bookingId,
            ]);

            return;
        }

        try {
            Mail::to($email)->queue($mail);
        } catch (\Throwable $e) {
            // Never let email break a payment or refund flow. A transport error
            // after queueing is visible in failed_jobs instead.
            Log::warning('Traveller email could not be queued', [
                'context' => $context,
                'booking_id' => $bookingId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
