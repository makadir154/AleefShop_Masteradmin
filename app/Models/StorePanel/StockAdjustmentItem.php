<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class StockAdjustmentItem extends Model
{
    protected $fillable = [
        'stock_adjustment_id','product_id','product_variant_id','product_unit_id',
        'direction','qty','qty_base','amount','line_total',
    ];

    protected $casts = [
        'qty' => 'float',
        'qty_base' => 'float',
        'amount' => 'float',
        'line_total' => 'float',
    ];

    public function adjustment()
    {
        return $this->belongsTo(StockAdjustment::class, 'stock_adjustment_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function unit()
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}
