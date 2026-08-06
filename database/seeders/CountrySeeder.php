<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Country;

class CountrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $countries = [
            [
                'name' => 'United Arab Emirates',
                'iso2' => 'AE',
                'iso3' => 'ARE',
                'phone_code' => '971',
                'region' => 'Asia',
                'subregion' => 'Western Asia',
                'status' => 1,
                'currency_code' => 'AED',
                'currency_symbol' => 'د.إ',
                'flag_url' => 'https://flagcdn.com/w320/ae.png',
                'is_default' => true,
                'is_active' => true
            ],
            [
                'name' => 'Pakistan',
                'iso2' => 'PK',
                'iso3' => 'PAK',
                'phone_code' => '92',
                'region' => 'Asia',
                'subregion' => 'Southern Asia',
                'status' => 1,
                'currency_code' => 'PKR',
                'currency_symbol' => '₨',
                'flag_url' => 'https://flagcdn.com/w320/pk.png',
                'is_default' => false,
                'is_active' => true
            ],
            [
                'name' => 'Bangladesh',
                'iso2' => 'BD',
                'iso3' => 'BGD',
                'phone_code' => '880',
                'region' => 'Asia',
                'subregion' => 'Southern Asia',
                'status' => 1,
                'currency_code' => 'BDT',
                'currency_symbol' => '৳',
                'flag_url' => 'https://flagcdn.com/w320/bd.png',
                'is_default' => false,
                'is_active' => true
            ],
            [
                'name' => 'United States',
                'iso2' => 'US',
                'iso3' => 'USA',
                'phone_code' => '1',
                'region' => 'Americas',
                'subregion' => 'Northern America',
                'status' => 1,
                'currency_code' => 'USD',
                'currency_symbol' => '$',
                'flag_url' => 'https://flagcdn.com/w320/us.png',
                'is_default' => false,
                'is_active' => true
            ]
        ];

        foreach ($countries as $countryData) {
            Country::updateOrCreate(
                ['iso2' => $countryData['iso2']],
                $countryData
            );
        }

        $this->command->info('✅ Country seeder completed successfully!');
        $this->command->info('📊 Total countries seeded: ' . count($countries));
    }
}
