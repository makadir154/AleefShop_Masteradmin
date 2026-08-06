<?php

/**
 * Test script to verify transaction report currency conversion
 * 
 * Run: php test-transaction-conversion.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\CurrencyConversionService;
use App\CentralLogics\Helpers;

echo "=== Transaction Report Currency Conversion Test ===\n\n";

// Test 1: Basic conversion
echo "Test 1: Convert 123 AED to BDT\n";
$conversionService = app(CurrencyConversionService::class);
$amount = 123;
$fromCurrency = 'AED';
$toCurrency = 'BDT';

try {
    $converted = $conversionService->convert($amount, $fromCurrency, $toCurrency);
    echo "Original: {$amount} {$fromCurrency}\n";
    echo "Converted: {$converted} {$toCurrency}\n";
    echo "Expected: ~4,086 BDT (123 × 33.20)\n";
    echo "Status: " . (abs($converted - 4085.6) < 1 ? "✓ PASS" : "✗ FAIL") . "\n\n";
} catch (Exception $e) {
    echo "✗ FAIL: " . $e->getMessage() . "\n\n";
}

// Test 2: Format with conversion
echo "Test 2: Format 123 AED as BDT\n";
try {
    $formatted = Helpers::format_currency($converted, $toCurrency);
    echo "Formatted: {$formatted}\n";
    echo "Status: " . (strpos($formatted, '৳') !== false ? "✓ PASS" : "✗ FAIL") . "\n\n";
} catch (Exception $e) {
    echo "✗ FAIL: " . $e->getMessage() . "\n\n";
}

// Test 3: Same currency (no conversion)
echo "Test 3: Convert 123 AED to AED (same currency)\n";
try {
    $converted = $conversionService->convert(123, 'AED', 'AED');
    echo "Result: {$converted} AED\n";
    echo "Status: " . ($converted == 123 ? "✓ PASS" : "✗ FAIL") . "\n\n";
} catch (Exception $e) {
    echo "✗ FAIL: " . $e->getMessage() . "\n\n";
}

// Test 4: Check exchange rate
echo "Test 4: Get AED to BDT exchange rate\n";
try {
    $rate = $conversionService->getExchangeRate('AED', 'BDT');
    echo "Exchange Rate: 1 AED = {$rate} BDT\n";
    echo "Expected: ~33.20 BDT\n";
    echo "Status: " . (abs($rate - 33.20) < 1 ? "✓ PASS" : "✗ FAIL") . "\n\n";
} catch (Exception $e) {
    echo "✗ FAIL: " . $e->getMessage() . "\n\n";
}

// Test 5: Multiple amounts
echo "Test 5: Convert multiple transaction amounts\n";
$testAmounts = [50, 100, 250, 500, 1000];
foreach ($testAmounts as $amt) {
    try {
        $conv = $conversionService->convert($amt, 'AED', 'BDT');
        $formatted = Helpers::format_currency($conv, 'BDT');
        echo "{$amt} AED = {$formatted}\n";
    } catch (Exception $e) {
        echo "{$amt} AED = ERROR: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Test Complete ===\n";
