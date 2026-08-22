<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class KitchenProductionItem extends Model
{
    protected $fillable = ['kitchen_production_id','product_id','unit_id','quantity','unit_cost','line_cost'];
    protected $casts = ['quantity'=>'decimal:6','unit_cost'=>'decimal:6','line_cost'=>'decimal:6'];
    public function production() { return $this->belongsTo(KitchenProduction::class, 'kitchen_production_id'); }
    public function product() { return $this->belongsTo(Product::class); }
    public function unit() { return $this->belongsTo(ProductUnit::class, 'unit_id'); }
}
