<?php

namespace App\StorePanel\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class GrnSchema
{
    public static function ensure(): void
    {
        if (Schema::hasTable('store_configs') && ! Schema::hasColumn('store_configs', 'grn_enabled')) {
            Schema::table('store_configs', function (Blueprint $table) {
                $table->boolean('grn_enabled')->default(false);
            });
        }

        if (Schema::hasTable('product_batches') && ! Schema::hasColumn('product_batches', 'lot_no')) {
            Schema::table('product_batches', function (Blueprint $table) {
                $table->string('lot_no', 100)->nullable()->after('batch_no');
            });
        }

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

        if (! Schema::hasTable('goods_received_notes')) {
            Schema::create('goods_received_notes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id');
                $table->string('grn_no', 60);
                $table->unsignedBigInteger('purchase_id');
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->date('grn_date');
                $table->string('status', 20)->default('completed');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->unique(['store_id', 'grn_no']);
                $table->index(['store_id', 'purchase_id']);
            });
        }

        if (! Schema::hasTable('goods_received_note_items')) {
            Schema::create('goods_received_note_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id');
                $table->unsignedBigInteger('grn_id');
                $table->unsignedBigInteger('purchase_item_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('product_variant_id')->nullable()->index();
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->decimal('qty', 14, 3)->default(0);
                $table->decimal('unit_cost', 14, 2)->default(0);
                $table->string('batch_no', 100);
                $table->string('lot_no', 100);
                $table->date('mfg_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->timestamps();
                $table->index(['grn_id', 'purchase_item_id']);
            });
        }
    }
}
