<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('am_referral_attributions')) {
            Schema::table('am_referral_attributions', function (Blueprint $table): void {
                // One invite code may legitimately attribute multiple invitees.
                $table->dropUnique('am_referral_attributions_referral_code_unique');
                $table->index('referral_code', 'am_referral_code_lookup_idx');
            });
        }

        $sellerRanks = [
            ['seller_registered', 10, 'Registered Seller'],
            ['seller_verified', 20, 'Verified Seller'],
            ['seller_bronze', 30, 'Bronze Seller'],
            ['seller_silver', 40, 'Silver Seller'],
            ['seller_gold', 50, 'Gold Seller'],
            ['seller_platinum', 60, 'Platinum Seller'],
            ['seller_city_manager', 70, 'Seller City Manager'],
            ['seller_state_manager', 80, 'Seller State Manager'],
            ['seller_country_manager', 90, 'Seller Country Manager'],
            ['seller_regional_director', 100, 'Seller Regional Director'],
            ['seller_global_director', 110, 'Seller Global Director'],
        ];
        foreach ($sellerRanks as [$key, $order, $name]) {
            DB::table('am_rank_definitions')->updateOrInsert(
                ['rank_key' => $key, 'country_id' => null, 'version' => 1],
                [
                    'rank_order' => $order, 'rank_group' => 'seller',
                    'name' => json_encode(['en' => $name], JSON_UNESCAPED_UNICODE),
                    'is_enabled' => true, 'status' => 'published',
                    'effective_at' => now(), 'badge_config' => json_encode(['display' => true]),
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        // Keep referral attribution and seller rank history intact.
    }
};
