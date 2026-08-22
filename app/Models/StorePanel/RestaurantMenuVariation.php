<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class RestaurantMenuVariation extends Model
{
    protected $fillable = ['restaurant_menu_id','name','price','is_default','status','sort_order'];
    protected $casts = ['price'=>'decimal:2','is_default'=>'boolean','status'=>'boolean','sort_order'=>'integer'];
    public function menu() { return $this->belongsTo(RestaurantMenu::class, 'restaurant_menu_id'); }
    public function recipes() { return $this->hasMany(RestaurantMenuRecipe::class, 'restaurant_menu_variation_id'); }
}
