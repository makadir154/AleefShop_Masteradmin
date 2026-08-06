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
        } else {
            $restaurant = RestaurantSetting::query()->first();
            $data = $restaurant ? array_merge($defaults, $restaurant->toArray()) : $defaults;
        }

        if ($key === null) {
            return (object) $data;
        }

        return $data[$key] ?? $default ?? ($defaults[$key] ?? null);
    }
}
