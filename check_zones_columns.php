<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Checking Zones Table Structure ===\n\n";

try {
    $columns = \Schema::getColumnListing('zones');
    
    echo "Zones table columns:\n";
    foreach ($columns as $column) {
        echo "  - $column\n";
    }
    
    echo "\n=== Checking for state/city related columns ===\n";
    $stateColumns = array_filter($columns, function($col) {
        return stripos($col, 'state') !== false;
    });
    
    $cityColumns = array_filter($columns, function($col) {
        return stripos($col, 'city') !== false;
    });
    
    $countryColumns = array_filter($columns, function($col) {
        return stripos($col, 'country') !== false;
    });
    
    echo "\nCountry-related columns: " . (count($countryColumns) > 0 ? implode(', ', $countryColumns) : 'NONE') . "\n";
    echo "State-related columns: " . (count($stateColumns) > 0 ? implode(', ', $stateColumns) : 'NONE') . "\n";
    echo "City-related columns: " . (count($cityColumns) > 0 ? implode(', ', $cityColumns) : 'NONE') . "\n";
    
    echo "\n=== Checking States Table ===\n";
    if (\Schema::hasTable('states')) {
        $stateColumns = \Schema::getColumnListing('states');
        echo "States table EXISTS with columns:\n";
        foreach ($stateColumns as $col) {
            echo "  - $col\n";
        }
    } else {
        echo "States table DOES NOT EXIST\n";
    }
    
    echo "\n=== Checking Cities Table ===\n";
    if (\Schema::hasTable('cities')) {
        $cityTableColumns = \Schema::getColumnListing('cities');
        echo "Cities table EXISTS with columns:\n";
        foreach ($cityTableColumns as $col) {
            echo "  - $col\n";
        }
    } else {
        echo "Cities table DOES NOT EXIST\n";
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
