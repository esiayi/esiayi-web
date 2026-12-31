<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            // A level (such as Advanced) is a service of its own under the base service, with its own prices and times.
            $table->foreignId('parent_service_id')->nullable()->after('detailer_business_id')->constrained('services')->cascadeOnDelete();
            $table->string('level_name', 40)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_service_id');
            $table->dropColumn('level_name');
        });
    }
};
