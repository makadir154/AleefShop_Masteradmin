<?php

/**
 * Quick script to update store currency codes based on their country codes
 * Run this from the admin directory: C:\xampp\php\php update-store-currencies.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Store;
use App\Models\Country;

echo "Starting to update store currencies...\n\n";

$stores = Store::whereNotNull('country_code')->get();

$updated = 0;
$skipped = 0;

foreach ($stores as $store) {
    // Get the country information
    $country = Country::where('iso2', $store->country_code)
                     ->orWhere('iso3', $store->country_code)
                     ->first();
    
    if ($country && $country->currency_code) {
        $oldCurrency = $store->currency_code;
        $store->currency_code = $country->currency_code;
        $store->save();
        
        echo "✓ Updated Store: {$store->name}\n";
        echo "  Country: {$store->country_code} → Currency: {$oldCurrency} → {$country->currency_code}\n\n";
        $updated++;
    } else {
        echo "✗ Skipped Store: {$store->name} (Country: {$store->country_code} - No matching country found)\n\n";
        $skipped++;
    }
}

echo "\n========================================\n";
echo "Summary:\n";
echo "✓ Updated: {$updated} stores\n";
echo "✗ Skipped: {$skipped} stores\n";
echo "========================================\n";
