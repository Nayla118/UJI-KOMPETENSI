<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffScannerController extends Controller
{
    public function __construct(
        protected TicketService $tickets,
    ) {}

    public function scanner(Request $request): View
    {
        $user = auth()->user();

        abort_unless($user->isGateStaff(), 403);

        $regions = DB::table('user_regions')
            ->where('user_id', $user->id)
            ->pluck('region')
            ->all();
        $destinations = Destination::whereIn('region', $regions)
            ->orderBy('name')
            ->get();

        return view('staff.scanner', [
            'regions' => $regions,
            'destinationNames' => $destinations->pluck('name'),
            'isGateStaff' => true,
        ]);
    }

    public function redeem(Request $request): JsonResponse
    {
        $user = auth()->user();

        abort_unless($user->isGateStaff(), 403);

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
        $data = array_filter([
            'valid' => (bool) ($result['data']['valid'] ?? $result['ok']),
            'holder_name' => $result['data']['holder_name'] ?? null,
            'package' => $result['data']['package'] ?? null,
            'visitor_count' => $result['data']['visitor_count'] ?? null,
            'visit_date' => $result['data']['visit_date'] ?? null,
        ], static fn ($value) => $value !== null);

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
     * The signed-in user's own scans. No other staff member's history is
     * exposed, and the view never shows money or traveller contact details.
     */
    public function history(Request $request): View
    {
        $bookings = Booking::query()
            ->where('ticket_used_by', auth()->id())
            ->with(['tourPackage.destination'])
            ->orderByDesc('ticket_used_at')
            ->paginate(20);

        return view('staff.scanner-history', compact('bookings'));
    }
}
