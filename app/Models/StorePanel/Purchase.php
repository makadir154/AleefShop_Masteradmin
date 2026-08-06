<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class Purchase extends StoreScopedModel
{
    protected $table = 'store_purchases';
    protected $fillable = [
        'po_number',
        'purchase_date',
        'supplier_id',

        // workflow
        'status',          // pending|ordered|received|draft (if you add)

        // amounts
        'subtotal',
        'discount',
        'discount_type',
        'discount_percent',
        'vat',
        'vat_type',
        'vat_percent',
        'shipping_cost',
        'other_cost',
        'total',

        // meta
        'warehouse_id',
        'notes',
        'user_id',
        'received_at',
    ];

    protected $casts = [
        'warehouse_id' => 'integer',
        'purchase_date' => 'date',
        'received_at'   => 'datetime',
        'subtotal'      => 'decimal:2',
        'discount'      => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'vat'           => 'decimal:2',
        'vat_percent'   => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'other_cost'    => 'decimal:2',
        'total'         => 'decimal:2',
    ];

    /* ---------------- Relations ---------------- */

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /* ---------------- Helpers ---------------- */

    public function isReceived(): bool
    {
        return $this->status === 'received';
    }

    public function scopeLatestFirst($q)
    {
        return $q->orderByDesc('id');
    }
}
