<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SaleReturnItem extends Model
{
    protected $fillable = [
        'sale_return_id','sale_item_id','product_id',
        'qty','unit_price','line_total',
        'buy_price','buy_total','note'
    ];

    public function saleReturn() { return $this->belongsTo(SaleReturn::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function saleItem() { return $this->belongsTo(SaleItem::class); }
}
