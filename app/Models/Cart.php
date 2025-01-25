<?php

namespace App\Models;

use App\Models\Item;
use App\CentralLogics\Helpers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cart extends Model
{
    use HasFactory;

    protected $casts = [
        'user_id' => 'integer',
        'module_id' => 'integer',
        'item_id' => 'integer',
        'is_guest' => 'boolean',
        'price' => 'float',
        'quantity' => 'integer',
        'add_on_ids' => 'array',
        'add_on_qtys' => 'array',
        'variation' => 'array',
    ];

    protected $fillable = [
        'user_id',
        'module_id',
        'item_id',
        'is_guest',
        'add_on_ids',
        'add_on_qtys',
        'item_type',
        'price',
        'quantity',
        'variation',
    ];

    public function item()
    {
        return $this->morphTo();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($cart) {
            $cart->coin = $cart->quantity * Helpers::getActualProductCoin(Item::find($cart->item_id));
        });

        static::updating(function ($cart) {
            $cart->coin = $cart->quantity * Helpers::getActualProductCoin(Item::find($cart->item_id));
        });
}
}