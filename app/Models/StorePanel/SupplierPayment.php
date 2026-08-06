<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends StoreScopedModel
{
    protected $fillable = [
        'payment_no',
        'payment_date',
        'supplier_id',
        'amount',
        'payment_method_id',
        'account_id',
        'reference',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'float',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}