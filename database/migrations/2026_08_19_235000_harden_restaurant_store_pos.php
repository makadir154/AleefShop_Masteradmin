<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

        if (Schema::hasTable('restaurant_tables')) {
            $oldIndex = collect(DB::select("SHOW INDEX FROM restaurant_tables WHERE Key_name = 'restaurant_tables_name_floor_unique'"));
            if ($oldIndex->isNotEmpty()) {
                DB::statement('ALTER TABLE restaurant_tables DROP INDEX restaurant_tables_name_floor_unique');
            }

            $newIndex = collect(DB::select("SHOW INDEX FROM restaurant_tables WHERE Key_name = 'restaurant_tables_store_name_floor_unique'"));
            if ($newIndex->isEmpty()) {
                Schema::table('restaurant_tables', function (Blueprint $table) {
                    $table->unique(['store_id', 'name', 'floor'], 'restaurant_tables_store_name_floor_unique');
                });
            }
        }
        if (Schema::hasTable('restaurant_orders') && ! Schema::hasColumn('restaurant_orders', 'stock_posted_at')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->timestamp('stock_posted_at')->nullable()->after('paid_at');
            });

            // Existing paid restaurant orders pre-date the inventory-posting integration.
            // Mark them as already reconciled so deploying this migration never deducts
            // historical stock unexpectedly. New paid orders are posted exactly once.
            DB::table('restaurant_orders')
                ->where('status', 'paid')
                ->whereNull('stock_posted_at')
                ->update(['stock_posted_at' => DB::raw('COALESCE(paid_at, updated_at, created_at)')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('restaurant_tables')) {
            $newIndex = collect(DB::select("SHOW INDEX FROM restaurant_tables WHERE Key_name = 'restaurant_tables_store_name_floor_unique'"));
            if ($newIndex->isNotEmpty()) {
                DB::statement('ALTER TABLE restaurant_tables DROP INDEX restaurant_tables_store_name_floor_unique');
            }
            $oldIndex = collect(DB::select("SHOW INDEX FROM restaurant_tables WHERE Key_name = 'restaurant_tables_name_floor_unique'"));
            if ($oldIndex->isEmpty()) {
                Schema::table('restaurant_tables', function (Blueprint $table) {
                    $table->unique(['name', 'floor'], 'restaurant_tables_name_floor_unique');
                });
            }
        }

        if (Schema::hasTable('restaurant_orders') && Schema::hasColumn('restaurant_orders', 'stock_posted_at')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->dropColumn('stock_posted_at');
            });
        }
    }
};
