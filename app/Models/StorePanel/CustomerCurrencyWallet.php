<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCurrencyWallet extends Model
{
    protected $fillable = [
        'customer_id',
        'currency_code',
        'balance',
        'pending_balance',
        'reserved_balance',
        'is_active',
        'last_transaction_at',
    ];

    protected $casts = [
        'balance' => 'decimal:6',
        'pending_balance' => 'decimal:6',
        'reserved_balance' => 'decimal:6',
        'is_active' => 'boolean',
        'last_transaction_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
