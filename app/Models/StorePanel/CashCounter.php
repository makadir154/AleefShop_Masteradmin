<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashCounter extends StoreScopedModel
{
    use SoftDeletes;

    protected $table = 'cash_counters';

    protected $fillable = [
        'store_id',
        'branch_id',
        'code',
        'name',
        'counter_type',
        'is_default',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'store_id' => 'integer',
        'branch_id' => 'integer',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function registers(): HasMany
    {
        return $this->hasMany(PosRegister::class, 'cash_counter_id');
    }
}
