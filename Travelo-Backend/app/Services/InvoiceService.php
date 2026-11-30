<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;

/**
 * Builds the traveller-facing invoice for a paid booking.
 *
 * The invoice number is derived from the booking, never generated randomly, so
 * repeated requests (JSON payload, download, later re-download) always return
 * the same number: INV-YYYYMM-000123.
 */
class InvoiceService
{
    public const PREFIX = 'INV';

    public function __construct(
        private readonly TicketService $tickets,
        private readonly TicketQrService $ticketQr,
    ) {}

    /**
     * Only a settled payment has an invoice. The paid_at timestamp is part of
     * the invoice date and the number's month, so it must exist too.
     */
    public function isInvoiceable(Booking $booking): bool
    {
        return $booking->payment_status === Payment::STATUS_PAID
            && $booking->payment !== null
            && $booking->payment->paid_at !== null;
    }

    /**
     * Deterministic invoice number, e.g. INV-202611-000123.
     */
    public function invoiceNumber(Booking $booking): string
    {
        return sprintf(
            '%s-%s-%06d',
            self::PREFIX,
            $this->paidAt($booking)->format('Ym'),
            $booking->getKey()
        );
    }

    /**
     * Invoice data for the JSON endpoint and the print-ready HTML document.
     * Visitor identity numbers are intentionally never included.
     *
     * @return array<string, mixed>
     */
    public function forBooking(Booking $booking): array
    {
        $payment = $booking->payment;
        $paidAt = $this->paidAt($booking);
        $tourPackage = $booking->tourPackage;
        $destination = $tourPackage?->destination;

        return [
            'invoice_number' => $this->invoiceNumber($booking),
            'issued_at' => $paidAt->toIso8601ZuluString(),
            'paid_at' => $paidAt->toIso8601ZuluString(),
            // Timestamp of the generated document. The offline copy can never
            // show live status, so the reader is told when the snapshot was made.
            'generated_at' => now()->toIso8601ZuluString(),
            'booking_id' => (int) $booking->id,
            'booking_status' => $booking->booking_status,
            'customer_name' => $booking->user?->name,
            'tour_package' => [
                'id' => $tourPackage?->id,
                'title' => $tourPackage?->title,
                'destination' => $destination !== null
                    ? [
                        'name' => $destination->name,
                        'city' => $destination->city,
                        'country' => $destination->country,
                    ]
                    : null,
            ],
            'visit_date' => $booking->booking_date?->toDateString(),
            // Practical day-of details for the traveller; every key is nullable
            // because older packages predate these columns.
            'trip_info' => [
                'visit_time' => $tourPackage?->visit_time,
                'meeting_point' => $tourPackage?->meeting_point,
                'operator_name' => $tourPackage?->operator_name,
                'operator_phone' => $tourPackage?->operator_phone,
            ],
            'people_count' => (int) $booking->people_count,
            'travellers' => $tourPackage === null
                ? []
                : app(TripPricingService::class)->breakdown(
                    $tourPackage,
                    (int) ($booking->adult_count ?: $booking->people_count),
                    (int) $booking->child_count,
                    (int) $booking->infant_count
                ),
            'currency' => 'IDR',
            // Legacy bookings never stored a subtotal; effectiveSubtotal()
            // derives it from total + discount.
            'subtotal_amount' => $booking->effectiveSubtotal(),
            'discount_amount' => (float) $booking->discount_amount,
            'promo_code' => $booking->promo?->code,
            'total_amount' => (float) $booking->total_price,
            'payment_method' => $payment?->display_method,
            'payment_type' => $payment?->payment_type,
            'payment_status' => $booking->payment_status,
            'status' => 'paid',
        ];
    }

