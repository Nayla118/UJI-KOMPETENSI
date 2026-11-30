<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Self-service account deletion for the traveller app.
 *
 * The traveller must type their own email as confirmation: the action is
 * irreversible and removes bookings, payments, reviews, credits and uploaded
 * identity documents. The Firebase account goes too, so the same email has to
 * register again from scratch.
 */
class AccountController extends Controller
{
    public function __construct(
        private readonly AccountDeletionService $deletion
    ) {}

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        // The app's self-service deletion is for traveller accounts only; a
        // portal account is managed (or removed) by an admin.
        abort_unless($user->role === User::ROLE_TRAVELLER, 403);

        $confirmation = (string) $request->input('confirm_email', '');

        if (! Str::is('*@*', $confirmation) || ! hash_equals(
            Str::lower((string) $user->email),
            Str::lower(Str::trim($confirmation))
        )) {
            return response()->json([
                'success' => false,
                'message' => __('travelo.account.confirm_email_mismatch'),
                'errors' => [
                    'confirm_email' => [__('travelo.account.confirm_email_mismatch')],
                ],
            ], 422);
        }

        $summary = $this->deletion->delete($user, 'self');

        return response()->json([
            'success' => true,
            'message' => __('travelo.account.deleted'),
            'data' => [
                'bookings_removed' => $summary['bookings'],
                'documents_removed' => $summary['documents'],
            ],
        ]);
    }
}
