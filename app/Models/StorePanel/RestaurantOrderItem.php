<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class RestaurantOrderItem extends Model
{
    protected $fillable = [
        'restaurant_order_id',
        'restaurant_menu_id',
        'restaurant_menu_variation_id',
        'product_id',
        'source_type',
        'send_to_kitchen',
        'product_name',
        'size',
        'qty',
        'unit_price',
        'buy_price',
        'buy_total',
        'total',
        'kitchen_status',
        'note',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'buy_price' => 'decimal:6',
        'buy_total' => 'decimal:2',
        'total' => 'decimal:2',
        'send_to_kitchen' => 'boolean',
    ];

    public function order()
    {
        return $this->belongsTo(RestaurantOrder::class, 'restaurant_order_id');
    }

    public function menu() { return $this->belongsTo(RestaurantMenu::class, 'restaurant_menu_id'); }
    public function variation() { return $this->belongsTo(RestaurantMenuVariation::class, 'restaurant_menu_variation_id'); }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
