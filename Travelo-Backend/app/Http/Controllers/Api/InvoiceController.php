<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Traveller invoice for one of the caller's paid bookings.
 *
 * Ownership is enforced by scoping the lookup through the authenticated user's
 * bookings, so another account gets a 404 and never sees an invoice number.
 */
class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices
    ) {}

    public function show(Request $request, int $id): JsonResponse
    {
        $booking = $this->loadInvoiceableBooking($request, $id);

        return response()->json([
            'success' => true,
            'data' => $this->invoices->forBooking($booking),
        ]);
    }

    public function download(Request $request, int $id): Response
    {
        $booking = $this->loadInvoiceableBooking($request, $id);

        return response($this->invoices->renderHtml($booking), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->invoices->downloadFileName($booking).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Real PDF invoice (A4) for printing and email attachments.
     */
    public function pdf(Request $request, int $id): Response
    {
        $booking = $this->loadInvoiceableBooking($request, $id);

        return response($this->invoices->renderPdf($booking), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->invoices->pdfFileName($booking).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Calendar file (.ics) so the visit lands in the traveller's calendar with
     * the meeting point, visit time and operator in the description.
     */
    public function calendar(Request $request, int $id): Response
    {
        $booking = $this->loadInvoiceableBooking($request, $id);
        $package = $booking->tourPackage;
        $date = $booking->booking_date;

        $summary = $package?->title ?? 'Travelo trip';
        $location = collect([
            $package?->meeting_point,
            $package?->destination?->name,
            $package?->destination?->city,
        ])->filter()->implode(', ');

        $description = collect([
            'Booking #'.$booking->id,
            $package?->visit_time ? 'Jam kunjungan: '.$package->visit_time : null,
            $package?->operator_name ? 'Operator: '.$package->operator_name : null,
            $package?->operator_phone ? 'Kontak: '.$package->operator_phone : null,
            'Buka e-ticket di aplikasi Travelo untuk QR masuk.',
        ])->filter()->implode("\n");

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Travelo//Booking//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:booking-'.$booking->id.'@travelo',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$date?->format('Ymd'),
            'DTEND;VALUE=DATE:'.$date?->copy()->addDay()?->format('Ymd'),
            'SUMMARY:'.$this->ics($summary),
            'LOCATION:'.$this->ics($location),
            'DESCRIPTION:'.$this->ics($description),
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $body = collect($lines)
            ->flatMap(fn (string $line) => $this->fold($line))
            ->implode("\r\n")."\r\n";

        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="travelo-booking-'.$booking->id.'.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function ics(string $value): string
    {
        return str_replace(
            ['\\', "\r\n", "\n", ',', ';'],
            ['\\\\', '\\n', '\\n', '\\,', '\\;'],
            trim($value)
        );
    }

    /**
     * RFC 5545 asks for lines of at most 75 octets folded with CRLF + space.
     *
     * @return array<int, string>
     */
    private function fold(string $line): array
    {
        if (strlen($line) <= 75) {
            return [$line];
        }

        $parts = [];
        $chunk = $line;
        $first = true;

        while (strlen($chunk) > 0) {
            $size = $first ? 75 : 74;
            $parts[] = ($first ? '' : ' ').substr($chunk, 0, $size);
            $chunk = substr($chunk, $size);
            $first = false;
        }

        return $parts;
    }

    private function loadInvoiceableBooking(Request $request, int $id): Booking
    {
        $booking = $request->user()
            ->bookings()
            ->with(['tourPackage.destination', 'payment', 'promo', 'user'])
            ->findOrFail($id);

        abort_if(
            ! $this->invoices->isInvoiceable($booking),
            409,
            'An invoice is available only after the payment is confirmed.'
        );

        return $booking;
    }
}
