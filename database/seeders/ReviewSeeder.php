<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Review;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('ReviewSeeder skipped outside local/testing.');

            return;
        }

        Review::factory()
            ->count(min(20000, max(0, (int) env('DEMO_REVIEW_COUNT', 50))))
            ->create();
    }
}
