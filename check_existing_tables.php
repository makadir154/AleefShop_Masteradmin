<?php

/**
 * Check existing states and cities table structure
 * Run: php check_existing_tables.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

echo "=== Checking Existing Tables ===\n\n";

// Check states table
echo "1. STATES TABLE:\n";
if (Schema::hasTable('states')) {
    echo "   ✅ Table exists\n";
    
    // Get columns
    $columns = DB::select("DESCRIBE states");
    echo "\n   Columns:\n";
    foreach ($columns as $column) {
        echo "   - {$column->Field} ({$column->Type}) " . 
             ($column->Null === 'YES' ? 'NULL' : 'NOT NULL') . 
             ($column->Key ? " [{$column->Key}]" : '') . "\n";
    }
    
    // Get sample data
    $count = DB::table('states')->count();
    echo "\n   Total records: {$count}\n";
    
    if ($count > 0) {
        echo "\n   Sample data (first 5):\n";
        $samples = DB::table('states')->limit(5)->get();
        foreach ($samples as $sample) {
            echo "   - ID: {$sample->id}, Name: {$sample->name}";
            if (isset($sample->country_id)) echo ", Country ID: {$sample->country_id}";
            if (isset($sample->country_code)) echo ", Country Code: {$sample->country_code}";
            echo "\n";
        }
    }
} else {
    echo "   ❌ Table does NOT exist\n";
}

// Check cities table
echo "\n2. CITIES TABLE:\n";
if (Schema::hasTable('cities')) {
    echo "   ✅ Table exists\n";
    
    // Get columns
    $columns = DB::select("DESCRIBE cities");
    echo "\n   Columns:\n";
    foreach ($columns as $column) {
        echo "   - {$column->Field} ({$column->Type}) " . 
             ($column->Null === 'YES' ? 'NULL' : 'NOT NULL') . 
             ($column->Key ? " [{$column->Key}]" : '') . "\n";
    }
    
    // Get sample data
    $count = DB::table('cities')->count();
    echo "\n   Total records: {$count}\n";
    
    if ($count > 0) {
        echo "\n   Sample data (first 5):\n";
        $samples = DB::table('cities')->limit(5)->get();
        foreach ($samples as $sample) {
            echo "   - ID: {$sample->id}, Name: {$sample->name}";
            if (isset($sample->state_id)) echo ", State ID: {$sample->state_id}";
            if (isset($sample->country_id)) echo ", Country ID: {$sample->country_id}";
            echo "\n";
        }
    }
} else {
    echo "   ❌ Table does NOT exist\n";
}

// Check zones table columns
echo "\n3. ZONES TABLE (checking for new columns):\n";
if (Schema::hasTable('zones')) {
    echo "   ✅ Table exists\n\n";
    
    $neededColumns = ['state_id', 'city_id', 'currency_code', 'currency_symbol'];
    echo "   Checking required columns:\n";
    foreach ($neededColumns as $column) {
        echo "   - {$column}: ";
        if (Schema::hasColumn('zones', $column)) {
            echo "✅ EXISTS\n";
        } else {
            echo "❌ MISSING\n";
        }
    }
} else {
    echo "   ❌ Table does NOT exist\n";
}

echo "\n=== Summary ===\n";
$statesExists = Schema::hasTable('states');
$citiesExists = Schema::hasTable('cities');

if ($statesExists) {
    echo "✅ States table already exists - Skip create_states migration\n";
} else {
    echo "❌ States table missing - Need to create\n";
}

if ($citiesExists) {
    echo "✅ Cities table already exists - Skip create_cities migration\n";
} else {
    echo "❌ Cities table missing - Need to create\n";
}

// Check what migrations are needed
echo "\n=== Required Migrations ===\n";
$migrationsNeeded = [];

if (!$citiesExists) {
    $migrationsNeeded[] = "create_cities_table.php";
}

if (!Schema::hasColumn('zones', 'state_id') || 
    !Schema::hasColumn('zones', 'city_id') || 
    !Schema::hasColumn('zones', 'currency_code') || 
    !Schema::hasColumn('zones', 'currency_symbol')) {
    $migrationsNeeded[] = "add_state_city_currency_to_zones_table.php";
}

if (empty($migrationsNeeded)) {
    echo "✅ No migrations needed! All tables and columns exist.\n";
} else {
    echo "Run these migrations:\n";
    foreach ($migrationsNeeded as $migration) {
        echo "   - {$migration}\n";
    }
    echo "\nCommand: php artisan migrate\n";
}

echo "\n=== Check Complete ===\n";
