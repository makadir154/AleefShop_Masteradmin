<?php

namespace App\Models\StorePanel;

class SaleReturnPayment extends StoreScopedModel
{
    protected $fillable = [
        'sale_return_id','payment_method_id','direction','amount','reference','account_id','transaction_id'
    ];

    protected $casts = ['amount' => 'decimal:2'];

    public function saleReturn() { return $this->belongsTo(SaleReturn::class); }
    public function method() { return $this->belongsTo(PaymentMethod::class, 'payment_method_id'); }
    public function paymentMethod() { return $this->method(); }
    public function account() { return $this->belongsTo(Account::class, 'account_id'); }
}
