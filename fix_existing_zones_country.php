<?php

/**
 * Script to fix existing zones with NULL country
 * Run this once to assign default country to existing zones
 * 
 * Usage: php fix_existing_zones_country.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Fixing Existing Zones with NULL Country ===\n\n";

// Get default country
$defaultCountry = \App\Models\Country::where('is_default', true)->first();

if (!$defaultCountry) {
    echo "❌ No default country found. Please set a default country first.\n";
    echo "   You can do this by running:\n";
    echo "   UPDATE countries SET is_default = 1 WHERE iso2 = 'AE' LIMIT 1;\n\n";
    exit(1);
}

echo "✓ Default Country: {$defaultCountry->name} ({$defaultCountry->iso2})\n\n";

// Find zones with NULL country
$zonesWithoutCountry = \App\Models\Zone::whereNull('country')->get();

if ($zonesWithoutCountry->isEmpty()) {
    echo "✓ All zones already have country assigned. Nothing to fix!\n\n";
    exit(0);
}

echo "Found {$zonesWithoutCountry->count()} zones without country:\n";
foreach ($zonesWithoutCountry as $zone) {
    echo "  - Zone ID: {$zone->id}, Name: {$zone->name}\n";
}

echo "\nAssigning default country to these zones...\n";

// Update zones
$updated = \App\Models\Zone::whereNull('country')->update(['country' => $defaultCountry->id]);

echo "✓ Updated {$updated} zones with country: {$defaultCountry->name}\n\n";

// Verify
$remainingNull = \App\Models\Zone::whereNull('country')->count();
if ($remainingNull > 0) {
    echo "⚠️  Warning: {$remainingNull} zones still have NULL country\n";
} else {
    echo "✓ Success! All zones now have country assigned.\n";
}

echo "\n=== Fix Complete ===\n";
