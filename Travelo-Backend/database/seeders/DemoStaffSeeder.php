<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts for development / local testing only.
 *
 * This seeder MUST only run when APP_ENV is `local` or `testing`. In any
 * other environment it skips and prints a warning so demo credentials never
 * leak into production. Passwords here are intentionally short because they
 * are demo-only; the 12-character rule still applies to the admin account
 * created by UserSeeder via TRAVELO_ADMIN_PASSWORD.
 *
 * Roles: admin, manager, gate_staff (displayed as "Staff"), traveller.
 * Role "owner" has been removed; its responsibilities now belong to manager.
 */
class DemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            fwrite(STDERR, "DemoStaffSeeder dilewati: bukan environment local/testing.\n");

            return;
        }

        $accounts = [
            [
                'email' => 'admin@travelo.com',
                'password' => 'admin123',
                'name' => 'Admin Travelo',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'email' => 'manager@travelo.com',
                'password' => 'manager123',
                'name' => 'Manager Destinasi',
                'role' => User::ROLE_MANAGER,
            ],
            [
                'email' => 'staff@travelo.com',
                'password' => 'staff123',
                'name' => 'Gate Staff Bali',
                'role' => User::ROLE_GATE_STAFF,
            ],
            [
                'email' => 'traveller@travelo.com',
                'password' => 'traveller123',
                'name' => 'Traveller Demo',
                'role' => User::ROLE_TRAVELLER,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'role' => $account['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        // Ensure two demo destinations exist in different regions.
        $bali = Destination::updateOrCreate(
            ['name' => 'Pantai Kuta, Bali'],
            [
                'city' => 'Kuta',
                'country' => 'Indonesia',
                'category' => Destination::CATEGORY_PANTAI,
                'region' => 'Bali',
                'description' => 'Pantai populer di Bali.',
                'image' => 'https://images.unsplash.com/photo-1527997258227-ened58e1e139?w=800',
                'rating' => 4.5,
            ]
        );

        $bunaken = Destination::updateOrCreate(
            ['name' => 'Pulau Bunaken, Sulawesi Utara'],
            [
                'city' => 'Manado',
                'country' => 'Indonesia',
                'category' => Destination::CATEGORY_ALAM,
                'region' => 'Sulawesi Utara',
                'description' => 'Taman laut terkenal di Sulawesi Utara.',
                'image' => 'https://images.unsplash.com/photo-1544620348-c5fd65d3d978?w=800',
                'rating' => 4.7,
            ]
        );

        // Assign staff@travelo.com (gate_staff) to Bali region.
        $staff = User::where('email', 'staff@travelo.com')->first();
        if ($staff) {
            DB::table('user_regions')->where('user_id', $staff->id)->delete();
            DB::table('user_regions')->insert([
                'user_id' => $staff->id,
                'region' => 'Bali',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
