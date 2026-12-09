<?php

namespace App\Models\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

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
        'country_tax_revision_id' => 'integer',
        'country_tax_policy_version' => 'integer',
        'delivery_charge' => 'decimal:2',
        'partially_paid_amount' => 'decimal:2',
        'point_redeemed' => 'decimal:3',
        'point_discount_amount' => 'decimal:2',
        'point_exchange_rate' => 'decimal:6',
        'delivery_assigned_at' => 'datetime',
        'delivered_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'processing_at' => 'datetime',
        'ready_at' => 'datetime',
        'out_for_delivery_at' => 'datetime',
        'canceled_at' => 'datetime',
        'returned_at' => 'datetime',
        'refunded_at' => 'datetime',
        'failed_at' => 'datetime',
        'status_updated_at' => 'datetime',
        'ecommerce_inventory_reversed_at' => 'datetime',
        'ecommerce_loyalty_reversed_at' => 'datetime',
        'ecommerce_refund_processed_at' => 'datetime',
        'ecommerce_coupon_reversed_at' => 'datetime',
        'ecommerce_refund_amount' => 'decimal:2',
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

    public function deliveryMan()
    {
        return $this->belongsTo(DeliveryMan::class, 'delivery_man_id');
    }

    public function assignedDeliveryMan()
    {
        return $this->belongsTo(DeliveryMan::class, 'assigned_delivery_man_id');
    }

    public function statusHistories()
    {
        return $this->hasMany(EcommerceOrderStatusHistory::class, 'order_id')->latest('id');
    }

    public function refunds()
    {
        return $this->hasMany(EcommerceOrderRefund::class, 'order_id')->latest('id');
    }

    public function scopeEcommerce($query)
    {
        $moduleId = (int) (storeConfigHelper::moduleId() ?: 0);

        $query->where(function ($where) {
            $where->whereNull('order_type')->orWhere('order_type', '!=', 'parcel');
        })->where(function ($where) {
            // Keep legacy rows with no source visible, but isolate them to the
            // current module below so restaurant/other-module orders do not
            // leak into the Grocery E-commerce management screens.
            $where->whereIn('order_source', ['website', 'web', 'ecommerce', 'online', 'admin'])
                ->orWhereNull('order_source');
        });

        if ($moduleId && Schema::hasColumn($this->getTable(), 'module_id')) {
            $query->where(function ($where) use ($moduleId) {
                $where->where('module_id', $moduleId)->orWhereNull('module_id');
            });
        }

        return $query;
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

    /**
     * Cash/bank/mobile/card collection only. Point wallet is intentionally not
     * counted as a cash payment; it is applied separately when due is calculated.
     */
    public function getCashPaidAmountAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return round((float) $this->payments
                ->where('payment_status', 'paid')
                ->sum(fn ($payment) => max(0, (float) $payment->amount - (float) ($payment->refunded_amount ?? 0))), 2);
        }

        return round((float) EcommerceOrderPayment::query()
            ->where('order_id', $this->id)
            ->where('payment_status', 'paid')
            ->selectRaw('COALESCE(SUM(GREATEST(amount - COALESCE(refunded_amount, 0), 0)), 0) total')
            ->value('total'), 2);
    }

    public function getPaidAmountAttribute(): float
    {
        $pointValue = max(0, (float) ($this->point_discount_amount ?? 0));
        $paid = min($this->total, $this->cash_paid_amount + $pointValue);

        // Legacy rows may not have child payment rows. Keep their stored paid
        // amount until a real payment history exists so old orders do not appear due.
        if ($this->cash_paid_amount <= 0 && (float) ($this->partially_paid_amount ?? 0) > 0) {
            $paid = min($this->total, max($paid, (float) $this->partially_paid_amount));
        }
        if ($this->cash_paid_amount <= 0 && (string) $this->payment_status === 'paid') {
            // Legacy gateway orders may not have child order_payments rows. Preserve their
            // paid state while the management UI clearly shows the missing payment history.
            $paid = $this->total;
        }

        if (in_array((string) $this->payment_status, ['refunded', 'void'], true)) {
            return 0.0;
        }

        return round($paid, 2);
    }

    public function getDueAmountAttribute(): float
    {
        if (in_array((string) $this->payment_status, ['refunded', 'void'], true)) {
            return 0.0;
        }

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

    public function getDisplayOrderStatusAttribute(): string
    {
        return match ((string) $this->order_status) {
            'accepted' => 'Confirmed',
            'packed', 'handover' => 'Ready for Delivery',
            'shipped', 'picked_up' => 'Out for Delivery',
            'canceled', 'cancelled' => 'Canceled',
            'refund_requested' => 'Refund Requested',
            'refund_request_canceled' => 'Refund Request Canceled',
            default => ucwords(str_replace('_', ' ', (string) ($this->order_status ?: 'pending'))),
        };
    }

    public function getDisplayDeliveryStatusAttribute(): string
    {
        return match ((string) $this->delivery_status) {
            'shipped', 'picked_up', 'out_for_delivery' => 'Out for Delivery',
            'ready', 'handover' => 'Ready',
            default => ucwords(str_replace('_', ' ', (string) ($this->delivery_status ?: 'pending'))),
        };
    }
}
