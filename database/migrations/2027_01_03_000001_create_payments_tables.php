<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detailer_businesses', function (Blueprint $table) {
            $table->string('stripe_account_id')->nullable()->unique()->after('payouts_enabled');
        });

        Schema::table('bookings', function (Blueprint $table) {
            // ESIAYI's fee and the detailer's share, fixed when the slot is held.
            $table->unsignedInteger('fee_pence')->default(0)->after('total_pence');
            $table->unsignedInteger('detailer_share_pence')->default(0)->after('fee_pence');
            $table->timestampTz('confirmed_at')->nullable()->after('hold_expires_at');
            $table->timestampTz('completed_at')->nullable()->after('confirmed_at');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->string('stripe_payment_intent_id')->unique();
            $table->string('stripe_charge_id')->nullable()->unique();
            $table->unsignedInteger('amount_pence');
            $table->unsignedInteger('refunded_pence')->default(0);
            $table->string('status');
            $table->string('failure_message')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('disputed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('stripe_refund_id')->nullable()->unique();
            $table->unsignedInteger('amount_pence');
            $table->string('reason');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stripe_reversal_id')->nullable()->unique();
            $table->unsignedInteger('reversed_pence')->default(0);
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('detailer_business_id')->constrained()->restrictOnDelete();
            $table->string('stripe_transfer_id')->unique();
            $table->unsignedInteger('amount_pence');
            $table->unsignedInteger('reversed_pence')->default(0);
            $table->timestamps();
        });

        // One row per money movement, as Stripe records it. The nightly reconciliation compares these with Stripe.
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('type');
            $table->unsignedInteger('amount_pence');
            $table->string('stripe_id');
            $table->timestampTz('occurred_at');
            $table->timestampTz('created_at');

            $table->unique(['type', 'stripe_id']);
            $table->index('occurred_at');
        });

        Schema::create('stripe_events', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type')->index();
            $table->jsonb('payload');
            $table->timestampTz('processed_at')->nullable();
            $table->timestampTz('created_at');
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_refund_within_amount CHECK (refunded_pence <= amount_pence)');
        DB::statement('ALTER TABLE payouts ADD CONSTRAINT payouts_reversal_within_amount CHECK (reversed_pence <= amount_pence)');
        DB::statement('ALTER TABLE refunds ADD CONSTRAINT refunds_positive CHECK (amount_pence > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['fee_pence', 'detailer_share_pence', 'confirmed_at', 'completed_at']));
        Schema::table('detailer_businesses', fn (Blueprint $table) => $table->dropColumn('stripe_account_id'));
    }
};
