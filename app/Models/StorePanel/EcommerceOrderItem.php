<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class EcommerceOrderItem extends Model
{
    protected $fillable = ['ecommerce_order_id', 'product_id', 'product_variant_id', 'product_name', 'sku', 'variant_name', 'qty', 'unit_price', 'discount', 'line_total'];
    protected $casts = ['qty' => 'decimal:2', 'unit_price' => 'decimal:2', 'discount' => 'decimal:2', 'line_total' => 'decimal:2'];
    public function order()
    {
        return $this->belongsTo(EcommerceOrder::class, 'ecommerce_order_id');
    }
}
