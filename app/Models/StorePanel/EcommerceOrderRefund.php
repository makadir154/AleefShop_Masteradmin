<?php

namespace App\Models\StorePanel;

class EcommerceOrderRefund extends StoreScopedModel
{
    protected $table = 'ecommerce_order_refunds';
    protected $guarded = ['id'];
    protected $casts = ['amount' => 'decimal:2'];

    public function order()
    {
        return $this->belongsTo(EcommerceOrder::class, 'order_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
