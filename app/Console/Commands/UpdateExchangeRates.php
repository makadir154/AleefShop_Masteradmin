<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Currency;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class UpdateExchangeRates extends Command
{
    protected $signature = 'currency:update-rates {--manual : Update with manual rates}';
    protected $description = 'Update currency exchange rates from live API or manual input';

    public function handle()
    {
        if ($this->option('manual')) {
            return $this->updateManualRates();
        }

        return $this->updateFromAPI();
    }

    /**
     * Update rates from live API
     */
    protected function updateFromAPI()
    {
        $this->info('Fetching live exchange rates...');

        try {
            // Using ExchangeRate-API (free tier)
            $response = Http::get('https://api.exchangerate-api.com/v4/latest/AED');

            if (!$response->successful()) {
                $this->error('Failed to fetch exchange rates from API');
                return 1;
            }

            $data = $response->json();
            $rates = $data['rates'] ?? [];

            if (empty($rates)) {
                $this->error('No rates found in API response');
                return 1;
            }

            $this->info('Updating exchange rates...');
            $updated = 0;

            foreach ($rates as $code => $rate) {
                $currency = Currency::where('currency_code', $code)->first();
                
                if ($currency) {
                    $oldRate = $currency->exchange_rate;
                    $currency->exchange_rate = $rate;
                    $currency->rate_updated_at = now();
                    $currency->rate_source = 'exchangerate-api';
                    $currency->save();

                    $change = (($rate - $oldRate) / $oldRate) * 100;
                    $this->line("✓ {$code}: {$oldRate} → {$rate} (" . number_format($change, 2) . "%)");
                    $updated++;
                }
            }

            $this->newLine();
            $this->info("✅ Successfully updated {$updated} exchange rates");
            $this->info("Last updated: " . now()->toDateTimeString());

            return 0;

        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Update rates manually with current real rates
     */
    protected function updateManualRates()
    {
        $this->info('Updating with current real exchange rates (as of Feb 2026)...');

        // Real exchange rates as of February 2026
        $realRates = [
            'AED' => 1.0000,      // Base currency
            'BDT' => 33.20,       // Bangladesh Taka (REAL RATE)
            'PKR' => 76.50,       // Pakistani Rupee
            'USD' => 0.2722,      // US Dollar
            'EUR' => 0.2520,      // Euro
            'GBP' => 0.2165,      // British Pound
            'SAR' => 1.0208,      // Saudi Riyal
            'INR' => 22.65,       // Indian Rupee
            'JPY' => 40.85,       // Japanese Yen
            'CNY' => 1.9650,      // Chinese Yuan
            'CAD' => 0.3785,      // Canadian Dollar
            'AUD' => 0.4285,      // Australian Dollar
        ];

        $updated = 0;

        foreach ($realRates as $code => $rate) {
            $currency = Currency::where('currency_code', $code)->first();
            
            if ($currency) {
                $oldRate = $currency->exchange_rate;
                $currency->exchange_rate = $rate;
                $currency->rate_updated_at = now();
                $currency->rate_source = 'manual';
                $currency->save();

                $change = $oldRate > 0 ? (($rate - $oldRate) / $oldRate) * 100 : 0;
                $this->line("✓ {$code}: {$oldRate} → {$rate} (" . number_format($change, 2) . "%)");
                $updated++;
            }
        }

        $this->newLine();
        $this->info("✅ Successfully updated {$updated} exchange rates with real values");
        $this->info("Last updated: " . now()->toDateTimeString());

        return 0;
    }
}
