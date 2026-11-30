<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly AccountDeletionService $deletion
    ) {}

    /**
     * Display a listing of travellers.
     *
     * Staff accounts (admin, manager, gate staff, owner) are managed on their
     * own screens, so this directory stays traveller-only.
     */
    public function index(Request $request)
    {
        $search = $request->input('search', '');

        $users = User::query()
            ->where('role', User::ROLE_TRAVELLER)
            ->when($search, function ($query) use ($search) {
                // Grouped so the OR never escapes the traveller filter.
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admin.users.index', compact('users', 'search'));
    }

    /**
     * Display the specified traveller.
     */
    public function show(User $user)
    {
        $this->ensureTraveller($user);

        $user->load(['bookings.tourPackage', 'bookings.payment']);

        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified traveller.
     */
    public function edit(User $user)
    {
        $this->ensureTraveller($user);

        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified traveller.
     */
    public function update(Request $request, User $user)
    {
        $this->ensureTraveller($user);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
        ]);

        $user->update($validated);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully');
    }

    /**
     * Remove the specified traveller and everything tied to it.
     *
     * This is a privacy-grade delete, not a status change: bookings, payments,
     * reviews, credits, waitlists, documents and the Firebase account are all
     * removed. It is refused for staff accounts, which belong to their own
     * panels.
     */
    public function destroy(User $user)
    {
        $this->ensureTraveller($user);

        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete your own account from here.');
        }

        $summary = $this->deletion->delete($user, 'admin');

        return redirect()->route('admin.users.index')
            ->with('success', sprintf(
                'Account deleted. %d booking(s), %d review(s) and %d document(s) removed.%s',
                $summary['bookings'],
                $summary['reviews'],
                $summary['documents'],
                $summary['firebase'] ? '' : ' The Firebase sign-in could not be removed — delete it in the Firebase console.'
            ));
    }

    /**
     * Staff accounts are not part of this directory; a direct URL must not
     * expose or mutate them.
     */
    private function ensureTraveller(User $user): void
    {
        abort_unless($user->role === User::ROLE_TRAVELLER, 404);
    }
}
