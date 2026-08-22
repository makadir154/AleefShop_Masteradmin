<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class RestaurantMenuRecipe extends Model
{
    protected $fillable = ['restaurant_menu_id','restaurant_menu_variation_id','product_id','unit_id','quantity','note'];
    protected $casts = ['quantity'=>'decimal:6'];
    public function menu() { return $this->belongsTo(RestaurantMenu::class, 'restaurant_menu_id'); }
    public function variation() { return $this->belongsTo(RestaurantMenuVariation::class, 'restaurant_menu_variation_id'); }
    public function product() { return $this->belongsTo(Product::class); }
    public function unit() { return $this->belongsTo(ProductUnit::class, 'unit_id'); }
}
