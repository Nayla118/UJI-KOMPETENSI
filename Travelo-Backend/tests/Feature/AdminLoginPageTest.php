<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\TourPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin sign-in page doubles as an introduction to Travelo: brand panel,
 * real counts, and the form must all be present in one page.
 */
class AdminLoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_explains_the_product_next_to_the_form(): void
    {
        $destination = Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
        ]);

        TourPackage::create([
            'destination_id' => $destination->id,
            'title' => 'Bali Escape',
            'price' => 500000,
            'duration_days' => 2,
            'max_people' => 10,
        ]);

        $response = $this->get('/admin/login');

        $response->assertOk();
        // Brand panel copy and real counts.
        $response->assertSee('Semua trip, satu panel.', false);
        $response->assertSee('Panel operasional', false);
        $response->assertSee('destinasi', false);
        $response->assertSee('booking', false);
        // The form itself is unchanged for existing tests and staff.
        $response->assertSee('Masuk', false);
        $response->assertSee('Selamat datang kembali.', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('Ingat saya', false);
        // Navigation back to the public site and the legal documents.
        $response->assertSee(route('landing'), false);
        $response->assertSee(route('legal.terms'), false);
        $response->assertSee(route('legal.privacy'), false);
    }

    public function test_the_login_page_still_renders_without_seeded_data(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Masuk', false);
    }
}
