<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends StoreScopedModel
{
    protected $fillable = [
        'transfer_no',
        'store_id',
        'vendor_id',
        'from_warehouse_id',
        'to_warehouse_id',
        'to_store_id',
        'transfer_type',
        'from_location_type',
        'to_location_type',
        'transfer_date',
        'status',
        'total_qty',
        'total_amount',
        'requested_by',
        'approved_by',
        'shipped_by',
        'received_by',
        'requested_at',
        'approved_at',
        'shipped_at',
        'received_at',
        'note',
        'requested_by_name',
        'shipped_by_name',
        'received_by_name',
        'received_by_guard',
        'receipt_note',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'total_qty' => 'decimal:6',
        'total_amount' => 'decimal:6',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'shipped_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function toStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'to_store_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function getDestinationNameAttribute(): string
    {
        if ($this->to_location_type === 'store') {
            return $this->toStore?->name ?: ($this->toWarehouse?->name ?: 'Store');
        }

        return $this->toWarehouse?->name ?: '-';
    }
}
