<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public legal pages reachable without an account.
 *
 * They are linked from the Android sign-up consent, the admin login footer, and
 * every transactional email, so a traveller can read the terms and the privacy
 * policy before handing over an identity document.
 */
class LegalController extends Controller
{
    private const LANGS = ['id', 'en'];

    public function terms(Request $request): View
    {
        return $this->render($request, 'terms', config('travelo.legal.terms_version'));
    }

    public function privacy(Request $request): View
    {
        return $this->render($request, 'privacy', config('travelo.privacy_policy_version'));
    }

    private function render(Request $request, string $page, ?string $version): View
    {
        $requested = (string) $request->query('lang', '');

        if (in_array($requested, self::LANGS, true)) {
            app()->setLocale($requested);
        }

        $email = trim((string) config('travelo.legal.email'));

        if ($email === '') {
            $email = (string) config('mail.from.address');
        }

        $entity = trim((string) config('travelo.legal.entity'));

        return view('legal.'.$page, [
            'page' => $page,
            'sections' => (array) __('legal.'.$page.'.sections'),
            'locale' => app()->getLocale(),
            'version' => $version,
            'updatedAt' => config('travelo.legal.updated_at'),
            'entity' => $entity !== '' ? $entity : (string) config('app.name', 'Travelo'),
            'contactEmail' => $email !== '' ? $email : null,
            'address' => trim((string) config('travelo.legal.address')),
        ]);
    }
}
