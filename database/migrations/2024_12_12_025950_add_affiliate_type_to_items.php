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
        Schema::table('items', function (Blueprint $table) {

            $table->enum('affiliate_type', [AffiliateCommissionTypeEnum::getAffiliateCommissionType()])->default(AffiliateCommissionTypeEnum::DISCOUNT->value);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('affiliate_type');
        });
    }
};
