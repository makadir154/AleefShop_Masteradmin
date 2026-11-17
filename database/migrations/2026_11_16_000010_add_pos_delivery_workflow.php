<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_configs')) {
            Schema::table('store_configs', function (Blueprint $table) {
                if (! Schema::hasColumn('store_configs', 'allow_home_delivery')) {
                    $table->boolean('allow_home_delivery')->default(false);
                }
                if (! Schema::hasColumn('store_configs', 'allow_online_delivery')) {
                    $table->boolean('allow_online_delivery')->default(false);
                }
            });

            if (Schema::hasTable('stores') && Schema::hasColumn('stores', 'delivery')) {
                DB::table('store_configs')
                    ->join('stores', 'stores.id', '=', 'store_configs.store_id')
                    ->where('stores.delivery', 1)
                    ->update(['store_configs.allow_home_delivery' => 1]);
            }
        }

        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (! Schema::hasColumn('sales', 'order_type')) {
                    $table->string('order_type', 30)->default('takeaway')->after('is_pos');
                }
                if (! Schema::hasColumn('sales', 'delivery_customer_name')) {
                    $table->string('delivery_customer_name', 150)->nullable()->after('delivery_man_id');
                }
                if (! Schema::hasColumn('sales', 'delivery_phone')) {
                    $table->string('delivery_phone', 30)->nullable()->after('delivery_customer_name');
                }
                if (! Schema::hasColumn('sales', 'delivery_address')) {
                    $table->text('delivery_address')->nullable()->after('delivery_phone');
                }
                if (! Schema::hasColumn('sales', 'delivery_area')) {
                    $table->string('delivery_area', 150)->nullable()->after('delivery_address');
                }
                if (! Schema::hasColumn('sales', 'delivery_note')) {
                    $table->string('delivery_note', 500)->nullable()->after('delivery_area');
                }
                if (! Schema::hasColumn('sales', 'delivery_status')) {
                    $table->string('delivery_status', 30)->nullable()->after('delivery_note');
                }
                if (! Schema::hasColumn('sales', 'delivery_assigned_at')) {
                    $table->timestamp('delivery_assigned_at')->nullable()->after('delivery_status');
                }
                if (! Schema::hasColumn('sales', 'delivered_at')) {
                    $table->timestamp('delivered_at')->nullable()->after('delivery_assigned_at');
                }
                if (! Schema::hasColumn('sales', 'shipping_charge')) {
                    $table->decimal('shipping_charge', 14, 2)->default(0)->after('vat');
                }
            });

            DB::table('sales')->whereNull('order_type')->orWhere('order_type', '')->update(['order_type' => 'takeaway']);

            if (Schema::hasColumn('sales', 'online_order_id')) {
                DB::table('sales')
                    ->whereNotNull('online_order_id')
                    ->update([
                        'order_type' => 'online_delivery',
                        'delivery_status' => DB::raw("COALESCE(delivery_status, 'delivered')"),
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_configs')) {
            Schema::table('store_configs', function (Blueprint $table) {
                foreach (['allow_home_delivery', 'allow_online_delivery'] as $column) {
                    if (Schema::hasColumn('store_configs', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                foreach ([
                    'order_type', 'delivery_customer_name', 'delivery_phone', 'delivery_address',
                    'delivery_area', 'delivery_note', 'delivery_status', 'delivery_assigned_at',
                    'delivered_at', 'shipping_charge',
                ] as $column) {
                    if (Schema::hasColumn('sales', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
