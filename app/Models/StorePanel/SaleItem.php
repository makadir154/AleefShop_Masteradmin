<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $table = 'sale_items';

    protected $fillable = [
        'sale_id',
        'product_id',
        'product_unit_id',
        'variant_id',
        'warehouse_id',
        'product_batch_id',
        'product_name',
        'sku',
        'barcode',
        'product_code',

        'qty',
        'qty_base',

        'unit_price',
        'unit_price_base',
        'line_total',
        'line_subtotal',
        'add_ons',
        'total_add_on_price',
        'discount',
        'vat',
        'coin_per_unit',
        'earned_point',

        // COGS
        'buy_price',
        'buy_price_base',
        'buy_total',
    ];

    protected $casts = [
        'qty'             => 'decimal:3',
        'qty_base'        => 'decimal:6',

        'unit_price'      => 'decimal:2',
        'unit_price_base' => 'decimal:6',
        'line_total'      => 'decimal:2',
        'add_ons'         => 'array',
        'total_add_on_price' => 'decimal:2',

        'buy_price'       => 'decimal:2',
        'buy_price_base'  => 'decimal:6',
        'buy_total'       => 'decimal:2',
    ];

    // ---------------- Relationships ----------------

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function batch()
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    public function unit()
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }

    // ---------------- Accessors (Optional but useful) ----------------

    // Profit = line_total - buy_total
    public function getProfitAmountAttribute(): float
    {
        return (float) $this->line_total - (float) $this->buy_total;
    }

    public function getProfitPercentAttribute(): float
    {
        $sale = (float) $this->line_total;
        if ($sale <= 0) return 0.0;
        return round(($this->profit_amount / $sale) * 100, 2);
    }

    public function productUnit()
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}
