<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run(): void
    {
        // Reference seeders are idempotent. AdminSeeder deliberately requires
        // explicit ADMIN_EMAIL and ADMIN_PASSWORD values.
        $this->call([
            CountrySeeder::class,
            CurrencySeeder::class,
            AdminSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(UserSeeder::class);
        }
    }
}
