<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderPayment extends Model
{
    use HasFactory;

    protected $casts = [
        'order_id'=> 'integer',
        'amount' => 'float',
        'exchange_rate' => 'decimal:6',
        'original_amount' => 'float',
    ];

    protected $fillable = [
        'order_id',
        'payment_status',
        'payment_method',
        'transaction_reference',
        'amount',
        'currency_code',
        'exchange_rate',
        'original_amount'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'currency_code');
    }

    /**
     * Get formatted payment amount with currency
     */
    public function getFormattedAmountAttribute()
    {
        $currency = $this->currency;
        if (!$currency) {
            return Helpers::format_currency($this->amount);
        }
        
        return $currency->formatAmount($this->amount, config('currency_symbol_position', 'left'));
    }

    /**
     * Get payment amount in specific currency
     */
    public function getAmountInCurrency($targetCurrency)
    {
        if ($this->currency_code === $targetCurrency) {
            return $this->amount;
        }

        return Currency::convert($this->amount, $this->currency_code, $targetCurrency);
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }
}
