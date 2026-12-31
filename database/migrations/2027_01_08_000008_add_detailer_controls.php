<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detailer_businesses', function (Blueprint $table) {
            // Each detailer's own limits; empty means the platform defaults in config/bookings.php.
            $table->unsignedInteger('min_notice_minutes')->nullable();
            $table->unsignedSmallInteger('max_days_ahead')->nullable();
        });

        Schema::create('blocked_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestampsTz();
            $table->unique(['detailer_business_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_customers');
        Schema::table('detailer_businesses', fn (Blueprint $table) => $table->dropColumn(['min_notice_minutes', 'max_days_ahead']));
    }
};
