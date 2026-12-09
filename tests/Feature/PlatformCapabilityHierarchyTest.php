<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\PlatformCapabilityService;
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
                'scope_type' => 'global',
                'scope_id' => 0,
                'capability_key' => $key,
                'is_enabled' => false,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'scope_type' => 'country',
                'scope_id' => 987654,
                'capability_key' => $key,
                'is_enabled' => true,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'scope_type' => 'zone',
                'scope_id' => 876543,
                'capability_key' => $key,
                'is_enabled' => true,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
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
                'scope_type' => 'global',
                'scope_id' => 0,
                'capability_key' => $key,
                'is_enabled' => true,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'scope_type' => 'country',
                'scope_id' => 987655,
                'capability_key' => $key,
                'is_enabled' => false,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->assertFalse(PlatformCapabilityService::isEnabled($key, 987655));
    }

    public function test_missing_lower_scope_override_inherits_global_availability(): void
    {
        $key = 'inventory.direct_stock_update';
        $now = now();

        DB::table('platform_feature_controls')->insert([
            'scope_type' => 'global',
            'scope_id' => 0,
            'capability_key' => $key,
            'is_enabled' => true,
            'version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertTrue(PlatformCapabilityService::isEnabled($key, 987656, 876544));
        $this->assertFalse(PlatformCapabilityService::isEnabled('unknown.feature.key'));
    }
}
