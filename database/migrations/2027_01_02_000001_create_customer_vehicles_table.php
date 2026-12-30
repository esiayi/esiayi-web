<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('registration', 8);
            $table->string('make')->nullable();
            $table->string('colour')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('size_class');
            $table->timestamps();

            $table->unique(['user_id', 'registration']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_vehicles');
    }
};
