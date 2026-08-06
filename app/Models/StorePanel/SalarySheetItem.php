<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalarySheetItem extends Model
{
    protected $fillable = [
        'salary_sheet_id',
        'staff_id',
        'basic_salary',
        'bonus',
        'deduction',
        'adjustment',
        'gross_salary',
        'advance_amount',
        'paid_amount',
        'due_salary',
        'signature',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'bonus' => 'decimal:2',
        'deduction' => 'decimal:2',
        'adjustment' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_salary' => 'decimal:2',
    ];

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(SalarySheet::class, 'salary_sheet_id');
    }

    public function vendorEmployee(): BelongsTo
    {
        return $this->belongsTo(VendorEmployee::class, 'staff_id');
    }

    // Backwards-compatible relation name used by existing Blade templates.
    public function staff(): BelongsTo
    {
        return $this->vendorEmployee();
    }
}
