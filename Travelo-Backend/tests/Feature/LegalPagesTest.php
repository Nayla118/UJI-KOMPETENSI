<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Public legal pages (no login) linked from the Android sign-up consent, the
 * admin login footer, and every transactional email.
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_terms_page_is_public_and_renders_in_english_by_default(): void
    {
        $this->get('/terms')
            ->assertOk()
            ->assertSee('Terms &amp; Conditions', false)
            ->assertSee('Date changes, cancellation, and refunds')
            ->assertSee(config('travelo.legal.terms_version'));
    }

    public function test_the_terms_page_can_be_read_in_indonesian(): void
    {
        $this->get('/terms?lang=id')
            ->assertOk()
            ->assertSee('Syarat &amp; Ketentuan', false)
            ->assertSee('Perubahan jadwal, pembatalan, dan refund')
            ->assertSee('Kekayaan intelektual');
    }

    public function test_the_privacy_page_is_public_and_shows_the_consent_version(): void
    {
        config(['travelo.privacy_policy_version' => '2026-12-01']);

        $this->get('/privacy?lang=id')
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('2026-12-01')
            ->assertSee('90 hari')
            ->assertSee('Midtrans');
    }

    public function test_an_unknown_language_falls_back_to_the_app_locale(): void
    {
        $this->get('/terms?lang=xx')
            ->assertOk()
            ->assertSee('Terms &amp; Conditions', false)
            ->assertDontSee('Syarat &amp; Ketentuan', false);
    }

    public function test_the_pages_link_to_each_other(): void
    {
        $this->get('/terms')
            ->assertOk()
            ->assertSee(route('legal.privacy'), false);

        $this->get('/privacy')
            ->assertOk()
            ->assertSee(route('legal.terms'), false);
    }

    public function test_the_contact_block_uses_the_configured_email_and_entity(): void
    {
        config([
            'travelo.legal.email' => 'halo@travelo.test',
            'travelo.legal.entity' => 'PT Travelo Nusantara',
            'travelo.legal.address' => 'Jl. Contoh No. 1, Jakarta',
        ]);

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('halo@travelo.test')
            ->assertSee('PT Travelo Nusantara')
            ->assertSee('Jl. Contoh No. 1, Jakarta');
    }

    public function test_the_contact_block_degrades_to_the_mail_from_address(): void
    {
        config([
            'travelo.legal.email' => '',
            'mail.from.address' => 'noreply@travelo.test',
        ]);

        $this->get('/terms')
            ->assertOk()
            ->assertSee('noreply@travelo.test');
    }

    public function test_the_admin_login_footer_links_to_both_documents(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.privacy'), false);
    }
}
