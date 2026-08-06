<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Store;
use App\Models\Country;
use Illuminate\Support\Facades\DB;

class FixStoreCurrency extends Command
{
    protected $signature = 'stores:fix-currency {store_id?}';
    protected $description = 'Fix store currency based on location or set default BD currency';

    public function handle()
    {
        $storeId = $this->argument('store_id');

        if ($storeId) {
            $stores = Store::where('id', $storeId)->get();
        } else {
            $stores = Store::all();
        }

        if ($stores->isEmpty()) {
            $this->error('No stores found.');
            return 1;
        }

        $this->info('Fixing store currencies...');
        $this->newLine();

        foreach ($stores as $store) {
            // Check if store name or address contains Bangladesh/BD indicators
            $isBD = stripos($store->name, 'BD') !== false || 
                    stripos($store->name, 'Bangladesh') !== false ||
                    stripos($store->address, 'Bangladesh') !== false ||
                    stripos($store->address, 'Dhaka') !== false ||
                    stripos($store->address, 'Gulshan') !== false;

            if ($isBD) {
                $store->country_code = 'BD';
                $store->currency_code = 'BDT';
                $store->save();
                
                $this->line("✓ Updated Store: <info>{$store->name}</info>");
                $this->line("  Set to: Bangladesh (BD) → BDT");
            } else {
                // Default to UAE if no country code
                if (!$store->country_code) {
                    $store->country_code = 'AE';
                    $store->currency_code = 'AED';
                    $store->save();
                    
                    $this->line("✓ Updated Store: <info>{$store->name}</info>");
                    $this->line("  Set to: UAE (AE) → AED (default)");
                } else {
                    // Update currency based on existing country code
                    $country = Country::where('iso2', $store->country_code)->first();
                    if ($country) {
                        $store->currency_code = $country->currency_code;
                        $store->save();
                        
                        $this->line("✓ Updated Store: <info>{$store->name}</info>");
                        $this->line("  Country: {$store->country_code} → Currency: {$country->currency_code}");
                    }
                }
            }
            $this->newLine();
        }

        $this->info('Done!');
        return 0;
    }
}
