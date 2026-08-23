<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_settings')) {
            Schema::table('restaurant_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('restaurant_settings', 'store_id')) {
                    $table->unsignedBigInteger('store_id')->nullable()->after('id')->index();
                }
                if (! Schema::hasColumn('restaurant_settings', 'kitchen_screen_enabled')) {
                    $table->boolean('kitchen_screen_enabled')->default(true)->after('logo_path');
                }
                if (! Schema::hasColumn('restaurant_settings', 'ongoing_orders_enabled')) {
                    $table->boolean('ongoing_orders_enabled')->default(true)->after('kitchen_screen_enabled');
                }
                if (! Schema::hasColumn('restaurant_settings', 'show_prepaid_payment')) {
                    $table->boolean('show_prepaid_payment')->default(true)->after('ongoing_orders_enabled');
                }
                if (! Schema::hasColumn('restaurant_settings', 'auto_send_to_kitchen')) {
                    $table->boolean('auto_send_to_kitchen')->default(false)->after('show_prepaid_payment');
                }
                if (! Schema::hasColumn('restaurant_settings', 'allow_partial_payment')) {
                    $table->boolean('allow_partial_payment')->default(true)->after('auto_send_to_kitchen');
                }
                if (! Schema::hasColumn('restaurant_settings', 'require_table_for_dine_in')) {
                    $table->boolean('require_table_for_dine_in')->default(false)->after('allow_partial_payment');
                }
                if (! Schema::hasColumn('restaurant_settings', 'default_order_type')) {
                    $table->string('default_order_type', 30)->default('dine_in')->after('require_table_for_dine_in');
                }
                if (! Schema::hasColumn('restaurant_settings', 'kitchen_refresh_seconds')) {
                    $table->unsignedSmallInteger('kitchen_refresh_seconds')->default(30)->after('default_order_type');
                }
                if (! Schema::hasColumn('restaurant_settings', 'ongoing_refresh_seconds')) {
                    $table->unsignedSmallInteger('ongoing_refresh_seconds')->default(30)->after('kitchen_refresh_seconds');
                }
            });

            // Preserve a legacy single restaurant profile by assigning it to the first
            // Restaurant store. New/other stores receive their own row on first save.
            if (Schema::hasTable('stores') && Schema::hasTable('modules')) {
                $firstRestaurantStoreId = DB::table('stores')
                    ->join('modules', 'modules.id', '=', 'stores.module_id')
                    ->where('modules.module_type', 'restaurant')
                    ->orderBy('stores.id')
                    ->value('stores.id');

                if ($firstRestaurantStoreId) {
                    DB::table('restaurant_settings')
                        ->whereNull('store_id')
                        ->update(['store_id' => $firstRestaurantStoreId]);
                }
            }
        }

        if (Schema::hasTable('restaurant_orders') && ! Schema::hasColumn('restaurant_orders', 'prepaid_amount')) {
            Schema::table('restaurant_orders', function (Blueprint $table): void {
                $table->decimal('prepaid_amount', 14, 2)->default(0)->after('total');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('restaurant_orders') && Schema::hasColumn('restaurant_orders', 'prepaid_amount')) {
            Schema::table('restaurant_orders', fn (Blueprint $table) => $table->dropColumn('prepaid_amount'));
        }

        if (Schema::hasTable('restaurant_settings')) {
            $columns = collect([
                'store_id',
                'kitchen_screen_enabled',
                'ongoing_orders_enabled',
                'show_prepaid_payment',
                'auto_send_to_kitchen',
                'allow_partial_payment',
                'require_table_for_dine_in',
                'default_order_type',
                'kitchen_refresh_seconds',
                'ongoing_refresh_seconds',
            ])->filter(fn (string $column) => Schema::hasColumn('restaurant_settings', $column))->all();

            if ($columns !== []) {
                Schema::table('restaurant_settings', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }
    }
};
