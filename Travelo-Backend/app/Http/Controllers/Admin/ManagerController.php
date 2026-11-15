<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin management of manager accounts: CRUD, activate/deactivate,
 * reset password (temporary), activity logging.
 * Only admin may create/modify manager accounts.
 *
 * Managers can access every destination, so there is no per-manager
 * destination assignment.
 */
class ManagerController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::where('role', User::ROLE_MANAGER)
            ->withCount('createdStaff');

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $managers = $query->latest()->paginate(15)->appends($request->query());

        return view('admin.managers.index', compact('managers'));
    }

    public function create(): View
    {
        return view('admin.managers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:255'],
        ]);

        $tempPassword = Str::random(16);

        $manager = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($tempPassword),
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
            'created_by' => $request->user()?->id,
            'phone' => $validated['phone'] ?? null,
            'email_verified_at' => now(),
        ]);

        ActivityLog::log(
            'Manager account created',
            User::class,
            $manager->id,
            null,
            null,
            [
                'manager_id' => $manager->id,
                'temp_password_shown' => true,
            ]
        );

        return redirect()->route('admin.managers.index')
            ->with('temp_password', $tempPassword)
            ->with('temp_password_manager', $manager->name)
            ->with('success', 'Akun manager berhasil dibuat. Password sementara ditampilkan di bawah.');
    }

    public function edit(User $manager): View
    {
        abort_unless($manager->role === User::ROLE_MANAGER, 403);

        return view('admin.managers.edit', compact('manager'));
    }

    public function update(Request $request, User $manager): RedirectResponse
    {
        abort_unless($manager->role === User::ROLE_MANAGER, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$manager->id],
            'phone' => ['nullable', 'string', 'max:255'],
        ]);

        $manager->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        ActivityLog::log(
            'Manager account updated',
            User::class,
            $manager->id,
            null,
            null,
            [
                'manager_id' => $manager->id,
            ]
        );

        return redirect()->route('admin.managers.index')
            ->with('success', 'Akun manager diperbarui.');
    }

    public function toggleActive(User $manager): RedirectResponse
    {
        abort_unless($manager->role === User::ROLE_MANAGER, 403);

        $manager->update(['is_active' => ! $manager->is_active]);

        ActivityLog::log(
            $manager->is_active ? 'Manager account activated' : 'Manager account deactivated',
            User::class,
            $manager->id,
            null,
            null,
            ['manager_id' => $manager->id, 'is_active' => $manager->is_active]
        );

        return back()->with('success', 'Status akun manager diperbarui.');
    }

    public function resetPassword(User $manager): RedirectResponse
    {
        abort_unless($manager->role === User::ROLE_MANAGER, 403);

        $tempPassword = Str::random(16);
        $manager->update(['password' => Hash::make($tempPassword)]);

        ActivityLog::log(
            'Manager password reset',
            User::class,
            $manager->id,
            null,
            null,
            ['manager_id' => $manager->id, 'temp_password_shown' => true]
        );

        return back()->with('temp_password', $tempPassword)
            ->with('temp_password_manager', $manager->name)
            ->with('success', 'Password diganti. Password sementara ditampilkan di bawah.');
    }

    public function destroy(User $manager): RedirectResponse
    {
        abort_unless($manager->role === User::ROLE_MANAGER, 403);

        $manager->destinations()->detach();
        $manager->delete();

        ActivityLog::log(
            'Manager account deleted',
            User::class,
            $manager->id,
            null,
            null,
            ['manager_id' => $manager->id]
        );

        return redirect()->route('admin.managers.index')
            ->with('success', 'Akun manager dihapus.');
    }
}
