<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Zone Filtering ===\n\n";

// Test 1: Check zones table structure
echo "1. Sample zones with country field:\n";
$zones = \App\Models\Zone::select('id', 'name', 'country')->limit(5)->get();
foreach ($zones as $zone) {
    echo "   Zone ID: {$zone->id}, Name: {$zone->name}, Country: {$zone->country}\n";
}

// Test 2: Check countries
echo "\n2. Countries in database:\n";
$countries = \App\Models\Country::select('id', 'name', 'iso2')->get();
foreach ($countries as $country) {
    echo "   Country ID: {$country->id}, Name: {$country->name}, ISO2: {$country->iso2}\n";
}

// Test 3: Test the relationship
echo "\n3. Test zone with country relationship:\n";
$zoneWithCountry = \App\Models\Zone::with('countryRelation')->first();
if ($zoneWithCountry) {
    echo "   Zone: {$zoneWithCountry->name}\n";
    echo "   Country field value: {$zoneWithCountry->country}\n";
    if ($zoneWithCountry->countryRelation) {
        echo "   Related Country: {$zoneWithCountry->countryRelation->name} ({$zoneWithCountry->countryRelation->iso2})\n";
    } else {
        echo "   Related Country: NULL (relationship not working)\n";
    }
}

// Test 4: Test filtering by India (IN)
echo "\n4. Test filtering zones by India (IN):\n";
$indianZones = \App\Models\Zone::byCountry('IN')->select('id', 'name', 'country')->get();
echo "   Found {$indianZones->count()} zones for India\n";
foreach ($indianZones as $zone) {
    echo "   - Zone ID: {$zone->id}, Name: {$zone->name}, Country: {$zone->country}\n";
}

// Test 5: Test the raw query
echo "\n5. Test raw query to understand the issue:\n";
$query = \App\Models\Zone::byCountry('IN')->toSql();
echo "   SQL: {$query}\n";

echo "\n=== Test Complete ===\n";
