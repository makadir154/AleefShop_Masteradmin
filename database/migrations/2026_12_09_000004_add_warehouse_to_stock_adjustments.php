<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_adjustments') && ! Schema::hasColumn('stock_adjustments', 'warehouse_id')) {
            Schema::table('stock_adjustments', function (Blueprint $table) {
                $table->unsignedBigInteger('warehouse_id')->nullable()->after('adjustment_date');
                $table->index('warehouse_id', 'stock_adjustments_warehouse_id_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_adjustments') && Schema::hasColumn('stock_adjustments', 'warehouse_id')) {
            Schema::table('stock_adjustments', function (Blueprint $table) {
                $table->dropIndex('stock_adjustments_warehouse_id_idx');
                $table->dropColumn('warehouse_id');
            });
        }
    }
};
