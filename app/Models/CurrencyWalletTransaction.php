<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CurrencyWalletTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'currency_code',
        'transaction_type',
        'amount',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'description',
        'metadata',
        'status',
        'processed_at'
    ];

    protected $casts = [
        'amount' => 'decimal:6',
        'balance_before' => 'decimal:6',
        'balance_after' => 'decimal:6',
        'metadata' => 'array',
        'processed_at' => 'datetime'
    ];

    /**
     * Get the user that owns this transaction
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the currency for this transaction
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'currency_code');
    }

    /**
     * Get the wallet for this transaction
     */
    public function wallet()
    {
        return $this->belongsTo(UserCurrencyWallet::class, 'user_id', 'user_id')
                    ->where('currency_code', $this->currency_code);
    }

    /**
     * Scope to get transactions for a specific user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get transactions for a specific currency
     */
    public function scopeForCurrency($query, $currencyCode)
    {
        return $query->where('currency_code', $currencyCode);
    }

    /**
     * Scope to get completed transactions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope to get pending transactions
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get credit transactions
     */
    public function scopeCredits($query)
    {
        return $query->whereIn('transaction_type', ['credit', 'transfer_in', 'conversion_in']);
    }

    /**
     * Scope to get debit transactions
     */
    public function scopeDebits($query)
    {
        return $query->whereIn('transaction_type', ['debit', 'transfer_out', 'conversion_out']);
    }

    /**
     * Get formatted amount with currency symbol
     */
    public function getFormattedAmountAttribute()
    {
        return \App\Services\CurrencyService::formatAmount($this->amount, $this->currency_code);
    }

    /**
     * Check if transaction is a credit
     */
    public function getIsCreditAttribute()
    {
        return in_array($this->transaction_type, ['credit', 'transfer_in', 'conversion_in']);
    }

    /**
     * Check if transaction is a debit
     */
    public function getIsDebitAttribute()
    {
        return in_array($this->transaction_type, ['debit', 'transfer_out', 'conversion_out']);
    }

    /**
     * Get transaction summary for a user
     */
    public static function getUserTransactionSummary($userId, $currencyCode = null, $days = 30)
    {
        $query = static::forUser($userId)
                      ->completed()
                      ->where('created_at', '>=', now()->subDays($days));

        if ($currencyCode) {
            $query->forCurrency($currencyCode);
        }

        $transactions = $query->get();

        $summary = [
            'total_transactions' => $transactions->count(),
            'total_credits' => $transactions->where('is_credit', true)->sum('amount'),
            'total_debits' => $transactions->where('is_debit', true)->sum('amount'),
            'net_change' => 0,
            'by_currency' => [],
            'by_type' => []
        ];

        // Group by currency
        foreach ($transactions->groupBy('currency_code') as $currency => $currencyTransactions) {
            $credits = $currencyTransactions->where('is_credit', true)->sum('amount');
            $debits = $currencyTransactions->where('is_debit', true)->sum('amount');
            
            $summary['by_currency'][$currency] = [
                'credits' => $credits,
                'debits' => $debits,
                'net_change' => $credits - $debits,
                'transaction_count' => $currencyTransactions->count()
            ];
        }

        // Group by transaction type
        foreach ($transactions->groupBy('transaction_type') as $type => $typeTransactions) {
            $summary['by_type'][$type] = [
                'count' => $typeTransactions->count(),
                'total_amount' => $typeTransactions->sum('amount')
            ];
        }

        $summary['net_change'] = $summary['total_credits'] - $summary['total_debits'];

        return $summary;
    }
}