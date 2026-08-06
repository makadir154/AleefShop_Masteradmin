<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBundleItem extends Model
{
    protected $fillable = [
        'product_bundle_id',
        'product_id',
        'product_unit_id',
        'qty',
        'unit_buy_price',
        'unit_sell_price',
        'line_buy_total',
        'line_sell_total',
        'coin',
        'sort_order',
    ];

    protected $casts = [
        'product_bundle_id' => 'integer',
        'product_id' => 'integer',
        'product_unit_id' => 'integer',
        'qty' => 'decimal:3',
        'unit_buy_price' => 'decimal:2',
        'unit_sell_price' => 'decimal:2',
        'line_buy_total' => 'decimal:2',
        'line_sell_total' => 'decimal:2',
        'coin' => 'integer',
        'sort_order' => 'integer',
    ];

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(ProductBundle::class, 'product_bundle_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}
