<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A station is something a detailer can book a job onto: a van (mobile) or a bay (at a unit).
        Schema::create('stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind');
            $table->unsignedSmallInteger('travel_buffer_min')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('opening_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->jsonb('days');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestamps();
        });

        Schema::create('time_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('station_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE opening_hours ADD CONSTRAINT opening_hours_close_after_open CHECK (closes_at > opens_at)');
        DB::statement("ALTER TABLE opening_hours ADD CONSTRAINT opening_hours_has_days CHECK (jsonb_typeof(days) = 'array' AND jsonb_array_length(days) > 0)");
        DB::statement('ALTER TABLE time_off ADD CONSTRAINT time_off_end_after_start CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('time_off');
        Schema::dropIfExists('opening_hours');
        Schema::dropIfExists('stations');
    }
};
