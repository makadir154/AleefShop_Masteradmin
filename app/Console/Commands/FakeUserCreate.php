<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FakeUserCreate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fake-user';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This will create a fake user ';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('users')->truncate();
        DB::table('loyalty_point_transactions')->truncate();
        DB::table('store_coin_transactions')->truncate();
        DB::table('affiliate_links')->truncate();
        DB::table('affiliate_trackings')->truncate();
        DB::table('stores')->update([
            'coin' => 0
        ]);
        DB::table('orders')->truncate();
        DB::table('order_details')->truncate();
        DB::table('order_transactions')->truncate();
        DB::table('order_references')->truncate();
        DB::table('order_cancel_reasons')->truncate();
        DB::table('order_cancel_reasons')->truncate();

        $users = [];

        // Create first user (no referral)
        $firstUser = [
            'id' => 1,
            'f_name' => 'Tahmid',
            'l_name' => 'Ziko',
            'phone' => '1234567890',
            'email' => 'ziko@test.com',
            'password' => Hash::make('12345678'),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
            'status' => 1,
            'zone_id' => 2,
            'loyalty_point' => 0,
            'ref_code' => 'REF001',
            'ref_by' => null,
            'pro_activated_at' => Carbon::now(),
            'affiliate_requested_at' => Carbon::now(),
            'affiliate_request_approved_at' => Carbon::now()
        ];

        $users[] = $firstUser;

        // Create 14 more users with referrals
        for ($i = 2; $i <= 15; $i++) {
            // Each user is referred by the previous user
            $refBy = $i - 1;

            $firstName = fake()->firstName();
            $user = [
                'id' => $i,
                'f_name' => fake()->firstName(),
                'l_name' => fake()->lastName(),
                'phone' => '123456' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'email' => $firstName . "@test.com",
                'password' => Hash::make('12345678'),
                'created_at' => Carbon::now()->addMinutes($i),
                'updated_at' => Carbon::now()->addMinutes($i),
                'status' => 1,
                'zone_id' => 1,
                'loyalty_point' => 0,
                'ref_code' => 'REF' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'ref_by' => $refBy,
                'pro_activated_at' => Carbon::now(),
                'affiliate_requested_at' => Carbon::now(),
                'affiliate_request_approved_at' => Carbon::now()
            ];

            $users[] = $user;
        }

        // Insert all users
        DB::table('users')->insert($users);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
}