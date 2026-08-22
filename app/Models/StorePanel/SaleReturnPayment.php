<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SaleReturnPayment extends StoreScopedModel
{
    protected $fillable = ['sale_return_id', 'payment_method_id', 'amount', 'reference', 'account_id', 'transaction_id'];

    public function saleReturn()
    {
        return $this->belongsTo(SaleReturn::class);
    }
    public function method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
