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

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    /* ---------------- Helpers ---------------- */

    public function isReceived(): bool
    {
        return $this->status === 'received';
    }

    /**
     * Canonical amount shown by purchase lists and supplier allocation screens.
     *
     * A few legacy purchases have a zero/empty `total` even though their
     * subtotal and charge fields are populated. Rebuild from the persisted
     * components when they exist, then fall back to the stored total and the
     * item-line aggregate selected by list queries.
     */
    public function getEffectiveTotalAttribute(): float
    {
        $calculated = round(
            max(0, (float) ($this->attributes['subtotal'] ?? 0) - (float) ($this->attributes['discount'] ?? 0))
            + (float) ($this->attributes['vat'] ?? 0)
            + (float) ($this->attributes['shipping_cost'] ?? 0)
            + (float) ($this->attributes['other_cost'] ?? 0),
            2
        );

        $hasComponents = abs((float) ($this->attributes['subtotal'] ?? 0))
            + abs((float) ($this->attributes['discount'] ?? 0))
            + abs((float) ($this->attributes['vat'] ?? 0))
            + abs((float) ($this->attributes['shipping_cost'] ?? 0))
            + abs((float) ($this->attributes['other_cost'] ?? 0)) > 0.004;

        if ($hasComponents) {
            return $calculated;
        }

        $stored = round((float) ($this->attributes['total'] ?? 0), 2);
        if (abs($stored) > 0.004) {
            return $stored;
        }

        return round((float) ($this->items_sum_line_total ?? 0), 2);
    }

    public function scopeLatestFirst($q)
    {
        return $q->orderByDesc('id');
    }
}
