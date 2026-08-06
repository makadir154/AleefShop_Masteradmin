<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAlert extends Model
{
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'product_variant_id',
        'type',
        'threshold_qty',
        'current_qty',
        'batch_no',
        'expiry_date',
        'message',
        'is_resolved',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'threshold_qty' => 'decimal:6',
        'current_qty' => 'decimal:6',
        'expiry_date' => 'date',
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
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
}
