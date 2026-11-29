<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Public pages must degrade gracefully: a broken URL gets a branded 404, the
 * landing page is shareable (Open Graph) and the sitemap lists public URLs.
 */
class PublicWebPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_url_gets_the_branded_404_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertStatus(404)
            ->assertSee('Halaman tidak ditemukan', false)
            ->assertSee('Kembali ke beranda', false);
    }

    public function test_error_views_exist_for_the_common_statuses(): void
    {
        foreach ([403, 404, 419, 500, 503] as $code) {
            $this->assertFileExists(resource_path('views/errors/'.$code.'.blade.php'));
        }
    }

    public function test_the_landing_page_has_open_graph_metadata(): void
    {
        Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
            'image' => 'https://images.unsplash.com/photo-1507525429053-4e973242c517?w=800',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('property="og:title"', false);
        $response->assertSee('property="og:image"', false);
        $response->assertSee('name="twitter:card"', false);
        $response->assertSee('rel="canonical"', false);
    }

    public function test_the_download_button_appears_only_when_a_url_is_configured(): void
    {
        $this->get('/')->assertOk()->assertSee('Aplikasi Android segera hadir', false);

        config(['travelo.app.download_url' => 'https://example.com/travelo.apk']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Unduh aplikasi', false)
            ->assertSee('https://example.com/travelo.apk', false);
    }

    public function test_the_sitemap_lists_public_pages(): void
    {
        Destination::create([
            'name' => 'Bali',
            'city' => 'Denpasar',
            'country' => 'Indonesia',
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $body = $response->getContent();
        $this->assertStringContainsString('<urlset', $body);
        $this->assertStringContainsString(url('/'), $body);
        $this->assertStringContainsString(url('/terms'), $body);
        $this->assertStringContainsString(url('/privacy'), $body);
    }
}
