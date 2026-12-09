<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class RestaurantOrder extends StoreScopedModel
{
    protected $fillable = [
        'order_no',
        'pos_register_id',
        'pos_register_session_id',
        'online_order_id',
        'restaurant_table_id',
        'waiter_id',
        'customer_id',
        'order_type',
        'status',
        'kitchen_status',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'subtotal',
        'discount',
        'service_charge',
        'vat',
        'vat_type',
        'vat_percent',
        'country_tax_revision_id',
        'country_tax_policy_version',
        'total',
        'prepaid_amount',
        'paid_amount',
        'due_amount',
        'payment_method',
        'payment_account_id',
        'payment_reference',
        'point_earned',
        'point_redeemed',
        'point_discount_amount',
        'point_exchange_rate',
        'points_awarded_at',
        'paid_at',
        'stock_posted_at',
        'note',
        'created_by',
    ];

    protected $casts = [
        'online_order_id' => 'integer',
        'pos_register_id' => 'integer',
        'pos_register_session_id' => 'integer',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'vat' => 'decimal:2',
        'vat_percent' => 'decimal:3',
        'country_tax_revision_id' => 'integer',
        'country_tax_policy_version' => 'integer',
        'total' => 'decimal:2',
        'prepaid_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'point_earned' => 'decimal:3',
        'point_redeemed' => 'decimal:3',
        'point_discount_amount' => 'decimal:2',
        'point_exchange_rate' => 'decimal:6',
        'points_awarded_at' => 'datetime',
        'paid_at' => 'datetime',
        'stock_posted_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(RestaurantOrderItem::class);
    }

    public function table()
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }

    public function waiter()
    {
        return $this->belongsTo(VendorEmployee::class, 'waiter_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'running' => 'Running',
            'sent_to_kitchen' => 'Sent to Kitchen',
            'preparing' => 'Preparing',
            'ready' => 'Ready',
            'served' => 'Served',
            'paid' => 'Paid',
            'cancelled' => 'Cancelled',
            default => ucfirst((string) $this->status),
        };
    }
}
