<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingVisitor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Queue of visitor identity documents waiting for a manual review.
 *
 * Verification is the only way a document becomes `verified`, and a booking
 * cannot be issued a ticket until every visitor is verified. Without this page
 * the queue was invisible: staff had to open bookings one by one to find work.
 */
class VisitorDocumentController extends Controller
{
    private const STATUSES = [
        BookingVisitor::DOC_PENDING,
        BookingVisitor::DOC_VERIFIED,
        BookingVisitor::DOC_REJECTED,
    ];

    /** A pending document older than this is highlighted as overdue. */
    private const OVERDUE_DAYS = 2;

    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPermission('visitor_documents.view'), 403);

        $status = (string) $request->query('status', BookingVisitor::DOC_PENDING);

        if (! in_array($status, self::STATUSES, true)) {
            $status = BookingVisitor::DOC_PENDING;
        }

        $search = trim((string) $request->query('search', ''));
        $destinationIds = $user->accessibleDestinationIds();

        $base = BookingVisitor::query()
            ->whereIn('document_status', self::STATUSES)
            ->whereNotNull('document_path')
            ->whereHas('booking.tourPackage', function ($package) use ($destinationIds) {
                $package->whereIn('destination_id', $destinationIds);
            });

        $query = (clone $base)->with([
            'booking.tourPackage.destination',
            'booking.user:id,name,email',
        ]);

        $query->where('document_status', $status);

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhereHas('booking.user', fn ($bookingUser) => $bookingUser
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));

                if (ctype_digit($search)) {
                    $sub->orWhere('booking_id', (int) $search);
                }
            });
        }

        // Oldest first: the traveller is waiting to travel and the document
        // gate blocks their ticket.
        if ($status === BookingVisitor::DOC_PENDING) {
            $query->orderByRaw('COALESCE(document_uploaded_at, updated_at) asc');
        } else {
            $query->latest('document_reviewed_at');
        }

        $visitors = $query->paginate(20)->appends($request->query());

        $stats = [
            'pending' => (clone $base)->where('document_status', BookingVisitor::DOC_PENDING)->count(),
            'verified' => (clone $base)->where('document_status', BookingVisitor::DOC_VERIFIED)->count(),
            'rejected' => (clone $base)->where('document_status', BookingVisitor::DOC_REJECTED)->count(),
            'overdue' => (clone $base)
                ->where('document_status', BookingVisitor::DOC_PENDING)
                ->whereNotNull('document_uploaded_at')
                ->where('document_uploaded_at', '<=', now()->subDays(self::OVERDUE_DAYS))
                ->count(),
        ];

        return view('admin.visitors.index', compact('visitors', 'stats', 'status', 'search'))
            ->with('overdueDays', self::OVERDUE_DAYS);
    }
}
