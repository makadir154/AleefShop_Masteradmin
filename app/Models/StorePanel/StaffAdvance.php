<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAdvance extends StoreScopedModel
{
    protected $table = 'staff_advances';

    protected $fillable = [
        'staff_id',
        'salary_month',
        'advance_date',
        'account_id',
        'amount',
        'note',
        'created_by',
    ];

    protected $casts = [
        'advance_date' => 'date',
        'amount' => 'decimal:2',
    ];

    /* =============================
     | Relationships
     |=============================*/

    public function staff(): BelongsTo
    {
        return $this->belongsTo(VendorEmployee::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* =============================
     | Helpers / Accessors
     |=============================*/

    /**
     * Human readable month label (e.g. January 2026)
     */
    public function getSalaryMonthLabelAttribute(): string
    {
        try {
            return \Carbon\Carbon::createFromFormat('Y-m', $this->salary_month)
                ->format('F Y');
        } catch (\Exception $e) {
            return $this->salary_month;
        }
    }

    /**
     * Signed amount (advance is always money OUT)
     */
    public function getSignedAmountAttribute(): float
    {
        return -1 * (float) $this->amount;
    }
}
