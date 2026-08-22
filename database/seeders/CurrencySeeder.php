<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Currency;
use Carbon\Carbon;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $currencies = [
            // Major Fiat Currencies
            ['currency_code' => 'USD', 'currency_symbol' => '$', 'country' => 'United States', 'exchange_rate' => 1.00, 'decimal_places' => 2],
            ['currency_code' => 'EUR', 'currency_symbol' => '€', 'country' => 'European Union', 'exchange_rate' => 0.8500, 'decimal_places' => 2],
            ['currency_code' => 'GBP', 'currency_symbol' => '£', 'country' => 'United Kingdom', 'exchange_rate' => 0.7300, 'decimal_places' => 2],
            ['currency_code' => 'JPY', 'currency_symbol' => '¥', 'country' => 'Japan', 'exchange_rate' => 110.0000, 'decimal_places' => 0],
            ['currency_code' => 'CAD', 'currency_symbol' => 'C$', 'country' => 'Canada', 'exchange_rate' => 1.2500, 'decimal_places' => 2],
            ['currency_code' => 'AUD', 'currency_symbol' => 'A$', 'country' => 'Australia', 'exchange_rate' => 1.3500, 'decimal_places' => 2],
            ['currency_code' => 'CHF', 'currency_symbol' => 'Fr', 'country' => 'Switzerland', 'exchange_rate' => 0.9200, 'decimal_places' => 2],
            ['currency_code' => 'CNY', 'currency_symbol' => '¥', 'country' => 'China', 'exchange_rate' => 6.4500, 'decimal_places' => 2],
            ['currency_code' => 'INR', 'currency_symbol' => '₹', 'country' => 'India', 'exchange_rate' => 92.74, 'decimal_places' => 2],
            ['currency_code' => 'BRL', 'currency_symbol' => 'R$', 'country' => 'Brazil', 'exchange_rate' => 5.2000, 'decimal_places' => 2],
            ['currency_code' => 'MXN', 'currency_symbol' => '$', 'country' => 'Mexico', 'exchange_rate' => 20.1000, 'decimal_places' => 2],
            ['currency_code' => 'KRW', 'currency_symbol' => '₩', 'country' => 'South Korea', 'exchange_rate' => 1180.0000, 'decimal_places' => 0],
            ['currency_code' => 'SGD', 'currency_symbol' => 'S$', 'country' => 'Singapore', 'exchange_rate' => 1.3500, 'decimal_places' => 2],
            ['currency_code' => 'HKD', 'currency_symbol' => 'HK$', 'country' => 'Hong Kong', 'exchange_rate' => 7.8000, 'decimal_places' => 2],
            ['currency_code' => 'NOK', 'currency_symbol' => 'kr', 'country' => 'Norway', 'exchange_rate' => 8.5000, 'decimal_places' => 2],
            ['currency_code' => 'SEK', 'currency_symbol' => 'kr', 'country' => 'Sweden', 'exchange_rate' => 8.7000, 'decimal_places' => 2],
            ['currency_code' => 'DKK', 'currency_symbol' => 'kr', 'country' => 'Denmark', 'exchange_rate' => 6.3000, 'decimal_places' => 2],
            ['currency_code' => 'PLN', 'currency_symbol' => 'zł', 'country' => 'Poland', 'exchange_rate' => 3.9000, 'decimal_places' => 2],
            ['currency_code' => 'CZK', 'currency_symbol' => 'Kč', 'country' => 'Czech Republic', 'exchange_rate' => 21.5000, 'decimal_places' => 2],
            ['currency_code' => 'HUF', 'currency_symbol' => 'Ft', 'country' => 'Hungary', 'exchange_rate' => 295.0000, 'decimal_places' => 0],
            ['currency_code' => 'RUB', 'currency_symbol' => '₽', 'country' => 'Russia', 'exchange_rate' => 73.5000, 'decimal_places' => 2],
            ['currency_code' => 'TRY', 'currency_symbol' => '₺', 'country' => 'Turkey', 'exchange_rate' => 8.5000, 'decimal_places' => 2],
            ['currency_code' => 'ZAR', 'currency_symbol' => 'R', 'country' => 'South Africa', 'exchange_rate' => 14.8000, 'decimal_places' => 2],
            ['currency_code' => 'AED', 'currency_symbol' => 'د.إ', 'country' => 'UAE', 'exchange_rate' => 3.67, 'is_default' => true, 'decimal_places' => 2],
            ['currency_code' => 'SAR', 'currency_symbol' => 'ر.س', 'country' => 'Saudi Arabia', 'exchange_rate' => 3.7500, 'decimal_places' => 2],
            ['currency_code' => 'EGP', 'currency_symbol' => 'ج.م', 'country' => 'Egypt', 'exchange_rate' => 15.7000, 'decimal_places' => 2],
            ['currency_code' => 'THB', 'currency_symbol' => '฿', 'country' => 'Thailand', 'exchange_rate' => 31.5000, 'decimal_places' => 2],
            ['currency_code' => 'MYR', 'currency_symbol' => 'RM', 'country' => 'Malaysia', 'exchange_rate' => 4.1500, 'decimal_places' => 2],
            ['currency_code' => 'IDR', 'currency_symbol' => 'Rp', 'country' => 'Indonesia', 'exchange_rate' => 14250.0000, 'decimal_places' => 0],
            ['currency_code' => 'PHP', 'currency_symbol' => '₱', 'country' => 'Philippines', 'exchange_rate' => 50.5000, 'decimal_places' => 2],
            ['currency_code' => 'VND', 'currency_symbol' => '₫', 'country' => 'Vietnam', 'exchange_rate' => 23000.0000, 'decimal_places' => 0],
            ['currency_code' => 'BDT', 'currency_symbol' => '৳', 'country' => 'Bangladesh', 'exchange_rate' => 122.43, 'decimal_places' => 2],
            ['currency_code' => 'PKR', 'currency_symbol' => '₨', 'country' => 'Pakistan', 'exchange_rate' => 278.40, 'decimal_places' => 2],
            ['currency_code' => 'LKR', 'currency_symbol' => 'Rs', 'country' => 'Sri Lanka', 'exchange_rate' => 200.0000, 'decimal_places' => 2],
            ['currency_code' => 'NZD', 'currency_symbol' => 'NZ$', 'country' => 'New Zealand', 'exchange_rate' => 1.4200, 'decimal_places' => 2],

            // Major Cryptocurrencies
            ['currency_code' => 'BTC', 'currency_symbol' => '₿', 'country' => 'Bitcoin', 'exchange_rate' => 0.000023, 'decimal_places' => 8, 'is_cryptocurrency' => true, 'crypto_network' => 'BTC', 'crypto_decimals' => 8],
            ['currency_code' => 'ETH', 'currency_symbol' => 'Ξ', 'country' => 'Ethereum', 'exchange_rate' => 0.00035, 'decimal_places' => 8, 'is_cryptocurrency' => true, 'crypto_network' => 'ETH', 'crypto_decimals' => 18],
            ['currency_code' => 'BNB', 'currency_symbol' => 'BNB', 'country' => 'Binance Coin', 'exchange_rate' => 0.0025, 'decimal_places' => 8, 'is_cryptocurrency' => true, 'crypto_network' => 'BSC', 'crypto_decimals' => 18],
            ['currency_code' => 'ADA', 'currency_symbol' => 'ADA', 'country' => 'Cardano', 'exchange_rate' => 2.5000, 'decimal_places' => 6, 'is_cryptocurrency' => true, 'crypto_network' => 'ADA', 'crypto_decimals' => 6],
            ['currency_code' => 'DOT', 'currency_symbol' => 'DOT', 'country' => 'Polkadot', 'exchange_rate' => 0.0650, 'decimal_places' => 8, 'is_cryptocurrency' => true, 'crypto_network' => 'DOT', 'crypto_decimals' => 10],
            ['currency_code' => 'USDT', 'currency_symbol' => 'USDT', 'country' => 'Tether', 'exchange_rate' => 1.0000, 'decimal_places' => 6, 'is_cryptocurrency' => true, 'crypto_network' => 'ETH', 'crypto_decimals' => 6, 'contract_address' => '0xdAC17F958D2ee523a2206206994597C13D831ec7'],
            ['currency_code' => 'USDC', 'currency_symbol' => 'USDC', 'country' => 'USD Coin', 'exchange_rate' => 1.0000, 'decimal_places' => 6, 'is_cryptocurrency' => true, 'crypto_network' => 'ETH', 'crypto_decimals' => 6],
        ];

        $defaultCode = strtoupper((string) env('DEFAULT_CURRENCY', 'AED'));
        $hasDefault = Currency::query()->where('is_default', true)->exists();

        foreach ($currencies as $currencyData) {
            $currency = Currency::query()->firstOrNew([
                'currency_code' => $currencyData['currency_code'],
            ]);

            if (! $currency->exists) {
                $currency->fill(array_merge($currencyData, [
                    'is_active' => true,
                    'is_default' => ! $hasDefault && $currencyData['currency_code'] === $defaultCode,
                    'rate_updated_at' => Carbon::now(),
                    'rate_source' => 'initial_seed',
                ]));
                $currency->save();
                $hasDefault = $hasDefault || (bool) $currency->is_default;

                continue;
            }

            // Never overwrite a live exchange rate or the operator's active/default
            // selection with static bootstrap data.
            foreach (['country', 'currency_symbol', 'decimal_places', 'is_cryptocurrency', 'crypto_network', 'crypto_decimals', 'contract_address'] as $field) {
                if (($currency->{$field} === null || $currency->{$field} === '') && array_key_exists($field, $currencyData)) {
                    $currency->{$field} = $currencyData[$field];
                }
            }
            $currency->save();
        }

        $this->command->info('✅ Currency seeder completed successfully!');
        $this->command->info('📊 Total currencies seeded: ' . count($currencies));
        $this->command->info('💰 Fiat currencies: ' . count(array_filter($currencies, fn($c) => !isset($c['is_cryptocurrency']) || !$c['is_cryptocurrency'])));
        $this->command->info('₿ Cryptocurrencies: ' . count(array_filter($currencies, fn($c) => isset($c['is_cryptocurrency']) && $c['is_cryptocurrency'])));
    }
}
