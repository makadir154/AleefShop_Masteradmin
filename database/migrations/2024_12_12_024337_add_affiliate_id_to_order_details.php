<?php

use App\Models\AffiliateLink;
use App\Models\AffiliateTracking;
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
        Schema::table('order_details', function (Blueprint $table) {
            $table->foreignId('affiliate_link_id')->nullable()->constrained('affiliate_links')->nullOnDelete();
            $table->foreignId('affiliate_tracking_id')->nullable()->constrained('affiliate_trackings')->nullOnDelete();
            $table->unsignedInteger('affiliate_commission')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->dropConstrainedForeignIdFor(AffiliateLink::class);
            $table->dropConstrainedForeignIdFor(AffiliateTracking::class);
            $table->dropColumn('affiliate_commission');
        });
    }
};
