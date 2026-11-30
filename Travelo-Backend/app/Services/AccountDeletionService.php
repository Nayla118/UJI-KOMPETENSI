<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\LoginOtp;
use App\Models\SavedIdentity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Throwable;

/**
 * Removes a traveller account and everything attached to it.
 *
 * Deleting a user is a privacy request, not a status change: bookings,
 * payments, reviews, credits, waitlists, saved identities, private identity
 * documents, push tokens and sessions all go. The Firebase account is deleted
 * too, so the same email cannot slip back in through the old credentials —
 * the person has to register again.
 *
 * The database cascades do most of the work; what cascades cannot reach is
 * handled explicitly: files on disk, login OTP codes (keyed by email), Sanctum
 * tokens (polymorphic), database sessions, and the Firebase account itself.
 */
class AccountDeletionService
{
    public function __construct(
        private readonly VisitorIdentityService $documents,
        private readonly SavedIdentityService $identities,
    ) {}

    /**
     * @return array{
     *     bookings: int,
     *     payments: int,
     *     reviews: int,
     *     documents: int,
     *     firebase: bool
     * }
     */
    public function delete(User $user, string $initiatedBy = 'self'): array
    {
        $email = (string) $user->email;
        $userId = (int) $user->id;
        $firebaseUid = (string) ($user->firebase_uid ?? '');

        // Counted before the delete so the caller can report what was removed.
        $summary = [
            'bookings' => $user->bookings()->count(),
            'payments' => DB::table('payments')
                ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
                ->where('bookings.user_id', $userId)
                ->count(),
            'reviews' => $user->reviews()->count(),
            'documents' => 0,
            'firebase' => false,
        ];

        // Private identity files live outside the database, per booking and on
        // the account-level saved identity.
        Booking::query()
            ->where('user_id', $userId)
            ->with('visitors')
            ->chunkById(100, function ($bookings) use (&$summary) {
                foreach ($bookings as $booking) {
                    $summary['documents'] += $booking->visitors
                        ->filter(fn ($visitor) => $visitor->document_path !== null)
                        ->count();

                    $this->documents->deleteFilesForBooking($booking);
                }
            });

        $saved = SavedIdentity::query()->where('user_id', $userId)->first();
        if ($saved !== null) {
            if ($saved->getRawOriginal('document_path') !== null) {
                $summary['documents']++;
            }

            $this->identities->deleteIdentity($saved);
        }

        // An uploaded avatar is our own file; a provider URL is not.
        if ($user->hasCustomPhoto()) {
            Storage::disk('public')->delete((string) $user->getRawOriginal('photo'));
        }

        // Firebase first: if this fails we still delete locally (the traveller
        // asked to be forgotten), and the log records that the credential may
        // still exist at the provider.
        $summary['firebase'] = $this->deleteFirebaseAccount($firebaseUid, $email);

        // Rows a cascade cannot reach.
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $userId)->delete();
        LoginOtp::query()->where('email', $email)->delete();

        // Cascades: bookings -> payments, visitors, change requests; plus
        // reviews, refund credits, waitlist entries, promo redemptions, device
        // tokens, regions and destination pivots.
        $user->delete();

        Log::info('Account deleted', [
            'user_id' => $userId,
            'initiated_by' => $initiatedBy,
            'bookings' => $summary['bookings'],
            'documents' => $summary['documents'],
            'firebase_deleted' => $summary['firebase'],
        ]);

        return $summary;
    }

    /**
     * Deleting the Firebase user frees the email, so signing in with the old
     * credentials is impossible and a fresh registration is required.
     */
    private function deleteFirebaseAccount(string $firebaseUid, string $email): bool
    {
        if ($firebaseUid === '') {
            return false;
        }

        try {
            app(FirebaseAuth::class)->deleteUser($firebaseUid);

            return true;
        } catch (Throwable $e) {
            Log::warning('Firebase account could not be deleted; local account removed anyway', [
                'email' => $this->maskEmail($email),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function maskEmail(string $email): string
    {
        $at = strpos($email, '@');
        if ($at === false || $at < 2) {
            return $email;
        }

        return substr($email, 0, 2).str_repeat('*', max(1, $at - 2)).substr($email, $at);
    }
}
