<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends StoreScopedModel
{
    protected $fillable = [
        'payment_no',
        'salary_sheet_id',
        'payment_date',
        'account_id',
        'total_amount',
        'remark',
        'created_by'
    ];

    protected $casts = [
        'payment_date' => 'date',
        'total_amount' => 'decimal:2',
    ];

    public function sheet()
    {
        return $this->belongsTo(SalarySheet::class, 'salary_sheet_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function items()
    {
        return $this->hasMany(SalaryPaymentItem::class);
    }
}
