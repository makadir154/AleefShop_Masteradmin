<?php

namespace App\StorePanel\Helpers;

use App\Models\Store as CoreStore;
use App\Models\StorePanel\Store;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

/**
 * Shared StorePanel tenant context for AleefMart admin, vendor and vendor employee.
 *
 * Context is intentionally stored under store_panel.* so it does not overwrite
 * AleefMart's existing current_module/current store session keys.
 */
class storeConfigHelper
{
    public static function admin()
    {
        return Auth::guard('admin')->user();
    }

    public static function vendor()
    {
        return Auth::guard('vendor')->user();
    }

    public static function employee()
    {
        return Auth::guard('vendor_employee')->user();
    }

    /** Compatibility alias used by the imported Store extension. */
    public static function vendorUser()
    {
        return self::employee();
    }

    public static function actor()
    {
        return self::admin() ?: self::employee() ?: self::vendor();
    }

    public static function authenticated(): bool
    {
        return Auth::guard('admin')->check()
            || Auth::guard('vendor')->check()
            || Auth::guard('vendor_employee')->check();
    }

    public static function isAdmin(): bool
    {
        return Auth::guard('admin')->check();
    }

    public static function actorId(): ?int
    {
        return self::actor()?->id ? (int) self::actor()->id : null;
    }

    public static function authType(): ?string
    {
        if (self::isAdmin()) {
            return 'admin';
        }
        if (Auth::guard('vendor_employee')->check()) {
            return 'vendor_employee';
        }
        if (Auth::guard('vendor')->check()) {
            return 'vendor';
        }

        return null;
    }

    public static function vendorId(): ?int
    {
        if (self::isAdmin()) {
            return Session::get('store_panel.vendor_id')
                ? (int) Session::get('store_panel.vendor_id')
                : null;
        }

        if ($employee = self::employee()) {
            return $employee->vendor_id ? (int) $employee->vendor_id : null;
        }

        return self::vendor()?->id ? (int) self::vendor()->id : null;
    }

    public static function vendorStores(?int $moduleId = null): Collection
    {
        if (self::isAdmin() && !$moduleId && Session::has('store_panel.module_id')) {
            $moduleId = (int) Session::get('store_panel.module_id');
        }

        $query = Store::query()->where('status', 1)->orderBy('name');

        if ($moduleId) {
            $query->where('module_id', $moduleId);
        }

        if (self::isAdmin()) {
            return $query->get();
        }

        if ($employee = self::employee()) {
            return $employee->store_id
                ? $query->whereKey((int) $employee->store_id)->get()
                : collect();
        }

        $vendorId = self::vendorId();
        if (!$vendorId) {
            return collect();
        }

        return $query->where('vendor_id', $vendorId)->get();
    }

    public static function store()
    {
        $storeId = self::storeIdFromSessionOrActor();

        if ($storeId && self::canAccessStore($storeId)) {
            return Store::query()->whereKey($storeId)->where('status', 1)->first();
        }

        // Admin must explicitly select a module and store.
        if (self::isAdmin()) {
            return null;
        }

        $store = self::vendorStores()->first();
        if ($store) {
            self::setStore($store);
        }

        return $store;
    }

    public static function storeId(): ?int
    {
        $store = self::store();
        return $store?->id ? (int) $store->id : null;
    }

    public static function storeIdFromSessionOrActor(): ?int
    {
        if (Session::has('store_panel.store_id')) {
            return (int) Session::get('store_panel.store_id');
        }

        if ($employee = self::employee()) {
            return $employee->store_id ? (int) $employee->store_id : null;
        }

        return null;
    }

    public static function setStore(Store|CoreStore $store): void
    {
        Session::put([
            'store_panel.store_id' => (int) $store->id,
            'store_panel.vendor_id' => (int) $store->vendor_id,
            'store_panel.module_id' => (int) $store->module_id,
            'store_panel.admin_mode' => self::isAdmin(),
        ]);
    }

    public static function canAccessStore(int $storeId): bool
    {
        $store = Store::query()->whereKey($storeId)->where('status', 1)->first();
        if (!$store) {
            return false;
        }

        if (self::isAdmin()) {
            $selectedModuleId = Session::get('store_panel.module_id');
            return !$selectedModuleId || (int) $store->module_id === (int) $selectedModuleId;
        }

        if ($employee = self::employee()) {
            return (int) $employee->store_id === $storeId;
        }

        return self::vendorId() !== null
            && (int) $store->vendor_id === (int) self::vendorId();
    }

    public static function zoneId(): ?int
    {
        return self::store()?->zone_id ? (int) self::store()->zone_id : null;
    }

    public static function moduleId(): ?int
    {
        return self::store()?->module_id
            ? (int) self::store()->module_id
            : (Session::get('store_panel.module_id') ? (int) Session::get('store_panel.module_id') : null);
    }

    public static function countryCode(): ?string
    {
        return self::store()?->country_code ?: session('selected_country');
    }

    public static function currencyCode(): string
    {
        $store = self::store();
        $code = strtoupper(trim((string) ($store?->currency_code ?: '')));

        if ($code === '' && $store?->country_code) {
            try {
                $code = strtoupper((string) (\App\Models\Country::query()
                    ->where('iso2', strtoupper((string) $store->country_code))
                    ->value('currency_code') ?: ''));
            } catch (\Throwable $exception) {
                $code = '';
            }
        }

        if ($code === '') {
            $code = strtoupper((string) (session('selected_currency') ?: config('currency.default', 'BDT')));
        }

        return substr($code ?: 'BDT', 0, 3);
    }


