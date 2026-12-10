<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SubscriptionEntitlementResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class IndependentSubscriptionEntitlementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vendor_contract_grants_module_feature_and_capacity_entitlements_to_store(): void
    {
        [$vendorId, $storeId, $moduleId] = $this->storeFixture();
        $subscriptionId = $this->subscription('vendor', $vendorId, 'active');
        $this->entitlement($subscriptionId, 'module', 'grocery_supermarket', true);
        $this->entitlement($subscriptionId, 'feature', 'workflow.grn', true);
        $this->entitlement($subscriptionId, 'capacity', 'branches', true, 4);

        $resolver = app(SubscriptionEntitlementResolver::class);

        $this->assertTrue($resolver->resolveBase($storeId, 'module.available.'.$moduleId)['allowed']);
        $this->assertTrue($resolver->resolveBase($storeId, 'workflow.grn')['allowed']);
        $this->assertSame(4, $resolver->limitFor($storeId, 'branches'));
    }

    public function test_store_specific_subscription_denial_overrides_vendor_entitlement(): void
    {
        [$vendorId, $storeId] = $this->storeFixture();
        $vendorSubscription = $this->subscription('vendor', $vendorId, 'active');
        $storeSubscription = $this->subscription('store', $storeId, 'active');

        $this->entitlement($vendorSubscription, 'feature', 'workflow.grn', true);
        $this->entitlement($storeSubscription, 'feature', 'workflow.grn', false);

        $result = app(SubscriptionEntitlementResolver::class)->resolveBase($storeId, 'workflow.grn');

        $this->assertFalse($result['allowed']);
        $this->assertSame('disabled_by_independent_subscription', $result['reason']);
    }

    public function test_expired_independent_contract_does_not_fall_back_to_legacy_default_access(): void
    {
        [$vendorId, $storeId] = $this->storeFixture();
        $subscriptionId = $this->subscription('vendor', $vendorId, 'expired');
        $this->entitlement($subscriptionId, 'feature', 'workflow.grn', true);

        $result = app(SubscriptionEntitlementResolver::class)->resolveBase($storeId, 'workflow.grn');

        $this->assertFalse($result['allowed']);
        $this->assertSame('independent_subscription_inactive_or_expired', $result['reason']);
    }

    private function storeFixture(): array
    {
        $suffix = Str::lower(Str::random(8));
        $moduleId = DB::table('modules')->insertGetId([
            'module_name' => 'Subscription CI '.$suffix,
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $vendorId = DB::table('vendors')->insertGetId([
            'f_name' => 'Subscription',
            'l_name' => $suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'subscription-'.$suffix.'@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $storeId = DB::table('stores')->insertGetId([
            'name' => 'Subscription Store '.$suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'subscription-store-'.$suffix.'@example.test',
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

        return [(int) $vendorId, (int) $storeId, (int) $moduleId];
    }

    private function subscription(string $subjectType, int $subjectId, string $status): int
    {
        return (int) DB::table('aleefshop_subscriptions')->insertGetId([
            'subscription_code' => 'TEST-SUB-'.Str::upper(Str::random(12)),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'vendor_id' => $subjectType === 'vendor' ? $subjectId : null,
            'store_id' => $subjectType === 'store' ? $subjectId : null,
            'status' => $status,
            'currency_code' => 'AED',
            'base_price' => 100,
            'components_total' => 0,
            'grand_total' => 100,
            'billing_interval_count' => 1,
            'billing_interval_unit' => 'month',
            'starts_at' => now()->subDays(40),
            'trial_ends_at' => null,
            'current_period_start' => now()->subDays(40),
            'current_period_end' => $status === 'expired' ? now()->subDay() : now()->addDays(20),
            'next_billing_at' => now()->addDays(20),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function entitlement(int $subscriptionId, string $type, string $key, bool $enabled, ?float $quantity = null): void
    {
        DB::table('aleefshop_subscription_entitlements')->insert([
            'subscription_id' => $subscriptionId,
            'entitlement_type' => $type,
            'entitlement_key' => $key,
            'is_enabled' => $enabled,
            'quantity' => $quantity,
            'effective_at' => now()->subDay(),
            'expires_at' => now()->addDays(20),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
