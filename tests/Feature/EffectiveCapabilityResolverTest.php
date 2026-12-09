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
        $this->assertSame('denied_by_scope_policy', $result['reason']);
    }

    public function test_store_capability_requires_an_active_subscription_entitlement(): void
    {
        $key = 'workflow.grn';
        $now = now();

        DB::table('platform_capabilities')->updateOrInsert(
            ['capability_key' => $key],
            ['group_name' => 'Procurement', 'label' => 'GRN', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]
        );

        DB::table('store_feature_entitlements')->updateOrInsert(
            ['store_id' => 99001, 'feature_key' => $key],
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
        ], 99001);

        $this->assertTrue($result['allowed']);
        $this->assertSame('global_scope_and_subscription_allow', $result['reason']);
    }

    public function test_resource_quantity_cannot_exceed_subscription_limit(): void
    {
        $now = now();
        DB::table('store_feature_entitlements')->updateOrInsert(
            ['store_id' => 99002, 'feature_key' => 'resource.branch_count'],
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

        $result = app(EffectiveCapabilityResolver::class)->resolve('store.multi_branch', [
            ['type' => 'global', 'id' => 0],
        ], 99002, 3);

        // Resource limits are separate entitlement keys. A feature key cannot
        // implicitly consume a different entitlement key.
        $this->assertFalse($result['allowed']);
        $this->assertSame('not_in_active_subscription_entitlements', $result['reason']);
    }
}
