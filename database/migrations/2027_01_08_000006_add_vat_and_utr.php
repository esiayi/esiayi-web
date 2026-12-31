<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detailer_businesses', function (Blueprint $table) {
            $table->string('vat_number', 20)->nullable();
            // HMRC accepts a Unique Taxpayer Reference instead of a National Insurance number.
            $table->text('owner_utr')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('detailer_businesses', fn (Blueprint $table) => $table->dropColumn(['vat_number', 'owner_utr']));
    }
};
