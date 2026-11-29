<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingVisitor;
use App\Models\Destination;
use App\Models\User;
use App\Services\TicketService;
use App\Services\VisitorIdentityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gate-facing operations for the scanner.
 *
 * Authorization is enforced here (and again in TicketService for the
 * destination check): admins cover every destination; gate_staff cover only
 * the destinations in their assigned regions.
 */
class TicketController extends Controller
{
    public function __construct(
        protected TicketService $tickets,
        protected VisitorIdentityService $documents
    ) {}

    /**
     * Camera + manual-token scanner used by admin and owners.
     */
    public function scanner(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPermission('tickets.redeem'), 403);

        $destinations = $user->isAdmin()
            ? collect()
            : Destination::query()
                ->whereIn('id', $user->accessibleDestinationIds())
                ->orderBy('name')
                ->pluck('name');

        return view('admin.scanner', [
            'isAdmin' => $user->isAdmin(),
            'isGateStaff' => $user->isGateStaff(),
            'destinations' => $destinations,
        ]);
    }

    /**
     * Atomically redeem a signed ticket token at the gate.
     */
    public function redeem(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPermission('tickets.redeem'), 403);

        $validator = validator($request->all(), [
            'token' => 'required|string|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->tickets->redeem((string) $request->input('token'), $user);

        // Gate staff only receive operational fields: valid/invalid, booker,
        // package, people count and visit date. No money, email/phone,
        // identity number, document, reference or destination.
        $data = $user->isGateStaff()
            ? $this->gateStaffScanPayload($result)
            : $result['data'];

        if ($result['ok']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => $data,
            ]);
        }

        $status = match ($result['reason']) {
            TicketService::REASON_FORBIDDEN => 403,
            TicketService::REASON_INVALID_TOKEN => 422,
            default => 409,
        };

        return response()->json([
            'success' => false,
            'message' => $result['message'],
            'reason' => $result['reason'],
            'data' => $data,
        ], $status);
    }

    /**
     * @param  array{ok: bool, reason: ?string, message: string, data: array<string, mixed>}  $result
     * @return array<string, mixed>
     */
    private function gateStaffScanPayload(array $result): array
    {
        $data = $result['data'];

        return array_filter([
            'valid' => (bool) ($data['valid'] ?? $result['ok']),
            'holder_name' => $data['holder_name'] ?? null,
            'package' => $data['package'] ?? null,
            'visitor_count' => $data['visitor_count'] ?? null,
            'visit_date' => $data['visit_date'] ?? null,
        ], static fn ($value) => $value !== null);
    }

    /**
     * Legitimate reissue: invalidates old tokens by bumping the version.
     */
    public function reissue(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPermission('tickets.reissue'), 403);

        $booking->loadMissing('tourPackage.destination', 'payment');

        $result = $this->tickets->reissue($booking);

        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 409);
        }

        ActivityLog::log(
            'Ticket reissued',
            Booking::class,
            $booking->id,
            User::class,
            $user->id,
            ['ticket_version' => $booking->refresh()->ticket_version]
        );

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'booking_id' => $booking->id,
                'ticket_version' => $booking->ticket_version,
                'ticket_token' => $result['token'],
            ],
        ]);
    }

    /**
     * Global redemption log for the portal: every ticket scanned at a gate,
     * with the operator and destination. Gate staff see only their own scans
     * at /staff/scanner/history; this page is for supervisors.
     */
    public function history(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPermission('scanner.history.all'), 403);

        $from = $this->parseDate($request->query('from'))?->startOfDay();
        $to = $this->parseDate($request->query('to'))?->endOfDay();
        $search = trim((string) $request->query('search', ''));

        $query = Booking::query()
            ->whereNotNull('ticket_used_at')
            ->with([
                'user:id,name,email',
                'scannedBy:id,name,email',
                'tourPackage.destination',
            ])
            ->orderByDesc('ticket_used_at');

        if ($from !== null) {
            $query->where('ticket_used_at', '>=', $from);
        }

        if ($to !== null) {
            $query->where('ticket_used_at', '<=', $to);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->whereHas('user', fn ($bookingUser) => $bookingUser
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('scannedBy', fn ($staff) => $staff
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('tourPackage.destination', fn ($destination) => $destination
                        ->where('name', 'like', "%{$search}%"));

                if (ctype_digit($search)) {
                    $sub->orWhere('id', (int) $search)
                        ->orWhere('ticket_used_by', (int) $search);
                }
            });
        }

        $bookings = $query->paginate(25)->appends($request->query());

        $stats = [
            'today' => Booking::query()->whereDate('ticket_used_at', now()->toDateString())->count(),
            'week' => Booking::query()->where('ticket_used_at', '>=', now()->subDays(7))->count(),
            'total' => Booking::query()->whereNotNull('ticket_used_at')->count(),
        ];

        return view('admin.scanner-history', compact('bookings', 'stats', 'search', 'from', 'to'));
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Manual document review. This is the only path to `verified`.
     */
    public function reviewDocument(Request $request, BookingVisitor $visitor): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPermission('visitor_documents.view'), 403);

        $visitor->loadMissing('booking.tourPackage.destination');

        $destinationId = $visitor->booking?->tourPackage?->destination_id;

        abort_unless($user->canViewVisitorDocuments($destinationId), 403);

        $validator = validator($request->all(), [
            'status' => 'required|in:verified,rejected',
            'reason' => 'required_if:status,rejected|nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (! $visitor->hasStoredDocument()) {
            return response()->json([
                'success' => false,
                'message' => 'There is no document on file to review.',
            ], 409);
        }

        $visitor->forceFill([
            'document_status' => $request->input('status'),
            'document_reviewed_at' => now(),
            'document_reviewed_by' => $user->id,
            'document_rejection_reason' => $request->input('status') === BookingVisitor::DOC_REJECTED
                ? $request->input('reason')
                : null,
        ])->save();

        ActivityLog::log(
            'Visitor identity document reviewed',
            BookingVisitor::class,
            $visitor->id,
            User::class,
            $user->id,
            [
                'booking_id' => $visitor->booking_id,
                'status' => $visitor->document_status,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Document review saved.',
            'data' => $visitor->refresh(),
        ]);
    }

    /**
     * Document view, scoped to the user's destination.
     */
    public function downloadDocument(Request $request, BookingVisitor $visitor)
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPermission('visitor_documents.view'), 403);

        $visitor->loadMissing('booking.tourPackage.destination');

        $destinationId = $visitor->booking?->tourPackage?->destination_id;

        abort_unless($user->canViewVisitorDocuments($destinationId), 403);

        return $this->documents->download($visitor);
    }
}
