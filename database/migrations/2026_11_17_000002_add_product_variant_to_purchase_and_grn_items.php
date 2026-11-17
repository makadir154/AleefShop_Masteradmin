<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_items') && ! Schema::hasColumn('purchase_items', 'product_variant_id')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->unsignedBigInteger('product_variant_id')->nullable()->after('product_id')->index();
            });
        }

        if (Schema::hasTable('goods_received_note_items') && ! Schema::hasColumn('goods_received_note_items', 'product_variant_id')) {
            Schema::table('goods_received_note_items', function (Blueprint $table) {
                $table->unsignedBigInteger('product_variant_id')->nullable()->after('product_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('goods_received_note_items') && Schema::hasColumn('goods_received_note_items', 'product_variant_id')) {
            Schema::table('goods_received_note_items', function (Blueprint $table) {
                $table->dropColumn('product_variant_id');
            });
        }

        if (Schema::hasTable('purchase_items') && Schema::hasColumn('purchase_items', 'product_variant_id')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->dropColumn('product_variant_id');
            });
        }
    }
};
