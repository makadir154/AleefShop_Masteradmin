<?php

namespace App\Models\StorePanel;

class SaleReturn extends StoreScopedModel
{
    protected $fillable = [
        'return_no','return_date','return_time','returned_at','sale_id','customer_id',
        'pos_register_id','pos_register_session_id','warehouse_id','user_id',
        'authorized_by','authorized_by_type','mode','subtotal','discount','vat','total',
        'refund_amount','due_reduction_amount','adjustment_amount','customer_credit_amount',
        'settlement_direction','settlement_amount','loyalty_earned_reversed','loyalty_redeemed_restored','loyalty_redeemed_value_restored',
        'exchange_sale_total','exchange_sale_id','reason','note','status',
        'voided_at','voided_by','voided_by_type','void_reason',
    ];

    protected $casts = [
        'return_date' => 'date',
        'returned_at' => 'datetime',
        'voided_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'vat' => 'decimal:2',
        'total' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'due_reduction_amount' => 'decimal:2',
        'adjustment_amount' => 'decimal:2',
        'customer_credit_amount' => 'decimal:2',
        'settlement_amount' => 'decimal:2',
        'loyalty_earned_reversed' => 'decimal:3',
        'loyalty_redeemed_restored' => 'decimal:3',
        'loyalty_redeemed_value_restored' => 'decimal:2',
        'exchange_sale_total' => 'decimal:2',
    ];

    public function items() { return $this->hasMany(SaleReturnItem::class); }
    public function payments() { return $this->hasMany(SaleReturnPayment::class); }
    public function sale() { return $this->belongsTo(Sale::class); }
    public function exchangeSale() { return $this->belongsTo(Sale::class, 'exchange_sale_id'); }
    public function customer() { return $this->belongsTo(User::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
}
