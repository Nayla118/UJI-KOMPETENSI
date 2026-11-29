<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_packages', function (Blueprint $table) {
            // Optional child/infant rates. NULL means "not configured":
            // children fall back to the adult price and infants are free, so
            // existing packages keep selling at their current single price.
            $table->decimal('child_price', 12, 2)->nullable()->after('price');
            $table->decimal('infant_price', 12, 2)->nullable()->after('child_price');
        });

        Schema::table('bookings', function (Blueprint $table) {
            // people_count stays the quota-consuming total; the split only
            // drives pricing. Existing bookings are all-adult.
            $table->unsignedSmallInteger('adult_count')->default(0)->after('people_count');
            $table->unsignedSmallInteger('child_count')->default(0)->after('adult_count');
            $table->unsignedSmallInteger('infant_count')->default(0)->after('child_count');
        });

        DB::table('bookings')->update(['adult_count' => DB::raw('people_count')]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['adult_count', 'child_count', 'infant_count']);
        });

        Schema::table('tour_packages', function (Blueprint $table) {
            $table->dropColumn(['child_price', 'infant_price']);
        });
    }
};
