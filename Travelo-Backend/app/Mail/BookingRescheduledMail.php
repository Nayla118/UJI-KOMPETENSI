<?php

namespace App\Mail;

use App\Models\BookingChangeRequest;
use App\Services\TicketService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when an admin approves a date change.
 *
 * The previous ticket is already invalid at this point (the version was
 * bumped), so the email must say so instead of implying the old PDF still
 * works.
 */
class BookingRescheduledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public BookingChangeRequest $change) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('travelo.emails.reschedule.subject', [
                'app' => config('mail.from.name', 'Travelo'),
                'reference' => $this->reference(),
            ])
        );
    }

    public function content(): Content
    {
        $booking = $this->change->booking;
        $booking?->loadMissing(['user', 'tourPackage.destination']);

        return new Content(
            view: 'emails.booking-rescheduled',
            text: 'emails.booking-rescheduled-text',
            with: [
                'travellerName' => $booking?->user?->name ?? 'Traveller',
                'reference' => $this->reference(),
                'tripTitle' => $booking?->tourPackage?->title ?? 'Your trip',
                'destination' => $booking?->tourPackage?->destination?->name,
                'oldDate' => $this->change->original_booking_date?->format('d M Y'),
                'newDate' => $this->change->requested_date?->format('d M Y'),
                'peopleCount' => (int) ($booking?->people_count ?? 0),
                'adminNote' => $this->change->admin_note,
            ]
        );
    }

    private function reference(): string
    {
        return $this->change->booking !== null
            ? app(TicketService::class)->reference($this->change->booking)
            : 'TRV-'.str_pad((string) $this->change->booking_id, 6, '0', STR_PAD_LEFT);
    }
}
