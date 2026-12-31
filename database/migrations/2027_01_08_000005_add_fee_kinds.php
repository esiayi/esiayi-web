<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customers a detailer brought in themselves, through their own booking link. First touch wins.
        Schema::create('business_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 20);
            $table->timestampsTz();
            $table->unique(['detailer_business_id', 'user_id']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('fee_kind', 20)->nullable()->after('fee_pence');
            $table->decimal('fee_percent', 5, 2)->nullable()->after('fee_kind');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_clients');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['fee_kind', 'fee_percent']));
    }
};
