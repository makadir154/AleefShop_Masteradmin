<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MasterCapabilityRegistry;
use App\Services\PlatformCapabilityService;
use App\Services\ScopePolicyResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformCapabilityHierarchyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_country_and_zone_cannot_reenable_a_globally_disabled_feature(): void
    {
        $key = 'inventory.stock_adjustment';
        $now = now();

        DB::table('platform_feature_controls')->insert([
            [
                'scope_type' => 'global', 'scope_id' => 0, 'capability_key' => $key,
                'is_enabled' => false, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'scope_type' => 'country', 'scope_id' => 987654, 'capability_key' => $key,
                'is_enabled' => true, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'scope_type' => 'zone', 'scope_id' => 876543, 'capability_key' => $key,
                'is_enabled' => true, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $this->assertFalse(PlatformCapabilityService::isEnabled($key, 987654, 876543));
    }

    public function test_country_can_restrict_a_globally_enabled_feature(): void
    {
        $key = 'workflow.grn';
        $now = now();

        DB::table('platform_feature_controls')->insert([
            [
                'scope_type' => 'global', 'scope_id' => 0, 'capability_key' => $key,
                'is_enabled' => true, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'scope_type' => 'country', 'scope_id' => 987655, 'capability_key' => $key,
                'is_enabled' => false, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $this->assertFalse(PlatformCapabilityService::isEnabled($key, 987655));
    }

    public function test_missing_lower_scope_override_inherits_global_availability(): void
    {
        $key = 'inventory.direct_stock_update';
        $now = now();

        DB::table('platform_feature_controls')->insert([
            'scope_type' => 'global', 'scope_id' => 0, 'capability_key' => $key,
            'is_enabled' => true, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->assertTrue(PlatformCapabilityService::isEnabled($key, 987656, 876544));
        $this->assertFalse(PlatformCapabilityService::isEnabled('unknown.feature.key'));
    }

    public function test_versioned_policy_is_authoritative_over_legacy_shadow_row(): void
    {
        $key = 'inventory.direct_stock_update';
        $now = now();

        DB::table('platform_feature_controls')->insert([
            'scope_type' => 'global', 'scope_id' => 0, 'capability_key' => $key,
            'is_enabled' => false, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('platform_scope_policies')->insert([
            'scope_type' => 'global', 'scope_id' => 0, 'capability_key' => $key,
            'is_enabled' => true, 'version' => 1, 'effective_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $decision = app(ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
        ]);

        $this->assertTrue($decision['allowed']);
        $this->assertSame('platform_scope_policies', $decision['matched_scope']['source']);
    }

    public function test_parent_policy_deny_blocks_child_scope_enable(): void
    {
        $key = 'workflow.grn';
        $now = now();

        DB::table('platform_scope_policies')->insert([
            [
                'scope_type' => 'country', 'scope_id' => 987657, 'capability_key' => $key,
                'is_enabled' => false, 'version' => 1, 'effective_at' => $now,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'scope_type' => 'zone', 'scope_id' => 876545, 'capability_key' => $key,
                'is_enabled' => true, 'version' => 1, 'effective_at' => $now,
                'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $decision = app(ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => 987657],
            ['type' => 'zone', 'id' => 876545],
        ]);

        $this->assertFalse($decision['allowed']);
        $this->assertSame('country', $decision['matched_scope']['scope_type']);
    }

    public function test_scope_policy_changes_are_versioned_and_shadow_legacy_control(): void
    {
        $key = 'inventory.stock_adjustment';
        $resolver = app(ScopePolicyResolver::class);

        $resolver->set('global', 0, $key, false, 1, 'Disable for platform maintenance');
        $resolver->set('global', 0, $key, true, 1, 'Restore after maintenance');

        $this->assertSame(2, DB::table('platform_scope_policies')
            ->where('scope_type', 'global')->where('scope_id', 0)->where('capability_key', $key)->count());

        $this->assertTrue((bool) DB::table('platform_feature_controls')
            ->where('scope_type', 'global')->where('scope_id', 0)->where('capability_key', $key)
            ->value('is_enabled'));

        $this->assertTrue($resolver->resolve($key, [['type' => 'global', 'id' => 0]])['allowed']);
    }


    public function test_inactive_country_master_blocks_descendant_capability_access(): void
    {
        $suffix = \\Illuminate\\Support\\Str::upper(\\Illuminate\\Support\\Str::random(2));
        $countryId = DB::table('countries')->insertGetId([
            'name' => 'Inactive Test Country '.$suffix,
            'iso2' => $suffix,
            'iso3' => $suffix.'X',
            'phone_code' => '+999',
            'region' => 'Test',
            'subregion' => 'Test',
            'status' => 0,
            'currency_code' => 'USD',
            'currency_symbol' => '    {
        $registry = app(MasterCapabilityRegistry::class);

        $this->assertCount(20, $registry->canonicalModules());
        $this->assertSame([
            'grocery', 'food', 'pharmacy', 'fish_seafood', 'meat',
            'vegetables_fruits', 'ecommerce', 'parcel_courier', 'delivery_rider',
            'personal_shopper', 'passenger_rider', 'car_rental', 'services_provider',
            'b2b', 'buy_sell', 'auction', 'appointment', 'booking',
            'digital_products', 'library_bookshop',
        ], array_keys($registry->canonicalModules()));
    }
}
,
            'flag_url' => 'test.svg',
            'is_active' => false,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $decision = app(ScopePolicyResolver::class)->resolve('workflow.grn', [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => $countryId],
        ]);

        $this->assertFalse($decision['allowed']);
        $this->assertSame('country_disabled_in_existing_master', $decision['reason']);
    }

    public function test_canonical_business_module_registry_contains_twenty_modules_without_seeding(): void
    {
        $registry = app(MasterCapabilityRegistry::class);

        $this->assertCount(20, $registry->canonicalModules());
        $this->assertSame([
            'grocery', 'food', 'pharmacy', 'fish_seafood', 'meat',
            'vegetables_fruits', 'ecommerce', 'parcel_courier', 'delivery_rider',
            'personal_shopper', 'passenger_rider', 'car_rental', 'services_provider',
            'b2b', 'buy_sell', 'auction', 'appointment', 'booking',
            'digital_products', 'library_bookshop',
        ], array_keys($registry->canonicalModules()));
    }
}
