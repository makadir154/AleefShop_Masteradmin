<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\UserCurrencyPreference;
use App\Models\CurrencyExchangeHistory;
use App\Models\CurrencyPricingRule;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CurrencyService
{
    const CACHE_KEY_EXCHANGE_RATES = 'exchange_rates';
    const CACHE_KEY_ACTIVE_CURRENCIES = 'active_currencies';
    const CACHE_TTL_HOURS = 6;

    /**
     * Get all active currencies
     */
    public static function getActiveCurrencies()
    {
        return Cache::remember(self::CACHE_KEY_ACTIVE_CURRENCIES, now()->addHours(self::CACHE_TTL_HOURS), function () {
            return Currency::active()->orderBy('currency_code')->get();
        });
    }

    /**
     * Get default currency
     */
    public static function getDefaultCurrency()
    {
        return Currency::getDefault() ?? Currency::where('currency_code', Helpers::currency_code())->first();
    }

    /**
     * Get user's preferred currency
     */
    public static function getUserCurrency($userId = null, $guestId = null)
    {
        if ($userId || $guestId) {
            $preference = UserCurrencyPreference::getOrCreatePreference($userId, $guestId);
            if ($preference && $preference->currency) {
                return $preference->currency;
            }
        }

        return self::getDefaultCurrency();
    }

    /**
     * Set user's currency preference
     */
    public static function setUserCurrency($currencyCode, $userId = null, $guestId = null)
    {
        // Validate currency exists and is active
        $currency = Currency::where('currency_code', $currencyCode)->active()->first();
        if (!$currency) {
            return false;
        }

        return UserCurrencyPreference::updatePreference($userId, $guestId, $currencyCode);
    }

    /**
     * Convert amount between currencies
     */
    public static function convert($amount, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        $exchangeRates = self::getExchangeRates();
        
        $fromRate = $exchangeRates[$fromCurrency] ?? 1;
        $toRate = $exchangeRates[$toCurrency] ?? 1;

        // Convert to base currency (USD) first, then to target currency
        $baseAmount = $amount / $fromRate;
        return $baseAmount * $toRate;
    }

    /**
     * Get cached exchange rates
     */
    public static function getExchangeRates()
    {
        return Cache::remember(self::CACHE_KEY_EXCHANGE_RATES, now()->addHours(self::CACHE_TTL_HOURS), function () {
            $currencies = Currency::active()->get();
            $rates = [];
            
            foreach ($currencies as $currency) {
                $rates[$currency->currency_code] = $currency->exchange_rate;
            }
            
            return $rates;
        });
    }

    /**
     * Update exchange rates from external API
     */
    public static function updateExchangeRates($forceUpdate = false)
    {
        $defaultCurrency = self::getDefaultCurrency();
        if (!$defaultCurrency) {
            return false;
        }

        $currencies = Currency::active()->get();
        $outdatedCurrencies = $currencies->filter(function ($currency) use ($forceUpdate) {
            return $forceUpdate || $currency->isRateOutdated();
        });

        if ($outdatedCurrencies->isEmpty()) {
            return true;
        }

        // Get API configuration
        $apiKey = config('services.exchange_rate.api_key', '80191704a84962529406574f');
        $baseCurrency = $defaultCurrency->currency_code;
        
        try {
            // Using exchangerate-api.com v6 API
            $response = Http::timeout(15)->get("https://v6.exchangerate-api.com/v6/{$apiKey}/latest/{$baseCurrency}");
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Check if API response is successful
                if ($data['result'] === 'success') {
                    $rates = $data['conversion_rates'] ?? [];
                    $lastUpdated = $data['time_last_update_utc'] ?? null;
                    
                    $updatedCount = 0;
                    foreach ($outdatedCurrencies as $currency) {
                        if (isset($rates[$currency->currency_code])) {
                            $previousRate = $currency->exchange_rate;
                            $newRate = $rates[$currency->currency_code];
                            
                            // Update currency
                            $currency->update([
                                'exchange_rate' => $newRate,
                                'rate_updated_at' => $lastUpdated ? Carbon::parse($lastUpdated) : now(),
                                'rate_source' => 'exchangerate-api.com v6'
                            ]);
                            
                            // Record history
                            CurrencyExchangeHistory::recordRate(
                                $currency->currency_code,
                                $newRate,
                                $previousRate,
                                'exchangerate-api.com v6'
                            );
                            
                            $updatedCount++;
                        }
                    }

                    // Clear cache to force refresh
                    Cache::forget(self::CACHE_KEY_EXCHANGE_RATES);
                    Cache::forget(self::CACHE_KEY_ACTIVE_CURRENCIES);
                    
                    Log::info('Exchange rates updated successfully', [
                        'currencies_updated' => $updatedCount,
                        'base_currency' => $baseCurrency,
                        'last_updated' => $lastUpdated,
                        'api_quota_remaining' => $data['quota_remaining'] ?? 'unknown'
                    ]);
                    
                    return true;
                } else {
                    Log::error('ExchangeRate-API returned error', [
                        'error_type' => $data['error-type'] ?? 'unknown',
                        'result' => $data['result'] ?? 'unknown',
                        'base_currency' => $baseCurrency
                    ]);
                }
            } else {
                Log::error('Failed to fetch exchange rates', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'url' => "https://v6.exchangerate-api.com/v6/{$apiKey}/latest/{$baseCurrency}"
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception while updating exchange rates', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'base_currency' => $baseCurrency
            ]);
        }

        return false;
    }

    /**
     * Format amount with currency symbol
     */
    public static function formatAmount($amount, $currencyCode = null, $symbolPosition = null)
    {
        $currency = $currencyCode 
            ? Currency::where('currency_code', $currencyCode)->first()
            : self::getDefaultCurrency();

        if (!$currency) {
            return Helpers::format_currency($amount);
        }

        $position = $symbolPosition ?? Helpers::get_business_settings('currency_symbol_position') ?? 'left';
        return $currency->formatAmount($amount, $position);
    }

    /**
     * Get currency symbol
     */
    public static function getCurrencySymbol($currencyCode)
    {
        $currency = Currency::where('currency_code', $currencyCode)->first();
        return $currency ? $currency->currency_symbol : '$';
    }

    /**
     * Get supported payment methods for currency
     */
    public static function getSupportedPaymentMethods($currencyCode)
    {
        $supportedMethods = [];
        $paymentGateways = Helpers::getActivePaymentGateways();

        foreach ($paymentGateways as $gateway) {
            $supportedCurrencies = Helpers::getPaymentGatewaySupportedCurrencies($gateway['gateway']);
            if (empty($supportedCurrencies) || array_key_exists($currencyCode, $supportedCurrencies)) {
                $supportedMethods[] = $gateway;
            }
        }

        return $supportedMethods;
    }

    /**
     * Validate currency for payment gateway
     */
    public static function validateCurrencyForPayment($currencyCode, $paymentMethod)
    {
        $supportedCurrencies = Helpers::getPaymentGatewaySupportedCurrencies($paymentMethod);
        
        if (empty($supportedCurrencies)) {
            return true; // Gateway supports all currencies
        }

        return array_key_exists($currencyCode, $supportedCurrencies);
    }

    /**
     * Get price in multiple currencies for display
     */
    public static function getPriceInMultipleCurrencies($amount, $baseCurrency, $targetCurrencies = null)
    {
        if (!$targetCurrencies) {
            $targetCurrencies = self::getActiveCurrencies()->pluck('currency_code')->toArray();
        }

        $prices = [];
        foreach ($targetCurrencies as $currency) {
            if ($currency !== $baseCurrency) {
                $convertedAmount = self::convert($amount, $baseCurrency, $currency);
                $prices[$currency] = [
                    'amount' => $convertedAmount,
                    'formatted' => self::formatAmount($convertedAmount, $currency),
                    'symbol' => self::getCurrencySymbol($currency)
                ];
            }
        }

        return $prices;
    }

    /**
     * Get supported currencies from ExchangeRate-API
     */
    public static function getSupportedCurrenciesFromApi()
    {
        $apiKey = config('services.exchange_rate.api_key', '80191704a84962529406574f');
        
        try {
            $response = Http::timeout(10)->get("https://v6.exchangerate-api.com/v6/{$apiKey}/codes");
            
            if ($response->successful()) {
                $data = $response->json();
                
                if ($data['result'] === 'success') {
                    return $data['supported_codes'] ?? [];
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to fetch supported currencies: ' . $e->getMessage());
        }
        
        return [];
    }

    /**
     * Clear currency cache
     */
    public static function clearCache()
    {
        Cache::forget(self::CACHE_KEY_EXCHANGE_RATES);
        Cache::forget(self::CACHE_KEY_ACTIVE_CURRENCIES);
        Cache::forget('business_settings_currency_symbol');
    }

    /**
     * Get exchange rate history for a currency
     */
    public static function getExchangeRateHistory($currencyCode, $days = 30)
    {
        return CurrencyExchangeHistory::getHistoryForCurrency($currencyCode, now()->subDays($days));
    }

    /**
     * Get rate trends for analytics
     */
    public static function getRateTrends($currencyCode, $days = 30)
    {
        return CurrencyExchangeHistory::getRateTrends($currencyCode, $days);
    }

    /**
     * Get volatility scores for all currencies
     */
    public static function getVolatilityScores($days = 30)
    {
        $currencies = self::getActiveCurrencies();
        $volatilityScores = [];

        foreach ($currencies as $currency) {
            $volatilityScores[$currency->currency_code] = CurrencyExchangeHistory::getVolatilityScore($currency->currency_code, $days);
        }

        return $volatilityScores;
    }

    /**
     * Convert amount between currencies with pricing rules
     */
    public static function convertWithPricingRules($amount, $fromCurrency, $toCurrency, $productId = null, $categoryId = null, $brandId = null)
    {
        // First, do basic currency conversion
        $convertedAmount = self::convert($amount, $fromCurrency, $toCurrency);
        
        // Then apply pricing rules for target currency
        $pricingResult = CurrencyPricingRule::applyRulesToAmount(
            $convertedAmount, 
            $toCurrency, 
            $productId, 
            $categoryId, 
            $brandId
        );
        
        return [
            'original_amount' => $amount,
            'original_currency' => $fromCurrency,
            'converted_amount' => $convertedAmount,
            'final_amount' => $pricingResult['final_amount'],
            'target_currency' => $toCurrency,
            'exchange_rate' => $convertedAmount / $amount,
            'pricing_adjustment' => $pricingResult['total_adjustment'],
            'applied_rules' => $pricingResult['applied_rules']
        ];
    }

    /**
     * Get currency performance summary
     */
    public static function getCurrencyPerformance($currencyCode, $days = 30)
    {
        $history = CurrencyExchangeHistory::getHistoryForCurrency($currencyCode, now()->subDays($days));
        
        if ($history->isEmpty()) {
            return null;
        }

        $rates = $history->pluck('exchange_rate')->toArray();
        $latest = $history->first();
        $oldest = $history->last();

        return [
            'currency_code' => $currencyCode,
            'current_rate' => $latest->exchange_rate,
            'period_start_rate' => $oldest->exchange_rate,
            'period_change' => $latest->exchange_rate - $oldest->exchange_rate,
            'period_change_percent' => $oldest->exchange_rate > 0 ? (($latest->exchange_rate - $oldest->exchange_rate) / $oldest->exchange_rate) * 100 : 0,
            'highest_rate' => max($rates),
            'lowest_rate' => min($rates),
            'average_rate' => array_sum($rates) / count($rates),
            'volatility_score' => CurrencyExchangeHistory::getVolatilityScore($currencyCode, $days),
            'total_records' => $history->count(),
            'period_days' => $days
        ];
    }
}