<?php

use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use Faker\Extension\Helper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
            
            Helpers::businessUpdateOrInsert(['key' => 'daily_coin_limit'], [
                'value' => 2000
            ]);

            Helpers::businessUpdateOrInsert(['key' => 'pro_point'], [
                'value' => 0
            ]);

            Helpers::businessUpdateOrInsert(['key' => 'pro_store_id'], [
                'value' => null
            ]);


        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
                
            BusinessSetting::query()
            ->whereIn('key',['daily_coin_limit','pro_point','pro_store_id'])
            ->delete();
            
        });
    }
};