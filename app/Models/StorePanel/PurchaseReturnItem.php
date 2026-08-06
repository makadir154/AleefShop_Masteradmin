<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PurchaseReturnItem extends Model
{
    protected $fillable = [
        'purchase_return_id','product_id','unit_id','purchase_item_id',
        'qty','unit_cost','line_total'
    ];

    public function purchaseReturn() { return $this->belongsTo(PurchaseReturn::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function unit() { return $this->belongsTo(ProductUnit::class, 'unit_id'); }
    public function purchaseItem() { return $this->belongsTo(PurchaseItem::class, 'purchase_item_id'); }
}
