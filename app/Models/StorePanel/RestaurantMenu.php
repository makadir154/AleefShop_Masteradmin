<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantMenu extends StoreScopedModel
{
    protected $fillable = [
        'store_id','module_id','category_id','direct_product_id','name','code','description','image',
        'base_price','send_to_kitchen','status','sort_order','created_by',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'send_to_kitchen' => 'boolean',
        'status' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function directProduct(): BelongsTo { return $this->belongsTo(Product::class, 'direct_product_id'); }
    public function variations(): HasMany { return $this->hasMany(RestaurantMenuVariation::class)->orderBy('sort_order')->orderBy('id'); }
    public function recipes(): HasMany { return $this->hasMany(RestaurantMenuRecipe::class); }
}
