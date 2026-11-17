<?php

namespace App\Models\StorePanel;

class GoodsReceivedNoteItem extends StoreScopedModel
{
    protected $table = 'goods_received_note_items';

    protected $fillable = [
        'store_id',
        'grn_id',
        'purchase_item_id',
        'product_id',
        'product_variant_id',
        'unit_id',
        'qty',
        'unit_cost',
        'batch_no',
        'lot_no',
        'mfg_date',
        'expiry_date',
    ];

    protected $casts = [
        'product_variant_id' => 'integer',
        'qty' => 'decimal:3',
        'unit_cost' => 'decimal:2',
        'mfg_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function grn()
    {
        return $this->belongsTo(GoodsReceivedNote::class, 'grn_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function purchaseItem()
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_item_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function unit()
    {
        return $this->belongsTo(ProductUnit::class, 'unit_id');
    }
}
