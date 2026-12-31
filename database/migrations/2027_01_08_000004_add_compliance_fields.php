<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detailer_businesses', function (Blueprint $table) {
            // HMRC's platform reporting rules: what a platform must hold for each seller and report every January.
            $table->string('legal_type', 20)->nullable();
            $table->string('company_number', 20)->nullable();
            $table->date('owner_date_of_birth')->nullable();
            $table->text('owner_ni_number')->nullable();
            $table->string('registered_address', 255)->nullable();
            // Mobile jobs: detergent must not reach surface water drains.
            $table->timestampTz('no_run_off_confirmed_at')->nullable();
        });

        Schema::table('business_documents', function (Blueprint $table) {
            // Plain public liability cover usually excludes the customer's car while it's being worked on.
            $table->boolean('covers_customer_vehicles')->default(false);
        });

        Schema::table('bookings', function (Blueprint $table) {
            // The customer asked for the job inside the 14-day cancellation period (Consumer Contracts Regulations 2013, reg 36).
            $table->timestampTz('express_start_requested_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('detailer_businesses', fn (Blueprint $table) => $table->dropColumn(['legal_type', 'company_number', 'owner_date_of_birth', 'owner_ni_number', 'registered_address', 'no_run_off_confirmed_at']));
        Schema::table('business_documents', fn (Blueprint $table) => $table->dropColumn('covers_customer_vehicles'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('express_start_requested_at'));
    }
};
