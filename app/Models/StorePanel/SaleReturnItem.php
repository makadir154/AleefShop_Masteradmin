<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SaleReturnItem extends Model
{
    protected $fillable = [
        'sale_return_id','sale_item_id','product_id','product_variant_id','warehouse_id','product_batch_id',
        'disposition','qty','unit_price','original_unit_price','allocated_discount','allocated_vat','net_unit_price',
        'line_total','buy_price','buy_total','batch_no','lot_no','mfg_date','expiry_date','note',
    ];

    protected $casts = [
        'qty' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'original_unit_price' => 'decimal:2',
        'allocated_discount' => 'decimal:2',
        'allocated_vat' => 'decimal:2',
        'net_unit_price' => 'decimal:4',
        'line_total' => 'decimal:2',
        'buy_price' => 'decimal:2',
        'buy_total' => 'decimal:2',
        'mfg_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function saleReturn() { return $this->belongsTo(SaleReturn::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function saleItem() { return $this->belongsTo(SaleItem::class); }
    public function variant() { return $this->belongsTo(ProductVariant::class, 'product_variant_id'); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function batch() { return $this->belongsTo(ProductBatch::class, 'product_batch_id'); }
}
