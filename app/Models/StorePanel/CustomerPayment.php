<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends StoreScopedModel
{
    protected $fillable = [
        'payment_no',
        'payment_date',
        'customer_id',
        'sale_id',
        'apply_mode',
        'amount',
        'discount',
        'payment_method_id',
        'account_id',
        'reference',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'discount' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function allocations()
    {
        return $this->hasMany(CustomerPaymentAllocation::class, 'customer_payment_id');
    }
}
