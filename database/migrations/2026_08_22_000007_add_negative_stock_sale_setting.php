<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_configs') && ! Schema::hasColumn('store_configs', 'allow_negative_stock_sale')) {
            Schema::table('store_configs', function (Blueprint $table) {
                $table->boolean('allow_negative_stock_sale')
                    ->default(false)
                    ->after('minimum_stock_for_warning');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_configs') && Schema::hasColumn('store_configs', 'allow_negative_stock_sale')) {
            Schema::table('store_configs', function (Blueprint $table) {
                $table->dropColumn('allow_negative_stock_sale');
            });
        }
    }
};
