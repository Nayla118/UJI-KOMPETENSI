<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tour_packages', function (Blueprint $table) {
            // Practical "day-of" information a traveller needs on the ticket:
            // when to arrive, where to meet, and who to call. All optional so
            // existing packages keep working.
            $table->string('visit_time', 50)->nullable()->after('meeting_point');
            $table->string('operator_name', 255)->nullable()->after('visit_time');
            $table->string('operator_phone', 50)->nullable()->after('operator_name');
        });
    }

    public function down(): void
    {
        Schema::table('tour_packages', function (Blueprint $table) {
            $table->dropColumn(['visit_time', 'operator_name', 'operator_phone']);
        });
    }
};
