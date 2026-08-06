<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Store;
use App\Models\Country;

class UpdateStoreCurrencies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stores:update-currencies';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update store currency codes based on their country codes';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting to update store currencies...');
        $this->newLine();

        $stores = Store::whereNotNull('country_code')->get();

        if ($stores->isEmpty()) {
            $this->warn('No stores found with country codes.');
            return 0;
        }

        $updated = 0;
        $skipped = 0;

        foreach ($stores as $store) {
            // Get the country information
            $country = Country::where('iso2', $store->country_code)
                             ->orWhere('iso3', $store->country_code)
                             ->first();
            
            if ($country && $country->currency_code) {
                $oldCurrency = $store->currency_code ?? 'NULL';
                $store->currency_code = $country->currency_code;
                $store->save();
                
                $this->line("✓ Updated Store: <info>{$store->name}</info>");
                $this->line("  Country: {$store->country_code} → Currency: {$oldCurrency} → <comment>{$country->currency_code}</comment>");
                $this->newLine();
                $updated++;
            } else {
                $this->line("✗ Skipped Store: <error>{$store->name}</error> (Country: {$store->country_code} - No matching country found)");
                $this->newLine();
                $skipped++;
            }
        }

        $this->newLine();
        $this->info('========================================');
        $this->info('Summary:');
        $this->info("✓ Updated: {$updated} stores");
        $this->info("✗ Skipped: {$skipped} stores");
        $this->info('========================================');

        return 0;
    }
}
