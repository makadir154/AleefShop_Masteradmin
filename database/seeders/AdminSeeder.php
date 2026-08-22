<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $email = trim((string) env('ADMIN_EMAIL'));
        $password = (string) env('ADMIN_PASSWORD');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set a valid ADMIN_EMAIL before running AdminSeeder.');
        }

        if (strlen($password) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD must contain at least 12 characters.');
        }

        $values = [
            'f_name' => trim((string) env('ADMIN_FIRST_NAME', 'Master')),
            'l_name' => trim((string) env('ADMIN_LAST_NAME', 'Admin')),
            'phone' => env('ADMIN_PHONE') ?: null,
            'image' => 'def.png',
            'password' => Hash::make($password),
            'role_id' => max(1, (int) env('ADMIN_ROLE_ID', 1)),
            'is_logged_in' => 0,
            'remember_token' => Str::random(60),
            'updated_at' => now(),
        ];

        if (DB::table('admins')->where('email', $email)->exists()) {
            DB::table('admins')->where('email', $email)->update($values);
        } else {
            DB::table('admins')->insert(array_merge($values, [
                'email' => $email,
                'created_at' => now(),
            ]));
        }
    }
}
