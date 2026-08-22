<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenProduction extends StoreScopedModel
{
    use HasFactory;

    protected $fillable = [
        'store_id','module_id','restaurant_menu_id','restaurant_menu_variation_id','warehouse_id',
        'production_date','quantity','amount','total_cost','status','posted_at','created_by','notes',
    ];

    protected $casts = [
        'production_date' => 'date',
        'quantity' => 'decimal:6',
        'amount' => 'decimal:2',
        'total_cost' => 'decimal:6',
        'posted_at' => 'datetime',
    ];

    public function menu(): BelongsTo { return $this->belongsTo(RestaurantMenu::class, 'restaurant_menu_id'); }
    public function variation(): BelongsTo { return $this->belongsTo(RestaurantMenuVariation::class, 'restaurant_menu_variation_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function items(): HasMany { return $this->hasMany(KitchenProductionItem::class, 'kitchen_production_id'); }
}
