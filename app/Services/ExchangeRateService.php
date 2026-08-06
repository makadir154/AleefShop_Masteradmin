<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ExchangeRateService
{
    /**
     * Fetch and update exchange rates from external API
     * 
     * @param bool $forceUpdate Force update even if recently updated
     * @return array
     */
    public static function fetchAndUpdateRates($forceUpdate = false)
    {
        try {
            // Check if we need to update (don't update more than once per hour)
            $lastUpdate = Cache::get('exchange_rates_last_update');
            
            if (!$forceUpdate && $lastUpdate && $lastUpdate->diffInHours(now()) < 1) {
                return [
                    'success' => false,
                    'message' => 'Exchange rates were updated recently. Use force update to override.',
                    'last_update' => $lastUpdate
                ];
            }

            // Try multiple APIs in order of preference
            $apis = [
                'exchangerate-api' => 'https://api.exchangerate-api.com/v4/latest/AED',
                'fixer' => null, // Requires API key
                'openexchangerates' => null, // Requires API key
            ];

            $rates = null;
            $source = null;

            // Try ExchangeRate-API (free, no key required)
            $response = Http::timeout(10)->get($apis['exchangerate-api']);
            
            if ($response->successful()) {
                $data = $response->json();
                $rates = $data['rates'] ?? null;
                $source = 'exchangerate-api';
            }

            if (!$rates) {
                return [
                    'success' => false,
                    'message' => 'Failed to fetch exchange rates from API',
                    'error' => 'No rates available'
                ];
            }

            // Update currencies in database
            $updated = 0;
            $errors = [];

            foreach ($rates as $code => $rate) {
                try {
                    $currency = Currency::where('currency_code', $code)->first();
                    
                    if ($currency) {
                        $currency->exchange_rate = $rate;
                        $currency->rate_updated_at = now();
                        $currency->rate_source = $source;
                        $currency->save();
                        $updated++;
                    }
                } catch (\Exception $e) {
                    $errors[] = "Failed to update {$code}: " . $e->getMessage();
                }
            }

            // Cache the last update time
            Cache::put('exchange_rates_last_update', now(), now()->addDay());

            // Log the update
            Log::info('Exchange rates updated', [
                'source' => $source,
                'updated_count' => $updated,
                'timestamp' => now()
            ]);

            return [
                'success' => true,
                'message' => "Successfully updated {$updated} exchange rates",
                'source' => $source,
                'updated_count' => $updated,
                'last_update' => now(),
                'errors' => $errors
            ];

        } catch (\Exception $e) {
            Log::error('Exchange rate update failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => 'Failed to update exchange rates',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get exchange rate for a specific currency
     * 
     * @param string $currencyCode
     * @return float|null
     */
    public static function getRate($currencyCode)
    {
        $currency = Currency::where('currency_code', $currencyCode)->first();
        return $currency ? $currency->exchange_rate : null;
    }

    /**
     * Check if rates need updating (older than 24 hours)
     * 
     * @return bool
     */
    public static function needsUpdate()
    {
        $lastUpdate = Cache::get('exchange_rates_last_update');
        
        if (!$lastUpdate) {
            return true;
        }

        return $lastUpdate->diffInHours(now()) >= 24;
    }

    /**
     * Get last update time
     * 
     * @return Carbon|null
     */
    public static function getLastUpdateTime()
    {
        return Cache::get('exchange_rates_last_update');
    }

    /**
     * Convert amount between currencies
     * 
     * @param float $amount
     * @param string $fromCurrency
     * @param string $toCurrency
     * @return float
     */
    public static function convert($amount, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        $fromRate = self::getRate($fromCurrency);
        $toRate = self::getRate($toCurrency);

        if (!$fromRate || !$toRate) {
            throw new \Exception("Exchange rate not found for {$fromCurrency} or {$toCurrency}");
        }

        // Convert to base currency (AED) then to target currency
        $baseAmount = $amount / $fromRate;
        return $baseAmount * $toRate;
    }

    /**
     * Get all current exchange rates
     * 
     * @return array
     */
    public static function getAllRates()
    {
        return Currency::where('is_active', true)
            ->pluck('exchange_rate', 'currency_code')
            ->toArray();
    }

    /**
     * Schedule automatic updates (call this from scheduler)
     * 
     * @return void
     */
    public static function scheduleUpdate()
    {
        if (self::needsUpdate()) {
            self::fetchAndUpdateRates();
        }
    }
}
