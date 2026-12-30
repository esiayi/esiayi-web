<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestampTz('on_the_way_at')->nullable()->after('confirmed_at');
            $table->timestampTz('started_at')->nullable()->after('on_the_way_at');
            $table->timestampTz('reminded_day_before_at')->nullable();
            $table->timestampTz('reminded_soon_at')->nullable();
            $table->text('detailer_notes')->nullable();
        });

        Schema::create('job_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('stage');
            $table->string('path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at');
        });

        Schema::create('booking_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('raised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');
            $table->string('status')->default('open')->index();
            $table->text('resolution')->nullable();
            $table->unsignedInteger('refund_pence')->default(0);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('detailer_business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestampTz('hidden_at')->nullable();
            $table->timestamps();

            $table->index(['detailer_business_id', 'hidden_at']);
        });

        Schema::table('business_documents', function (Blueprint $table) {
            $table->timestampTz('expiry_warned_at')->nullable();
        });

        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('postcode', 8);
            $table->timestamps();
        });

        DB::statement("CREATE UNIQUE INDEX booking_issues_one_open ON booking_issues (booking_id) WHERE status = 'open'");
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_range CHECK (rating BETWEEN 1 AND 5)');
        DB::statement("ALTER TABLE job_photos ADD CONSTRAINT job_photos_stage CHECK (stage IN ('before', 'after'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
        Schema::table('business_documents', fn (Blueprint $table) => $table->dropColumn('expiry_warned_at'));
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('booking_issues');
        Schema::dropIfExists('job_photos');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['on_the_way_at', 'started_at', 'reminded_day_before_at', 'reminded_soon_at', 'detailer_notes']));
    }
};
