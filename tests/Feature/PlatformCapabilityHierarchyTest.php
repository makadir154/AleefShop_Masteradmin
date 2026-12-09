<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MasterCapabilityRegistry;
use App\Services\PlatformCapabilityService;
use App\Services\ScopePolicyResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $countryId = $this->createCountryFixture(true);

        DB::table('platform_feature_controls')->insert([
            'scope_type' => 'global', 'scope_id' => 0, 'capability_key' => $key,
            'is_enabled' => true, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->assertTrue(PlatformCapabilityService::isEnabled($key, $countryId));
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
        $countryId = $this->createCountryFixture(false);

        $decision = app(ScopePolicyResolver::class)->resolve('workflow.grn', [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => $countryId],
        ]);

        $this->assertFalse($decision['allowed']);
        $this->assertSame('country_disabled_in_existing_master', $decision['reason']);
    }


    public function test_module_scope_can_restore_its_own_local_feature_without_overriding_global_denial(): void
    {
        $suffix = Str::lower(Str::random(8));
        $moduleId = (int) DB::table('modules')->insertGetId([
            'module_name' => 'Module Scope Restore '.$suffix,
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $key = 'workflow.grn';

        DB::table('platform_scope_policies')->insert([
            'scope_type' => 'module',
            'scope_id' => $moduleId,
            'capability_key' => $key,
            'is_enabled' => false,
            'version' => 1,
            'effective_at' => now()->subMinute(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(ScopePolicyResolver::class)->set(
            'module',
            $moduleId,
            $key,
            true,
            1,
            'Restore within an enabled Module.'
        );

        $decision = app(ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'module', 'id' => $moduleId],
        ]);

        $this->assertTrue($decision['allowed']);
        $this->assertSame(2, (int) $decision['matched_scope']['version']);
    }


    public function test_country_policy_can_be_reenabled_without_removing_module_level_deny(): void
    {
        $countryId = $this->createCountryFixture(true);
        $moduleId = (int) DB::table('modules')->insertGetId([
            'module_name' => 'Child Policy Module '.Str::random(8),
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $key = 'workflow.grn';

        DB::table('platform_scope_policies')->insert([
            'scope_type' => 'module',
            'scope_id' => $moduleId,
            'capability_key' => $key,
            'is_enabled' => false,
            'version' => 1,
            'effective_at' => now()->subMinute(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(ScopePolicyResolver::class)->set(
            'country',
            $countryId,
            $key,
            true,
            1,
            'Restore Country availability while preserving the Module restriction.'
        );

        $countryDecision = app(ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => $countryId],
        ]);
        $moduleDecision = app(ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => $countryId],
            ['type' => 'module', 'id' => $moduleId],
        ]);

        $this->assertTrue($countryDecision['allowed']);
        $this->assertFalse($moduleDecision['allowed']);
        $this->assertSame('denied_by_module', $moduleDecision['reason']);
    }

    public function test_country_can_enable_module_availability_without_overriding_module_child_policy(): void
    {
        $countryId = $this->createCountryFixture(true);
        $moduleId = (int) DB::table('modules')->insertGetId([
            'module_name' => 'Module Availability Child Policy '.Str::random(8),
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $key = 'module.available.'.$moduleId;

        DB::table('platform_scope_policies')->insert([
            'scope_type' => 'module',
            'scope_id' => $moduleId,
            'capability_key' => $key,
            'is_enabled' => false,
            'version' => 1,
            'effective_at' => now()->subMinute(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(ScopePolicyResolver::class)->set(
            'country',
            $countryId,
            $key,
            true,
            1,
            'Allow the module in this Country; retain its local restriction.'
        );

        $countryDecision = app(ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => $countryId],
        ]);
        $moduleDecision = app(ScopePolicyResolver::class)->resolve($key, [
            ['type' => 'global', 'id' => 0],
            ['type' => 'country', 'id' => $countryId],
            ['type' => 'module', 'id' => $moduleId],
        ]);

        $this->assertTrue($countryDecision['allowed']);
        $this->assertFalse($moduleDecision['allowed']);
        $this->assertSame('denied_by_module', $moduleDecision['reason']);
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


    public function test_inactive_store_master_blocks_descendant_capability_access(): void
    {
        $storeId = $this->createStoreFixture();
        DB::table('stores')->where('id', $storeId)->update(['status' => 0]);

        $decision = app(ScopePolicyResolver::class)->resolve('inventory.multi_warehouse', [
            ['type' => 'global', 'id' => 0],
            ['type' => 'store', 'id' => $storeId],
        ]);

        $this->assertFalse($decision['allowed']);
        $this->assertSame('store_disabled_in_existing_master', $decision['reason']);
    }

    private function createStoreFixture(): int
    {
        $suffix = Str::lower(Str::random(8));
        $moduleId = DB::table('modules')->insertGetId([
            'module_name' => 'Inactive Store Test Module '.$suffix,
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $vendorId = DB::table('vendors')->insertGetId([
            'f_name' => 'Inactive Store',
            'l_name' => $suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'inactive-store-'.$suffix.'@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('stores')->insertGetId([
            'name' => 'Inactive Store Test '.$suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'inactive-store-front-'.$suffix.'@example.test',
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

    private function createCountryFixture(bool $active): int
    {
        $iso2 = Str::upper(Str::random(2));
        return (int) DB::table('countries')->insertGetId([
            'name' => 'Resolver Country '.$iso2,
            'iso2' => $iso2,
            'iso3' => $iso2.'X',
            'phone_code' => '+999',
            'region' => 'Test',
            'subregion' => 'Test',
            'status' => $active,
            'currency_code' => 'USD',
            'currency_symbol' => 'USD',
            'flag_url' => 'test.svg',
            'is_active' => $active,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