    public static function currencySymbol(): string
    {
        $code = strtoupper(self::currencyCode());

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('currencies')) {
                $symbol = \App\Models\Currency::query()
                    ->where('currency_code', $code)
                    ->value('currency_symbol');

                if (is_string($symbol) && trim($symbol) !== '') {
                    return trim($symbol);
                }
            }
        } catch (\Throwable $exception) {
            // Installation/migration may not have created currency tables yet.
        }

        return match ($code) {
            'BDT' => '৳',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            'JPY', 'CNY' => '¥',
            default => $code,
        };
    }

    public static function formatAmount(float|int|string|null $amount): string
    {
        $amount = (float) ($amount ?? 0);
        $code = self::currencyCode();

        try {
            return \App\Services\CurrencyConversionService::formatAmount($amount, $code);
        } catch (\Throwable $exception) {
            return self::currencySymbol() . ' ' . number_format($amount, 2);
        }
    }

    public static function module()
    {
        $moduleId = self::moduleId();
        return $moduleId ? DB::table('modules')->where('id', $moduleId)->first() : null;
    }

    public static function moduleType(): ?string
    {
        $type = strtolower((string) (self::module()?->module_type ?? ''));
        return $type !== '' ? $type : null;
    }

    public static function moduleLabel(): string
    {
        return (string) (self::module()?->module_name ?? ucfirst((string) self::moduleType()));
    }

    public static function isB2b(): bool
    {
        return self::moduleType() === 'b2b';
    }

    public static function posEnabled(): bool
    {
        $store = self::store();

        // Legacy stores may have a NULL value. Preserve the historical enabled
        // behaviour unless the admin explicitly disables POS.
        return $store ? $store->pos_system !== false : false;
    }

    public static function itemManagementEnabled(): bool
    {
        $store = self::store();

        return $store ? $store->item_section !== false : false;
    }

    public static function allowNegativeStockSale(): bool
    {
        $storeId = self::storeId();

        if (! $storeId
            || ! Schema::hasTable('store_configs')
            || ! Schema::hasColumn('store_configs', 'allow_negative_stock_sale')) {
            return false;
        }

        return (bool) DB::table('store_configs')
            ->where('store_id', $storeId)
            ->value('allow_negative_stock_sale');
    }

    public static function reviewsEnabled(): bool
    {
        $store = self::store();

        return $store ? $store->reviews_section !== false : false;
    }

    public static function posRouteName(): ?string
    {
        if (! self::posEnabled()) {
            return null;
        }

        return match (self::moduleType()) {
            'pharmacy', 'restaurant', 'grocery', 'food', 'b2b' => 'store-panel.pos-register-flow.start',
            default => null,
        };
    }

    public static function grnEnabled(): bool
    {
        $storeId = self::storeId();
        if (! $storeId || ! \Illuminate\Support\Facades\Schema::hasTable('store_configs') || ! \Illuminate\Support\Facades\Schema::hasColumn('store_configs', 'grn_enabled')) {
            return false;
        }

        return (bool) \Illuminate\Support\Facades\DB::table('store_configs')
            ->where('store_id', $storeId)
            ->value('grn_enabled');
    }

    /**
     * Online delivery assignment is available to any store module when the
     * store explicitly enables Online / E-commerce Delivery. The dedicated
     * E-commerce module keeps its historical always-on behaviour.
     */
    public static function onlineDeliveryEnabled(): bool
    {
        if (self::moduleType() === 'ecommerce') {
            return true;
        }

        $storeId = self::storeId();
        if (! $storeId
            || ! Schema::hasTable('store_configs')
            || ! Schema::hasColumn('store_configs', 'allow_online_delivery')) {
            return false;
        }

        return (bool) DB::table('store_configs')
            ->where('store_id', $storeId)
            ->value('allow_online_delivery');
    }

    /**
     * Shared delivery infrastructure (delivery men, vehicles and POS delivery queue)
     * is available to normal store modules when either Home Delivery or Online
     * Delivery is enabled. The dedicated E-commerce module keeps delivery enabled
     * by default.
     */
    public static function deliveryEnabled(): bool
    {
        if (self::moduleType() === 'ecommerce') {
            return true;
        }

        $storeId = self::storeId();

        if ($storeId && Schema::hasTable('store_configs')) {
            $hasHome = Schema::hasColumn('store_configs', 'allow_home_delivery');
            $hasOnline = Schema::hasColumn('store_configs', 'allow_online_delivery');

            if ($hasHome || $hasOnline) {
                $config = DB::table('store_configs')->where('store_id', $storeId)->first();

                if ($config) {
                    $homeEnabled = $hasHome && (bool) ($config->allow_home_delivery ?? false);
                    $onlineEnabled = $hasOnline && (bool) ($config->allow_online_delivery ?? false);

                    if ($homeEnabled || $onlineEnabled) {
                        return true;
                    }
                }
            }
        }

        // Backward compatibility with the original store-level Delivery switch.
        $store = self::store();
        return $store ? (bool) ($store->delivery ?? false) : false;
    }

    public static function supports(string $feature): bool
    {
        $type = self::moduleType();

        $map = [
            'general_pos' => ['grocery', 'food', 'b2b'],
            'pos_register' => ['grocery', 'food', 'b2b', 'pharmacy', 'restaurant'],
            'b2b' => ['b2b'],
            'pharmacy' => ['pharmacy'],
            'restaurant' => ['restaurant'],
            'courier' => ['courier'],
            'ecommerce' => ['ecommerce'],
            'medicine_fields' => ['pharmacy'],
        ];

        return !isset($map[$feature]) || in_array($type, $map[$feature], true);
    }

    public static function clear(): void
    {
        Session::forget([
            'store_panel.store_id',
            'store_panel.vendor_id',
            'store_panel.module_id',
            'store_panel.admin_mode',
        ]);
    }
}
