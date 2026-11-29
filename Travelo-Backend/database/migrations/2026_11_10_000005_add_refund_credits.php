<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('change_request_id')->nullable()->constrained('booking_change_requests')->nullOnDelete();
            $table->string('code', 32)->unique();
            $table->decimal('amount', 12, 2);
            $table->decimal('remaining_amount', 12, 2);
            // active -> used | expired
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('expires_at')->index();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            // How much of the total was paid with travel credit. Cash paid to
            // the gateway is total_price - credit_amount.
            $table->decimal('credit_amount', 12, 2)->default(0)->after('discount_amount');
        });

        Schema::table('booking_change_requests', function (Blueprint $table) {
            // transfer (default, manual bank/Midtrans) or credit (instant
            // travel credit at 100% of the amount paid).
            $table->string('refund_method', 20)->default('transfer')->after('refund_status');
        });
    }

    public function down(): void
    {
        Schema::table('booking_change_requests', function (Blueprint $table) {
            $table->dropColumn('refund_method');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('credit_amount');
        });

        Schema::dropIfExists('refund_credits');
    }
};
