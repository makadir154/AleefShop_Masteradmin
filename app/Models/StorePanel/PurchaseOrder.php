<?php

namespace App\Models\StorePanel;

use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends StoreScopedModel
{
    protected static function booted(): void
    {
        parent::booted();

        static::creating(function (PurchaseOrder $purchaseOrder): void {
            if (! $purchaseOrder->po_no) {
                $purchaseOrder->po_no = StoreDocumentNumberService::next(
                    channel: 'PORD',
                    targetTable: 'purchase_orders',
                    targetColumn: 'po_no',
                    storeId: (int) $purchaseOrder->store_id
                );
            }
        });
    }
    protected $fillable = [
        'store_id',
        'vendor_id',
        'po_no',
        'supplier_id',
        'warehouse_id',
        'status',
        'order_date',
        'expected_date',
        'received_at',
        'subtotal',
        'discount',
        'tax',
        'shipping_cost',
        'total_amount',
        'currency',
        'created_by',
        'approved_by',
        'approved_level_one_by',
        'approved_level_one_at',
        'final_approved_by',
        'final_approved_at',
        'received_by',
        'note',
    ];

    protected $casts = [
        'order_date' => 'date',
        'expected_date' => 'date',
        'received_at' => 'datetime',
        'approved_level_one_at' => 'datetime',
        'final_approved_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
