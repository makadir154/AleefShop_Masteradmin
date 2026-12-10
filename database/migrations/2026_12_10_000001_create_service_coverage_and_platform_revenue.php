<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_service_modes')) {
            Schema::create('store_service_modes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->unique();
                $table->boolean('zone_enabled')->default(true);
                $table->boolean('nearby_enabled')->default(false);
                $table->boolean('global_enabled')->default(false);
                // Null means no AleefShop-wide radius cap: actual carrier/store serviceability applies.
                $table->decimal('nearby_radius_km', 10, 2)->nullable();
                $table->boolean('international_shipping_enabled')->default(false);
                $table->string('shipping_provider_key', 120)->nullable();
                // ISO-3166 alpha-2 destination allow-list; global shipping is never assumed.
                $table->json('serviceable_countries')->nullable();
                $table->unsignedBigInteger('vendor_updated_by')->nullable();
                $table->timestamp('vendor_updated_at')->nullable();
                $table->timestamps();
                $table->index(['zone_enabled', 'nearby_enabled', 'global_enabled'], 'store_service_modes_enabled_idx');
            });
        }

        // Legacy stores remain Zone-based by default; Nearby and Global are opt-in.
        if (Schema::hasTable('stores')) {
            DB::table('stores')->select('id')->orderBy('id')->chunkById(500, function ($stores) {
                foreach ($stores as $store) {
                    DB::table('store_service_modes')->insertOrIgnore([
                        'store_id' => (int) $store->id,
                        'zone_enabled' => true,
                        'nearby_enabled' => false,
                        'global_enabled' => false,
                        'international_shipping_enabled' => false,
                        'serviceable_countries' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        }

        // The existing Subscription Package remains the single Base Store Plan master.
        // This table adds AleefShop billing terms without creating a competing package master.
        if (! Schema::hasTable('aleefshop_subscription_plan_terms')) {
            Schema::create('aleefshop_subscription_plan_terms', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscription_package_id')->unique();
                $table->string('tier', 24)->default('basic'); // basic | business | enterprise
                $table->unsignedTinyInteger('billing_period_months')->default(1); // 1 | 3 | 6 | 12
                $table->decimal('base_store_price', 14, 4)->default(0);
                $table->char('currency_code', 3);
                $table->unsignedTinyInteger('free_period_months')->default(0); // 0 | 3 | 6
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->text('change_reason')->nullable();
                $table->timestamps();
                $table->index(['tier', 'billing_period_months', 'is_active'], 'aleefshop_plan_term_lookup_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_service_mode_entitlements')) {
            Schema::create('aleefshop_subscription_service_mode_entitlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscription_package_id');
                $table->string('service_mode', 16); // zone | nearby | global
                $table->boolean('is_enabled')->default(false);
                $table->timestamp('effective_at')->nullable();
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->text('reason')->nullable();
                $table->timestamps();
                $table->unique(['subscription_package_id', 'service_mode'], 'aleefshop_plan_service_mode_unique');
                $table->index(['service_mode', 'is_enabled', 'effective_at'], 'aleefshop_plan_service_mode_lookup_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_plan_components')) {
            Schema::create('aleefshop_subscription_plan_components', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('plan_term_id');
                $table->string('component_type', 32); // module_addon | feature_pack | capacity_upgrade
                $table->string('component_key', 120);
                $table->unsignedBigInteger('module_id')->nullable();
                $table->decimal('unit_price', 14, 4)->default(0);
                $table->decimal('included_quantity', 14, 3)->nullable();
                $table->char('currency_code', 3);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['plan_term_id', 'component_key'], 'aleefshop_plan_component_unique');
                $table->index(['component_type', 'component_key'], 'aleefshop_plan_component_lookup_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_platform_revenue_rules')) {
            Schema::create('aleefshop_platform_revenue_rules', function (Blueprint $table) {
                $table->id();
                $table->string('revenue_stream', 48);
                $table->string('target_type', 24)->default('global'); // global | country | seller_type | store | product | category | brand
                $table->unsignedBigInteger('target_id')->default(0);
                $table->string('calculation_type', 16); // percentage | flat | credits
                $table->decimal('amount', 14, 4);
                $table->char('currency_code', 3)->nullable();
                $table->string('charge_basis', 24)->default('per_order');
                $table->unsignedSmallInteger('priority')->default(100);
                $table->json('conditions')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('effective_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->text('reason')->nullable();
                $table->timestamps();
                $table->index(['revenue_stream', 'target_type', 'target_id', 'is_active'], 'aleefshop_revenue_rule_target_idx');
                $table->index(['effective_at', 'expires_at'], 'aleefshop_revenue_rule_dates_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_platform_revenue_assessments')) {
            Schema::create('aleefshop_platform_revenue_assessments', function (Blueprint $table) {
                $table->id();
                $table->string('source_key', 180)->unique(); // idempotency key, e.g. order:123:store:commission
                $table->string('source_type', 40);
                $table->unsignedBigInteger('source_id');
                $table->unsignedBigInteger('order_id')->nullable();
                $table->unsignedBigInteger('order_detail_id')->nullable();
                $table->unsignedBigInteger('rule_id')->nullable();
                $table->string('revenue_stream', 48);
                $table->string('calculation_type', 16);
                $table->decimal('calculation_base', 16, 4)->default(0);
                $table->decimal('rate_or_amount', 16, 4)->default(0);
                $table->decimal('assessed_amount', 16, 4)->default(0);
                $table->char('currency_code', 3);
                $table->string('status', 16)->default('pending'); // pending | posted | waived | reversed
                $table->json('rule_snapshot')->nullable();
                $table->timestamp('assessed_at');
                $table->timestamp('posted_at')->nullable();
                $table->timestamps();
                $table->index(['order_id', 'revenue_stream', 'status'], 'aleefshop_revenue_assessment_order_idx');
                $table->index(['source_type', 'source_id'], 'aleefshop_revenue_assessment_source_idx');
            });
        }

        if (Schema::hasTable('platform_capabilities')) {
            foreach (\\App\\Services\\PlatformCapabilityService::catalog() as $group => $items) {
                foreach ($items as $item) {
                    DB::table('platform_capabilities')->insertOrIgnore([
                        'capability_key' => $item['key'],
                        'group_name' => $group,
                        'label' => $item['label'],
                        'description' => $item['description'] ?? null,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'service_mode')) {
                    $table->string('service_mode', 16)->nullable()->default('zone');
                }
                if (! Schema::hasColumn('orders', 'destination_country_code')) {
                    $table->char('destination_country_code', 2)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Retain service configuration and financial assessment history on rollback.
        // These tables contain administrative decisions and immutable money snapshots.
    }
};
