<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingVisitor;
use App\Models\Destination;
use App\Models\DeviceToken;
use App\Models\LoginOtp;
use App\Models\Payment;
use App\Models\RefundCredit;
use App\Models\Review;
use App\Models\SavedIdentity;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\FirebaseAuthService;
use App\Services\RefundCreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Deleting an account must leave nothing behind and must free the email, so
 * the same person has to register again from scratch.
 */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        // The Firebase Admin SDK would otherwise talk to Google.
        $this->mock(FirebaseAuth::class, function (MockInterface $mock) {
            $mock->shouldReceive('deleteUser')->andReturnNull()->byDefault();
        });

        $this->user = User::create([
            'firebase_uid' => 'uid-delete-me',
            'name' => 'Traveller Hapus',
            'email' => 'hapus@example.com',
            'role' => User::ROLE_TRAVELLER,
            'email_verified_at' => now(),
            'photo' => 'https://example.com/avatar.jpg',
        ]);

        $destination = Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
        ]);

        $package = TourPackage::create([
            'destination_id' => $destination->id,
            'title' => 'Bali Trip',
            'price' => 1000000,
            'duration_days' => 3,
            'max_people' => 10,
        ]);

        $this->booking = Booking::create([
            'user_id' => $this->user->id,
            'tour_package_id' => $package->id,
            'booking_date' => now()->addDays(5)->toDateString(),
            'people_count' => 1,
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
            'ticket_usage_status' => 'unused',
        ]);

        Payment::create([
            'booking_id' => $this->booking->id,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'amount' => 1000000,
            'paid_at' => now(),
        ]);

        Review::create([
            'user_id' => $this->user->id,
            'booking_id' => $this->booking->id,
            'destination_id' => $destination->id,
            'rating' => 5,
            'comment' => 'Bagus',
            'status' => 'published',
        ]);

        app(RefundCreditService::class)->issue(
            $this->user,
            250000,
            note: 'Test credit'
        );

        DeviceToken::create([
            'user_id' => $this->user->id,
            'token' => 'device-token-abc',
            'platform' => 'android',
        ]);

        LoginOtp::create([
            'email' => $this->user->email,
            'firebase_uid' => $this->user->firebase_uid,
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);
    }

    private function withIdentityFile(): void
    {
        Storage::fake('local');

        $path = 'visitor-identities/'.$this->booking->id.'/ktp.pdf';
        Storage::disk('local')->put($path, 'synthetic-ktp');

        BookingVisitor::create([
            'booking_id' => $this->booking->id,
            'is_booker' => true,
            'name' => 'Traveller Hapus',
            'identity_type' => 'ktp',
            'identity_number' => '3171234567890001',
            'document_path' => $path,
            'document_mime' => 'application/pdf',
            'document_size' => 13,
            'document_status' => BookingVisitor::DOC_VERIFIED,
            'document_uploaded_at' => now(),
        ]);

        SavedIdentity::create([
            'user_id' => $this->user->id,
            'name' => 'Traveller Hapus',
            'identity_type' => 'ktp',
            'identity_number' => '3171234567890001',
        ]);
    }

    public function test_a_traveller_can_delete_their_own_account_and_everything_goes(): void
    {
        $this->withIdentityFile();
        $token = $this->user->createToken('auth-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/account', ['confirm_email' => 'hapus@example.com'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.bookings_removed', 1)
            ->assertJsonPath('data.documents_removed', 1);

        $this->assertDatabaseMissing('users', ['id' => $this->user->id]);
        $this->assertDatabaseMissing('bookings', ['id' => $this->booking->id]);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('reviews', 0);
        $this->assertDatabaseCount('refund_credits', 0);
        $this->assertDatabaseCount('device_tokens', 0);
        $this->assertDatabaseCount('booking_visitors', 0);
        $this->assertDatabaseCount('saved_identities', 0);
        $this->assertDatabaseCount('login_otps', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        Storage::disk('local')->assertMissing('visitor-identities/'.$this->booking->id.'/ktp.pdf');
    }

    public function test_the_session_dies_with_the_account(): void
    {
        $token = $this->user->createToken('auth-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/account', ['confirm_email' => 'hapus@example.com'])
            ->assertOk();

        // The guard caches the resolved user for the whole test process.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_the_wrong_email_deletes_nothing(): void
    {
        Sanctum::actingAs($this->user);

        $this->deleteJson('/api/account', ['confirm_email' => 'orang.lain@example.com'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->deleteJson('/api/account', [])
            ->assertStatus(422);

        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseHas('bookings', ['id' => $this->booking->id]);
    }

    public function test_the_firebase_account_is_removed_with_it(): void
    {
        $this->mock(FirebaseAuth::class, function (MockInterface $mock) {
            $mock->shouldReceive('deleteUser')->once()->with('uid-delete-me');
        });

        Sanctum::actingAs($this->user);

        $this->deleteJson('/api/account', ['confirm_email' => 'hapus@example.com'])->assertOk();
    }

    public function test_the_email_has_to_register_again_after_deletion(): void
    {
        Sanctum::actingAs($this->user);

        $this->deleteJson('/api/account', ['confirm_email' => 'hapus@example.com'])->assertOk();

        // A fresh Firebase sign-in (new uid) with the same email starts from
        // zero: no bookings, no reviews, no credit.
        $result = app(FirebaseAuthService::class)->syncUser('uid-brand-new', 'hapus@example.com', 'Traveller Baru');

        $this->assertArrayNotHasKey('error', $result);

        $fresh = $result['user'];

        $this->assertNotSame($this->user->id, $fresh->id);
        $this->assertSame(0, $fresh->bookings()->count());
        $this->assertSame(0, $fresh->reviews()->count());
        $this->assertSame(0.0, (float) RefundCredit::where('user_id', $fresh->id)->sum('remaining_amount'));
        $this->assertNotNull($result['token']);
    }

    public function test_staff_accounts_are_not_part_of_this_endpoint(): void
    {
        // Only travellers hold Sanctum app sessions in normal use, but a staff
        // token must not be able to wipe a portal account either.
        $manager = User::create([
            'firebase_uid' => 'uid-manager-del',
            'name' => 'Manager',
            'email' => 'manager-del@example.com',
            'role' => User::ROLE_MANAGER,
            'password' => bcrypt('synthetic-password'),
        ]);

        Sanctum::actingAs($manager);

        $this->deleteJson('/api/account', ['confirm_email' => 'manager-del@example.com'])
            ->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $manager->id]);
    }

    public function test_an_admin_can_delete_a_traveller_that_still_has_bookings(): void
    {
        $admin = User::create([
            'firebase_uid' => 'uid-admin-del',
            'name' => 'Admin',
            'email' => 'admin-del@example.com',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('synthetic-password'),
        ]);

        $this->actingAs($admin)
            ->delete('/admin/users/'.$this->user->id)
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $this->user->id]);
        $this->assertDatabaseMissing('bookings', ['id' => $this->booking->id]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_the_traveller_directory_offers_a_delete_button(): void
    {
        $admin = User::create([
            'firebase_uid' => 'uid-admin-btn',
            'name' => 'Admin',
            'email' => 'admin-btn@example.com',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('synthetic-password'),
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('action="'.route('admin.users.destroy', $this->user->id).'"', false)
            ->assertSee('Hapus akun '.$this->user->name);
    }
}
