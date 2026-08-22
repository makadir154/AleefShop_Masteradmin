<?php

namespace App\Models\StorePanel;

class Expense extends StoreScopedModel
{
    protected $fillable = [
        'store_id',
        'account_id',
        'ledger_account_id',

        'type',
        'expense_type_id',
        'expense_date',

        'order_id',
        'delivery_man_id',
        'user_id',
        'created_by',

        'description',
        'paid_to',
        'amount',

        'payment_method',
        'transaction_no',
        'receipt_path',

        'group_uuid',
        'reference_no',
        'is_active',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function typeInfo()
    {
        return $this->belongsTo(ExpenseType::class, 'expense_type_id');
    }

    public function expenseType()
    {
        return $this->belongsTo(ExpenseType::class, 'expense_type_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function ledgerAccount()
    {
        return $this->belongsTo(Account::class, 'ledger_account_id');
    }


    public function deliveryMan()
    {
        return $this->belongsTo(User::class, 'delivery_man_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForType($query, $type)
    {
        return $query->where('type', $type);
    }
}