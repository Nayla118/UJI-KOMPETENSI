<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\BookingVisitor;
use App\Services\InvoiceService;
use App\Services\TicketService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Receipt sent once a booking actually becomes paid + confirmed.
 *
 * It deliberately carries no QR token or backup code: email can be forwarded,
 * and the ticket token is the gate credential. The message points to the app,
 * where the signed ticket is issued after every visitor document is complete.
 */
class BookingPaidMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('travelo.emails.booking_paid.subject', [
                'app' => config('mail.from.name', 'Travelo'),
                'reference' => $this->reference(),
            ])
        );
    }

    public function content(): Content
    {
        $this->booking->loadMissing(['user', 'tourPackage.destination', 'payment', 'visitors']);

        $invoice = app(InvoiceService::class);

        return new Content(
            view: 'emails.booking-paid',
            text: 'emails.booking-paid-text',
            with: [
                'travellerName' => $this->booking->user?->name ?? 'Traveller',
                'reference' => $this->reference(),
                'invoiceNumber' => $invoice->isInvoiceable($this->booking)
                    ? $invoice->invoiceNumber($this->booking)
                    : null,
                'tripTitle' => $this->booking->tourPackage?->title ?? 'Your trip',
                'destination' => $this->booking->tourPackage?->destination?->name,
                'visitDate' => $this->booking->booking_date?->format('d M Y'),
                'visitTime' => $this->booking->tourPackage?->visit_time,
                'meetingPoint' => $this->booking->tourPackage?->meeting_point,
                'operatorName' => $this->booking->tourPackage?->operator_name,
                'operatorPhone' => $this->booking->tourPackage?->operator_phone,
                'peopleCount' => (int) $this->booking->people_count,
                'totalPaid' => $this->money((float) $this->booking->total_price),
                'paymentMethod' => $this->booking->payment?->payment_method,
                'paidAt' => $this->booking->payment?->paid_at?->format('d M Y H:i'),
                'documentsPending' => $this->booking->visitors->contains(
                    fn ($visitor) => $visitor->document_status !== BookingVisitor::DOC_VERIFIED
                ),
            ]
        );
    }

    private function reference(): string
    {
        return app(TicketService::class)->reference($this->booking);
    }

    private function money(float $amount): string
    {
        return 'IDR '.number_format($amount, 0, ',', '.');
    }
}
