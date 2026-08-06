<?php

/**
 * Check if migrations are needed for Zone Cascading Dropdowns
 * Run: php check_migration_status.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Schema;

echo "=== Checking Migration Status ===\n\n";

// Check if states table exists
echo "1. Checking 'states' table... ";
if (Schema::hasTable('states')) {
    echo "✅ EXISTS\n";
    $count = DB::table('states')->count();
    echo "   - Records: {$count}\n";
} else {
    echo "❌ DOES NOT EXIST - Migration needed!\n";
}

// Check if cities table exists
echo "\n2. Checking 'cities' table... ";
if (Schema::hasTable('cities')) {
    echo "✅ EXISTS\n";
    $count = DB::table('cities')->count();
    echo "   - Records: {$count}\n";
} else {
    echo "❌ DOES NOT EXIST - Migration needed!\n";
}

// Check if zones table has new columns
echo "\n3. Checking 'zones' table columns...\n";
if (Schema::hasTable('zones')) {
    echo "   - zones table: ✅ EXISTS\n";
    
    $columns = ['state_id', 'city_id', 'currency_code', 'currency_symbol'];
    foreach ($columns as $column) {
        echo "   - {$column}: ";
        if (Schema::hasColumn('zones', $column)) {
            echo "✅ EXISTS\n";
        } else {
            echo "❌ MISSING - Migration needed!\n";
        }
    }
} else {
    echo "   ❌ zones table doesn't exist!\n";
}

// Summary
echo "\n=== Summary ===\n";
$statesExists = Schema::hasTable('states');
$citiesExists = Schema::hasTable('cities');
$stateIdExists = Schema::hasColumn('zones', 'state_id');
$cityIdExists = Schema::hasColumn('zones', 'city_id');
$currencyCodeExists = Schema::hasColumn('zones', 'currency_code');
$currencySymbolExists = Schema::hasColumn('zones', 'currency_symbol');

if ($statesExists && $citiesExists && $stateIdExists && $cityIdExists && $currencyCodeExists && $currencySymbolExists) {
    echo "✅ All migrations are complete!\n";
    echo "✅ Cascading dropdowns feature is ready to use.\n";
} else {
    echo "❌ Migrations are REQUIRED!\n\n";
    echo "Run this command to migrate:\n";
    echo "   php artisan migrate\n\n";
    
    echo "Missing:\n";
    if (!$statesExists) echo "   - states table\n";
    if (!$citiesExists) echo "   - cities table\n";
    if (!$stateIdExists) echo "   - zones.state_id column\n";
    if (!$cityIdExists) echo "   - zones.city_id column\n";
    if (!$currencyCodeExists) echo "   - zones.currency_code column\n";
    if (!$currencySymbolExists) echo "   - zones.currency_symbol column\n";
}

echo "\n=== Check Complete ===\n";
