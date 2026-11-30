<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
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
     * Remove the specified traveller.
     */
    public function destroy(User $user)
    {
        $this->ensureTraveller($user);

        // Check if user has bookings
        if ($user->bookings()->count() > 0) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Cannot delete user with existing bookings');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully');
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
