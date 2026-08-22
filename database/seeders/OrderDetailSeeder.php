<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OrderDetail;

class OrderDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('OrderDetailSeeder skipped outside local/testing.');

            return;
        }

        OrderDetail::factory()
            ->count(min(10000, max(0, (int) env('DEMO_ORDER_DETAIL_COUNT', 200))))
            ->create();
    }
}
