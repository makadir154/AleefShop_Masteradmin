<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Update exchange rates to use USD as base currency (1 USD = X currency)
     * This fixes the mixup between BDT and INR currencies
     *
     * @return void
     */
    public function up()
    {
        // Update exchange rates to use USD as base currency
        // All rates represent: 1 USD = X currency
        
        $updates = [
            // Base currency
            'USD' => 1.00,      // 1 USD = 1 USD (base)
            
            // Major currencies used in the system
            'AED' => 3.67,      // 1 USD = 3.67 AED (UAE Dirham) - was 1.00
            'BDT' => 122.43,    // 1 USD = 122.43 BDT (Bangladesh Taka) - was 85.00
            'INR' => 92.74,     // 1 USD = 92.74 INR (Indian Rupee) - was 74.50
            'PKR' => 278.40,    // 1 USD = 278.40 PKR (Pakistan Rupee) - was 170.00
        ];
        
        foreach ($updates as $currencyCode => $exchangeRate) {
            DB::table('currencies')
                ->where('currency_code', $currencyCode)
                ->update([
                    'exchange_rate' => $exchangeRate,
                    'rate_updated_at' => now(),
                    'rate_source' => 'migration_usd_base',
                    'updated_at' => now()
                ]);
        }
        
        // Log the update
        \Log::info('Currency exchange rates updated to USD base', [
            'updated_currencies' => array_keys($updates),
            'timestamp' => now()
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Revert to old rates (AED as base)
        $reverts = [
            'USD' => 3.67,
            'AED' => 1.00,
            'BDT' => 85.00,
            'INR' => 74.50,
            'PKR' => 170.00,
        ];
        
        foreach ($reverts as $currencyCode => $exchangeRate) {
            DB::table('currencies')
                ->where('currency_code', $currencyCode)
                ->update([
                    'exchange_rate' => $exchangeRate,
                    'rate_updated_at' => now(),
                    'rate_source' => 'migration_rollback',
                    'updated_at' => now()
                ]);
        }
    }
};
