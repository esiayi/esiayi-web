<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detailer_businesses', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('slug');
            $table->text('about')->nullable()->after('phone');
            $table->unsignedSmallInteger('coverage_miles')->nullable()->after('base_postcode');
            $table->string('unit_address')->nullable()->after('coverage_miles');
            $table->decimal('latitude', 9, 6)->nullable()->after('coverage_miles');
            $table->decimal('longitude', 9, 6)->nullable()->after('latitude');
            $table->boolean('payouts_enabled')->default(false)->after('longitude');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->text('status_reason')->nullable()->after('approved_by');
        });

        Schema::create('business_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('path');
            $table->string('original_name');
            $table->date('expires_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']);
        });
        Schema::dropIfExists('business_documents');
        Schema::table('detailer_businesses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['phone', 'about', 'coverage_miles', 'unit_address', 'latitude', 'longitude', 'payouts_enabled', 'status_reason']);
        });
    }
};
