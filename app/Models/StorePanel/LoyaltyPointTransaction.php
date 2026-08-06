<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LoyaltyPointTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'transaction_id',
        'credit',
        'debit',
        'balance',
        'reference',
        'transaction_type',
        'currency_code',
        'exchange_rate',
        'payload',
        'status',
    ];

    protected $casts = [
        'credit' => 'decimal:3',
        'debit' => 'decimal:3',
        'balance' => 'decimal:3',
        'exchange_rate' => 'decimal:4',
        'payload' => 'array',
        'status' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function ($transaction) {
            if (empty($transaction->transaction_id)) {
                $transaction->transaction_id = (string) Str::uuid();
            }

            if (empty($transaction->currency_code)) {
                $transaction->currency_code = \App\StorePanel\Helpers\storeConfigHelper::currencyCode();
            }

            if (empty($transaction->exchange_rate)) {
                $transaction->exchange_rate = 1;
            }

            if ($transaction->status === null) {
                $transaction->status = true;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}