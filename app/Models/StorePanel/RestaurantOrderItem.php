<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class RestaurantOrderItem extends Model
{
    protected $fillable = [
        'restaurant_order_id',
        'product_id',
        'product_name',
        'size',
        'qty',
        'unit_price',
        'total',
        'kitchen_status',
        'note',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(RestaurantOrder::class, 'restaurant_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
