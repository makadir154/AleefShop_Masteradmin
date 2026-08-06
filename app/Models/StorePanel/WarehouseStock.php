<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStock extends Model
{
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'product_variant_id',
        'qty',
        'reserved_qty',
        'available_qty',
        'avg_cost',
        'reorder_point',
        'reorder_qty',
        'last_movement_at',
    ];

    protected $casts = [
        'qty' => 'decimal:6',
        'reserved_qty' => 'decimal:6',
        'available_qty' => 'decimal:6',
        'avg_cost' => 'decimal:6',
        'reorder_point' => 'decimal:6',
        'reorder_qty' => 'decimal:6',
        'last_movement_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function getAvailableQtyAttribute($value)
    {
        if ($value !== null) {
            return $value;
        }

        return (float) $this->qty - (float) $this->reserved_qty;
    }
}
