<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class EcommerceOrder extends StoreScopedModel
{
    protected $fillable = ['order_no', 'customer_id', 'order_date', 'order_time', 'order_source', 'order_status', 'payment_status', 'delivery_status', 'customer_name', 'customer_phone', 'customer_email', 'shipping_address', 'shipping_city', 'shipping_area', 'subtotal', 'discount', 'coupon_discount', 'coupon_code', 'vat', 'shipping_charge', 'total', 'paid_amount', 'due_amount', 'payment_method', 'transaction_no', 'customer_note', 'admin_note', 'created_by', 'sale_id', 'converted_at', 'converted_by'];
    protected $casts = ['converted_at'=>'datetime', 'order_date' => 'date', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'coupon_discount' => 'decimal:2', 'vat' => 'decimal:2', 'shipping_charge' => 'decimal:2', 'total' => 'decimal:2', 'paid_amount' => 'decimal:2', 'due_amount' => 'decimal:2'];
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
    public function items()
    {
        return $this->hasMany(EcommerceOrderItem::class);
    }
    public function payments()
    {
        return $this->hasMany(EcommerceOrderPayment::class);
    }
    public function shipment()
    {
        return $this->hasOne(EcommerceShipment::class);
    }
}
