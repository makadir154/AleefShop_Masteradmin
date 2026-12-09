<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\EffectiveCapabilityResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EffectiveCapabilityResolverTest extends TestCase
{
    use DatabaseTransactions;

    public function test_global_legacy_deny_cannot_be_reenabled_by_country_or_store_scope(): void
    {
        $key = 'inventory.stock_adjustment';
        $now = now();

        DB::table('platform_capabilities')->updateOrInsert(
            ['capability_key' => $key],
            ['group_name' => 'Inventory', 'label' => 'Stock Adjustment', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]
        );

        DB::table('platform_feature_controls')->updateOrInsert(
            ['scope_type' => 'global', 'scope_id' => 0, 'capability_key' => $key],
            ['is_enabled' => false, 'version' => 1, 'changed_at' => $now, 'created_at' => $now, 'updated_at' => $now]
        );

        DB::table('platform_scope_policies')->insert([
            ['scope_type' => 'country', 'scope_id' => 9001, 'capability_key' => $key, 'is_enabled' => true, 'version' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['scope_type' => 'store', 'scope_id' => 9002, 'capability_key' => $key, 'is_enabled' => true, 'version' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $result = app(EffectiveCapabilityResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => 9001],
            ['type' => 'store', 'id' => 9002],
        ]);

        $this->assertFalse($result['allowed']);
        $this->assertSame('denied_by_global', $result['reason']);
    }

    public function test_store_capability_requires_an_active_subscription_entitlement(): void
    {
        $storeId = $this->createStoreFixture();
        $key = 'workflow.grn';
        $now = now();

        DB::table('platform_capabilities')->updateOrInsert(
            ['capability_key' => $key],
            ['group_name' => 'Procurement', 'label' => 'GRN', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]
        );

        DB::table('store_feature_entitlements')->updateOrInsert(
            ['store_id' => $storeId, 'feature_key' => $key],
            [
                'entitlement_type' => 'boolean',
                'source_type' => 'subscription',
                'quantity_limit' => null,
                'starts_at' => $now->copy()->subDay(),
                'ends_at' => $now->copy()->addDay(),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $result = app(EffectiveCapabilityResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
        ], $storeId);

        $this->assertTrue($result['allowed']);
        $this->assertSame('global_scope_and_subscription_allow', $result['reason']);
    }

    public function test_resource_quantity_cannot_exceed_subscription_limit(): void
    {
        $storeId = $this->createStoreFixture();
        $now = now();
        DB::table('store_feature_entitlements')->updateOrInsert(
            ['store_id' => $storeId, 'feature_key' => 'resource.branch_count'],
            [
                'entitlement_type' => 'quantity',
                'source_type' => 'subscription',
                'quantity_limit' => 2,
                'starts_at' => $now->copy()->subDay(),
                'ends_at' => $now->copy()->addDay(),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $result = app(\App\Services\SubscriptionEntitlementResolver::class)
            ->resolve($storeId, 'resource.branch_count', 3);

        $this->assertFalse($result['allowed']);
        $this->assertSame('store_entitlement_quantity_limit_exceeded', $result['reason']);
        $this->assertSame(2.0, $result['limit']);
    }



    public function test_subscription_store_without_a_current_subscription_cannot_fall_back_to_stale_store_package_id(): void
    {
        $storeId = $this->createStoreFixture();
        DB::table('stores')->where('id', $storeId)->update([
            'store_business_model' => 'subscription',
            'package_id' => 777777,
        ]);

        $decision = app(\App\Services\SubscriptionEntitlementResolver::class)
            ->resolveBase($storeId, 'workflow.grn');

        $this->assertFalse($decision['allowed']);
        $this->assertSame('subscription_missing_expired_or_package_unavailable', $decision['reason']);
    }

    public function test_existing_module_master_status_is_resolved_by_dynamic_module_capability_key(): void
    {
        $storeId = $this->createStoreFixture();
        $moduleId = (int) DB::table('stores')->where('id', $storeId)->value('module_id');
        $key = 'module.available.'.$moduleId;

        $this->assertTrue(app(\App\Services\MasterCapabilityRegistry::class)->isAvailable($key));

        $allowed = app(\App\Services\ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'module', 'id' => $moduleId],
        ]);
        $this->assertTrue($allowed['allowed']);

        DB::table('modules')->where('id', $moduleId)->update(['status' => 0]);
        $denied = app(\App\Services\ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'module', 'id' => $moduleId],
        ]);
        $this->assertFalse($denied['allowed']);
        $this->assertSame('module_disabled_in_existing_module_master', $denied['reason']);
    }

    private function createStoreFixture(): int
    {
        $suffix = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));

        $moduleId = DB::table('modules')->insertGetId([
            'module_name' => 'Resolver CI Module '.$suffix,
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $vendorId = DB::table('vendors')->insertGetId([
            'f_name' => 'Resolver CI',
            'l_name' => $suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'resolver-'.$suffix.'@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('stores')->insertGetId([
            'name' => 'Resolver CI Store '.$suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'resolver-store-'.$suffix.'@example.test',
            'vendor_id' => $vendorId,
            'module_id' => $moduleId,
            'country_code' => 'AE',
            'currency_code' => 'AED',
            'status' => 1,
            'active' => 1,
            'off_day' => ' ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

}
