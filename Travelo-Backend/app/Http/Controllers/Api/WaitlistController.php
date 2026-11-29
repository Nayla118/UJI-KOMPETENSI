<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TourPackage;
use App\Models\WaitlistEntry;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Join/cancel the waitlist for a full date.
 *
 * The waitlist never reserves seats: it only promises a notification when the
 * date frees enough seats, and the traveller books normally afterwards.
 */
class WaitlistController extends Controller
{
    public function __construct(protected AvailabilityService $availability) {}

    public function index(Request $request): JsonResponse
    {
        $entries = $request->user()
            ->waitlistEntries()
            ->with('tourPackage:id,title,destination_id')
            ->whereIn('status', [WaitlistEntry::STATUS_WAITING, WaitlistEntry::STATUS_NOTIFIED])
            ->orderBy('date')
            ->get()
            ->map(fn (WaitlistEntry $entry) => $this->payload($entry));

        return response()->json([
            'success' => true,
            'data' => $entries,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tour_package_id' => 'required|exists:tour_packages,id',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'people_count' => 'required|integer|min:1|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $package = TourPackage::findOrFail($request->integer('tour_package_id'));
        $date = (string) $request->input('date');
        $people = $request->integer('people_count');

        if ($people > (int) $package->max_people) {
            return response()->json([
                'success' => false,
                'message' => 'Maximum '.$package->max_people.' people allowed',
            ], 422);
        }

        $state = $this->availability->forDate($package, $date, $people);

        if ($state['available']) {
            return response()->json([
                'success' => false,
                'reason' => 'available',
                'message' => 'This date still has room — book directly instead of joining the waitlist.',
            ], 422);
        }

        if ($state['is_closed']) {
            return response()->json([
                'success' => false,
                'reason' => 'closed',
                'message' => 'This date is closed and cannot be waitlisted.',
            ], 422);
        }

        $entry = WaitlistEntry::updateOrCreate(
            [
                'tour_package_id' => $package->id,
                'user_id' => $request->user()->id,
                'date' => $date,
            ],
            [
                'people_count' => $people,
                'status' => WaitlistEntry::STATUS_WAITING,
                'notified_at' => null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'You will be notified when seats open up for this date.',
            'data' => $this->payload($entry->fresh('tourPackage')),
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $entry = WaitlistEntry::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $entry->update(['status' => WaitlistEntry::STATUS_CANCELLED]);

        return response()->json([
            'success' => true,
            'message' => 'Waitlist entry cancelled.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(WaitlistEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'tour_package_id' => $entry->tour_package_id,
            'tour_package_title' => $entry->tourPackage?->title,
            'date' => $entry->date?->toDateString(),
            'people_count' => (int) $entry->people_count,
            'status' => $entry->status,
            'notified_at' => $entry->notified_at?->toIso8601ZuluString(),
        ];
    }
}
