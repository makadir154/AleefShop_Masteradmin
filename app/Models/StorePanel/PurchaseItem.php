<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends StoreScopedModel
{
    protected $table = 'purchase_items';

    protected $fillable = [
        'purchase_id',
        'product_id',
        'product_variant_id',
        'unit_id',           // ✅ REQUIRED
        'qty',
        'qty_base',
        'unit_cost',
        'unit_cost_base',
        'line_total',
        'line_total_base',
        'is_received',
        'received_at',
    ];

    protected $casts = [
        'product_variant_id' => 'integer',
        'qty'              => 'decimal:3',
        'qty_base'         => 'decimal:6',

        'unit_cost'        => 'decimal:2',
        'unit_cost_base'   => 'decimal:6',
        'line_total'       => 'decimal:2',

        'is_received'      => 'boolean',
        'received_at'      => 'datetime',
    ];

    /* ---------------- Relationships ---------------- */

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function unit()
    {
        return $this->belongsTo(ProductUnit::class, 'unit_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /* ---------------- Helpers ---------------- */

    public function markAsReceived(): void
    {
        if ($this->is_received) return;

        // stock update
        $this->product->increment('stock', $this->qty_base ?: $this->qty);

        // last buy price update
        $this->product->update([
            'buy_price' => $this->unit_cost
        ]);

        $this->update([
            'is_received' => true,
            'received_at' => now(),
        ]);
    }
}
