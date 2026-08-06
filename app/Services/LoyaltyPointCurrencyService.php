<?php

namespace App\Services;

use App\Models\User;
use App\Models\Currency;
use App\Models\LoyaltyPointTransaction;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service to handle currency-aware loyalty points
 * 
 * This service ensures loyalty points are properly converted when users
 * switch between different currencies (e.g., AED to BDT)
 */
class LoyaltyPointCurrencyService
{
    /**
     * Base currency for loyalty points (all points stored in this currency)
     */
    const BASE_CURRENCY = 'AED';

    /**
     * Get user's loyalty points in their preferred currency
     * 
     * @param int $userId
     * @param string|null $targetCurrency If null, uses user's preferred currency
     * @return array ['points' => float, 'currency' => string, 'base_points' => int]
     */
    public static function getUserLoyaltyPoints($userId, $targetCurrency = null)
    {
        $user = User::find($userId);
        if (!$user) {
            return ['points' => 0, 'currency' => self::BASE_CURRENCY, 'base_points' => 0, 'exchange_rate' => 1];
        }

        // Get user's preferred currency
        if (!$targetCurrency) {
            $userCurrency = CurrencyService::getUserCurrency($userId);
            $targetCurrency = $userCurrency ? $userCurrency->currency_code : self::BASE_CURRENCY;
        }

        $basePoints = $user->loyalty_point ?? 0;

        // If same as base currency, no conversion needed
        if ($targetCurrency === self::BASE_CURRENCY) {
            return [
                'points' => $basePoints,
                'currency' => $targetCurrency,
                'base_points' => $basePoints,
                'exchange_rate' => 1
            ];
        }

        // Convert points based on currency exchange rate
        $convertedPoints = self::convertPoints($basePoints, self::BASE_CURRENCY, $targetCurrency);

        return [
            'points' => $convertedPoints,
            'currency' => $targetCurrency,
            'base_points' => $basePoints,
            'exchange_rate' => $basePoints > 0 ? ($convertedPoints / $basePoints) : 1
        ];
    }

    /**
     * Convert loyalty points from one currency to another
     * 
     * Example: 100 points in AED = 3,300 points in BDT (if 1 AED = 33 BDT)
     * 
     * @param float $points
     * @param string $fromCurrency
     * @param string $toCurrency
     * @return float
     */
    public static function convertPoints($points, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $points;
        }

        // Get exchange rates
        $fromRate = self::getExchangeRate($fromCurrency);
        $toRate = self::getExchangeRate($toCurrency);

        if (!$fromRate || !$toRate) {
            return $points; // Return original if rates not found
        }

        // Convert: points → base currency → target currency
        // Formula: (points / fromRate) * toRate
        $basePoints = $points / $fromRate;
        $convertedPoints = $basePoints * $toRate;

