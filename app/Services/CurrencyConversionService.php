<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;

class CurrencyConversionService
{
    /**
     * Convert amount from one currency to another
     * All exchange rates are relative to USD (base currency)
     * 
     * @param float $amount
     * @param string $fromCurrency Currency code (e.g., 'AED')
     * @param string $toCurrency Currency code (e.g., 'BDT')
     * @return float
     */
    public static function convert($amount, $fromCurrency, $toCurrency = null)
    {
        // If no target currency specified, use selected country's currency
        if (!$toCurrency) {
            $toCurrency = Session::get('selected_currency', 'AED');
        }
        
        // If same currency, no conversion needed
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }
        
        // Get exchange rates (all relative to USD)
        $fromRate = self::getExchangeRate($fromCurrency);
        $toRate = self::getExchangeRate($toCurrency);
        
        if (!$fromRate || !$toRate) {
            return $amount; // Return original if rates not found
        }
        
        // Convert: amount → USD (base) → target currency
        // Formula: (amount / fromRate) * toRate
        // Example: 100 AED to BDT = (100 / 3.67) * 122.43 = 3,336 BDT
        $amountInUSD = $amount / $fromRate;
        $convertedAmount = $amountInUSD * $toRate;
        
        return $convertedAmount;
    }
    
    /**
     * Get exchange rate for a currency (relative to USD as base currency)
     * 
     * Exchange rates represent: 1 USD = X currency
     * Examples:
     * - USD: 1.00 (base currency)
     * - AED: 3.67 (1 USD = 3.67 AED)
     * - BDT: 122.43 (1 USD = 122.43 BDT)
     * - INR: 92.74 (1 USD = 92.74 INR)
     * 
     * @param string $currencyCode
     * @return float|null
     */
    public static function getExchangeRate($currencyCode)
    {
        $currency = Currency::where('currency_code', $currencyCode)->first();
        return $currency ? $currency->exchange_rate : null;
    }
    
    /**
     * Format amount with conversion display
     * Shows: "111 AED (≈ 9,435 BDT)"
     * 
     * @param float $amount
     * @param string $originalCurrency
     * @param bool $showOriginal Show original currency
     * @return string
     */
    public static function formatWithConversion($amount, $originalCurrency, $showOriginal = true)
    {
        $selectedCurrency = Session::get('selected_currency', 'AED');
        
        // If same currency, just format normally
        if ($originalCurrency === $selectedCurrency) {
            return self::formatAmount($amount, $selectedCurrency);
        }
        
        // Convert amount
        $convertedAmount = self::convert($amount, $originalCurrency, $selectedCurrency);
        
        // Format both amounts
        $originalFormatted = self::formatAmount($amount, $originalCurrency);
        $convertedFormatted = self::formatAmount($convertedAmount, $selectedCurrency);
        
        // Return with conversion display (plain text, no HTML)
        if ($showOriginal) {
            return $convertedFormatted . ' (≈ ' . $originalFormatted . ')';
        }
        
        return $convertedFormatted;
    }
    
    /**
     * Format amount with currency symbol
     * 
     * @param float $amount
     * @param string $currencyCode
     * @return string
     */
    public static function formatAmount($amount, $currencyCode)
    {
        $currency = Currency::where('currency_code', $currencyCode)->first();
        
        if (!$currency) {
            return number_format($amount, 2) . ' ' . $currencyCode;
        }
        
        $decimals = $currency->decimal_places ?? 2;
        $formattedAmount = number_format($amount, $decimals);
        
        // Get symbol position from settings
        $symbolPosition = \App\Models\BusinessSetting::where('key', 'currency_symbol_position')->first()?->value ?? 'left';
        
        // Handle Arabic symbols in English interface
        $symbol = $currency->currency_symbol;
        $currentLocale = app()->getLocale();
        if ($currentLocale === 'en' && preg_match('/[\x{0600}-\x{06FF}]/u', $symbol)) {
            $symbol = $currencyCode; // Use code instead of Arabic symbol in English
        }
        
        // Format based on position
        if ($symbolPosition === 'right') {
            return $formattedAmount . ' ' . $symbol;
        } else {
            return $symbol . ' ' . $formattedAmount;
        }
    }
    
    /**
     * Get conversion rate display
     * Shows: "1 AED = 85 BDT"
     * 
     * @param string $fromCurrency
     * @param string $toCurrency
     * @return string
     */
    public static function getConversionRateDisplay($fromCurrency, $toCurrency = null)
    {
        if (!$toCurrency) {
            $toCurrency = Session::get('selected_currency', 'AED');
        }
        
        if ($fromCurrency === $toCurrency) {
            return '';
        }
        
        $rate = self::convert(1, $fromCurrency, $toCurrency);
        
        return "1 {$fromCurrency} = " . number_format($rate, 2) . " {$toCurrency}";
    }
    
    /**
     * Check if conversion is needed
     * 
     * @param string $originalCurrency
     * @return bool
     */
    public static function needsConversion($originalCurrency)
    {
        $selectedCurrency = Session::get('selected_currency', 'AED');
        return $originalCurrency !== $selectedCurrency;
    }
    
    /**
     * Get selected currency info
     * 
     * @return Currency|null
     */
    public static function getSelectedCurrency()
    {
        $currencyCode = Session::get('selected_currency', 'AED');
        return Currency::where('currency_code', $currencyCode)->first();
    }
    
    /**
     * Convert and format for display in views
     * This is the main method to use in Blade templates
     * 
     * @param float $amount
     * @param string $storeCurrency The store's original currency
     * @param bool $showBoth Show both original and converted
     * @return string
     */
    public static function displayAmount($amount, $storeCurrency, $showBoth = true)
    {
        $selectedCurrency = Session::get('selected_currency', 'AED');
        
        // Same currency - no conversion needed
        if ($storeCurrency === $selectedCurrency) {
            return self::formatAmount($amount, $storeCurrency);
        }
        
        // Different currency - convert and show both
        $convertedAmount = self::convert($amount, $storeCurrency, $selectedCurrency);
        $convertedFormatted = self::formatAmount($convertedAmount, $selectedCurrency);
        
        if ($showBoth) {
            $originalFormatted = self::formatAmount($amount, $storeCurrency);
            // Return plain text without HTML tags to avoid escaping issues
            return $convertedFormatted . ' (≈ ' . $originalFormatted . ')';
        }
        
        return $convertedFormatted;
    }
}
