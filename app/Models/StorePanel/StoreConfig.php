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
        'allow_negative_point_balance',
        'default_point_applicable',
        'point_per_currency',
        'courier_point_applicable',
        'courier_point_per_currency',
    ];

    protected $casts = [
        'is_recommended' => 'boolean',
        'is_recommended_deleted' => 'boolean',
        'halal_tag_status' => 'boolean',
        'extra_packaging_status' => 'boolean',
        'extra_packaging_amount' => 'float',
        'minimum_stock_for_warning' => 'integer',
        'allow_negative_point_balance' => 'boolean',
        'default_point_applicable' => 'boolean',
        'point_per_currency' => 'decimal:3',
        'courier_point_applicable' => 'boolean',
        'courier_point_per_currency' => 'decimal:3',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}