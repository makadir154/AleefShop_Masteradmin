<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionPricingCalculator
{
    /**
     * Price formula: Base Store Plan + Module Add-ons + Feature Packs + Capacity Upgrades.
     * Per-order commissions are intentionally outside this recurring-plan quote.
     */
    public function quote(
        int $packageId,
        array $selectedComponents = [],
        array $quantities = [],
        ?\DateTimeInterface $subscriptionStartedAt = null
    ): array {
        $term = DB::table('aleefshop_subscription_plan_terms')
            ->where('subscription_package_id', $packageId)
            ->where('is_active', 1)
            ->first();

        if (! $term) {
            throw ValidationException::withMessages([
                'package_id' => 'An active AleefShop subscription plan term is required.',
            ]);
        }

        $components = collect();
        if ($selectedComponents !== []) {
            $components = DB::table('aleefshop_subscription_plan_components')
                ->where('plan_term_id', $term->id)
                ->where('is_active', 1)
                ->whereIn('component_key', array_values(array_unique($selectedComponents)))
                ->get()
                ->keyBy('component_key');

            $missing = array_values(array_diff($selectedComponents, $components->keys()->all()));
            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'components' => 'These components are not included in this plan: '.implode(', ', $missing),
                ]);
            }
        }

        $totals = [
            'module_addons' => 0.0,
            'feature_packs' => 0.0,
            'capacity_upgrades' => 0.0,
        ];
        $componentLines = [];

        foreach ($components as $key => $component) {
            if (strtoupper($component->currency_code) !== strtoupper($term->currency_code)) {
                throw ValidationException::withMessages([
                    'components' => 'All selected plan components must use the Base Store Plan currency. Add a priced currency conversion before quoting mixed currencies.',
                ]);
            }

            $requested = max(0.0, (float) ($quantities[$key] ?? 1));
            $included = max(0.0, (float) ($component->included_quantity ?? 0));
            $billableQuantity = max(0.0, $requested - $included);
            $lineTotal = round($billableQuantity * (float) $component->unit_price, 4);
            $bucket = match ($component->component_type) {
                'module_addon' => 'module_addons',
                'feature_pack' => 'feature_packs',
                'capacity_upgrade' => 'capacity_upgrades',
                default => null,
            };

            if ($bucket === null) {
                continue;
            }

            $totals[$bucket] += $lineTotal;
            $componentLines[] = [
                'component_key' => $key,
                'component_type' => $component->component_type,
                'requested_quantity' => $requested,
                'included_quantity' => $included,
                'billable_quantity' => $billableQuantity,
                'unit_price' => (float) $component->unit_price,
                'line_total' => $lineTotal,
                'currency_code' => strtoupper($component->currency_code),
            ];
        }

        $base = (float) $term->base_store_price;
        $grossRecurring = round(
            $base + $totals['module_addons'] + $totals['feature_packs'] + $totals['capacity_upgrades'],
            4
        );

        $freePeriodEndsAt = null;
        $inFreePeriod = false;
        if ((int) $term->free_period_months > 0 && $subscriptionStartedAt !== null) {
            $freePeriodEndsAt = Carbon::instance($subscriptionStartedAt)
                ->copy()->addMonthsNoOverflow((int) $term->free_period_months);
            $inFreePeriod = now()->lt($freePeriodEndsAt);
        }

        return [
            'package_id' => $packageId,
            'tier' => $term->tier,
            'billing_period_months' => (int) $term->billing_period_months,
            'currency_code' => strtoupper($term->currency_code),
            'base_store_plan' => round($base, 4),
            'module_addons' => round($totals['module_addons'], 4),
            'feature_packs' => round($totals['feature_packs'], 4),
            'capacity_upgrades' => round($totals['capacity_upgrades'], 4),
            'gross_recurring_total' => $grossRecurring,
            'free_period_months' => (int) $term->free_period_months,
            'free_period_ends_at' => $freePeriodEndsAt?->toDateTimeString(),
            'subscription_free_period_active' => $inFreePeriod,
            'subscription_amount_due_now' => $inFreePeriod ? 0.0 : $grossRecurring,
            'per_order_commission_is_separate' => true,
            'per_order_commission_due' => null,
            'components' => $componentLines,
        ];
    }
}
