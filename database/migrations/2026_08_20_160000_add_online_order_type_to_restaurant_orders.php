<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_orders') || ! Schema::hasColumn('restaurant_orders', 'order_type')) {
            return;
        }

        // A VARCHAR avoids another blocking schema migration when a new channel is added.
        DB::statement("ALTER TABLE `restaurant_orders` MODIFY `order_type` VARCHAR(30) NOT NULL DEFAULT 'dine_in'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('restaurant_orders') || ! Schema::hasColumn('restaurant_orders', 'order_type')) {
            return;
        }

        DB::table('restaurant_orders')->where('order_type', 'online_order')->update(['order_type' => 'delivery']);
        DB::statement("ALTER TABLE `restaurant_orders` MODIFY `order_type` ENUM('dine_in','takeaway','delivery') NOT NULL DEFAULT 'dine_in'");
    }
};
