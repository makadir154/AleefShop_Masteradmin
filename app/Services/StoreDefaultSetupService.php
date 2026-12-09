<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Store;
use App\Models\Vendor;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\PaymentMethod;
use App\Models\StorePanel\Warehouse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class StoreDefaultSetupService
{
    public function assertAvailable(bool $createWarehouse, bool $createCashAccount): void
    {
        $missing = [];

        // Every Store must start with one Main Warehouse, regardless of size.
        if (!Schema::hasTable('warehouses')) {
            $missing[] = 'warehouses';
        }

        if ($createCashAccount) {
            foreach (['accounts', 'payment_methods'] as $table) {
                if (!Schema::hasTable($table)) {
                    $missing[] = $table;
                }
            }
        }

        foreach (['branches', 'cash_counters', 'pos_registers'] as $table) {
            if (! Schema::hasTable($table)) {
                $missing[] = $table;
            }
        }

        if ($missing !== []) {
            throw new \RuntimeException(
                'Store ERP setup tables are missing (' . implode(', ', array_unique($missing)) . '). Run the database migrations first.'
            );
        }
    }

    public function provision(
        Store $store,
        Vendor $vendor,
        bool $createWarehouse,
        bool $createCashAccount
    ): array {
        $this->assertAvailable($createWarehouse, $createCashAccount);

        return DB::transaction(function () use ($store, $vendor, $createWarehouse, $createCashAccount): array {
            // Serialize first-time Store provisioning so retries cannot create a
            // second Main Branch, Main Cash Counter or default register.
            DB::table('stores')->where('id', $store->id)->lockForUpdate()->first();

            // Keep the legacy parameter for call-site compatibility, but Main Warehouse
            // provisioning is mandatory under the AleefShop Store baseline.
            $warehouse = $this->createDefaultWarehouse($store, $vendor);
            $cashAccount = $createCashAccount ? $this->createDefaultCashAccount($store) : null;
            $locations = $this->provisionDefaultLocations($store, $vendor, $warehouse);

            if (Schema::hasTable('aleefshop_audit_events')) {
                DB::table('aleefshop_audit_events')->insert([
                    'event_key' => 'store.default_locations.provisioned',
                    'subject_type' => Store::class,
                    'subject_id' => $store->id,
                    'actor_id' => auth('admin')->id(),
                    'actor_type' => 'admin',
                    'store_id' => $store->id,
                    'branch_id' => $locations['branch']->id,
                    'cash_counter_id' => $locations['cash_counter']->id,
                    'before_data' => json_encode([]),
                    'after_data' => json_encode([
                        'warehouse_id' => $warehouse->id,
                        'branch_id' => $locations['branch']->id,
                        'cash_counter_id' => $locations['cash_counter']->id,
                        'pos_register_id' => $locations['pos_register']->id,
                    ]),
                    'reason' => 'Mandatory Main Branch, Main Warehouse, Main Cash Counter and Main POS Register provisioned for the new Store.',
                    'occurred_at' => now(),
                ]);
            }

            return [
                'warehouse' => $warehouse,
                'cash_account' => $cashAccount,
            ] + $locations;
        });
    }

    private function provisionDefaultLocations(Store $store, Vendor $vendor, ?Warehouse $warehouse): array
    {
        $storeId = (int) $store->id;
        $now = now();

        $branch = DB::table('branches')->where('store_id', $storeId)->where('is_default', 1)->orderBy('id')->first();
        if (! $branch) {
            $branch = DB::table('branches')->where('store_id', $storeId)->where('branch_type', 'main')->whereNull('deleted_at')->orderBy('id')->first();
        }
        if (! $branch) {
            $code = 'MAIN-S' . $storeId;
            $deleted = DB::table('branches')->where('store_id', $storeId)->where('code', $code)->first();
            if ($deleted) {
                DB::table('branches')->where('id', $deleted->id)->update([
                    'deleted_at' => null, 'is_default' => 1, 'is_active' => 1, 'updated_at' => $now,
                ]);
                $branch = DB::table('branches')->where('id', $deleted->id)->first();
            } else {
                $id = DB::table('branches')->insertGetId([
                    'store_id' => $storeId,
                    'code' => $code,
                    'name' => 'Main Branch',
                    'branch_type' => 'main',
                    'country_code' => $store->country_code ?: null,
                    'address' => $store->address ?: null,
                    'is_default' => 1,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $branch = DB::table('branches')->where('id', $id)->first();
            }
        }

        DB::table('branches')->where('store_id', $storeId)->where('id', '!=', $branch->id)->where('is_default', 1)
            ->update(['is_default' => 0, 'updated_at' => $now]);
        DB::table('branches')->where('id', $branch->id)->update([
            'is_default' => 1, 'is_active' => 1, 'deleted_at' => null, 'updated_at' => $now,
        ]);

        $warehouseId = (int) ($warehouse?->id ?: DB::table('warehouses')
            ->where('store_id', $storeId)->where('is_active', 1)->orderByDesc('is_default')->value('id'));
        if ($warehouseId > 0) {
            $existingBranchId = DB::table('warehouses')->where('id', $warehouseId)->where('store_id', $storeId)->value('branch_id');
            if (! $existingBranchId) {
                DB::table('warehouses')->where('id', $warehouseId)->where('store_id', $storeId)->update([
                    'branch_id' => (int) $branch->id, 'updated_at' => $now,
                ]);
            }
        }

        $counter = DB::table('cash_counters')->where('store_id', $storeId)
            ->where('branch_id', $branch->id)->where('is_default', 1)->whereNull('deleted_at')->orderBy('id')->first();
        if (! $counter) {
            $code = 'MAIN-POS-' . $storeId;
            $deleted = DB::table('cash_counters')->where('branch_id', $branch->id)->where('code', $code)->first();
            if ($deleted) {
                DB::table('cash_counters')->where('id', $deleted->id)->update([
                    'deleted_at' => null, 'is_default' => 1, 'is_active' => 1, 'updated_at' => $now,
                ]);
                $counter = DB::table('cash_counters')->where('id', $deleted->id)->first();
            } else {
                $id = DB::table('cash_counters')->insertGetId([
                    'store_id' => $storeId,
                    'branch_id' => (int) $branch->id,
                    'code' => $code,
                    'name' => 'Main Cash Counter',
                    'counter_type' => 'pos',
                    'is_default' => 1,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $counter = DB::table('cash_counters')->where('id', $id)->first();
            }
        }

        DB::table('cash_counters')->where('branch_id', $branch->id)->where('id', '!=', $counter->id)->where('is_default', 1)
            ->update(['is_default' => 0, 'updated_at' => $now]);
        DB::table('cash_counters')->where('id', $counter->id)->update([
            'is_default' => 1, 'is_active' => 1, 'deleted_at' => null, 'updated_at' => $now,
        ]);

        $register = DB::table('pos_registers')
            ->where('store_id', $storeId)
            ->where('cash_counter_id', $counter->id)
            ->orderBy('id')
            ->first();

        if (! $register) {
            $registerId = DB::table('pos_registers')->insertGetId([
                'store_id' => $storeId,
                'name' => 'Main POS Register',
                'location' => 'Main Cash Counter',
                'status' => 'active',
                'branch_id' => (int) $branch->id,
                'cash_counter_id' => (int) $counter->id,
                'warehouse_id' => $warehouseId ?: null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $register = DB::table('pos_registers')->where('id', $registerId)->first();
        } else {
            DB::table('pos_registers')->where('id', $register->id)->update([
                'branch_id' => (int) $branch->id,
                'cash_counter_id' => (int) $counter->id,
                'warehouse_id' => $warehouseId ?: ($register->warehouse_id ?? null),
                'status' => 'active',
                'updated_at' => $now,
            ]);
        }

        return [
            'branch' => $branch,
            'cash_counter' => $counter,
            'pos_register' => $register,
        ];
    }

    private function createDefaultWarehouse(Store $store, Vendor $vendor): Warehouse
    {
        $query = Warehouse::withoutGlobalScope('current_store')
            ->where('store_id', $store->id);

        $existing = (clone $query)
            ->where(function ($builder) {
                $builder->where('is_default', true)
                    ->orWhere('type', 'main');
            })
            ->orderByDesc('is_default')
            ->first();

        if ($existing) {
            if (!$existing->is_default || !$existing->is_active) {
                Warehouse::withoutGlobalScope('current_store')
                    ->where('store_id', $store->id)
                    ->whereKeyNot($existing->id)
                    ->update(['is_default' => false]);

                $existing->forceFill([
                    'is_default' => true,
                    'is_active' => true,
                ])->save();
            }

            return $existing;
        }

        $currencyCode = strtoupper((string) (
            $store->currency_code
            ?: BusinessSetting::where('key', 'currency')->value('value')
            ?: config('currency.default', 'BDT')
        ));

        $warehouse = new Warehouse();
        $warehouse->store_id = $store->id;
        $warehouse->vendor_id = $vendor->id;
        $warehouse->name = 'Main Warehouse';
        $warehouse->code = $this->uniqueWarehouseCode((int) $store->id);
        $warehouse->type = 'main';
        $warehouse->country_code = $store->country_code ?: null;
        $warehouse->currency_code = $currencyCode !== '' ? substr($currencyCode, 0, 3) : null;
        $warehouse->address = $store->address;
        $warehouse->contact_person = trim($vendor->f_name . ' ' . ($vendor->l_name ?? ''));
        $warehouse->phone = $vendor->phone;
        $warehouse->email = $vendor->email;
        $warehouse->is_default = true;
        $warehouse->is_active = true;
        $warehouse->notes = 'Automatically created when the store was added.';
        $warehouse->saveOrFail();

        return $warehouse;
    }

    private function createDefaultCashAccount(Store $store): Account
    {
        $cashMethod = PaymentMethod::query()->where('code', 'cash')->first()
            ?? PaymentMethod::query()->where('name', 'Cash')->first();

        if (!$cashMethod) {
            $cashMethod = PaymentMethod::query()->create([
                'name' => 'Cash',
                'code' => 'cash',
                'type' => 'cash',
                'is_active' => true,
            ]);
        } elseif (!$cashMethod->is_active || $cashMethod->type !== 'cash') {
            $cashMethod->forceFill([
                'type' => 'cash',
                'is_active' => true,
            ])->save();
        }

        $accounts = Account::withoutGlobalScope('current_store')
            ->where('store_id', $store->id);

        $existing = (clone $accounts)
            ->where('payment_method_id', $cashMethod->id)
            ->where(function ($builder) {
                $builder->where('name', 'Cash Account')
                    ->orWhere('account_no', 'like', 'CASH-S%');
            })
            ->first();

        if ($existing) {
            if (!(clone $accounts)->where('is_primary', true)->exists()) {
                $existing->forceFill(['is_primary' => true, 'is_active' => true])->save();
            }

            return $existing;
        }

        $isPrimary = !(clone $accounts)->where('is_primary', true)->exists();

        $account = new Account();
        $account->store_id = $store->id;
        $account->payment_method_id = $cashMethod->id;
        $account->name = 'Cash Account';
        $account->account_no = 'CASH-S' . str_pad((string) $store->id, 4, '0', STR_PAD_LEFT);
        $account->provider = 'Cash';
        $account->opening_balance = 0;
        $account->note = 'Automatically created when the store was added.';
        $account->is_active = true;
        $account->is_primary = $isPrimary;
        $account->saveOrFail();

        return $account;
    }

    private function uniqueWarehouseCode(int $storeId): string
    {
        $base = 'WH-S' . str_pad((string) $storeId, 4, '0', STR_PAD_LEFT) . '-MAIN';
        $candidate = $base;
        $suffix = 1;

        while (
            Warehouse::withoutGlobalScope('current_store')
                ->where('code', $candidate)
                ->exists()
        ) {
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
