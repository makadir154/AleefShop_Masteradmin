<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class EcommerceOrderItem extends Model
{
    protected $table = 'order_details';
    protected $guarded = ['id'];
    protected $casts = [
        'price' => 'decimal:2',
        'discount_on_item' => 'decimal:2',
        'quantity' => 'decimal:3',
        'tax_amount' => 'decimal:2',
        'buy_price' => 'decimal:6',
        'buy_total' => 'decimal:6',
        'mfg_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(EcommerceOrder::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function batch()
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }

    private function snapshot(): array
    {
        $details = is_array($this->item_details) ? $this->item_details : json_decode((string) $this->item_details, true);
        return is_array($details) ? $details : [];
    }

    public function getProductIdAttribute(): ?int
    {
        return $this->item_id ? (int) $this->item_id : null;
    }

    public function getProductNameAttribute(): string
    {
        return (string) ($this->snapshot()['name'] ?? $this->snapshot()['product_name'] ?? ('Product #' . $this->item_id));
    }

    public function getVariantNameAttribute(): ?string
    {
        $variation = is_array($this->variation) ? $this->variation : json_decode((string) $this->variation, true);
        return $this->snapshot()['variant_name'] ?? ($variation['name'] ?? null) ?? $this->variant?->name;
    }

    public function getSkuAttribute(): ?string
    {
        return $this->snapshot()['variant_sku'] ?? $this->snapshot()['sku'] ?? $this->snapshot()['product_code'] ?? null;
    }

    public function getQtyAttribute(): float
    {
        return (float) ($this->quantity ?? 0);
    }

    public function getUnitPriceAttribute(): float
    {
        return (float) ($this->price ?? 0);
    }

    public function getDiscountAttribute(): float
    {
        return (float) ($this->discount_on_item ?? 0);
    }

    public function getLineTotalAttribute(): float
    {
        return max(0, round(($this->qty * $this->unit_price) - $this->discount + (float) ($this->tax_amount ?? 0) + (float) ($this->total_add_on_price ?? 0), 2));
    }

    public function getTotalAttribute(): float
    {
        return $this->line_total;
    }
}
