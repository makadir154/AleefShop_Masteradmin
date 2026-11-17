<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class EcommerceOrderPayment extends Model
{
    protected $table = 'order_payments';
    protected $guarded = ['id'];
    protected $casts = [
        'amount' => 'decimal:3',
        'exchange_rate' => 'decimal:6',
        'original_amount' => 'decimal:3',
        'refunded_amount' => 'decimal:2',
        'refunded_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(EcommerceOrder::class, 'order_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
