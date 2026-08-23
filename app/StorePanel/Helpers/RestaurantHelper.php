<?php

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\RestaurantSetting;

if (!function_exists('restaurant')) {
    function restaurant(?string $key = null, $default = null)
    {
        $defaults = [
            'name'       => 'Shop Name',
            'address'    => 'Sylhet, Bangladesh',
            'mobile'     => '01708911990',
            'phone'      => '01708911990',
            'email'      => 'info@abc.com',
            'logo_path'  => 'restaurant/default-logo.png',
            'currency_code' => storeConfigHelper::currencyCode(),
            'country_code' => 'BD',
            'kitchen_screen_enabled' => true,
            'ongoing_orders_enabled' => true,
            'show_prepaid_payment' => true,
            'auto_send_to_kitchen' => false,
            'allow_partial_payment' => true,
            'require_table_for_dine_in' => false,
            'default_order_type' => 'dine_in',
            'kitchen_refresh_seconds' => 30,
            'ongoing_refresh_seconds' => 30,
        ];

        $store = storeConfigHelper::store();

        if ($store) {
            $data = array_merge($defaults, [
                'name' => $store->name ?: $defaults['name'],
                'address' => $store->address ?: $defaults['address'],
                'mobile' => $store->phone ?: $defaults['mobile'],
                'phone' => $store->phone ?: $defaults['phone'],
                'email' => $store->email ?: $defaults['email'],
                'logo_path' => $store->logo ?: $defaults['logo_path'],
                'currency_code' => $store->currency_code ?: $defaults['currency_code'],
                'country_code' => $store->country_code ?: $defaults['country_code'],
                'tax' => $store->tax,
                'minimum_order' => $store->minimum_order,
            ], $store->toArray());

            try {
                $setting = RestaurantSetting::query()->first();
                if ($setting) {
                    $data = array_merge($data, array_filter(
                        $setting->toArray(),
                        static fn ($value) => $value !== null
                    ));
                }
            } catch (\Throwable $e) {
                // Keep Restaurant POS usable before the workflow migration is run.
            }
        } else {
            try {
                $restaurant = RestaurantSetting::withoutGlobalScopes()->first();
                $data = $restaurant ? array_merge($defaults, $restaurant->toArray()) : $defaults;
            } catch (\Throwable $e) {
                $data = $defaults;
            }
        }

        if ($key === null) {
            return (object) $data;
        }

        return $data[$key] ?? $default ?? ($defaults[$key] ?? null);
    }
}
