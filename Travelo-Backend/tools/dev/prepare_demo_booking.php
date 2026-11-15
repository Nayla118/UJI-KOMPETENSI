<?php

/**
 * Put one booking back into a "ready to demo" state, without touching code.
 *
 * The scanner only redeems a ticket on the visit date, exactly once, and only
 * for a paid + confirmed booking. After a rehearsal those conditions are gone,
 * so this script resets them and prints the credentials to use at the gate.
 *
 * Usage (from Travelo-Backend):
 *   php tools/dev/prepare_demo_booking.php 125           # preview only
 *   php tools/dev/prepare_demo_booking.php 125 --apply   # actually write
 */

use App\Models\Booking;
use App\Models\Payment;
use App\Services\TicketService;

$base = dirname(__DIR__, 2);
require $base.'/vendor/autoload.php';
$app = require_once $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$id = (int) ($argv[1] ?? 0);
$apply = in_array('--apply', $argv, true);

if ($id <= 0) {
    fwrite(STDERR, "Usage: php tools/dev/prepare_demo_booking.php <booking-id> [--apply]\n");
    exit(1);
}

$booking = Booking::with(['payment', 'visitors', 'tourPackage.destination'])->find($id);

if (! $booking) {
    fwrite(STDERR, "Booking #{$id} not found.\n");
    exit(1);
}

$today = now()->toDateString();

$targets = [
    'booking_date' => $today,
    'payment_status' => 'paid',
    'booking_status' => 'confirmed',
    'ticket_status' => Booking::TICKET_UNUSED,
    'ticket_used_at' => null,
];

$current = [
    'booking_date' => (string) $booking->booking_date?->toDateString(),
    'payment_status' => (string) $booking->payment_status,
    'booking_status' => (string) $booking->booking_status,
    'ticket_status' => (string) $booking->ticket_status,
    'ticket_used_at' => (string) $booking->ticket_used_at,
];

echo "Booking #{$booking->id} — ".($booking->tourPackage?->title ?? '-').PHP_EOL;
echo str_repeat('-', 52).PHP_EOL;

foreach ($targets as $field => $target) {
    printf("%-16s %-24s -> %s\n", $field, $current[$field] === '' ? '(empty)' : $current[$field], $target === null ? '(null)' : $target);
}

$payment = $booking->payment;
printf(
    "%-16s %-24s -> %s\n",
    'payment.paid_at',
    $payment?->paid_at?->toIso8601String() ?? '(null)',
    $payment?->paid_at ? '(kept)' : now()->toIso8601String()
);

$documents = $booking->visitors->filter->has_document->count();
printf(
    "%-16s %d visitor(s), %d with document\n",
    'visitors',
    $booking->visitors->count(),
    $documents
);

$tickets = app(TicketService::class);
$reference = $tickets->reference($booking);
$manualCode = $tickets->manualCode($booking);
$token = $tickets->issue($booking)['token'];

echo str_repeat('-', 52).PHP_EOL;
echo "Reference    : {$reference}".PHP_EOL;
echo "Manual code  : {$manualCode}".PHP_EOL;
echo 'QR token     : '.strlen($token)." chars (scan from the invoice/app)".PHP_EOL;

if ($apply) {
    $booking->forceFill($targets)->save();

    if ($payment) {
        $payment->forceFill([
            'payment_status' => Payment::STATUS_PAID,
            'paid_at' => $payment->paid_at ?? now(),
        ])->save();
    }

    echo PHP_EOL.'Applied. The booking is ready for the scanner again.'.PHP_EOL;
} else {
    echo PHP_EOL.'Preview only. Re-run with --apply to write these changes.'.PHP_EOL;
}
