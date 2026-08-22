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
        'advance_amount',
        'discount',
        'payment_method_id',
        'account_id',
        'reference',
        'mobile_number',
        'transaction_no',
        'cheque_no',
        'cheque_bank_name',
        'cheque_branch_name',
        'cheque_issue_date',
        'cheque_encash_date',
        'attachment_path',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'cheque_issue_date' => 'date',
        'cheque_encash_date' => 'date',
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

    public function getAllocatedAmountAttribute(): float
    { return (float) $this->allocations->sum('amount'); }

    public function allocations()
    {
        return $this->hasMany(CustomerPaymentAllocation::class, 'customer_payment_id');
    }
}