        return round($convertedPoints, 2);
    }

    /**
     * Get exchange rate for a currency
     * 
     * @param string $currencyCode
     * @return float
     */
    private static function getExchangeRate($currencyCode)
    {
        // Base currency always has rate of 1
        if ($currencyCode === self::BASE_CURRENCY) {
            return 1.0;
        }

        $currency = Currency::where('currency_code', $currencyCode)->first();
        return $currency ? $currency->exchange_rate : 1.0;
    }

    /**
     * Format loyalty points with currency context
     * 
     * @param int $userId
     * @param bool $showCurrency
     * @return string
     */
    public static function formatUserLoyaltyPoints($userId, $showCurrency = true)
    {
        $pointsData = self::getUserLoyaltyPoints($userId);
        
        $formatted = number_format($pointsData['points'], 0);
        
        if ($showCurrency && $pointsData['currency'] !== self::BASE_CURRENCY) {
            $formatted .= ' ' . $pointsData['currency'] . ' points';
            $formatted .= ' (≈ ' . number_format($pointsData['base_points'], 0) . ' ' . self::BASE_CURRENCY . ' points)';
        } else {
            $formatted .= ' points';
        }

        return $formatted;
    }

    /**
     * Get loyalty point value in wallet currency
     * Calculates how much wallet money the points are worth
     * 
     * @param int $userId
     * @param float|null $points If null, uses user's total points
     * @return array ['amount' => float, 'currency' => string]
     */
    public static function getPointsWalletValue($userId, $points = null)
    {
        $user = User::find($userId);
        if (!$user) {
            return ['amount' => 0, 'currency' => self::BASE_CURRENCY];
        }

        // Get user's currency
        $userCurrency = CurrencyService::getUserCurrency($userId);
        $targetCurrency = $userCurrency ? $userCurrency->currency_code : self::BASE_CURRENCY;

        // Get points in user's currency
        if ($points === null) {
            $pointsData = self::getUserLoyaltyPoints($userId, $targetCurrency);
            $points = $pointsData['points'];
        }

        // Get exchange rate (points to currency)
        $exchangeRate = BusinessSetting::where('key', 'loyalty_point_exchange_rate')->first()->value ?? 1;
        
        if ($exchangeRate == 0) {
            $exchangeRate = 1;
        }

        // Calculate wallet value
        $walletAmount = $points / $exchangeRate;

        return [
            'amount' => round($walletAmount, 2),
            'currency' => $targetCurrency,
            'points' => $points,
            'exchange_rate' => $exchangeRate
        ];
    }

    /**
     * Convert points to wallet with currency awareness
     * 
     * @param int $userId
     * @param float $pointsToConvert Points in user's current currency
     * @return array|false
     */
    public static function convertPointsToWallet($userId, $pointsToConvert)
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }

        // Get user's currency
        $userCurrency = CurrencyService::getUserCurrency($userId);
        $targetCurrency = $userCurrency ? $userCurrency->currency_code : self::BASE_CURRENCY;

        // Get user's available points in their currency
        $pointsData = self::getUserLoyaltyPoints($userId, $targetCurrency);
        
        // Check if user has enough points
        if ($pointsData['points'] < $pointsToConvert) {
            return false;
        }

        // Convert the points back to base currency for storage
        $basePointsToDeduct = self::convertPoints($pointsToConvert, $targetCurrency, self::BASE_CURRENCY);

        // Get wallet value in user's currency
        $walletValue = self::getPointsWalletValue($userId, $pointsToConvert);

        return [
            'points_to_deduct_base' => round($basePointsToDeduct),
            'points_to_deduct_display' => $pointsToConvert,
            'wallet_amount' => $walletValue['amount'],
            'wallet_currency' => $walletValue['currency'],
            'user_currency' => $targetCurrency
        ];
    }

    /**
     * Get loyalty point transaction history with currency conversion
     * 
     * @param int $userId
     * @param string|null $targetCurrency
     * @param int $limit
     * @return \Illuminate\Support\Collection
     */
    public static function getTransactionHistory($userId, $targetCurrency = null, $limit = 50)
    {
        if (!$targetCurrency) {
            $userCurrency = CurrencyService::getUserCurrency($userId);
            $targetCurrency = $userCurrency ? $userCurrency->currency_code : self::BASE_CURRENCY;
        }

        $transactions = LoyaltyPointTransaction::where('user_id', $userId)
            ->latest()
            ->limit($limit)
            ->get();

        // Add converted values to each transaction
        $transactions->transform(function ($transaction) use ($targetCurrency) {
            $transaction->credit_converted = self::convertPoints(
                $transaction->credit, 
                self::BASE_CURRENCY, 
                $targetCurrency
            );
            $transaction->debit_converted = self::convertPoints(
                $transaction->debit, 
                self::BASE_CURRENCY, 
                $targetCurrency
            );
            $transaction->balance_converted = self::convertPoints(
                $transaction->balance, 
                self::BASE_CURRENCY, 
                $targetCurrency
            );
            $transaction->display_currency = $targetCurrency;
            
            return $transaction;
        });

        return $transactions;
    }

    /**
     * Get minimum points required for wallet conversion in user's currency
     * 
     * @param int $userId
     * @return array
     */
    public static function getMinimumPointsForConversion($userId)
    {
        $minimumBase = BusinessSetting::where('key', 'loyalty_point_minimum_point')->first()->value ?? 0;
        
        $userCurrency = CurrencyService::getUserCurrency($userId);
        $targetCurrency = $userCurrency ? $userCurrency->currency_code : self::BASE_CURRENCY;

        $minimumConverted = self::convertPoints($minimumBase, self::BASE_CURRENCY, $targetCurrency);

        return [
            'minimum_points' => round($minimumConverted),
            'currency' => $targetCurrency,
            'base_minimum' => $minimumBase
        ];
    }

    /**
     * Calculate points earned from purchase amount in any currency
     * 
     * @param float $purchaseAmount
     * @param string $purchaseCurrency
     * @return int Points in base currency
     */
    public static function calculatePointsFromPurchase($purchaseAmount, $purchaseCurrency)
    {
        // Get the percentage of purchase amount that becomes points
        $pointPercentage = BusinessSetting::where('key', 'loyalty_point_item_purchase_point')->first()->value ?? 0;
        
        if ($pointPercentage == 0) {
            return 0;
        }

        // Convert purchase amount to base currency first
        $baseAmount = CurrencyConversionService::convert($purchaseAmount, $purchaseCurrency, self::BASE_CURRENCY);
        
        // Calculate points (as percentage of base currency amount)
        $points = ($baseAmount * $pointPercentage) / 100;

        return round($points);
    }
}
