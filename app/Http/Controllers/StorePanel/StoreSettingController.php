<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Module;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\Store;
use App\Models\StorePanel\StoreConfig;
use App\Models\StorePanel\StoreSchedule;
use App\Models\Currency;
use App\StorePanel\Services\GrnSchema;
use App\StorePanel\Services\LoyaltyPointService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreSettingController extends Controller
{
    public function edit()
    {
        GrnSchema::ensure();
        $storeId = $this->currentStoreId();

        abort_if(!$storeId, 403, 'No store assigned to this user.');

        $store = Store::with(['config', 'schedules'])
            ->where('id', $storeId)
            ->firstOrFail();

        $config = StoreConfig::firstOrCreate(
            ['store_id' => $store->id],
            [
                'halal_tag_status' => false,
                'extra_packaging_status' => false,
                'extra_packaging_amount' => 0,
                'minimum_stock_for_warning' => 0,
                'allow_negative_stock_sale' => false,
                'allow_home_delivery' => (bool) ($store->delivery ?? false),
                'allow_online_delivery' => false,
                'grn_enabled' => false,
                'allow_negative_point_balance' => false,
                'point_redeem_enabled' => true,
                'minimum_redeem_point' => 0,
                'default_point_applicable' => false,
                'point_per_currency' => 1,
                'courier_point_applicable' => false,
                'courier_point_per_currency' => 1,
            ]
        );

        // Default redemption value follows the Admin Panel rate until this store saves its own value.
        $globalPointConfig = LoyaltyPointService::config((int) $store->id);
        $defaultPointValuePerPoint = round(1 / max(0.000001, (float) ($globalPointConfig['exchange_rate'] ?? 100)), 6);

        // Store Panel uses the maintained currencies table as the single currency source.
        $currencies = Currency::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('currency_code')
            ->get()
            ->map(function ($currency) {
                $currency->country_code = $this->countryCodeMap()[$currency->currency_code]
                    ?? strtoupper(substr((string) $currency->currency_code, 0, 3));
                return $currency;
            });

        $days = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            0 => 'Sunday',
        ];

        $modules = $this->categoryModules($store);

        $deliveryMen = DeliveryMan::query()
            ->where('store_id', $store->id)
            ->orderByDesc('active')
            ->orderByDesc('status')
            ->orderBy('f_name')
            ->limit(8)
            ->get(['id', 'f_name', 'l_name', 'phone', 'active', 'status', 'application_status', 'current_orders']);
        $deliveryManCount = DeliveryMan::query()->where('store_id', $store->id)->count();
        $activeDeliveryManCount = DeliveryMan::query()->where('store_id', $store->id)
            ->where('status', 1)->where('active', 1)->where('application_status', 'approved')->count();

        return view('store-panel::store-settings.edit', compact(
            'store', 'config', 'days', 'currencies', 'modules',
            'deliveryMen', 'deliveryManCount', 'activeDeliveryManCount', 'defaultPointValuePerPoint'
        ));
    }

    public function update(Request $request)
    {
        GrnSchema::ensure();
        $storeId = $this->currentStoreId();
        abort_if(!$storeId, 403, 'No store assigned to this user.');

        $request->validate([
            'schedule_order' => ['nullable', 'boolean'],
            'delivery' => ['nullable', 'boolean'],
            'take_away' => ['nullable', 'boolean'],
            'allow_home_delivery' => ['nullable', 'boolean'],
            'allow_online_delivery' => ['nullable', 'boolean'],
            'self_delivery_system' => ['nullable', 'boolean'],
            'halal_tag_status' => ['nullable', 'boolean'],

            'module_id' => [
                'required',
                'integer',
                Rule::exists('modules', 'id'),
            ],

            'country_code' => ['nullable', 'string', 'max:3'],

            'currency_code' => [
                'nullable',
                'string',
                'max:3',
                Rule::exists('currencies', 'currency_code')->where('is_active', 1),
            ],

            'minimum_order' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'minimum_stock_for_warning' => ['nullable', 'integer', 'min:0'],
            'allow_negative_stock_sale' => ['nullable', 'boolean'],
            'grn_enabled' => ['nullable', 'boolean'],
            'allow_negative_point_balance' => ['nullable', 'boolean'],
            'point_redeem_enabled' => ['nullable', 'boolean'],
            'minimum_redeem_point' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'point_value_per_point' => ['nullable', 'numeric', 'gt:0', 'max:999999999.999999'],
            'minimum_processing_time' => ['nullable', 'integer', 'min:0'],
            'default_point_applicable' => ['nullable', 'boolean'],
            'point_per_currency' => ['nullable', 'numeric', 'min:0'],
            'courier_point_applicable' => ['nullable', 'boolean'],
            'courier_point_per_currency' => ['nullable', 'numeric', 'min:0'],

            'delivery_time_from' => ['nullable', 'integer', 'min:0'],
            'delivery_time_to' => ['nullable', 'integer', 'min:0'],
            'delivery_time_unit' => ['nullable', 'string', 'in:Minutes,Hours,Days'],

            'tin_trn_number' => ['nullable', 'string', 'max:100'],
            'gst_status' => ['nullable', 'boolean'],
            'gst_code' => ['nullable', 'string', 'max:191'],

            'meta_title' => ['nullable', 'string', 'max:100'],
            'meta_description' => ['nullable', 'string'],

            'schedules' => ['nullable', 'array'],
            'schedules.*.off' => ['nullable', 'boolean'],
            'schedules.*.opening_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.closing_time' => ['nullable', 'date_format:H:i'],
        ]);

        if (! $request->boolean('take_away')
            && ! $request->boolean('allow_home_delivery')
            && ! $request->boolean('allow_online_delivery')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'take_away' => 'Enable at least one POS order mode: Take Away, Home Delivery or Online Delivery.',
            ]);
        }

        DB::transaction(function () use ($request, $storeId) {
            $store = Store::where('id', $storeId)->firstOrFail();
            $module = Module::query()->findOrFail((int) $request->input('module_id'));
            $this->syncStoreModule($store, $module);

            $newCurrency = strtoupper((string) ($request->input('currency_code') ?: $store->currency_code));
            $oldCurrency = strtoupper((string) ($store->currency_code ?: $newCurrency));
            if ($newCurrency !== $oldCurrency) {
                $schema = \Illuminate\Support\Facades\Schema::class;
                $hasFinancialActivity = DB::table('sales')->where('store_id', $store->id)->exists()
                    || ($schema::hasTable('store_purchases') && DB::table('store_purchases')->where('store_id', $store->id)->exists())
                    || ($schema::hasTable('purchase_orders') && DB::table('purchase_orders')->where('store_id', $store->id)->exists())
                    || ($schema::hasTable('orders') && DB::table('orders')->where('store_id', $store->id)->exists())
                    || ($schema::hasTable('expenses') && DB::table('expenses')->where('store_id', $store->id)->exists())
                    || ($schema::hasTable('store_journals') && DB::table('store_journals')->where('store_id', $store->id)->exists());

                if ($hasFinancialActivity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'currency_code' => 'Store currency cannot be changed after sales, purchases or journal transactions exist. This protects historical financial values.',
                    ]);
                }

                // Before first transaction it is safe to keep all product price metadata aligned to the new store currency.
                DB::table('items')->where('store_id', $store->id)->update(['currency_code' => $newCurrency]);
            }

            $deliveryFrom = $request->input('delivery_time_from', 30);
            $deliveryTo = $request->input('delivery_time_to', 60);
            $unit = strtolower($request->input('delivery_time_unit', 'Minutes'));

            $store->update([
                'module_id' => $module->id,
                'store_category' => $module->module_type,

                'country_code' => $request->input('country_code') ?: $store->country_code,
                'currency_code' => $newCurrency,

                'schedule_order' => $request->boolean('schedule_order'),
                'delivery' => $request->boolean('allow_home_delivery') || $request->boolean('allow_online_delivery'),
                'take_away' => $request->boolean('take_away'),
                'self_delivery_system' => $request->boolean('self_delivery_system'),

                'minimum_order' => $request->input('minimum_order', 0),
                'tax' => $request->exists('tax') ? $request->input('tax', 0) : $store->tax,
                'order_place_to_schedule_interval' => $request->input('minimum_processing_time', 0),

                'delivery_time' => "{$deliveryFrom}-{$deliveryTo} {$unit}",
                'tin_trn_number' => $request->input('tin_trn_number'),

                'gst' => json_encode([
                    'status' => $request->boolean('gst_status') ? '1' : '0',
                    'code' => $request->input('gst_code'),
                ]),

                'meta_title' => $request->input('meta_title'),
                'meta_description' => $request->input('meta_description'),
            ]);

            StoreConfig::updateOrCreate(
                ['store_id' => $store->id],
                [
                    'halal_tag_status' => $request->boolean('halal_tag_status'),
                    'minimum_stock_for_warning' => $request->input('minimum_stock_for_warning', 0),
                    'allow_negative_stock_sale' => $request->boolean('allow_negative_stock_sale'),
                    'allow_home_delivery' => $request->boolean('allow_home_delivery'),
                    'allow_online_delivery' => $request->boolean('allow_online_delivery'),
                    'grn_enabled' => $request->boolean('grn_enabled'),
                    'allow_negative_point_balance' => $request->boolean('allow_negative_point_balance'),
                    'point_redeem_enabled' => $request->boolean('point_redeem_enabled'),
                    'minimum_redeem_point' => (float) $request->input('minimum_redeem_point', 0),
                    'point_value_per_point' => $request->filled('point_value_per_point')
                        ? (float) $request->input('point_value_per_point')
                        : (1 / max(0.000001, (float) (LoyaltyPointService::config((int) $store->id)['exchange_rate'] ?? 100))),
                    'default_point_applicable' => $request->boolean('default_point_applicable'),
                    'point_per_currency' => $request->input('point_per_currency', 1),
                    'courier_point_applicable' => $request->boolean('courier_point_applicable'),
                    'courier_point_per_currency' => $request->input('courier_point_per_currency', 1),
                ]
            );

            StoreSchedule::where('store_id', $store->id)->delete();

            foreach ((array) $request->input('schedules', []) as $day => $row) {
                if (!empty($row['off'])) {
                    continue;
                }

                StoreSchedule::create([
                    'store_id' => $store->id,
                    'day' => (int) $day,
                    'opening_time' => $row['opening_time'] ?? '00:00',
                    'closing_time' => $row['closing_time'] ?? '23:59',
                ]);
            }
        });

        LoyaltyPointService::clearConfigCache();

        $savedModuleId = (int) Store::query()->whereKey($storeId)->value('module_id');
        if ($savedModuleId > 0) {
            session()->put('store_panel.module_id', $savedModuleId);
            session()->put('current_module', $savedModuleId);
            session()->put('current_module_id', $savedModuleId);
        }

        return redirect()
            ->route('store-panel.store-settings.edit')
            ->with('success', 'Store settings updated successfully.');
    }

    private function categoryModules(Store $store)
    {
        return Module::query()
            ->orderBy('module_name')
            ->get()
            ->filter(function ($module) use ($store) {
                return (int) $module->status === 1 || (int) $module->id === (int) $store->module_id;
            })
            ->values();
    }

    /**
     * Store category on this screen is the store module. Keep products, open
     * orders and the module store counts on the same module.
     */
    private function syncStoreModule(Store $store, Module $module): void
    {
        $oldModuleId = (int) $store->module_id;
        $newModuleId = (int) $module->id;

        if ($oldModuleId === $newModuleId) {
            $store->module_id = $newModuleId;
            $store->store_category = $module->module_type;

            return;
        }

        $oldModule = $oldModuleId > 0 ? Module::query()->lockForUpdate()->find($oldModuleId) : null;
        $newModule = Module::query()->lockForUpdate()->findOrFail($newModuleId);

        if ($oldModule && (int) $oldModule->stores_count > 0) {
            $oldModule->decrement('stores_count');
        }
        $newModule->increment('stores_count');

        $store->module_id = $newModuleId;
        $store->store_category = $newModule->module_type;

        $schema = \Illuminate\Support\Facades\Schema::class;
        foreach (['items', 'temp_products', 'coupons', 'item_campaigns', 'reviews'] as $table) {
            if ($schema::hasTable($table)
                && $schema::hasColumn($table, 'store_id')
                && $schema::hasColumn($table, 'module_id')) {
                DB::table($table)
                    ->where('store_id', $store->id)
                    ->update(['module_id' => $newModuleId]);
            }
        }

        if ($schema::hasTable('orders')
            && $schema::hasColumn('orders', 'store_id')
            && $schema::hasColumn('orders', 'module_id')
            && $schema::hasColumn('orders', 'order_status')) {
            DB::table('orders')
                ->where('store_id', $store->id)
                ->whereNotIn('order_status', ['delivered', 'canceled', 'refunded', 'failed'])
                ->update(['module_id' => $newModuleId]);
        }
    }

    private function countryCodeMap(): array
    {
        return [
            'USD' => 'US',
            'CAD' => 'CA',
            'EUR' => 'EU',
            'AED' => 'AE',
            'AUD' => 'AU',
            'BDT' => 'BD',
            'BRL' => 'BR',
            'CHF' => 'CH',
            'CNY' => 'CN',
            'CZK' => 'CZ',
            'DKK' => 'DK',
            'EGP' => 'EG',
            'GBP' => 'GB',
            'HKD' => 'HK',
            'HUF' => 'HU',
            'IDR' => 'ID',
            'INR' => 'IN',
            'JPY' => 'JP',
            'KRW' => 'KR',
            'LKR' => 'LK',
            'MXN' => 'MX',
            'MYR' => 'MY',
            'NOK' => 'NO',
            'NZD' => 'NZ',
            'PHP' => 'PH',
            'PKR' => 'PK',
            'PLN' => 'PL',
            'RUB' => 'RU',
            'SAR' => 'SA',
            'SEK' => 'SE',
            'SGD' => 'SG',
            'THB' => 'TH',
            'TRY' => 'TR',
            'VND' => 'VN',
            'ZAR' => 'ZA',
        ];
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }
}
