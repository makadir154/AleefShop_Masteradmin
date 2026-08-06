<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class CurrencyExchangeHistory extends Model
{
    use HasFactory;

    protected $table = 'currency_exchange_history';

    protected $fillable = [
        'currency_code',
        'exchange_rate',
        'previous_rate',
        'rate_change',
        'rate_source',
        'recorded_at'
    ];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'previous_rate' => 'decimal:6',
        'rate_change' => 'decimal:6',
        'recorded_at' => 'datetime'
    ];

    /**
     * Get the currency that owns this history record
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'currency_code');
    }

    /**
     * Record exchange rate history
     */
    public static function recordRate($currencyCode, $newRate, $previousRate = null, $source = 'exchangerate-api.com')
    {
        $rateChange = null;
        if ($previousRate && $previousRate > 0) {
            $rateChange = (($newRate - $previousRate) / $previousRate) * 100;
        }

        return static::create([
            'currency_code' => $currencyCode,
            'exchange_rate' => $newRate,
            'previous_rate' => $previousRate,
            'rate_change' => $rateChange,
            'rate_source' => $source,
            'recorded_at' => now()
        ]);
    }

    /**
     * Get rate history for a currency within date range
     */
    public static function getHistoryForCurrency($currencyCode, $startDate = null, $endDate = null, $limit = 100)
    {
        $query = static::where('currency_code', $currencyCode)
                      ->orderBy('recorded_at', 'desc');

        if ($startDate) {
            $query->where('recorded_at', '>=', Carbon::parse($startDate));
        }

        if ($endDate) {
            $query->where('recorded_at', '<=', Carbon::parse($endDate));
        }

        return $query->limit($limit)->get();
    }

    /**
     * Get latest rates for all currencies
     */
    public static function getLatestRates()
    {
        return static::select('currency_code', 'exchange_rate', 'rate_change', 'recorded_at')
                    ->whereIn('id', function($query) {
                        $query->selectRaw('MAX(id)')
                              ->from('currency_exchange_history')
                              ->groupBy('currency_code');
                    })
                    ->orderBy('currency_code')
                    ->get();
    }

    /**
     * Get rate trends (daily averages for last 30 days)
     */
    public static function getRateTrends($currencyCode, $days = 30)
    {
        return static::selectRaw('DATE(recorded_at) as date, AVG(exchange_rate) as avg_rate, MIN(exchange_rate) as min_rate, MAX(exchange_rate) as max_rate, COUNT(*) as records')
                    ->where('currency_code', $currencyCode)
                    ->where('recorded_at', '>=', now()->subDays($days))
                    ->groupBy('date')
                    ->orderBy('date', 'desc')
                    ->get();
    }

    /**
     * Clean old history records (keep only last 6 months)
     */
    public static function cleanOldRecords($monthsToKeep = 6)
    {
        $cutoffDate = now()->subMonths($monthsToKeep);
        
        return static::where('recorded_at', '<', $cutoffDate)->delete();
    }

    /**
     * Get volatility score for a currency (standard deviation of rate changes)
     */
    public static function getVolatilityScore($currencyCode, $days = 30)
    {
        $rateChanges = static::where('currency_code', $currencyCode)
                            ->where('recorded_at', '>=', now()->subDays($days))
                            ->whereNotNull('rate_change')
                            ->pluck('rate_change')
                            ->toArray();

        if (count(($rateChanges) ?? []) < 2) {
            return 0;
        }

        $mean = array_sum($rateChanges) / count(($rateChanges) ?? []);
        $variance = array_sum(array_map(function($x) use ($mean) {
            return pow($x - $mean, 2);
        }, $rateChanges)) / count(($rateChanges) ?? []);

        return sqrt($variance);
    }
}