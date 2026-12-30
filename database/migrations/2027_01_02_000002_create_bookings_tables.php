<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('detailer_business_id')->constrained()->restrictOnDelete();
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            // Nullable so a detailer can delete a service or a customer a car; the booking keeps its own copy.
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('vehicle_registration', 8);
            $table->string('vehicle_description')->nullable();
            $table->string('size_class');
            $table->string('mode');
            $table->string('status')->index();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            // End of the job plus the station's travel buffer. The next job on the station can't start before it.
            $table->timestampTz('blocked_until');
            $table->timestampTz('hold_expires_at')->nullable();
            $table->unsignedSmallInteger('duration_min');
            $table->unsignedInteger('total_pence');
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('town')->nullable();
            $table->string('postcode', 8)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->text('customer_notes')->nullable();
            $table->timestamps();

            $table->index(['station_id', 'starts_at']);
            $table->index(['customer_id', 'starts_at']);
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('name');
            $table->unsignedInteger('price_pence');
            $table->unsignedSmallInteger('duration_min');
            $table->foreignId('add_on_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('booking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestampTz('created_at');
        });

        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_end_after_start CHECK (ends_at > starts_at AND blocked_until >= ends_at)');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_total_positive CHECK (total_pence > 0)');
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_mobile_has_address CHECK (mode <> 'mobile' OR (address_line_1 IS NOT NULL AND postcode IS NOT NULL))");
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_hold_has_expiry CHECK (status <> 'pending_payment' OR hold_expires_at IS NOT NULL)");

        // The guarantee behind the availability engine: two live bookings can never overlap on one van or bay,
        // even when two customers press book at the same moment. Keep the status list in step with BookingStatus::blocking().
        DB::statement(<<<'SQL'
            ALTER TABLE bookings ADD CONSTRAINT bookings_no_double_booking
            EXCLUDE USING gist (station_id WITH =, tstzrange(starts_at, blocked_until, '[)') WITH &&)
            WHERE (status IN ('pending_payment', 'confirmed', 'in_progress'))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_events');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
    }
};
