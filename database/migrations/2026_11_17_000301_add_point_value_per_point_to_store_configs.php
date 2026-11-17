<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_configs')) {
            return;
        }

        if (! Schema::hasColumn('store_configs', 'point_value_per_point')) {
            Schema::table('store_configs', function (Blueprint $table): void {
                $table->decimal('point_value_per_point', 14, 6)
                    ->nullable()
                    ->after('minimum_redeem_point');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_configs')
            && Schema::hasColumn('store_configs', 'point_value_per_point')) {
            Schema::table('store_configs', function (Blueprint $table): void {
                $table->dropColumn('point_value_per_point');
            });
        }
    }
};
