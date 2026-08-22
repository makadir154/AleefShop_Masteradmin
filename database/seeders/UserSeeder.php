<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('UserSeeder skipped outside local/testing.');

            return;
        }

        $count = min(5000, max(0, (int) env('DEMO_USER_COUNT', 50)));

        User::factory()
            ->count($count)
            ->create();
    }
}
