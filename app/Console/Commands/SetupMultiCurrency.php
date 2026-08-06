<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Currency;
use App\Models\BusinessSetting;
use App\Services\CurrencyService;

class SetupMultiCurrency extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'currency:setup {--default=USD : Default currency code}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup multi-currency system with common currencies';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $defaultCurrency = strtoupper($this->option('default'));
        
        $this->info('🚀 Setting up Multi-Currency System...');
        $this->newLine();
        
        // Common currencies to add
        $commonCurrencies = [
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'country' => 'United States'],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'country' => 'European Union'],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'country' => 'United Kingdom'],
            ['code' => 'JPY', 'name' => 'Japanese Yen', 'symbol' => '¥', 'country' => 'Japan'],
            ['code' => 'CAD', 'name' => 'Canadian Dollar', 'symbol' => 'C$', 'country' => 'Canada'],
            ['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$', 'country' => 'Australia'],
            ['code' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF', 'country' => 'Switzerland'],
            ['code' => 'CNY', 'name' => 'Chinese Yuan', 'symbol' => '¥', 'country' => 'China'],
            ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'country' => 'India'],
            ['code' => 'BRL', 'name' => 'Brazilian Real', 'symbol' => 'R$', 'country' => 'Brazil'],
        ];
        
        $this->info('1. Creating common currencies...');
        
        $createdCount = 0;
        foreach ($commonCurrencies as $currencyData) {
            $existing = Currency::where('currency_code', $currencyData['code'])->first();
            
            if (!$existing) {
                Currency::create([
                    'country' => $currencyData['country'],
                    'currency_code' => $currencyData['code'],
                    'currency_symbol' => $currencyData['symbol'],
                    'exchange_rate' => 1.0, // Will be updated from API
                    'is_active' => true,
                    'is_default' => $currencyData['code'] === $defaultCurrency,
                    'decimal_places' => $currencyData['code'] === 'JPY' ? 0 : 2,
                    'rate_source' => 'initial_setup'
                ]);
                
                $this->info("   ✅ Created {$currencyData['code']} - {$currencyData['name']}");
                $createdCount++;
            } else {
                $this->info("   ⏭️  {$currencyData['code']} already exists");
                
                // Update default currency if needed
                if ($currencyData['code'] === $defaultCurrency && !$existing->is_default) {
                    // Remove default from all currencies
                    Currency::where('is_default', true)->update(['is_default' => false]);
                    
                    // Set new default
                    $existing->update(['is_default' => true]);
                    $this->info("   ✅ Set {$currencyData['code']} as default currency");
                }
            }
        }
        
        $this->info("   📊 Created {$createdCount} new currencies");
        $this->newLine();
        
        // Update business setting for default currency
        $this->info('2. Updating business settings...');
        $businessSetting = BusinessSetting::where('key', 'currency')->first();
        if ($businessSetting) {
            $businessSetting->update(['value' => $defaultCurrency]);
            $this->info("   ✅ Set default currency to {$defaultCurrency}");
        }
        
        // Test API connection
        $this->info('3. Testing ExchangeRate-API connection...');
        $this->call('currency:test-api', ['--currency' => $defaultCurrency]);
        
        // Update exchange rates
        $this->info('4. Updating exchange rates...');
        $success = CurrencyService::updateExchangeRates(true);
        
        if ($success) {
            $this->info('   ✅ Exchange rates updated successfully');
        } else {
            $this->warn('   ⚠️  Failed to update exchange rates. Check logs for details.');
        }
        
        // Clear cache
        CurrencyService::clearCache();
        $this->info('   ✅ Cache cleared');
        
        $this->newLine();
        $this->info('🎉 Multi-Currency setup completed!');
        $this->newLine();
        
        // Show summary
        $activeCurrencies = Currency::active()->count();
        $defaultCurrencyObj = Currency::default()->first();
        
        $this->info('📋 Summary:');
        $this->info("   • Active Currencies: {$activeCurrencies}");
        $this->info("   • Default Currency: {$defaultCurrencyObj->currency_code} ({$defaultCurrencyObj->currency_symbol})");
        $this->info("   • Exchange Rate Source: ExchangeRate-API v6");
        
        $this->newLine();
        $this->info('💡 Next steps:');
        $this->info('   • Visit admin panel to manage currencies');
        $this->info('   • Enable/disable specific currencies as needed');
        $this->info('   • Set up automatic exchange rate updates (already configured)');
        $this->info('   • Test the frontend currency selector');
        
        return Command::SUCCESS;
    }
}