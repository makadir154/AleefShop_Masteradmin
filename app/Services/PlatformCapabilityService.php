<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlatformCapabilityService
{
    /**
     * Platform availability catalogue. Turning a feature on here only makes it
     * eligible for subscription packaging; it does not grant a Store access.
     */
    public static function catalog(): array
    {
        return [
            'Purchase & Receiving' => [
                ['key' => 'workflow.purchase_orders', 'label' => 'Purchase Order (PO)', 'description' => 'Formal purchase order creation and approval flow.'],
                ['key' => 'workflow.grn', 'label' => 'Goods Received Note (GRN)', 'description' => 'PO-linked receiving, batch and expiry capture.'],
                ['key' => 'inventory.direct_stock_update', 'label' => 'Direct Stock Update', 'description' => 'Simple stock entry without mandatory PO or GRN.'],
            ],
            'Inventory & Warehouse' => [
                ['key' => 'inventory.stock_adjustment', 'label' => 'Stock Adjustment', 'description' => 'Audited increase, decrease, damage and correction.'],
                ['key' => 'inventory.stock_transfer', 'label' => 'Warehouse / Branch Transfer', 'description' => 'Dispatch and receive stock between locations.'],
                ['key' => 'inventory.multi_warehouse', 'label' => 'Multi-Warehouse', 'description' => 'Multiple warehouse stock locations.'],
                ['key' => 'inventory.batch_expiry', 'label' => 'Batch & Expiry Management', 'description' => 'Batch, lot, manufacturing and expiry tracking.'],
                ['key' => 'inventory.negative_stock_sale', 'label' => 'Controlled Negative Stock Sale', 'description' => 'Allow only policy-authorized POS users/registers to sell below zero.'],
            ],
            'POS & Cashier' => [
                ['key' => 'pos.registers', 'label' => 'POS Registers', 'description' => 'Register and cashier session management.'],
                ['key' => 'pos.online_cloud', 'label' => 'Online Cloud POS', 'description' => 'Cloud-connected POS operation.'],
                ['key' => 'pos.manual_voucher', 'label' => 'Manual Voucher POS', 'description' => 'Manual voucher / offline paper workflow.'],
                ['key' => 'pos.offline_first', 'label' => 'Offline-First Local POS', 'description' => 'Local operation with controlled later synchronization.'],
                ['key' => 'pos.blind_close', 'label' => 'Blind Cashier Closing', 'description' => 'Cashier submits counted totals without seeing expected variance.'],
            ],
            'Common Store Features' => [
                ['key' => 'store.multi_branch', 'label' => 'Multiple Branches', 'description' => 'Additional store branches.'],
                ['key' => 'store.cash_counters', 'label' => 'Additional Cash Counters', 'description' => 'Additional POS counters.'],
                ['key' => 'shared.barcode', 'label' => 'Barcode & Label Tools', 'description' => 'Barcode generation and label printing.'],
                ['key' => 'shared.staff_roles', 'label' => 'Staff Seats & Role Permissions', 'description' => 'Additional staff accounts and role-based access.'],
                ['key' => 'shared.reports', 'label' => 'Advanced Reports & Exports', 'description' => 'Advanced operational reporting and exports.'],
                ['key' => 'delivery.online_delivery', 'label' => 'Online Delivery', 'description' => 'Online order delivery assignment.'],
                ['key' => 'delivery.rider_assignment', 'label' => 'Rider Assignment', 'description' => 'Delivery rider assignment and tracking.'],
                ['key' => 'commerce.online_orders', 'label' => 'Online Orders', 'description' => 'Customer-facing online order workflow.'],
                ['key' => 'commerce.service_mode.zone', 'label' => 'Zone-Based Storefront & Delivery', 'description' => 'Legacy same-Zone discovery and order fulfilment.'],
                ['key' => 'commerce.service_mode.nearby', 'label' => 'Nearby Zones Storefront & Delivery', 'description' => 'Cross-Zone local discovery, nearest-first, bounded by Store / carrier serviceability.'],
                ['key' => 'commerce.service_mode.global', 'label' => 'Global Storefront & Shipping', 'description' => 'Global discovery with checkout only for configured shipping destinations.'],
            ],
            'Platform Revenue & Growth' => [
                ['key' => 'revenue.order_commission', 'label' => 'Per-Order Commission', 'description' => 'Percentage or flat platform commission with scoped overrides.'],
                ['key' => 'revenue.subscription_components', 'label' => 'Subscription Plan Components', 'description' => 'Base plan, module add-ons, feature packs and capacity upgrades.'],
                ['key' => 'promotion.product_boost', 'label' => 'Product Boosting', 'description' => 'Paid product reach and ranking promotions.'],
                ['key' => 'promotion.store_feature_boost', 'label' => 'Store / Featured Product Boosting', 'description' => 'Paid store and featured-product exposure.'],
                ['key' => 'promotion.ads_boost', 'label' => 'Advertisement Boosting', 'description' => 'Paid ad placement and campaign reach.'],
                ['key' => 'promotion.social_boost', 'label' => 'Social Boosting Plans', 'description' => 'Paid social reach, creator and collaboration promotions.'],
                ['key' => 'promotion.affiliate_reach_boost', 'label' => 'Affiliate Product Reach & Boost', 'description' => 'Paid affiliate product discovery and reach.'],
                ['key' => 'revenue.pro_account_reversal', 'label' => 'Pro Account Benefit Reversal', 'description' => 'Audited platform revenue when a Pro benefit is reversed.'],
                ['key' => 'revenue.b2b_platform_fee', 'label' => 'B2B Platform Fee & Commission', 'description' => 'Separate B2B platform fee and transaction commission.'],
                ['key' => 'revenue.stock_partner_platform_fee', 'label' => 'Stock Partner Platform Fee & Commission', 'description' => 'Separate stock-partner access fee and transaction commission.'],
            ],
            'Feature Buttons' => [
                ['key' => 'button.purchase_order', 'label' => 'Show PO Button', 'description' => 'Purchase Order entry point in Store Admin.'],
                ['key' => 'button.grn', 'label' => 'Show GRN Button', 'description' => 'GRN entry point in Store Admin.'],
                ['key' => 'button.direct_stock_update', 'label' => 'Show Direct Stock Update Button', 'description' => 'Simple stock update entry point.'],
                ['key' => 'button.stock_adjustment', 'label' => 'Show Stock Adjustment Button', 'description' => 'Stock adjustment entry point.'],
                ['key' => 'button.stock_transfer', 'label' => 'Show Stock Transfer Button', 'description' => 'Stock transfer entry point.'],
                ['key' => 'button.batch_management', 'label' => 'Show Batch / Expiry Button', 'description' => 'Batch and expiry management entry point.'],
                ['key' => 'button.negative_stock', 'label' => 'Show Negative Stock Settings Button', 'description' => 'Controlled negative-stock policy entry point.'],
            ],
        ];
    }

    /**
     * Backward-compatible façade. All application checks are delegated to the
     * same hierarchical policy resolver, including state, city and module
     * ancestors when callers supply a complete scope chain.
     */
    public static function isEnabled(string $key, ?int $countryId = null, ?int $zoneId = null): bool
    {
        $scopes = [['type' => 'global', 'id' => 0]];
        if ($countryId) {
            $scopes[] = ['type' => 'country', 'id' => $countryId];
        }
        if ($zoneId) {
            $scopes[] = ['type' => 'zone', 'id' => $zoneId];
        }

        return app(ScopePolicyResolver::class)->resolve($key, $scopes)['allowed'];
    }

    public static function isEnabledForScopes(string $key, array $scopes): bool
    {
        return app(ScopePolicyResolver::class)->resolve($key, $scopes)['allowed'];
    }

    public static function setGlobalEnabled(string $key, bool $enabled, ?int $actorId = null): void
    {
        app(ScopePolicyResolver::class)->set(
            'global',
            0,
            $key,
            $enabled,
            $actorId,
            'Global Super Admin capability change.'
        );
    }
}
