<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\TicketService;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when refund money has actually left (manual "mark as sent" or a
 * successful Midtrans refund). The amount and reference are the snapshots
 * stored on the change request, never recalculated here.
 */
class RefundCompletedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public float $amount,
        public ?string $reference = null,
        public ?CarbonInterface $refundedAt = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('travelo.emails.refund.subject', [
                'app' => config('mail.from.name', 'Travelo'),
                'reference' => app(TicketService::class)->reference($this->booking),
            ])
        );
    }

    public function content(): Content
    {
        $this->booking->loadMissing(['user', 'tourPackage.destination']);

        return new Content(
            view: 'emails.refund-completed',
            text: 'emails.refund-completed-text',
            with: [
                'travellerName' => $this->booking->user?->name ?? 'Traveller',
                'bookingReference' => app(TicketService::class)->reference($this->booking),
                'tripTitle' => $this->booking->tourPackage?->title ?? 'Your trip',
                'destination' => $this->booking->tourPackage?->destination?->name,
                'visitDate' => $this->booking->booking_date?->format('d M Y'),
                'refundAmount' => 'IDR '.number_format($this->amount, 0, ',', '.'),
                'refundReference' => $this->reference,
                'refundedAt' => $this->refundedAt?->format('d M Y H:i'),
            ]
        );
    }
}
