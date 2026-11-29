<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\TourPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public landing page is the first thing a visitor sees: it must render
 * without authentication and show real destinations, including their prices.
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_renders_with_published_destinations(): void
    {
        $destination = Destination::create([
            'name' => 'Kepulauan Raja Ampat',
            'city' => 'Sorong',
            'country' => 'Indonesia',
            'category' => Destination::CATEGORY_PANTAI,
            'description' => 'Terumbu karang terkaya di dunia.',
            'image' => 'https://images.unsplash.com/photo-1518548419970-58e3b4079ab2?w=800',
            'rating' => 4.9,
            'is_popular' => true,
        ]);

        TourPackage::create([
            'destination_id' => $destination->id,
            'title' => 'Raja Ampat 4D3N',
            'price' => 4500000,
            'duration_days' => 4,
            'max_people' => 12,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Pesan perjalanan', false);
        $response->assertSee('Kepulauan Raja Ampat');
        $response->assertSee('Rp 4.500.000');
        $response->assertSee('Masuk panel');
        $response->assertSee(route('legal.terms'), false);
    }

    public function test_the_landing_page_still_renders_when_the_database_is_empty(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada destinasi', false);
    }

    public function test_the_landing_page_does_not_leak_admin_only_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('payments')
            ->assertDontSee('firebase');
    }
}
