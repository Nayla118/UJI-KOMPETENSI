<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add region column to destinations (aditive, nullable, indexed)
        Schema::table('destinations', function (Blueprint $table) {
            $table->string('region')->nullable()->after('country')->index();
        });

        // 2. Backfill region from existing city/country data (safe default)
        $destinations = DB::table('destinations')->whereNull('region')->get();
        foreach ($destinations as $d) {
            DB::table('destinations')
                ->where('id', $d->id)
                ->update(['region' => $d->city]);
        }

        // 3. Create user_regions table for region-based gate_staff scoping
        Schema::create('user_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('region')->index();
            $table->timestamps();

            $table->unique(['user_id', 'region'], 'user_regions_user_region_unique');
        });

        // 4. Data migration: convert all owner users to manager
        DB::table('users')->where('role', 'owner')->update(['role' => 'manager']);

        // 5. Backfill user_regions for gate_staff from destination_user pivot
        //    Each gate_staff gets regions = distinct cities of their assigned destinations
        $gateStaff = DB::table('users')->where('role', 'gate_staff')->get();
        foreach ($gateStaff as $staff) {
            $assignedDests = DB::table('destination_user')
                ->where('user_id', $staff->id)
                ->pluck('destination_id');

            foreach ($assignedDests as $destId) {
                $dest = DB::table('destinations')->where('id', $destId)->first();
                if ($dest && $dest->region) {
                    DB::table('user_regions')->insertOrIgnore([
                        'user_id' => $staff->id,
                        'region' => $dest->region,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_regions');

        Schema::table('destinations', function (Blueprint $table) {
            $table->dropIndex(['region']);
            $table->dropColumn('region');
        });

        // Data migration is not reversed (owner->manager is one-way).
    }
};
