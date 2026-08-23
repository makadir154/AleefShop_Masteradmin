<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Store;
use App\Models\StorePanel\StoreConfig;
use App\Models\StorePanel\StoreSchedule;
use App\Models\Currency;
use App\StorePanel\Services\LoyaltyPointService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreSettingController extends Controller
{
    public function edit()
    {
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
                'default_point_applicable' => false,
                'point_per_currency' => 1,
                'courier_point_applicable' => false,
                'courier_point_per_currency' => 1,
            ]
        );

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

        return view('store-panel::store-settings.edit', compact('store', 'config', 'days', 'currencies'));
    }

    public function update(Request $request)
    {
        $storeId = $this->currentStoreId();
        abort_if(!$storeId, 403, 'No store assigned to this user.');

        $request->validate([
            'schedule_order' => ['nullable', 'boolean'],
            'delivery' => ['nullable', 'boolean'],
            'take_away' => ['nullable', 'boolean'],
            'halal_tag_status' => ['nullable', 'boolean'],

            'store_category' => [
                'nullable',
                'string',
                'in:grocery,pharmacy,food_gallery,fresh_sea_food,parcel_delivery',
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
            'minimum_processing_time' => ['nullable', 'integer', 'min:0'],
            'default_point_applicable' => ['nullable', 'boolean'],
            'point_per_currency' => ['nullable', 'numeric', 'min:0'],
            'courier_point_applicable' => ['nullable', 'boolean'],
            'courier_point_per_currency' => ['nullable', 'numeric', 'min:0'],

            'delivery_time_from' => ['nullable', 'integer', 'min:0'],
            'delivery_time_to' => ['nullable', 'integer', 'min:0'],
            'delivery_time_unit' => ['nullable', 'string', 'in:Minutes,Hours,Days'],

            'gst_status' => ['nullable', 'boolean'],
            'gst_code' => ['nullable', 'string', 'max:191'],

            'meta_title' => ['nullable', 'string', 'max:100'],
            'meta_description' => ['nullable', 'string'],

            'schedules' => ['nullable', 'array'],
            'schedules.*.off' => ['nullable', 'boolean'],
            'schedules.*.opening_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.closing_time' => ['nullable', 'date_format:H:i'],
        ]);

        DB::transaction(function () use ($request, $storeId) {
            $store = Store::where('id', $storeId)->firstOrFail();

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
                'store_category' => $request->input('store_category'),

                'country_code' => $request->input('country_code'),
                'currency_code' => $newCurrency,

                'schedule_order' => $request->boolean('schedule_order'),
                'delivery' => $request->boolean('delivery'),
                'take_away' => $request->boolean('take_away'),

                'minimum_order' => $request->input('minimum_order', 0),
                'tax' => $request->input('tax', 0),
                'order_place_to_schedule_interval' => $request->input('minimum_processing_time', 0),

                'delivery_time' => "{$deliveryFrom}-{$deliveryTo} {$unit}",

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

        return redirect()
            ->route('store-panel.store-settings.edit')
            ->with('success', 'Store settings updated successfully.');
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
