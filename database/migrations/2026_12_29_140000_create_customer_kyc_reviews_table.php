<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_kyc_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_kyc_profile_id')->constrained('customer_kyc_profiles')->cascadeOnDelete();
            // Admin IDs belong to the admins guard/table, not the customer users table.
            $table->unsignedBigInteger('reviewer_admin_id')->index();
            $table->string('from_status', 24);
            $table->string('to_status', 24);
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['customer_kyc_profile_id', 'created_at'], 'customer_kyc_reviews_profile_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_kyc_reviews');
    }
};
