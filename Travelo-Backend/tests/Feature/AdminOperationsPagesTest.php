<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingVisitor;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Two operational pages that close the "invisible queue" gaps:
 *
 * - /admin/visitors: which identity documents still need a manual review,
 *   with verify/reject straight from the queue.
 * - /admin/scanner/history: who scanned which ticket, and when.
 */
class AdminOperationsPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $gateStaff;

    private User $traveller;

    private Destination $destination;

    private TourPackage $package;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(User::ROLE_ADMIN, 'admin');
        $this->manager = $this->makeUser(User::ROLE_MANAGER, 'manager');
        $this->gateStaff = $this->makeUser(User::ROLE_GATE_STAFF, 'gate');
        $this->traveller = $this->makeUser(User::ROLE_TRAVELLER, 'traveller');

        $this->destination = Destination::create([
            'name' => 'Pantai Kuta',
            'city' => 'Kuta',
            'country' => 'Indonesia',
            'category' => 'pantai',
            'region' => 'Bali',
        ]);

        $this->package = TourPackage::create([
            'destination_id' => $this->destination->id,
            'title' => 'Bali Beach Day',
            'price' => 500000,
            'duration_days' => 1,
            'max_people' => 10,
        ]);

        $this->booking = Booking::create([
            'user_id' => $this->traveller->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->addDays(3)->toDateString(),
            'people_count' => 2,
            'subtotal_amount' => 1000000,
            'discount_amount' => 0,
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
        ]);

        BookingVisitor::create([
            'booking_id' => $this->booking->id,
            'is_booker' => true,
            'name' => 'Nadia Pending',
            'identity_type' => BookingVisitor::TYPE_KTP,
            'identity_number' => '3273010101010001',
            'document_path' => 'private/booking-'.$this->booking->id.'/nadia.pdf',
            'document_mime' => 'application/pdf',
            'document_size' => 1024,
            'document_status' => BookingVisitor::DOC_PENDING,
            'document_uploaded_at' => now()->subDays(3),
        ]);

        BookingVisitor::create([
            'booking_id' => $this->booking->id,
            'is_booker' => false,
            'name' => 'Budi Verified',
            'identity_type' => BookingVisitor::TYPE_KTP,
            'identity_number' => '3273010101010002',
            'document_path' => 'private/booking-'.$this->booking->id.'/budi.pdf',
            'document_mime' => 'application/pdf',
            'document_size' => 1024,
            'document_status' => BookingVisitor::DOC_VERIFIED,
            'document_uploaded_at' => now()->subDays(4),
            'document_reviewed_at' => now()->subDays(2),
            'document_reviewed_by' => $this->admin->id,
        ]);
    }

    private function makeUser(string $role, string $suffix, array $overrides = []): User
    {
        return User::create(array_merge([
            'firebase_uid' => 'uid-'.$role.'-'.$suffix.'-'.uniqid(),
            'name' => ucfirst($role).' '.$suffix,
            'email' => $role.'-'.$suffix.'-'.uniqid().'@example.com',
            'role' => $role,
            'is_active' => true,
            'password' => bcrypt('password'),
        ], $overrides));
    }

    private function scannedBooking(string $usedAt = '-2 hours'): Booking
    {
        return Booking::create([
            'user_id' => $this->traveller->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->toDateString(),
            'people_count' => 2,
            'subtotal_amount' => 1000000,
            'discount_amount' => 0,
            'total_price' => 1000000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
            'ticket_status' => Booking::TICKET_USED,
            'ticket_used_at' => now()->parse($usedAt),
            'ticket_used_by' => $this->gateStaff->id,
        ]);
    }

    // ---------- Visitor documents queue ----------

    public function test_the_queue_lists_only_documents_waiting_for_review(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index'))
            ->assertOk()
            ->assertSee('Nadia Pending')
            ->assertDontSee('Budi Verified')
            ->assertSee('Waiting 3 days');
    }

    public function test_the_status_filter_shows_reviewed_documents(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index', ['status' => 'verified']))
            ->assertOk()
            ->assertSee('Budi Verified')
            ->assertDontSee('Nadia Pending');
    }

    public function test_the_queue_can_be_searched_by_visitor_name_and_booking_id(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index', ['search' => 'Nadia']))
            ->assertOk()
            ->assertSee('Nadia Pending');

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index', ['search' => (string) $this->booking->id]))
            ->assertOk()
            ->assertSee('Nadia Pending');
    }

    public function test_a_manager_can_review_from_the_queue_and_the_status_is_saved(): void
    {
        $visitor = BookingVisitor::where('name', 'Nadia Pending')->firstOrFail();

        $this->actingAs($this->manager)
            ->get(route('admin.visitors.index'))
            ->assertOk();

        $this->actingAs($this->manager)
            ->patchJson(route('admin.visitors.document-review', $visitor), [
                'status' => 'verified',
            ])
            ->assertOk()
            ->assertJsonPath('data.document_status', 'verified');

        $this->assertSame(BookingVisitor::DOC_VERIFIED, $visitor->fresh()->document_status);
        $this->assertSame($this->manager->id, $visitor->fresh()->document_reviewed_by);
    }

    public function test_gate_staff_and_travellers_cannot_open_the_document_queue(): void
    {
        $this->actingAs($this->gateStaff)
            ->get(route('admin.visitors.index'))
            ->assertForbidden();

        $this->actingAs($this->traveller)
            ->get(route('admin.visitors.index'))
            ->assertForbidden();
    }

    // ---------- Scan history ----------

    public function test_the_scan_history_lists_redemptions_with_the_operator(): void
    {
        $scanned = $this->scannedBooking();

        $this->actingAs($this->admin)
            ->get(route('admin.scanner.history'))
            ->assertOk()
            ->assertSee('Booking #'.$scanned->id)
            ->assertSee($this->gateStaff->name)
            ->assertSee('Pantai Kuta');
    }

    public function test_the_scan_history_can_be_filtered_by_date(): void
    {
        $recent = $this->scannedBooking('-2 hours');
        $old = $this->scannedBooking('-10 days');

        $this->actingAs($this->admin)
            ->get(route('admin.scanner.history', [
                'from' => now()->subDay()->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Booking #'.$recent->id)
            ->assertDontSee('Booking #'.$old->id);
    }

    public function test_the_scan_history_can_be_searched_by_staff_name(): void
    {
        $this->scannedBooking();

        $this->actingAs($this->admin)
            ->get(route('admin.scanner.history', ['search' => $this->gateStaff->name]))
            ->assertOk()
            ->assertSee($this->gateStaff->name);

        $this->actingAs($this->admin)
            ->get(route('admin.scanner.history', ['search' => 'Nobody Here']))
            ->assertOk()
            ->assertSee('No ticket has been scanned with these filters.');
    }

    public function test_gate_staff_cannot_open_the_global_scan_history(): void
    {
        // Gate staff have their own scoped history under /staff/scanner/history.
        $this->actingAs($this->gateStaff)
            ->get(route('admin.scanner.history'))
            ->assertForbidden();
    }

    public function test_a_manager_can_open_the_global_scan_history(): void
    {
        $this->scannedBooking();

        $this->actingAs($this->manager)
            ->get(route('admin.scanner.history'))
            ->assertOk();
    }
}
