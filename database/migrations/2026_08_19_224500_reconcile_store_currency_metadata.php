<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stores')) {
            return;
        }

        $fallbackCurrency = 'BDT';
        if (Schema::hasTable('currencies')) {
            $fallbackCurrency = (string) (DB::table('currencies')
                ->where('is_active', 1)
                ->orderByDesc('is_default')
                ->value('currency_code') ?: $fallbackCurrency);
        }

        // Repair stores that predate store-level currency assignment.
        if (Schema::hasColumn('stores', 'currency_code')) {
            $stores = DB::table('stores')->select('id', 'country_code', 'currency_code')->get();
            foreach ($stores as $store) {
                $code = strtoupper(trim((string) ($store->currency_code ?? '')));
                if ($code === '') {
                    if (Schema::hasTable('countries') && $store->country_code) {
                        $code = strtoupper((string) (DB::table('countries')
                            ->where('iso2', strtoupper((string) $store->country_code))
                            ->value('currency_code') ?: ''));
                    }
                    if ($code === '') {
                        $code = strtoupper($fallbackCurrency);
                    }
                    DB::table('stores')->where('id', $store->id)->update(['currency_code' => $code]);
                }
            }
        }

        // Store Panel is single-transaction-currency per store. Product and warehouse
        // currency metadata must therefore match the parent store currency.
        if (Schema::hasTable('items') && Schema::hasColumn('items', 'currency_code')) {
            DB::statement("UPDATE items i INNER JOIN stores s ON s.id = i.store_id SET i.currency_code = s.currency_code WHERE s.currency_code IS NOT NULL AND s.currency_code <> '' AND (i.currency_code IS NULL OR i.currency_code <> s.currency_code)");
        }

        if (Schema::hasTable('warehouses') && Schema::hasColumn('warehouses', 'currency_code')) {
            DB::statement("UPDATE warehouses w INNER JOIN stores s ON s.id = w.store_id SET w.currency_code = s.currency_code WHERE s.currency_code IS NOT NULL AND s.currency_code <> '' AND (w.currency_code IS NULL OR w.currency_code <> s.currency_code)");
        }

        // Keep PO currency explicit where the legacy row did not store one.
        if (Schema::hasTable('purchase_orders') && Schema::hasColumn('purchase_orders', 'currency')) {
            DB::statement("UPDATE purchase_orders p INNER JOIN stores s ON s.id = p.store_id SET p.currency = s.currency_code WHERE (p.currency IS NULL OR p.currency = '') AND s.currency_code IS NOT NULL AND s.currency_code <> ''");
        }

        // Core online orders should retain their own historical code. Only repair blanks.
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'currency_code')) {
            DB::statement("UPDATE orders o INNER JOIN stores s ON s.id = o.store_id SET o.currency_code = s.currency_code WHERE (o.currency_code IS NULL OR o.currency_code = '') AND s.currency_code IS NOT NULL AND s.currency_code <> ''");
        }
    }

    public function down(): void
    {
        // Data reconciliation intentionally has no destructive rollback.
    }
};
