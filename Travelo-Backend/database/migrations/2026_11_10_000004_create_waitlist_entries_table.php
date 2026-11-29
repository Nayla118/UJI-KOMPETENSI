<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->unsignedSmallInteger('people_count')->default(1);
            // waiting -> notified -> converted | cancelled
            $table->string('status', 20)->default('waiting')->index();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            // One entry per traveller per package/date; re-joining updates the
            // party size instead of stacking duplicates.
            $table->unique(['tour_package_id', 'user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
    }
};
