<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Zone Cascading Dropdown APIs ===\n\n";

// Test 1: Check if Country model has active scope
echo "1. Testing Country::active() method:\n";
try {
    $countries = \App\Models\Country::active()->orderBy('name')->get();
    echo "   ✓ Found " . $countries->count() . " active countries\n";
    if ($countries->count() > 0) {
        $firstCountry = $countries->first();
        echo "   First country: {$firstCountry->name} (ID: {$firstCountry->id})\n";
    }
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 2: Check if State model exists and has data
echo "\n2. Testing State model:\n";
try {
    $states = \App\Models\State::where('is_active', true)->get();
    echo "   ✓ Found " . $states->count() . " active states\n";
    if ($states->count() > 0) {
        $firstState = $states->first();
        echo "   First state: {$firstState->name} (ID: {$firstState->id}, Country ID: {$firstState->country_id})\n";
    }
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 3: Check if City model exists and has data
echo "\n3. Testing City model:\n";
try {
    $cities = \App\Models\City::where('is_active', true)->get();
    echo "   ✓ Found " . $cities->count() . " active cities\n";
    if ($cities->count() > 0) {
        $firstCity = $cities->first();
        echo "   First city: {$firstCity->name} (ID: {$firstCity->id}, State ID: {$firstCity->state_id})\n";
    }
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 4: Test getStatesByCountry logic
echo "\n4. Testing getStatesByCountry logic:\n";
try {
    $country = \App\Models\Country::active()->first();
    if ($country) {
        $states = \App\Models\State::where('country_id', $country->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        echo "   ✓ Country: {$country->name} (ID: {$country->id})\n";
        echo "   ✓ Found " . $states->count() . " states for this country\n";
        foreach ($states->take(3) as $state) {
            echo "      - {$state->name}\n";
        }
    }
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 5: Test getCitiesByState logic
echo "\n5. Testing getCitiesByState logic:\n";
try {
    $state = \App\Models\State::where('is_active', true)->first();
    if ($state) {
        $cities = \App\Models\City::where('state_id', $state->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        echo "   ✓ State: {$state->name} (ID: {$state->id})\n";
        echo "   ✓ Found " . $cities->count() . " cities for this state\n";
        foreach ($cities->take(3) as $city) {
            echo "      - {$city->name}\n";
        }
    }
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
