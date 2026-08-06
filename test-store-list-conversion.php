<?php

/**
 * Test script to verify store list commission conversion
 * 
 * Run: php test-store-list-conversion.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\CurrencyConversionService;
use App\Models\OrderTransaction;
use App\Models\WithdrawRequest;
use Illuminate\Support\Facades\Config;

echo "=== Store List Commission Conversion Test ===\n\n";

// Test 1: Calculate commission in AED
echo "Test 1: Calculate Total Commission in AED\n";
$orderTransactions = OrderTransaction::with('order.store')
    ->notRefunded()
    ->get();

$commissionAED = 0;
$conversionService = app(CurrencyConversionService::class);

foreach ($orderTransactions as $transaction) {
    $originalCurrency = $transaction->order?->store?->currency_code ?? 'AED';
    $amount = $transaction->admin_commission ?? 0;
    
    if ($originalCurrency === 'AED') {
        $commissionAED += $amount;
    } else {
        try {
            $converted = $conversionService->convert($amount, $originalCurrency, 'AED');
            $commissionAED += $converted;
        } catch (Exception $e) {
            $commissionAED += $amount;
        }
    }
}

echo "Total Commission (AED): " . number_format($commissionAED, 2) . " AED\n";
echo "Transaction Count: " . $orderTransactions->count() . "\n\n";

// Test 2: Calculate commission in BDT
echo "Test 2: Calculate Total Commission in BDT\n";
$commissionBDT = 0;

foreach ($orderTransactions as $transaction) {
    $originalCurrency = $transaction->order?->store?->currency_code ?? 'AED';
    $amount = $transaction->admin_commission ?? 0;
    
    if ($originalCurrency === 'BDT') {
        $commissionBDT += $amount;
    } else {
        try {
            $converted = $conversionService->convert($amount, $originalCurrency, 'BDT');
            $commissionBDT += $converted;
        } catch (Exception $e) {
            $commissionBDT += $amount;
        }
    }
}

echo "Total Commission (BDT): " . number_format($commissionBDT, 2) . " BDT\n";
echo "Expected: ~" . number_format($commissionAED * 33.20, 2) . " BDT (AED × 33.20)\n";
echo "Difference: " . number_format(abs($commissionBDT - ($commissionAED * 33.20)), 2) . " BDT\n\n";

// Test 3: Verify exchange rate
echo "Test 3: Verify Exchange Rate\n";
$rate = $conversionService->getExchangeRate('BDT');
echo "BDT Exchange Rate: 1 AED = {$rate} BDT\n";
echo "Expected: 33.20 BDT\n";
echo "Status: " . (abs($rate - 33.20) < 1 ? "✓ PASS" : "✗ FAIL") . "\n\n";

// Test 4: Sample conversion
echo "Test 4: Sample Commission Conversion\n";
$sampleAmounts = [100, 500, 1000, 4704];
foreach ($sampleAmounts as $amt) {
    $converted = $conversionService->convert($amt, 'AED', 'BDT');
    echo "{$amt} AED = " . number_format($converted, 2) . " BDT\n";
}
echo "\n";

// Test 5: Check store currencies
echo "Test 5: Store Currency Distribution\n";
$stores = \App\Models\Store::select('currency_code')
    ->selectRaw('COUNT(*) as count')
    ->groupBy('currency_code')
    ->get();

foreach ($stores as $store) {
    echo "{$store->currency_code}: {$store->count} stores\n";
}
echo "\n";

// Test 6: Withdraw requests
echo "Test 6: Calculate Total Withdraws\n";
$withdrawRequests = WithdrawRequest::with('vendor.stores')
    ->where(['approved' => 1])
    ->get();

$withdrawsAED = 0;
$withdrawsBDT = 0;

foreach ($withdrawRequests as $withdraw) {
    $store = $withdraw->vendor?->stores?->first();
    $originalCurrency = $store?->currency_code ?? 'AED';
    $amount = $withdraw->amount ?? 0;
    
    // Convert to AED
    if ($originalCurrency === 'AED') {
        $withdrawsAED += $amount;
    } else {
        try {
            $converted = $conversionService->convert($amount, $originalCurrency, 'AED');
            $withdrawsAED += $converted;
        } catch (Exception $e) {
            $withdrawsAED += $amount;
        }
    }
    
    // Convert to BDT
    if ($originalCurrency === 'BDT') {
        $withdrawsBDT += $amount;
    } else {
        try {
            $converted = $conversionService->convert($amount, $originalCurrency, 'BDT');
            $withdrawsBDT += $converted;
        } catch (Exception $e) {
            $withdrawsBDT += $amount;
        }
    }
}

echo "Total Withdraws (AED): " . number_format($withdrawsAED, 2) . " AED\n";
echo "Total Withdraws (BDT): " . number_format($withdrawsBDT, 2) . " BDT\n";
echo "Withdraw Count: " . $withdrawRequests->count() . "\n\n";

echo "=== Test Complete ===\n";
