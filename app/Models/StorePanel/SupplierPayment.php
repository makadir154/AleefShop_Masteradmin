<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends StoreScopedModel
{
    protected $fillable = [
        'payment_no',
        'payment_date',
        'supplier_id',
        'apply_mode',
        'amount',
        'advance_amount',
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
        'attachment_original_name',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'cheque_issue_date' => 'date',
        'cheque_encash_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function allocations()
    { return $this->hasMany(SupplierPaymentAllocation::class, 'supplier_payment_id'); }

    public function getAllocatedAmountAttribute(): float
    { return (float) $this->allocations->sum('amount'); }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}