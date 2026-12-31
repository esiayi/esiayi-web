<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestampTz('rebook_reminded_at')->nullable()->after('reminded_soon_at');
        });

        Schema::table('users', function (Blueprint $table) {
            // Reminders are sent under the soft opt-in for existing customers, so every one carries a way out.
            $table->timestampTz('reminders_opted_out_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('rebook_reminded_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('reminders_opted_out_at'));
    }
};
