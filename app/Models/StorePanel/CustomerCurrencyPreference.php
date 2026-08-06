<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCurrencyPreference extends Model
{
    protected $fillable = [
        'customer_id',
        'guest_id',
        'currency_code',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
