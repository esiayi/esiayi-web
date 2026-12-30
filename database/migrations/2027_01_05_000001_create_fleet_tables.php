<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleet_vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('registration', 8)->unique();
            $table->string('make_model');
            $table->string('gearbox');
            $table->unsignedTinyInteger('seats')->default(5);
            $table->string('fuel_type');
            $table->unsignedInteger('mileage')->default(0);
            $table->date('mot_due');
            $table->date('insurance_due');
            $table->date('tax_due');
            $table->boolean('on_road')->default(true);
            $table->date('compliance_warned_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // The insurer's checks on a customer, done once and valid until approved_until.
        Schema::create('driver_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->date('date_of_birth');
            $table->text('licence_number');
            $table->string('check_code', 16);
            $table->unsignedTinyInteger('points_declared')->default(0);
            $table->string('licence_photo_path');
            $table->string('status')->default('pending')->index();
            $table->date('approved_until')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('stripe_customer_id')->nullable()->unique();
        });

        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('fleet_vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('status')->index();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            // End of the hire plus cleaning time. The next hire of the car can't start before it.
            $table->timestampTz('blocked_until');
            $table->unsignedInteger('price_pence');
            $table->unsignedInteger('deposit_pence');
            $table->string('deposit_intent_id')->nullable()->unique();
            $table->string('deposit_status')->nullable();
            $table->timestampTz('deposit_held_at')->nullable();
            $table->unsignedInteger('damage_charged_pence')->default(0);
            $table->string('agreement_signed_name')->nullable();
            $table->timestampTz('agreement_signed_at')->nullable();
            $table->timestampTz('checked_out_at')->nullable();
            $table->timestampTz('returned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->cascadeOnDelete();
            $table->string('stage');
            $table->unsignedTinyInteger('fuel_eighths');
            $table->unsignedInteger('mileage');
            $table->jsonb('photos');
            $table->boolean('damage_found')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at');

            $table->unique(['rental_id', 'stage']);
        });

        DB::statement('ALTER TABLE rentals ADD CONSTRAINT rentals_end_after_start CHECK (ends_at > starts_at AND blocked_until >= ends_at)');
        DB::statement("ALTER TABLE inspections ADD CONSTRAINT inspections_stage CHECK (stage IN ('handover', 'return'))");
        DB::statement('ALTER TABLE inspections ADD CONSTRAINT inspections_fuel CHECK (fuel_eighths <= 8)');

        // Same guarantee as bookings: one car can't be out to two people at once. Keep in step with RentalStatus::blocking().
        DB::statement(<<<'SQL'
            ALTER TABLE rentals ADD CONSTRAINT rentals_no_double_hire
            EXCLUDE USING gist (fleet_vehicle_id WITH =, tstzrange(starts_at, blocked_until, '[)') WITH &&)
            WHERE (status IN ('reserved', 'checked_out'))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
        Schema::dropIfExists('rentals');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('stripe_customer_id'));
        Schema::dropIfExists('driver_checks');
        Schema::dropIfExists('fleet_vehicles');
    }
};
