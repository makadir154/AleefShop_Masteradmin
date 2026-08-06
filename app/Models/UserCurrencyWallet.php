<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;

class UserCurrencyWallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'currency_code',
        'balance',
        'pending_balance',
        'reserved_balance',
        'is_active',
        'last_transaction_at'
    ];

    protected $casts = [
        'balance' => 'decimal:6',
        'pending_balance' => 'decimal:6',
        'reserved_balance' => 'decimal:6',
        'is_active' => 'boolean',
        'last_transaction_at' => 'datetime'
    ];

    /**
     * Get the user that owns this wallet
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the currency for this wallet
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'currency_code');
    }

    /**
     * Get wallet transactions
     */
    public function transactions()
    {
        return $this->hasMany(CurrencyWalletTransaction::class, 'user_id', 'user_id')
                    ->where('currency_code', $this->currency_code);
    }

    /**
     * Scope to get only active wallets
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get or create wallet for user and currency
     */
    public static function getOrCreateWallet($userId, $currencyCode)
    {
        return static::firstOrCreate(
            ['user_id' => $userId, 'currency_code' => $currencyCode],
            ['balance' => 0, 'is_active' => true]
        );
    }

    /**
     * Get all wallets for a user
     */
    public static function getUserWallets($userId, $activeOnly = true)
    {
        $query = static::where('user_id', $userId)->with('currency');
        
        if ($activeOnly) {
            $query->active();
        }
        
        return $query->orderBy('currency_code')->get();
    }

    /**
     * Get available balance (balance - reserved)
     */
    public function getAvailableBalanceAttribute()
    {
        return $this->balance - $this->reserved_balance;
    }

    /**
     * Get total balance (balance + pending)
     */
    public function getTotalBalanceAttribute()
    {
        return $this->balance + $this->pending_balance;
    }

    /**
     * Add funds to wallet
     */
    public function addFunds($amount, $description = null, $referenceType = null, $referenceId = null, $metadata = null)
    {
        return DB::transaction(function () use ($amount, $description, $referenceType, $referenceId, $metadata) {
            $balanceBefore = $this->balance;
            $this->balance += $amount;
            $this->last_transaction_at = now();
            $this->save();

            return CurrencyWalletTransaction::create([
                'user_id' => $this->user_id,
                'currency_code' => $this->currency_code,
                'transaction_type' => 'credit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $this->balance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description ?: "Funds added to {$this->currency_code} wallet",
                'metadata' => $metadata,
                'status' => 'completed',
                'processed_at' => now()
            ]);
        });
    }

    /**
     * Deduct funds from wallet
     */
    public function deductFunds($amount, $description = null, $referenceType = null, $referenceId = null, $metadata = null)
    {
        if ($this->available_balance < $amount) {
            throw new \Exception("Insufficient balance in {$this->currency_code} wallet");
        }

        return DB::transaction(function () use ($amount, $description, $referenceType, $referenceId, $metadata) {
            $balanceBefore = $this->balance;
            $this->balance -= $amount;
            $this->last_transaction_at = now();
            $this->save();

            return CurrencyWalletTransaction::create([
                'user_id' => $this->user_id,
                'currency_code' => $this->currency_code,
                'transaction_type' => 'debit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $this->balance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description ?: "Funds deducted from {$this->currency_code} wallet",
                'metadata' => $metadata,
                'status' => 'completed',
                'processed_at' => now()
            ]);
        });
    }

    /**
     * Reserve funds (for pending orders)
     */
    public function reserveFunds($amount, $description = null, $referenceType = null, $referenceId = null)
    {
        if ($this->available_balance < $amount) {
            throw new \Exception("Insufficient available balance to reserve funds");
        }

        $this->reserved_balance += $amount;
        $this->save();

        return true;
    }

    /**
     * Release reserved funds
     */
    public function releaseReservedFunds($amount, $description = null, $referenceType = null, $referenceId = null)
    {
        $this->reserved_balance = max(0, $this->reserved_balance - $amount);
        $this->save();

        return true;
    }

    /**
     * Convert reserved funds to actual deduction
     */
    public function convertReservedToDeduction($amount, $description = null, $referenceType = null, $referenceId = null, $metadata = null)
    {
        return DB::transaction(function () use ($amount, $description, $referenceType, $referenceId, $metadata) {
            $balanceBefore = $this->balance;
            
            // Reduce both balance and reserved balance
            $this->balance -= $amount;
            $this->reserved_balance = max(0, $this->reserved_balance - $amount);
            $this->last_transaction_at = now();
            $this->save();

            return CurrencyWalletTransaction::create([
                'user_id' => $this->user_id,
                'currency_code' => $this->currency_code,
                'transaction_type' => 'debit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $this->balance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description ?: "Reserved funds converted to payment",
                'metadata' => $metadata,
                'status' => 'completed',
                'processed_at' => now()
            ]);
        });
    }

    /**
     * Transfer funds between currencies (with conversion)
     */
    public static function transferBetweenCurrencies($userId, $fromCurrency, $toCurrency, $amount, $description = null)
    {
        return DB::transaction(function () use ($userId, $fromCurrency, $toCurrency, $amount, $description) {
            $fromWallet = static::getOrCreateWallet($userId, $fromCurrency);
            $toWallet = static::getOrCreateWallet($userId, $toCurrency);

            if ($fromWallet->available_balance < $amount) {
                throw new \Exception("Insufficient balance in {$fromCurrency} wallet");
            }

            // Convert amount
            $convertedAmount = \App\Services\CurrencyService::convert($amount, $fromCurrency, $toCurrency);

            // Deduct from source wallet
            $fromWallet->deductFunds(
                $amount,
                $description ?: "Transfer to {$toCurrency} wallet",
                'currency_transfer',
                null,
                ['to_currency' => $toCurrency, 'converted_amount' => $convertedAmount]
            );

            // Add to destination wallet
            $toWallet->addFunds(
                $convertedAmount,
                $description ?: "Transfer from {$fromCurrency} wallet",
                'currency_transfer',
                null,
                ['from_currency' => $fromCurrency, 'original_amount' => $amount]
            );

            return [
                'from_wallet' => $fromWallet,
                'to_wallet' => $toWallet,
                'original_amount' => $amount,
                'converted_amount' => $convertedAmount,
                'exchange_rate' => $convertedAmount / $amount
            ];
        });
    }
}