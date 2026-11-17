<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class StoreConfig extends StoreScopedModel
{
    protected $fillable = [
        'store_id',
        'is_recommended',
        'is_recommended_deleted',
        'halal_tag_status',
        'extra_packaging_status',
        'extra_packaging_amount',
        'minimum_stock_for_warning',
        'allow_negative_stock_sale',
        'allow_home_delivery',
        'allow_online_delivery',
        'grn_enabled',
        'allow_negative_point_balance',
        'point_redeem_enabled',
        'minimum_redeem_point',
        'point_value_per_point',
        'default_point_applicable',
        'point_per_currency',
        'courier_point_applicable',
        'courier_point_per_currency',
        'vat_enabled',
        'vat_name',
        'vat_registration_no',
        'vat_rate',
        'vat_price_mode',
        'vat_rounding',
    ];

    protected $casts = [
        'is_recommended' => 'boolean',
        'is_recommended_deleted' => 'boolean',
        'halal_tag_status' => 'boolean',
        'extra_packaging_status' => 'boolean',
        'extra_packaging_amount' => 'float',
        'minimum_stock_for_warning' => 'integer',
        'allow_negative_stock_sale' => 'boolean',
        'allow_home_delivery' => 'boolean',
        'allow_online_delivery' => 'boolean',
        'grn_enabled' => 'boolean',
        'allow_negative_point_balance' => 'boolean',
        'point_redeem_enabled' => 'boolean',
        'minimum_redeem_point' => 'decimal:3',
        'point_value_per_point' => 'decimal:6',
        'default_point_applicable' => 'boolean',
        'point_per_currency' => 'decimal:3',
        'courier_point_applicable' => 'boolean',
        'courier_point_per_currency' => 'decimal:3',
        'vat_enabled' => 'boolean',
        'vat_rate' => 'decimal:3',
        'vat_rounding' => 'integer',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
