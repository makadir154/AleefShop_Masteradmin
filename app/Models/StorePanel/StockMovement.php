<?php

namespace App\Models\StorePanel;

class StockMovement extends StoreScopedModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'quantity' => 'decimal:6',
        'signed_qty' => 'decimal:6',
        'cost' => 'decimal:6',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reference()
    {
        return $this->morphTo(__FUNCTION__, 'reference_type', 'reference_id');
    }

    public function scopeWarehouse($query, int $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    public function scopeProduct($query, int $productId, ?int $variantId = null)
    {
        return $query->where('product_id', $productId)
            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId));
    }
}
