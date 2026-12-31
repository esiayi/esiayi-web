<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detailer_businesses', function (Blueprint $table) {
            // The secret in the business's calendar feed URL; replacing it cuts off every copy of the old link.
            $table->string('calendar_token', 64)->nullable()->unique();
        });

        // Messages between the customer and the detailer about one booking, so nobody needs to swap numbers.
        Schema::create('booking_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender_role', 20);
            $table->text('body');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();
            $table->index(['booking_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_messages');
        Schema::table('detailer_businesses', fn (Blueprint $table) => $table->dropColumn('calendar_token'));
    }
};
