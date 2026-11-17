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

        Schema::table('store_configs', function (Blueprint $table): void {
            if (! Schema::hasColumn('store_configs', 'point_redeem_enabled')) {
                $table->boolean('point_redeem_enabled')
                    ->default(true)
                    ->after('allow_negative_point_balance');
            }

            if (! Schema::hasColumn('store_configs', 'minimum_redeem_point')) {
                $table->decimal('minimum_redeem_point', 14, 3)
                    ->default(0)
                    ->after('point_redeem_enabled');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('store_configs')) {
            return;
        }

        Schema::table('store_configs', function (Blueprint $table): void {
            $columns = [];
            if (Schema::hasColumn('store_configs', 'minimum_redeem_point')) {
                $columns[] = 'minimum_redeem_point';
            }
            if (Schema::hasColumn('store_configs', 'point_redeem_enabled')) {
                $columns[] = 'point_redeem_enabled';
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
