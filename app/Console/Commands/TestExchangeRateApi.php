<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestExchangeRateApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'currency:test-api {--currency=USD : Base currency to test}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the ExchangeRate-API connection and response';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $baseCurrency = $this->option('currency');
        $apiKey = config('services.exchange_rate.api_key', '80191704a84962529406574f');
        
        $this->info("Testing ExchangeRate-API with base currency: {$baseCurrency}");
        $this->info("API Key: " . substr($apiKey, 0, 8) . "...");
        
        try {
            $url = "https://v6.exchangerate-api.com/v6/{$apiKey}/latest/{$baseCurrency}";
            $this->info("Making request to: {$url}");
            
            $response = Http::timeout(15)->get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                
                $this->info("✅ API Response Status: " . $response->status());
                $this->info("✅ API Result: " . ($data['result'] ?? 'unknown'));
                
                if ($data['result'] === 'success') {
                    $this->info("✅ Base Currency: " . ($data['base_code'] ?? 'unknown'));
                    $this->info("✅ Last Updated: " . ($data['time_last_update_utc'] ?? 'unknown'));
                    $this->info("✅ Next Update: " . ($data['time_next_update_utc'] ?? 'unknown'));
                    
                    $rates = $data['conversion_rates'] ?? [];
                    $this->info("✅ Available Currencies: " . count($rates));
                    
                    // Show some sample rates
                    $sampleCurrencies = ['EUR', 'GBP', 'JPY', 'CAD', 'AUD'];
                    $this->info("\n📊 Sample Exchange Rates:");
                    foreach ($sampleCurrencies as $currency) {
                        if (isset($rates[$currency])) {
                            $this->info("   {$baseCurrency} → {$currency}: " . $rates[$currency]);
                        }
                    }
                    
                    // Show quota information if available
                    if (isset($data['quota_remaining'])) {
                        $this->info("\n📈 API Quota Remaining: " . $data['quota_remaining']);
                    }
                    
                    $this->info("\n🎉 API test completed successfully!");
                    return Command::SUCCESS;
                } else {
                    $this->error("❌ API returned error result: " . ($data['result'] ?? 'unknown'));
                    if (isset($data['error-type'])) {
                        $this->error("❌ Error Type: " . $data['error-type']);
                    }
                    return Command::FAILURE;
                }
            } else {
                $this->error("❌ HTTP Error: " . $response->status());
                $this->error("❌ Response: " . $response->body());
                return Command::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error("❌ Exception occurred:");
            $this->error("   Message: " . $e->getMessage());
            $this->error("   File: " . $e->getFile() . ":" . $e->getLine());
            return Command::FAILURE;
        }
    }
}