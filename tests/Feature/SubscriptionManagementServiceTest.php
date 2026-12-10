<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SubscriptionManagementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubscriptionManagementServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_quote_uses_dynamic_base_plan_plus_module_feature_and_capacity_addons(): void
    {
        $planId = $this->createPlan();
        $this->createComponent('module.grocery_supermarket', 'module_addon', 100, 'grocery_supermarket');
        $this->createComponent('feature.po_grn', 'feature_pack', 20, 'workflow.grn');
        $this->createComponent('feature.extra_branch', 'capacity_upgrade', 15, 'capacity.branches');

        $quote = app(SubscriptionManagementService::class)->quote($planId, [
            ['component_key' => 'module.grocery_supermarket', 'quantity' => 1],
            ['component_key' => 'feature.po_grn', 'quantity' => 1],
            ['component_key' => 'feature.extra_branch', 'quantity' => 2],
        ], 'AED');

        $this->assertSame(150.0, (float) $quote['base_price']);
        $this->assertSame(150.0, (float) $quote['components_total']);
        $this->assertSame(300.0, (float) $quote['subtotal']);
    }

    public function test_purchased_components_create_effective_module_feature_and_capacity_entitlements(): void
    {
        $planId = $this->createPlan(10);
        $this->createComponent('module.grocery_supermarket', 'module_addon', 100, 'grocery_supermarket');
        $this->createComponent('feature.po_grn', 'feature_pack', 20, 'workflow.grn');
        $this->createComponent('feature.extra_branch', 'capacity_upgrade', 15, 'capacity.branches');

        $subscription = app(SubscriptionManagementService::class)->create([
            'subject_type' => 'vendor',
            'subject_id' => 4321,
            'vendor_id' => 4321,
            'plan_id' => $planId,
            'currency_code' => 'AED',
            'trial_duration_value' => 10,
            'trial_duration_unit' => 'day',
            'components' => [
                ['component_key' => 'module.grocery_supermarket', 'quantity' => 1],
                ['component_key' => 'feature.po_grn', 'quantity' => 1],
                ['component_key' => 'feature.extra_branch', 'quantity' => 2],
            ],
            // Explicit contract terms override component defaults.
            'entitlements' => [
                ['entitlement_type' => 'feature', 'entitlement_key' => 'workflow.grn', 'is_enabled' => false],
            ],
            'created_by' => 1,
        ]);

        $this->assertSame('trialing', $subscription->status);
        $rows = DB::table('aleefshop_subscription_entitlements')
            ->where('subscription_id', $subscription->id)
            ->get()->keyBy(fn ($row) => $row->entitlement_type . ':' . $row->entitlement_key);

        $this->assertTrue((bool) $rows['module:grocery_supermarket']->is_enabled);
        $this->assertTrue((bool) $rows['feature:workflow.purchase_orders']->is_enabled);
        $this->assertFalse((bool) $rows['feature:workflow.grn']->is_enabled);
        $this->assertSame(3.0, (float) $rows['capacity:branches']->quantity);
        $this->assertSame(0, DB::table('aleefshop_subscription_invoices')->where('subscription_id', $subscription->id)->count());
    }

    private function createPlan(int $trialDays = 0): int
    {
        return (int) DB::table('aleefshop_subscription_plan_catalog')->insertGetId([
            'plan_code' => 'test-plan-' . uniqid(),
            'name' => 'Test Plan',
            'currency_code' => 'AED',
            'base_price' => 150,
            'billing_interval_count' => 1,
            'billing_interval_unit' => 'month',
            'trial_duration_value' => $trialDays,
            'trial_duration_unit' => 'day',
            'grace_period_days' => 3,
            'is_active' => true,
            'sort_order' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createComponent(string $key, string $type, float $price, string $reference): void
    {
        DB::table('aleefshop_subscription_component_catalog')->updateOrInsert(
            ['component_key' => $key], [
            'label' => $key,
            'component_type' => $type,
            'charge_model' => 'flat',
            'default_price' => $price,
            'currency_code' => 'AED',
            'billing_unit' => 'per_period',
            'reference_key' => $reference,
            'is_active' => true,
            'sort_order' => 10,
            'configuration' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
