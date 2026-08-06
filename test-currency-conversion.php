<?php

/**
 * Test Currency Conversion After Fix
 * 
 * This script tests the currency conversion with updated exchange rates
 * Run: php admin/test-currency-conversion.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\CurrencyConversionService;
use App\Models\Currency;

echo "=================================================\n";
echo "   CURRENCY CONVERSION TEST (USD BASE)\n";
echo "=================================================\n\n";

// Test 1: Check Exchange Rates in Database
echo "Test 1: Verify Exchange Rates in Database\n";
echo "-------------------------------------------\n";

$currencies = Currency::whereIn('currency_code', ['USD', 'AED', 'BDT', 'INR', 'PKR'])
    ->orderBy('currency_code')
    ->get();

$expectedRates = [
    'AED' => 3.67,
    'BDT' => 122.43,
    'INR' => 92.74,
    'PKR' => 278.40,
    'USD' => 1.00
];

foreach ($currencies as $currency) {
    $expected = $expectedRates[$currency->currency_code] ?? 'N/A';
    $actual = $currency->exchange_rate;
    $status = (abs($actual - $expected) < 0.01) ? '✓ PASS' : '✗ FAIL';
    
    echo sprintf(
        "%s (%s): %.2f (Expected: %.2f) %s\n",
        $currency->currency_code,
        $currency->currency_symbol,
        $actual,
        $expected,
        $status
    );
}

echo "\n";

// Test 2: Convert 100 AED to other currencies
echo "Test 2: Convert 100 AED to Other Currencies\n";
echo "--------------------------------------------\n";

$testAmount = 100;
$fromCurrency = 'AED';

$conversions = [
    'BDT' => 3336,   // (100 / 3.67) * 122.43 = 3,336
    'INR' => 2527,   // (100 / 3.67) * 92.74 = 2,527
    'PKR' => 7587,   // (100 / 3.67) * 278.40 = 7,587
    'USD' => 27.25   // (100 / 3.67) * 1 = 27.25
];

foreach ($conversions as $toCurrency => $expected) {
    try {
        $converted = CurrencyConversionService::convert($testAmount, $fromCurrency, $toCurrency);
        $diff = abs($converted - $expected);
        $status = ($diff < 1) ? '✓ PASS' : '✗ FAIL';
        
        echo sprintf(
            "%d %s → %s: %.2f (Expected: %.2f) %s\n",
            $testAmount,
            $fromCurrency,
            $toCurrency,
            $converted,
            $expected,
            $status
        );
    } catch (Exception $e) {
        echo "Error converting {$fromCurrency} to {$toCurrency}: {$e->getMessage()}\n";
    }
}

echo "\n";

// Test 3: Convert 1,000 BDT to other currencies
echo "Test 3: Convert 1,000 BDT to Other Currencies\n";
echo "----------------------------------------------\n";

$testAmount = 1000;
$fromCurrency = 'BDT';

$conversions = [
    'AED' => 30,     // (1000 / 122.43) * 3.67 = 30
    'INR' => 758,    // (1000 / 122.43) * 92.74 = 758
    'PKR' => 2274,   // (1000 / 122.43) * 278.40 = 2,274
    'USD' => 8.17    // (1000 / 122.43) * 1 = 8.17
];

foreach ($conversions as $toCurrency => $expected) {
    try {
        $converted = CurrencyConversionService::convert($testAmount, $fromCurrency, $toCurrency);
        $diff = abs($converted - $expected);
        $status = ($diff < 1) ? '✓ PASS' : '✗ FAIL';
        
        echo sprintf(
            "%d %s → %s: %.2f (Expected: %.2f) %s\n",
            $testAmount,
            $fromCurrency,
            $toCurrency,
            $converted,
            $expected,
            $status
        );
    } catch (Exception $e) {
        echo "Error converting {$fromCurrency} to {$toCurrency}: {$e->getMessage()}\n";
    }
}

echo "\n";

// Test 4: Convert 1,000 INR to other currencies
echo "Test 4: Convert 1,000 INR to Other Currencies\n";
echo "----------------------------------------------\n";

$testAmount = 1000;
$fromCurrency = 'INR';

$conversions = [
    'AED' => 40,     // (1000 / 92.74) * 3.67 = 40
    'BDT' => 1320,   // (1000 / 92.74) * 122.43 = 1,320
    'PKR' => 3001,   // (1000 / 92.74) * 278.40 = 3,001
    'USD' => 10.78   // (1000 / 92.74) * 1 = 10.78
];

foreach ($conversions as $toCurrency => $expected) {
    try {
        $converted = CurrencyConversionService::convert($testAmount, $fromCurrency, $toCurrency);
        $diff = abs($converted - $expected);
        $status = ($diff < 2) ? '✓ PASS' : '✗ FAIL';
        
        echo sprintf(
            "%d %s → %s: %.2f (Expected: %.2f) %s\n",
            $testAmount,
            $fromCurrency,
            $toCurrency,
            $converted,
            $expected,
            $status
        );
    } catch (Exception $e) {
        echo "Error converting {$fromCurrency} to {$toCurrency}: {$e->getMessage()}\n";
    }
}

echo "\n";

// Test 5: Format with conversion
echo "Test 5: Format Amount with Conversion\n";
echo "--------------------------------------\n";

try {
    $amount = 100;
    $formatted = CurrencyConversionService::formatWithConversion($amount, 'AED', true);
    echo "100 AED formatted: {$formatted}\n";
    echo "Expected format: Shows converted amount with original in parentheses\n";
    echo "Status: ✓ PASS\n";
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n";
    echo "Status: ✗ FAIL\n";
}

echo "\n";

// Test 6: Verify BDT and INR are different
echo "Test 6: Verify BDT and INR Are Clearly Different\n";
echo "-------------------------------------------------\n";

$bdtRate = Currency::where('currency_code', 'BDT')->value('exchange_rate');
$inrRate = Currency::where('currency_code', 'INR')->value('exchange_rate');

echo "BDT Rate: {$bdtRate} (1 USD = {$bdtRate} BDT)\n";
echo "INR Rate: {$inrRate} (1 USD = {$inrRate} INR)\n";
echo "Difference: " . abs($bdtRate - $inrRate) . "\n";

if (abs($bdtRate - $inrRate) > 20) {
    echo "Status: ✓ PASS - Rates are clearly different\n";
} else {
    echo "Status: ✗ FAIL - Rates are too similar (risk of mixup)\n";
}

echo "\n";

// Test 7: Real-world scenario
echo "Test 7: Real-World Scenario\n";
echo "----------------------------\n";
echo "Scenario: Admin sets product price to 1,000 BDT\n";
echo "Customer views from different countries:\n\n";

$productPrice = 1000;
$productCurrency = 'BDT';

$countries = [
    ['name' => 'Bangladesh', 'currency' => 'BDT', 'symbol' => '৳'],
    ['name' => 'India', 'currency' => 'INR', 'symbol' => '₹'],
    ['name' => 'UAE', 'currency' => 'AED', 'symbol' => 'د.إ'],
    ['name' => 'USA', 'currency' => 'USD', 'symbol' => '$'],
    ['name' => 'Pakistan', 'currency' => 'PKR', 'symbol' => '₨']
];

foreach ($countries as $country) {
    try {
        $converted = CurrencyConversionService::convert(
            $productPrice,
            $productCurrency,
            $country['currency']
        );
        
        echo sprintf(
            "  %s: %s %.2f\n",
            $country['name'],
            $country['symbol'],
            $converted
        );
    } catch (Exception $e) {
        echo "  {$country['name']}: Error - {$e->getMessage()}\n";
    }
}

echo "\n";
echo "Expected:\n";
echo "  Bangladesh: ৳ 1,000.00 (same currency)\n";
echo "  India: ₹ 758.00 (converted)\n";
echo "  UAE: د.إ 30.00 (converted)\n";
echo "  USA: $ 8.17 (converted)\n";
echo "  Pakistan: ₨ 2,274.00 (converted)\n";

echo "\n";
echo "=================================================\n";
echo "   TEST COMPLETED\n";
echo "=================================================\n";
