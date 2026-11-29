<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RefundCredit;
use App\Services\RefundCreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Travel credit balance for the signed-in traveller.
 */
class CreditController extends Controller
{
    public function __construct(private readonly RefundCreditService $credits) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $credits = RefundCredit::query()
            ->where('user_id', $user->id)
            ->where('status', RefundCredit::STATUS_ACTIVE)
            ->where('remaining_amount', '>', 0)
            ->where('expires_at', '>', now())
            ->orderBy('expires_at')
            ->get()
            ->map(fn (RefundCredit $credit) => [
                'id' => $credit->id,
                'code' => $credit->code,
                'amount' => (float) $credit->amount,
                'remaining_amount' => (float) $credit->remaining_amount,
                'expires_at' => $credit->expires_at?->toIso8601ZuluString(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'balance' => $this->credits->balance($user),
                'valid_months' => $this->credits->validMonths(),
                'credits' => $credits,
            ],
        ]);
    }
}
