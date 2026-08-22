<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_orders') && ! Schema::hasColumn('restaurant_orders', 'online_order_id')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->unsignedBigInteger('online_order_id')->nullable()->after('order_no');
                $table->index(['store_id', 'online_order_id'], 'restaurant_orders_store_online_order_index');
            });
        }

        // Keep the conversion idempotent. A single storefront order may only become
        // one Restaurant POS order. MySQL/MariaDB allow multiple NULLs in a UNIQUE index.
        if (Schema::hasTable('restaurant_orders') && Schema::hasColumn('restaurant_orders', 'online_order_id')) {
            try {
                $duplicates = DB::table('restaurant_orders')
                    ->select('online_order_id')
                    ->whereNotNull('online_order_id')
                    ->groupBy('online_order_id')
                    ->havingRaw('COUNT(*) > 1')
                    ->exists();
                if (! $duplicates) {
                    DB::statement('ALTER TABLE `restaurant_orders` ADD UNIQUE KEY `restaurant_orders_online_order_id_unique` (`online_order_id`)');
                }
            } catch (\Throwable $e) {
                // Safe on databases where the key already exists or ALTER syntax differs.
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('restaurant_orders') && Schema::hasColumn('restaurant_orders', 'online_order_id')) {
            try { DB::statement('ALTER TABLE `restaurant_orders` DROP INDEX `restaurant_orders_online_order_id_unique`'); } catch (\Throwable $e) {}
            try { DB::statement('ALTER TABLE `restaurant_orders` DROP INDEX `restaurant_orders_store_online_order_index`'); } catch (\Throwable $e) {}
            Schema::table('restaurant_orders', fn (Blueprint $table) => $table->dropColumn('online_order_id'));
        }
    }
};
