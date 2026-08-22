<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Item;

class FoodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('FoodSeeder skipped outside local/testing.');

            return;
        }

        Item::factory()
            ->count(min(10000, max(0, (int) env('DEMO_ITEM_COUNT', 100))))
            ->create();
    }
}
