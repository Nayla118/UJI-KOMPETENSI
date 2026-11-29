<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\TourPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        // Small, non-sensitive context for the marketing side of the login
        // screen. A fresh install without migrations must still render.
        $featuredImage = null;

        try {
            $stats = [
                'destinations' => Destination::count(),
                'packages' => TourPackage::count(),
                'bookings' => Booking::count(),
            ];

            // One strong photo makes the sign-in screen feel like the product
            // instead of a bare form. Falls back to a gradient when empty.
            $featured = Destination::query()
                ->whereNotNull('image')
                ->orderByDesc('is_popular')
                ->orderByDesc('rating')
                ->first();

            $featuredImage = $featured?->image_url;
        } catch (\Throwable $e) {
            report($e);

            $stats = ['destinations' => 0, 'packages' => 0, 'bookings' => 0];
        }

        return view('admin.login', compact('stats', 'featuredImage'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = $request->user();

            // The web panel is for portal roles only. A local-password
            // traveller account must not receive an authenticated admin
            // session, even before route-level permission middleware runs.
            if (! $user->isPortalUser() || ! $user->isActive()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Email atau password salah, atau akun tidak aktif.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            // Redirect by role after login.
            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'));
            }

            // Manager uses the /admin panel.
            if ($user->isManager()) {
                return redirect()->intended(route('admin.dashboard'));
            }

            // Gate staff have exactly one operational screen.
            if ($user->isGateStaff()) {
                return redirect()->intended(route('staff.scanner'));
            }

            return back()->withErrors([
                'email' => 'Email atau password salah, atau akun tidak aktif.',
            ])->onlyInput('email');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
