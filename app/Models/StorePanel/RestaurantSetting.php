<?php

namespace App\Models\StorePanel;

class RestaurantSetting extends StoreScopedModel
{
    protected $fillable = [
        'store_id',
        'name',
        'address',
        'mobile',
        'email',
        'logo_path',
        'kitchen_screen_enabled',
        'ongoing_orders_enabled',
        'show_prepaid_payment',
        'auto_send_to_kitchen',
        'allow_partial_payment',
        'require_table_for_dine_in',
        'default_order_type',
        'kitchen_refresh_seconds',
        'ongoing_refresh_seconds',
    ];

    protected $casts = [
        'kitchen_screen_enabled' => 'boolean',
        'ongoing_orders_enabled' => 'boolean',
        'show_prepaid_payment' => 'boolean',
        'auto_send_to_kitchen' => 'boolean',
        'allow_partial_payment' => 'boolean',
        'require_table_for_dine_in' => 'boolean',
        'kitchen_refresh_seconds' => 'integer',
        'ongoing_refresh_seconds' => 'integer',
    ];
}
