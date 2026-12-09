<?php

namespace App\StorePanel\Services;

use App\Models\StorePanel\PosRegisterSession;
use App\Models\StorePanel\Product;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PosNegativeStockPolicyService
{
    /**
     * Negative stock is only permitted when the Store owner has enabled the
     * store policy, the active POS register is enabled, and the authenticated
     * actor is explicitly assigned through a user or employee-role grant.
     *
     * The Product.track_stock flag is the existing physical/inventory-tracked
     * product classification. Service/non-stock items never use this exception.
     */
    public function allows(
        int $storeId,
        PosRegisterSession $session,
        Product $product
    ): bool {
        if (! $this->isInventoryTracked($product)) {
            return false;
        }

        if (
            ! $storeId
            || (int) $session->store_id !== $storeId
            || ! $session->pos_register_id
            || ! Schema::hasTable('pos_negative_stock_policies')
            || ! Schema::hasTable('pos_negative_stock_access')
            || ! Schema::hasColumn('pos_registers', 'allow_negative_stock')
        ) {
            return false;
        }

        $policyEnabled = DB::table('pos_negative_stock_policies')
            ->where('store_id', $storeId)
            ->where('enabled', true)
            ->where('physical_only', true)
            ->exists();

        if (! $policyEnabled) {
            return false;
        }

        $registerEnabled = DB::table('pos_registers')
            ->where('id', (int) $session->pos_register_id)
            ->where('store_id', $storeId)
            ->where('status', 'active')
            ->where('allow_negative_stock', true)
            ->exists();

        if (! $registerEnabled) {
            return false;
        }

        // This exception is a cashier / seller permission, never a vendor or
        // platform-admin bypass. The authenticated employee must still be active
        // and attached to the exact Store being sold from.
        $actorType = (string) storeConfigHelper::authType();
        $actorId = (int) (storeConfigHelper::actorId() ?? 0);
        $employee = storeConfigHelper::employee();

        if (
            $actorType !== 'vendor_employee'
            || $actorId <= 0
            || ! $employee
            || (int) $employee->id !== $actorId
            || (int) $employee->store_id !== $storeId
            || (int) $employee->status !== 1
        ) {
            return false;
        }

        $access = DB::table('pos_negative_stock_access')
            ->where('store_id', $storeId)
            ->where('pos_register_id', (int) $session->pos_register_id)
            ->where('actor_type', 'vendor_employee')
            ->where('is_active', true);

        $userGranted = (clone $access)
            ->where('subject_type', 'user')
            ->where('subject_id', $actorId)
            ->exists();

        if ($userGranted) {
            return true;
        }

        $roleId = (int) ($employee->role?->id ?? $employee->employee_role_id ?? 0);
        if ($roleId <= 0) {
            return false;
        }

        return (clone $access)
            ->where('subject_type', 'role')
            ->where('subject_id', $roleId)
            ->where('actor_type', 'vendor_employee')
            ->exists();
    }

    private function isInventoryTracked(Product $product): bool
    {
        if (! Schema::hasColumn('items', 'track_stock')) {
            // Preserve legacy POS inventory behaviour on installations created
            // before the track_stock column existed.
            return true;
        }

        return (bool) $product->track_stock;
    }
}