    /**
     * Print-ready HTML. The backend ships no PDF library, so the document is a
     * self-contained HTML page with @media print rules that browsers and
     * Android viewers can print/save as PDF.
     *
     * The e-ticket QR is embedded as inline SVG so a screenshot of the invoice
     * can be scanned at the gate without opening the app.
     */
    public function renderHtml(Booking $booking, bool $rasterQr = false): string
    {
        return view('invoices.booking', [
            'invoice' => $this->forBooking($booking),
            'ticket' => $this->ticketFor($booking, $rasterQr),
        ])->render();
    }

    /**
     * Real PDF for email attachments and printing. Dompdf renders the same
     * HTML template, so the printed and downloaded documents never diverge.
     *
     * The QR is passed as a PNG here: dompdf's SVG renderer cannot draw the
     * even-odd path Bacon produces, which left the printed ticket unscannable.
     */
    public function renderPdf(Booking $booking): string
    {
        return Pdf::loadHTML($this->renderHtml($booking, rasterQr: true))
            ->setPaper('a4')
            ->setOption('isRemoteEnabled', false)
            ->output();
    }

    public function pdfFileName(Booking $booking): string
    {
        return 'invoice-'.$this->invoiceNumber($booking).'.pdf';
    }

    /**
     * Ticket block for the invoice.
     *
     * Always returns a block, even when the ticket is not usable yet: silently
     * dropping it left travellers holding an invoice with no explanation. The
     * `state` drives how the pass is presented:
     *
     *  ready                -> scannable QR
     *  used / expired       -> reference only, clearly marked as unusable
     *  pending_confirmation -> paid but the booking is not confirmed yet
     *  cancelled            -> booking cancelled, no ticket
     *
     * @return array{
     *     reference: string,
     *     manual_code: string,
     *     usage_status: string,
     *     state: string,
     *     version: int,
     *     token: ?string,
     *     qr_svg: ?string,
     *     qr_image: ?string,
     *     used_at: ?string
     * }
     */
    private function ticketFor(Booking $booking, bool $rasterQr = false): array
    {
        $reference = $this->tickets->reference($booking);
        $usageStatus = $booking->ticket_usage_status;
        $version = max(1, (int) ($booking->ticket_version ?: 1));

        $block = [
            'reference' => $reference,
            'manual_code' => $this->tickets->manualCode($booking),
            'usage_status' => $usageStatus,
            'state' => 'ready',
            'version' => $version,
            'token' => null,
            'qr_svg' => null,
            'qr_image' => null,
            'used_at' => $booking->ticket_used_at?->toIso8601String(),
        ];

        if (! $booking->isPaidAndConfirmed()) {
            $block['state'] = $booking->booking_status === 'cancelled'
                ? 'cancelled'
                : 'pending_confirmation';

            return $block;
        }

        // A used or expired ticket must not be presented as scannable.
        if ($usageStatus !== Booking::TICKET_UNUSED) {
            $block['state'] = $usageStatus;

            return $block;
        }

        $token = $this->tickets->issue($booking)['token'];

        // PDF first: prefer the raster QR the PDF renderer can actually draw.
        $qrImage = $rasterQr ? $this->ticketQr->pngDataUri($token) : null;

        // The XML declaration is only valid at the start of a document; this
        // SVG is inlined into HTML, so drop it.
        $qrSvg = $qrImage === null
            ? preg_replace('/^<\?xml[^>]*\?>\s*/', '', $this->ticketQr->svg($token))
            : null;

        return array_merge($block, [
            'token' => $token,
            'qr_svg' => $qrSvg,
            'qr_image' => $qrImage,
        ]);
    }

    public function downloadFileName(Booking $booking): string
    {
        return 'invoice-'.$this->invoiceNumber($booking).'.html';
    }

    private function paidAt(Booking $booking): CarbonInterface
    {
        // isInvoiceable() guarantees the payment timestamp; the fallbacks keep
        // the document printable for legacy rows instead of crashing.
        return $booking->payment?->paid_at
            ?? $booking->updated_at
            ?? now();
    }
}
