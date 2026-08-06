<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class SalaryPaymentItem extends Model
{
    protected $fillable = [
        'salary_payment_id','salary_sheet_item_id','staff_id','amount'
    ];

    public function payment()
    {
        return $this->belongsTo(SalaryPayment::class, 'salary_payment_id');
    }

    public function sheetItem()
    {
        return $this->belongsTo(SalarySheetItem::class, 'salary_sheet_item_id');
    }

    public function staff()
    {
        return $this->belongsTo(VendorEmployee::class, 'staff_id');
    }
    
}
