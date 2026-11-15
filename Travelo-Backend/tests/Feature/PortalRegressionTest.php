<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingVisitor;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression coverage for issues found during the portal audit:
 *
 * - gate_staff leaking into the revenue dashboard
 * - manager being locked out of activity logs / visitor documents
 * - manager ticket reissue + document review having no web UI
 * - promo create page 500
 * - staff edit page 500 (regionNames)
 * - destination region not editable/importable
 * - misleading manager destination-assignment UI
 */
class PortalRegressionTest extends TestCase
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

        DB::table('user_regions')->insert([
            'user_id' => $this->gateStaff->id,
            'region' => 'Bali',
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->package = TourPackage::create([
            'destination_id' => $this->destination->id,
            'title' => 'Paket Bali',
            'price' => 500000,
            'duration_days' => 1,
            'max_people' => 5,
        ]);

        $this->booking = Booking::create([
            'user_id' => $this->traveller->id,
            'tour_package_id' => $this->package->id,
            'booking_date' => now()->toDateString(),
            'people_count' => 1,
            'subtotal_amount' => 500000,
            'discount_amount' => 0,
            'total_price' => 500000,
            'payment_status' => 'paid',
            'booking_status' => 'confirmed',
            'ticket_status' => 'unused',
        ]);

        Payment::create([
            'booking_id' => $this->booking->id,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'amount' => 500000,
            'paid_at' => now(),
        ]);
    }

    private function makeUser(string $role, string $suffix): User
    {
        return User::create([
            'firebase_uid' => 'uid-regression-'.$suffix.'-'.uniqid(),
            'name' => ucfirst($suffix),
            'email' => $suffix.'-'.uniqid().'@example.com',
            'role' => $role,
            'is_active' => true,
            'password' => bcrypt('password'),
        ]);
    }

    private function makeVisitor(string $status = BookingVisitor::DOC_PENDING): BookingVisitor
    {
        return $this->booking->visitors()->create([
            'is_booker' => true,
            'name' => 'Traveller One',
            'identity_type' => BookingVisitor::TYPE_KTP,
            'identity_number' => '3171234567890001',
            'document_path' => 'visitor-identities/'.$this->booking->id.'/doc.jpg',
            'document_mime' => 'image/jpeg',
            'document_size' => 1024,
            'document_status' => $status,
            'document_uploaded_at' => now(),
        ]);
    }

    /** ---------- Gate staff must not see revenue ---------- */
    public function test_gate_staff_cannot_open_revenue_dashboard_or_reports(): void
    {
        $this->actingAs($this->gateStaff);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/reports')->assertForbidden();
        $this->get('/admin/reports/data')->assertForbidden();
        $this->get('/admin/reports/export')->assertForbidden();
        $this->get('/admin/activity-logs')->assertForbidden();
    }

    public function test_manager_can_open_dashboard_reports_and_activity_logs(): void
    {
        $this->actingAs($this->manager);

        $this->get('/admin')->assertOk();
        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/activity-logs')->assertOk();
    }

    /** ---------- Visitor document review ---------- */
    public function test_manager_can_review_visitor_documents_without_scanner_permission(): void
    {
        $visitor = $this->makeVisitor();

        $this->actingAs($this->manager);

        $this->patchJson(route('admin.visitors.document-review', $visitor), [
            'status' => BookingVisitor::DOC_VERIFIED,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(BookingVisitor::DOC_VERIFIED, $visitor->fresh()->document_status);
        $this->assertSame($this->manager->id, $visitor->fresh()->document_reviewed_by);
    }

    public function test_gate_staff_cannot_review_visitor_documents(): void
    {
        $visitor = $this->makeVisitor();

        $this->actingAs($this->gateStaff)
            ->patchJson(route('admin.visitors.document-review', $visitor), [
                'status' => BookingVisitor::DOC_VERIFIED,
            ])
            ->assertForbidden();

        $this->assertSame(BookingVisitor::DOC_PENDING, $visitor->fresh()->document_status);
    }

    public function test_a_rejected_document_can_be_reviewed_again(): void
    {
        $visitor = $this->makeVisitor(BookingVisitor::DOC_REJECTED);
        $visitor->forceFill([
            'document_rejection_reason' => 'Photo is blurry',
            'document_reviewed_at' => now(),
        ])->save();

        // A rejected document is still on file: the reviewer must be able to
        // see it and correct a mistaken rejection.
        $this->actingAs($this->manager)
            ->get(route('admin.bookings.show', $this->booking))
            ->assertOk()
            ->assertSee('View document')
            ->assertSee('data-doc-review="verified"', false);

        $this->actingAs($this->manager)
            ->patchJson(route('admin.visitors.document-review', $visitor), [
                'status' => BookingVisitor::DOC_VERIFIED,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $visitor = $visitor->fresh();
        $this->assertSame(BookingVisitor::DOC_VERIFIED, $visitor->document_status);
        $this->assertNull($visitor->document_rejection_reason);
    }

    public function test_manager_can_open_booking_detail_with_document_and_reissue_ui(): void
    {
        $this->makeVisitor();

        $this->actingAs($this->manager)
            ->get(route('admin.bookings.show', $this->booking))
            ->assertOk()
            ->assertSee('Visitor Identity Documents')
            ->assertSee('View document')
            ->assertSee('Reissue ticket')
            ->assertSee('data-doc-review="verified"', false)
            ->assertSee('id="reissue-ticket"', false);
    }

    public function test_manager_can_reissue_a_ticket(): void
    {
        $this->actingAs($this->manager)
            ->postJson(route('admin.tickets.reissue', $this->booking))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['booking_id', 'ticket_version', 'ticket_token']]);

        $this->assertSame(2, $this->booking->fresh()->ticket_version);
    }

    /** ---------- Promo create page ---------- */
    public function test_promo_create_page_renders_and_store_works_without_dates(): void
    {
        $this->actingAs($this->manager);

        $this->get(route('admin.promos.create'))
            ->assertOk()
            ->assertSee('Add Promo Code');

        $this->post(route('admin.promos.store'), [
            'code' => 'regression10',
            'description' => 'Regression promo',
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_value' => 10,
            'per_user_limit' => 1,
            'is_active' => 1,
        ])->assertRedirect(route('admin.promos.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promo_codes', [
            'code' => 'REGRESSION10',
            'starts_at' => null,
            'expires_at' => null,
        ]);
    }

    /** ---------- Staff edit/update (regionNames regression) ---------- */
    public function test_manager_can_open_and_update_staff_regions(): void
    {
        $staff = $this->makeUser(User::ROLE_GATE_STAFF, 'editable');
        $staff->update(['created_by' => $this->manager->id]);

        DB::table('user_regions')->insert([
            'user_id' => $staff->id,
            'region' => 'Bali',
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        Destination::create([
            'name' => 'Danau Batur',
            'city' => 'Bangli',
            'country' => 'Indonesia',
            'category' => 'alam',
            'region' => 'Bali Utara',
        ]);

        $this->actingAs($this->manager)
            ->get(route('admin.staff.edit', $staff))
            ->assertOk();

        $this->actingAs($this->manager)
            ->patch(route('admin.staff.update', $staff), [
                'name' => 'Gate Staff Updated',
                'email' => $staff->email,
                'regions' => ['Bali Utara'],
            ])->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(['Bali Utara'], $staff->fresh()->regionNames()->all());
    }

    /** ---------- Destination region ---------- */
    public function test_destination_region_defaults_to_city_and_can_be_edited(): void
    {
        $this->actingAs($this->manager);

        $this->get(route('admin.destinations.create'))
            ->assertOk()
            ->assertSee('Region');

        $this->post(route('admin.destinations.store'), [
            'name' => 'Ubud',
            'city' => 'Gianyar',
            'country' => 'Indonesia',
            'category' => 'budaya',
        ])->assertRedirect(route('admin.destinations.index'));

        $destination = Destination::where('name', 'Ubud')->firstOrFail();
        $this->assertSame('Gianyar', $destination->region);

        $this->get(route('admin.destinations.edit', $destination))
            ->assertOk()
            ->assertSee('Region');

        $this->patch(route('admin.destinations.update', $destination), [
            'name' => 'Ubud',
            'city' => 'Gianyar',
            'country' => 'Indonesia',
            'region' => 'Bali',
            'category' => 'budaya',
        ])->assertRedirect(route('admin.destinations.index'));

        $this->assertSame('Bali', $destination->fresh()->region);
    }

    public function test_destination_csv_import_reads_region_and_defaults_to_city(): void
    {
        $csv = "name,city,country,region\n"
            ."Nusa Penida,Nusa Penida,Indonesia,Bali\n"
            ."Kintamani,Bangli,Indonesia,\n";

        $results = app(ImportService::class)->importDestinations(
            UploadedFile::fake()->createWithContent('destinations.csv', $csv)
        );

        $this->assertTrue($results['success'], implode('; ', $results['errors']));
        $this->assertSame(2, $results['imported']);

        $this->assertDatabaseHas('destinations', ['name' => 'Nusa Penida', 'region' => 'Bali']);
        $this->assertDatabaseHas('destinations', ['name' => 'Kintamani', 'region' => 'Bangli']);
    }

    /** ---------- Manager destination-assignment UI is gone ---------- */
    public function test_manager_forms_do_not_offer_destination_assignment(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.managers.create'))
            ->assertOk()
            ->assertDontSee('name="destinations[]"', false)
            ->assertSee('semua destinasi');

        $this->get(route('admin.managers.edit', $this->manager))
            ->assertOk()
            ->assertDontSee('name="destinations[]"', false)
            ->assertSee('semua destinasi');

        $this->get(route('admin.managers.index'))
            ->assertOk()
            ->assertSee('Semua destinasi');
    }

    public function test_manager_update_ignores_legacy_destination_assignment_input(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.managers.update', $this->manager), [
                'name' => 'Manager Updated',
                'email' => $this->manager->email,
                'destinations' => [$this->destination->id],
            ])->assertRedirect(route('admin.managers.index'));

        $this->assertSame('Manager Updated', $this->manager->fresh()->name);
        $this->assertDatabaseMissing('destination_user', [
            'user_id' => $this->manager->id,
            'destination_id' => $this->destination->id,
        ]);
    }
}
