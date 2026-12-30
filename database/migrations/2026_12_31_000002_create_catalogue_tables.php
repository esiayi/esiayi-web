<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('mode');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('size_class');
            $table->integer('price_pence');
            $table->unsignedSmallInteger('duration_min');
            $table->timestamps();

            $table->unique(['service_id', 'size_class']);
        });

        Schema::create('add_ons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('price_pence');
            $table->unsignedSmallInteger('duration_min');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('add_on_service', function (Blueprint $table) {
            $table->foreignId('add_on_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['add_on_id', 'service_id']);
        });

        // Money and time limits the forms also enforce, kept here so no other code path can break them.
        DB::statement('ALTER TABLE service_prices ADD CONSTRAINT service_prices_price_positive CHECK (price_pence > 0)');
        DB::statement('ALTER TABLE service_prices ADD CONSTRAINT service_prices_duration_range CHECK (duration_min BETWEEN 15 AND 4320)');
        DB::statement('ALTER TABLE add_ons ADD CONSTRAINT add_ons_price_positive CHECK (price_pence > 0)');
        DB::statement('ALTER TABLE add_ons ADD CONSTRAINT add_ons_duration_range CHECK (duration_min BETWEEN 0 AND 480)');
    }

    public function down(): void
    {
        Schema::dropIfExists('add_on_service');
        Schema::dropIfExists('add_ons');
        Schema::dropIfExists('service_prices');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
    }
};
