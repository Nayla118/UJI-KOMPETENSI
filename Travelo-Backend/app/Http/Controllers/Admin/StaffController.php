<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Destination;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staff (gate_staff) management for admin and manager.
 *
 * Scope rule: gate_staff members are assigned regions (not individual
 * destinations). A gate_staff can scan tickets only for destinations whose
 * region matches one of their assigned regions. Staff are deactivated, never
 * deleted, so the audit trail survives.
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('staff.manage'), 403);

        $actor = $request->user();

        $query = User::where('role', User::ROLE_GATE_STAFF);

        if (! $actor->isAdmin()) {
            $query->where('created_by', $actor->id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $staff = $query->latest()->paginate(15)->appends($request->query());

        return view('admin.staff.index', compact('staff'));
    }

    public function create(Request $request): View
    {
        $regions = Destination::query()
            ->whereNotNull('region')
            ->distinct()
            ->pluck('region')
            ->sort()
            ->values();

        return view('admin.staff.create', compact('regions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $availableRegions = Destination::query()
            ->whereNotNull('region')
            ->distinct()
            ->pluck('region')
            ->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'regions' => ['required', 'array', 'min:1'],
            'regions.*' => ['string', Rule::in($availableRegions)],
            // Password diisi langsung oleh admin/manager yang membuat akun.
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $staff = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_GATE_STAFF,
            'is_active' => true,
            'created_by' => $actor->id,
            'email_verified_at' => now(),
        ]);

        foreach ($validated['regions'] as $region) {
            DB::table('user_regions')->insertOrIgnore([
                'user_id' => $staff->id,
                'region' => $region,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        ActivityLog::log(
            'Gate staff created',
            User::class,
            $staff->id,
            User::class,
            $actor->id,
            [
                'staff_id' => $staff->id,
                'role' => $staff->role,
                'regions' => $validated['regions'],
                'created_by' => $actor->id,
                'password_set_by_creator' => true,
            ]
        );

        return redirect()->route('admin.staff.index')
            ->with('success', 'Staf berhasil dibuat. Staf bisa langsung masuk memakai password yang Anda isi.');
    }

    public function edit(Request $request, User $staff): View
    {
        $this->authorizeStaff($request->user(), $staff);

        $assigned = DB::table('user_regions')
            ->where('user_id', $staff->id)
            ->pluck('region')
            ->all();
        $regions = Destination::query()
            ->whereNotNull('region')
            ->distinct()
            ->pluck('region')
            ->sort()
            ->values();

        return view('admin.staff.edit', compact('staff', 'regions', 'assigned'));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeStaff($actor, $staff);

        $availableRegions = Destination::query()
            ->whereNotNull('region')
            ->distinct()
            ->pluck('region')
            ->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'regions' => ['required', 'array', 'min:1'],
            'regions.*' => ['string', Rule::in($availableRegions)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $before = [
            'name' => $staff->name,
            'email' => $staff->email,
            'regions' => $staff->regionNames()->all(),
        ];

        $staff->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        if (! empty($validated['password'])) {
            $staff->password = Hash::make($validated['password']);
        }

        $staff->save();

        DB::table('user_regions')->where('user_id', $staff->id)->delete();
        foreach ($validated['regions'] as $region) {
            DB::table('user_regions')->insert([
                'user_id' => $staff->id,
                'region' => $region,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        ActivityLog::log(
            'Gate staff updated',
            User::class,
            $staff->id,
            User::class,
            $actor->id,
            [
                'staff_id' => $staff->id,
                'before' => $before,
                'after' => [
                    'name' => $staff->name,
                    'email' => $staff->email,
                    'regions' => $validated['regions'],
                ],
                'password_reset' => ! empty($validated['password']),
            ]
        );

        return redirect()->route('admin.staff.index')
            ->with('success', 'Data staf diperbarui.');
    }

    public function resetPassword(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeStaff($actor, $staff);

        $tempPassword = Str::random(16);

        $staff->forceFill(['password' => Hash::make($tempPassword)])->save();

        ActivityLog::log(
            'Gate staff password reset',
            User::class,
            $staff->id,
            User::class,
            $actor->id,
            [
                'staff_id' => $staff->id,
                'role' => $staff->role,
                'temp_password_shown' => true,
            ]
        );

        return back()
            ->with('success', 'Password staf diganti. Password sementara ditampilkan sekali di bawah.')
            ->with('temp_password', $tempPassword)
            ->with('temp_password_staff', $staff->name);
    }

    public function toggleActive(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeStaff($actor, $staff);

        $staff->update(['is_active' => ! $staff->isActive()]);

        ActivityLog::log(
            $staff->isActive() ? 'Gate staff activated' : 'Gate staff deactivated',
            User::class,
            $staff->id,
            User::class,
            $actor->id,
            [
                'staff_id' => $staff->id,
                'role' => $staff->role,
                'is_active' => $staff->isActive(),
            ]
        );

        return back()->with('success', $staff->isActive()
            ? 'Staf diaktifkan kembali.'
            : 'Staf dinonaktifkan. Riwayat audit tetap tersimpan.');
    }

    private function authorizeStaff(User $actor, User $staff): void
    {
        abort_unless($staff->role === User::ROLE_GATE_STAFF, 403);

        if ($actor->isAdmin()) {
            return;
        }

        if ((int) $staff->created_by === (int) $actor->id) {
            return;
        }

        abort(403);
    }
}
