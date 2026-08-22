<?php

namespace App\Models\StorePanel;

use Illuminate\Support\Carbon;

class EcommerceOrder extends StoreScopedModel
{
    protected $table = 'orders';

    protected $guarded = ['id'];

    protected $casts = [
        'order_date' => 'date',
        'subtotal' => 'decimal:2',
        'order_amount' => 'decimal:2',
        'coupon_discount_amount' => 'decimal:2',
        'store_discount_amount' => 'decimal:2',
        'total_tax_amount' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'partially_paid_amount' => 'decimal:2',
        'point_redeemed' => 'decimal:3',
        'point_discount_amount' => 'decimal:2',
        'point_exchange_rate' => 'decimal:6',
        'delivery_assigned_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function items()
    {
        return $this->hasMany(EcommerceOrderItem::class, 'order_id');
    }
    public function payments()
    {
        return $this->hasMany(EcommerceOrderPayment::class, 'order_id');
    }
    public function shipment()
    {
        return $this->hasOne(EcommerceShipment::class, 'order_id');
    }

    public function getCustomerIdAttribute(): ?int
    {
        return $this->user_id ? (int) $this->user_id : null;
    }

    public function getOrderNoAttribute($value): string
    {
        return (string) ($value ?: ('ORD-' . $this->id));
    }

    public function getOrderDateAttribute($value)
    {
        return Carbon::parse($value ?: $this->created_at ?: now());
    }

    public function getDiscountAttribute(): float
    {
        return (float) ($this->store_discount_amount ?? 0)
            + (float) ($this->coupon_discount_amount ?? 0)
            + (float) ($this->flash_admin_discount_amount ?? 0)
            + (float) ($this->flash_store_discount_amount ?? 0);
    }

    public function getSubTotalAttribute(): float
    {
        return (float) ($this->subtotal ?? 0);
    }

    public function getOrderChannelAttribute(): string
    {
        return (string) ($this->order_source ?: 'website');
    }

    public function getCouponDiscountAttribute(): float
    {
        return (float) ($this->coupon_discount_amount ?? 0);
    }

    public function getVatAttribute(): float
    {
        return (float) ($this->total_tax_amount ?? 0);
    }

    public function getShippingChargeAttribute(): float
    {
        return (float) ($this->delivery_charge ?? 0);
    }

    public function getTotalAttribute(): float
    {
        return (float) ($this->order_amount ?? 0);
    }

    public function getPaidAmountAttribute(): float
    {
        if ((string) $this->payment_status === 'paid') {
            return $this->total;
        }

        return min($this->total, max(0, (float) ($this->partially_paid_amount ?? 0)));
    }

    public function getDueAmountAttribute(): float
    {
        return max(0, round($this->total - $this->paid_amount, 2));
    }

    public function getTransactionNoAttribute(): ?string
    {
        return $this->transaction_reference ?: null;
    }

    public function getAdminNoteAttribute($value): ?string
    {
        return $value ?: ($this->order_note ?: null);
    }
}
