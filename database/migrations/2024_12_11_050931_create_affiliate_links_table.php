<?php

use App\Enums\Store\AffiliateCommissionTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('affiliate_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('original_url')->nullable();
            $table->unsignedInteger('total_order')->default(0);
            $table->unsignedInteger('total_point')->default(0);
            $table->unsignedInteger('total_view')->default(0);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->enum('commission_type', [AffiliateCommissionTypeEnum::getAffiliateCommissionType()]);
            $table->dateTime('expired_at')->nullable();
            $table->boolean('status')->default(1);
            $table->timestamps();

            $table->index('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_links');
    }
};
