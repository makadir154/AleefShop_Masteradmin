<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_adjustment_items')
            || Schema::hasColumn('stock_adjustment_items', 'product_variant_id')) {
            return;
        }

        Schema::table('stock_adjustment_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_variant_id')->nullable()->after('product_id');
            $table->index('product_variant_id', 'stock_adjustment_items_product_variant_id_index');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('stock_adjustment_items')
            || !Schema::hasColumn('stock_adjustment_items', 'product_variant_id')) {
            return;
        }

        Schema::table('stock_adjustment_items', function (Blueprint $table): void {
            $table->dropIndex('stock_adjustment_items_product_variant_id_index');
            $table->dropColumn('product_variant_id');
        });
    }
};
