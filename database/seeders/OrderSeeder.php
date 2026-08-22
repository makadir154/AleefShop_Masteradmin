<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Order;
use App\Models\OrderDetail;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('OrderSeeder skipped outside local/testing.');

            return;
        }

        Order::factory()
            ->count(min(10000, max(0, (int) env('DEMO_ORDER_COUNT', 100))))
            ->create();
    }
}
