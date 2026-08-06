<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalarySheet extends StoreScopedModel
{
    protected $fillable = [
        'sheet_date',
        'salary_month',
        'remark',

        // ✅ new totals (recommended)
        'total_basic',
        'total_bonus',
        'total_deduction',
        'total_adjustment',
        'total_gross',
        'total_advance',
        'total_payment',
        'total_due',

        'created_by',
    ];

    protected $casts = [
        'sheet_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SalarySheetItem::class, 'salary_sheet_id');
    }

    // (Optional) who created
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * ✅ Recalculate totals from items (call after save/update items)
     */
    public function recalcTotals(): void
    {
        $this->loadMissing('items');

        $this->total_basic      = (float) $this->items->sum('basic_salary');
        $this->total_bonus      = (float) $this->items->sum('bonus');
        $this->total_deduction  = (float) $this->items->sum('deduction');
        $this->total_adjustment = (float) $this->items->sum('adjustment');

        $this->total_gross      = (float) $this->items->sum('gross_salary');
        $this->total_advance    = (float) $this->items->sum('advance_amount');
        $this->total_payment    = (float) $this->items->sum('paid_amount');
        $this->total_due        = (float) $this->items->sum('due_salary');

        $this->save();
    }
}
