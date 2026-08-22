<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = Schema::hasTable('store_configs')
            ? 'store_configs'
            : (Schema::hasTable('storeConfigs') ? 'storeConfigs' : null);

        if ($tableName && ! Schema::hasColumn($tableName, 'allow_negative_point_balance')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('allow_negative_point_balance')
                    ->default(false)
                    ->comment('Explicit opt-in: allow Store Panel rewards to debit the store wallet below zero.');
            });
        }
    }

    public function down(): void
    {
        $tableName = Schema::hasTable('store_configs')
            ? 'store_configs'
            : (Schema::hasTable('storeConfigs') ? 'storeConfigs' : null);

        if ($tableName && Schema::hasColumn($tableName, 'allow_negative_point_balance')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('allow_negative_point_balance');
            });
        }
    }
};
