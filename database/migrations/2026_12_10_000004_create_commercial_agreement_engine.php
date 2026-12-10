<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aleefshop_commercial_charge_types')) {
            Schema::create('aleefshop_commercial_charge_types', function (Blueprint $table) {
                $table->id();
                $table->string('charge_key', 80)->unique();
                $table->string('label', 120);
                $table->string('charge_family', 40);
                $table->text('description')->nullable();
                $table->json('allowed_calculation_types')->nullable();
                $table->json('allowed_charge_bases')->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['charge_family', 'is_active'], 'aleefshop_charge_type_family_idx');
            });
        }

        // These are default registry entries, not a closed list. Master Admin
        // will be able to add/deactivate charge types through the agreement UI.
        $chargeTypes = [
            ['store_subscription', 'Store Platform Subscription', 'recurring', ['flat'], ['per_billing_period', 'per_month', 'per_year']],
            ['platform_usage_fee', 'Platform / POS Usage Fee', 'platform_fee', ['flat', 'percentage'], ['per_billing_period', 'per_month', 'per_year', 'per_order']],
            ['order_commission', 'Order Commission', 'transaction', ['percentage', 'flat'], ['per_order', 'per_item', 'per_booking', 'per_shipment']],
            ['b2b_platform_fee', 'B2B Platform Fee', 'b2b', ['flat', 'percentage'], ['per_billing_period', 'per_order', 'per_transaction']],
            ['b2b_commission', 'B2B Commission', 'b2b', ['percentage', 'flat'], ['per_order', 'per_item', 'per_transaction']],
            ['stock_partner_platform_fee', 'Stock Partner Platform Fee', 'stock_partner', ['flat', 'percentage'], ['per_billing_period', 'per_month', 'per_transaction']],
            ['stock_partner_commission', 'Stock Partner Commission', 'stock_partner', ['percentage', 'flat'], ['per_transaction', 'per_order', 'per_item']],
            ['product_boost', 'Product Boost', 'growth', ['flat', 'credits'], ['per_campaign', 'per_day', 'per_event']],
            ['store_feature_boost', 'Store Featured Product Boost', 'growth', ['flat', 'credits'], ['per_campaign', 'per_day', 'per_event']],
            ['ads_boost', 'Ads Boost', 'growth', ['flat', 'credits'], ['per_campaign', 'per_day', 'per_event']],
            ['social_boost', 'Social / Reach Boost', 'growth', ['flat', 'credits'], ['per_campaign', 'per_day', 'per_event']],
            ['affiliate_reach_boost', 'Affiliate Product Reach Boost', 'growth', ['flat', 'credits'], ['per_campaign', 'per_event']],
            ['pro_account_reversal', 'Pro Account Reversal Benefit', 'pro_benefit', ['flat', 'percentage'], ['per_reversal', 'per_event']],
        ];

        foreach ($chargeTypes as $index => [$key, $label, $family, $calculations, $bases]) {
            DB::table('aleefshop_commercial_charge_types')->insertOrIgnore([
                'charge_key' => $key,
                'label' => $label,
                'charge_family' => $family,
                'allowed_calculation_types' => json_encode($calculations),
                'allowed_charge_bases' => json_encode($bases),
                'is_system' => true,
                'is_active' => true,
                'sort_order' => ($index + 1) * 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('aleefshop_capacity_resource_registry')) {
            Schema::create('aleefshop_capacity_resource_registry', function (Blueprint $table) {
                $table->id();
                $table->string('resource_key', 80)->unique();
                $table->string('label', 120);
                $table->string('unit', 32)->default('count');
                $table->unsignedInteger('default_quantity')->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        $capacityResources = [
            ['branches', 'Branches', 'count', 1],
            ['warehouses', 'Warehouses', 'count', 1],
            ['cash_counters', 'Cash Counters', 'count', 1],
            ['staff_users', 'Staff Seats', 'users', null],
        ];
        foreach ($capacityResources as $index => [$key, $label, $unit, $quantity]) {
            DB::table('aleefshop_capacity_resource_registry')->insertOrIgnore([
                'resource_key' => $key,
                'label' => $label,
                'unit' => $unit,
                'default_quantity' => $quantity,
                'is_system' => true,
                'is_active' => true,
                'sort_order' => ($index + 1) * 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('aleefshop_commercial_agreements')) {
            Schema::create('aleefshop_commercial_agreements', function (Blueprint $table) {
                $table->id();
                $table->string('agreement_code', 64)->unique();
                $table->string('agreement_name', 191);
                // party_type supports store, vendor, seller or provider contracts.
                $table->string('party_type', 32);
                $table->unsignedBigInteger('party_id');
                $table->unsignedBigInteger('vendor_id')->nullable();
                $table->unsignedBigInteger('store_id')->nullable();
                $table->boolean('applies_to_all_stores')->default(false);
                $table->unsignedBigInteger('subscription_package_id')->nullable();
                $table->unsignedBigInteger('supersedes_agreement_id')->nullable();
                $table->unsignedInteger('version_no')->default(1);
                $table->string('status', 24)->default('draft');
                $table->char('currency_code', 3)->nullable();
                $table->unsignedInteger('term_value')->nullable();
                $table->string('term_unit', 12)->default('month');
                $table->unsignedInteger('billing_interval_value')->nullable();
                $table->string('billing_interval_unit', 12)->default('month');
                $table->unsignedInteger('trial_duration_value')->default(0);
                $table->string('trial_duration_unit', 12)->default('day');
                $table->timestamp('trial_starts_at')->nullable();
                $table->timestamp('trial_ends_at')->nullable();
                $table->json('trial_waived_charge_keys')->nullable();
                $table->unsignedSmallInteger('grace_period_days')->default(0);
                $table->boolean('allow_auto_renew')->default(false);
                $table->boolean('auto_downgrade_enabled')->default(false);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamp('offered_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->string('accepted_by_type', 32)->nullable();
                $table->unsignedBigInteger('accepted_by_id')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->text('change_reason')->nullable();
                $table->json('terms_snapshot')->nullable();
                $table->timestamps();
                $table->index(['party_type', 'party_id', 'status'], 'aleefshop_agreement_party_status_idx');
                $table->index(['vendor_id', 'status'], 'aleefshop_agreement_vendor_idx');
                $table->index(['store_id', 'status'], 'aleefshop_agreement_store_idx');
                $table->index(['subscription_package_id', 'status'], 'aleefshop_agreement_package_idx');
                $table->index(['starts_at', 'ends_at', 'status'], 'aleefshop_agreement_dates_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_commercial_agreement_charges')) {
            Schema::create('aleefshop_commercial_agreement_charges', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agreement_id');
                $table->string('charge_key', 80);
                $table->boolean('is_enabled')->default(true);
                $table->string('calculation_type', 16); // percentage | flat | credits
                $table->decimal('amount', 16, 4)->default(0);
                $table->char('currency_code', 3)->nullable();
                $table->string('charge_basis', 32);
                $table->string('charge_trigger', 40)->nullable();
                $table->string('calculation_base_key', 60)->nullable();
                $table->string('target_type', 24)->default('global');
                $table->unsignedBigInteger('target_id')->default(0);
                $table->unsignedSmallInteger('priority')->default(100);
                $table->boolean('stackable')->default(false);
                $table->decimal('minimum_amount', 16, 4)->nullable();
                $table->decimal('maximum_amount', 16, 4)->nullable();
                $table->decimal('maximum_total', 16, 4)->nullable();
                $table->boolean('waive_during_trial')->default(false);
                $table->timestamp('effective_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->json('conditions')->nullable();
                $table->timestamps();
                $table->index(['agreement_id', 'charge_key', 'is_enabled'], 'aleefshop_agreement_charge_lookup_idx');
                $table->index(['charge_key', 'target_type', 'target_id'], 'aleefshop_agreement_charge_target_idx');
                $table->index(['effective_at', 'expires_at'], 'aleefshop_agreement_charge_dates_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_commercial_agreement_entitlements')) {
            Schema::create('aleefshop_commercial_agreement_entitlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agreement_id');
                // Use registered keys from the canonical module/capability catalogue.
                $table->string('entitlement_type', 24); // module | feature | capability | button | capacity | service_mode
                $table->string('entitlement_key', 120);
                $table->boolean('is_enabled')->default(false);
                $table->decimal('quantity', 14, 3)->nullable();
                $table->string('quantity_unit', 32)->nullable();
                $table->json('configuration')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->unique(['agreement_id', 'entitlement_type', 'entitlement_key'], 'aleefshop_agreement_entitlement_unique');
                $table->index(['entitlement_type', 'entitlement_key', 'is_enabled'], 'aleefshop_agreement_entitlement_lookup_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_commercial_agreement_events')) {
            Schema::create('aleefshop_commercial_agreement_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agreement_id');
                $table->string('event_key', 48);
                $table->string('status_from', 24)->nullable();
                $table->string('status_to', 24)->nullable();
                $table->string('actor_type', 32);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->text('reason')->nullable();
                $table->json('event_snapshot')->nullable();
                $table->timestamp('occurred_at');
                $table->index(['agreement_id', 'occurred_at'], 'aleefshop_agreement_event_history_idx');
                $table->index(['event_key', 'occurred_at'], 'aleefshop_agreement_event_type_idx');
            });
        }
    }

    public function down(): void
    {
        // Commercial agreements and accepted terms are financial/legal history.
        // Preserve them on rollback; disable the feature through application policy.
    }
};
