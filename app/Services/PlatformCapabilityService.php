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

    public static function isEnabled(string $key, ?int $countryId = null, ?int $zoneId = null): bool
    {
        $default = self::defaultFor($key);
        if ($default === null) {
            return false;
        }

        // A child scope can restrict an enabled parent, but can never re-enable
        // a feature disabled by a parent scope.
        if (! self::scopeEnabled('global', 0, $key, $default)) {
            return false;
        }
        if ($countryId && ! self::scopeEnabled('country', $countryId, $key, true)) {
            return false;
        }
        if ($zoneId && ! self::scopeEnabled('zone', $zoneId, $key, true)) {
            return false;
        }

        return true;
    }

    public static function setGlobalEnabled(string $key, bool $enabled, ?int $actorId = null): void
    {
        if (self::defaultFor($key) === null) {
            throw new \InvalidArgumentException('Unknown platform capability: '.$key);
        }

        $now = now();
        $existing = DB::table('platform_feature_controls')
            ->where('scope_type', 'global')
            ->where('scope_id', 0)
            ->where('capability_key', $key)
            ->lockForUpdate()
            ->first();

        DB::table('platform_feature_controls')->updateOrInsert(
            [
                'scope_type' => 'global',
                'scope_id' => 0,
                'capability_key' => $key,
            ],
            [
                'is_enabled' => $enabled,
                'version' => $existing ? ((int) $existing->version + 1) : 1,
                'changed_by' => $actorId,
                'changed_at' => $now,
                'updated_at' => $now,
                'created_at' => $existing?->created_at ?? $now,
            ]
        );
    }

    private static function scopeEnabled(string $scopeType, int $scopeId, string $key, bool $default): bool
    {
        if (! Schema::hasTable('platform_feature_controls')) {
            return $default;
        }

        $value = DB::table('platform_feature_controls')
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->where('capability_key', $key)
            ->value('is_enabled');

        return $value === null ? $default : (bool) $value;
    }

    private static function defaultFor(string $key): ?bool
    {
        foreach (self::catalog() as $features) {
            foreach ($features as $feature) {
                if ($feature['key'] === $key) {
                    return true;
                }
            }
        }

        return null;
    }
}
