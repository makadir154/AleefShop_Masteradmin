<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_feature_catalog')) {
            Schema::create('customer_feature_catalog', function (Blueprint $table) {
                $table->id();
                $table->string('feature_key', 140)->unique();
                $table->string('group_key', 80)->default('my_account');
                $table->string('label', 160);
                $table->string('description', 500)->nullable();
                $table->boolean('default_enabled')->default(true);
                $table->boolean('default_required')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('display_order')->default(0);
                $table->timestamps();
            });
        }

        $features = [
            ['account.overview', 'Account', 'Account Overview', 'Customer account dashboard and summary.', 1],
            ['account.profile', 'Account', 'Profile & Personal Information', 'Customer profile and personal information.', 2],
            ['customer.kyc', 'Verification', 'KYC & Identity Verification', 'Optional customer identity and address verification.', 3],
            ['customer.rank', 'Progress & Rewards', 'Rank & ProFlow', 'Customer rank, progression and ProFlow.', 4],
            ['customer.wallet', 'Finance', 'Wallet', 'Customer money wallet and transaction history.', 5],
            ['customer.points', 'Finance', 'Points', 'Loyalty and other customer point balances.', 6],
            ['customer.rewards', 'Progress & Rewards', 'Rewards', 'Shopping, action, referral, promo and prize rewards.', 7],
            ['customer.referrals', 'Growth', 'Invitation & Referral', 'Direct customer invitation and referral features.', 8],
            ['customer.affiliate', 'Growth', 'Affiliate', 'Affiliate links, requests and commissions.', 9],
            ['customer.orders', 'Shopping', 'Orders', 'Customer order history and order actions.', 10],
            ['customer.addresses', 'Shopping', 'Saved Addresses', 'Customer delivery address management.', 11],
            ['customer.support', 'Support', 'Customer Support', 'Customer support and communication features.', 12],
            ['customer.subscriptions', 'Shopping', 'Subscriptions', 'Customer subscription and recurring purchase features.', 13],
        ];

        foreach ($features as [$key, $group, $label, $description, $order]) {
            DB::table('customer_feature_catalog')->updateOrInsert(
                ['feature_key' => $key],
                ['group_key' => $group, 'label' => $label, 'description' => $description,
                    'default_enabled' => true, 'default_required' => false, 'is_active' => true,
                    'display_order' => $order, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    public function down(): void
    {
        // Keep the catalog and its configuration during rollback.
    }
};
