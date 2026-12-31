<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The difference a customer pays when the detailer finds the car is bigger than booked. Charged and paid out
        // on its own, so the booking's original payment, refunds and payout sums never change.
        Schema::create('size_top_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_size', 20);
            $table->string('to_size', 20);
            $table->unsignedInteger('amount_pence');
            $table->unsignedInteger('fee_pence');
            $table->unsignedInteger('detailer_share_pence');
            $table->string('status', 20)->default('pending');
            $table->string('stripe_payment_intent_id')->nullable()->unique();
            $table->string('stripe_charge_id')->nullable();
            $table->string('stripe_transfer_id')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('waived_at')->nullable();
            $table->timestampsTz();
        });

        Schema::table('customer_vehicles', function (Blueprint $table) {
            $table->boolean('size_unsure')->default(false)->after('size_class');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('size_unsure')->default(false)->after('size_class');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_top_ups');
        Schema::table('customer_vehicles', fn (Blueprint $table) => $table->dropColumn('size_unsure'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('size_unsure'));
    }
};
