<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sale_returns')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_returns', 'warehouse_id')) $table->unsignedBigInteger('warehouse_id')->nullable()->after('pos_register_session_id')->index();
                if (! Schema::hasColumn('sale_returns', 'due_reduction_amount')) $table->decimal('due_reduction_amount', 14, 2)->default(0)->after('refund_amount');
                if (! Schema::hasColumn('sale_returns', 'customer_credit_amount')) $table->decimal('customer_credit_amount', 14, 2)->default(0)->after('adjustment_amount');
                if (! Schema::hasColumn('sale_returns', 'settlement_direction')) $table->string('settlement_direction', 24)->default('none')->after('customer_credit_amount')->index();
                if (! Schema::hasColumn('sale_returns', 'settlement_amount')) $table->decimal('settlement_amount', 14, 2)->default(0)->after('settlement_direction');
                if (! Schema::hasColumn('sale_returns', 'loyalty_earned_reversed')) $table->decimal('loyalty_earned_reversed', 14, 3)->default(0)->after('settlement_amount');
                if (! Schema::hasColumn('sale_returns', 'loyalty_redeemed_restored')) $table->decimal('loyalty_redeemed_restored', 14, 3)->default(0)->after('loyalty_earned_reversed');
                if (! Schema::hasColumn('sale_returns', 'loyalty_redeemed_value_restored')) $table->decimal('loyalty_redeemed_value_restored', 14, 2)->default(0)->after('loyalty_redeemed_restored');
                if (! Schema::hasColumn('sale_returns', 'authorized_by')) $table->unsignedBigInteger('authorized_by')->nullable()->after('user_id');
                if (! Schema::hasColumn('sale_returns', 'authorized_by_type')) $table->string('authorized_by_type', 40)->nullable()->after('authorized_by');
                if (! Schema::hasColumn('sale_returns', 'voided_at')) $table->dateTime('voided_at')->nullable()->after('status');
                if (! Schema::hasColumn('sale_returns', 'voided_by')) $table->unsignedBigInteger('voided_by')->nullable()->after('voided_at');
                if (! Schema::hasColumn('sale_returns', 'voided_by_type')) $table->string('voided_by_type', 40)->nullable()->after('voided_by');
                if (! Schema::hasColumn('sale_returns', 'void_reason')) $table->string('void_reason', 255)->nullable()->after('voided_by_type');
            });
        }

        if (Schema::hasTable('sale_return_items')) {
            Schema::table('sale_return_items', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_return_items', 'product_variant_id')) $table->unsignedBigInteger('product_variant_id')->nullable()->after('product_id')->index();
                if (! Schema::hasColumn('sale_return_items', 'warehouse_id')) $table->unsignedBigInteger('warehouse_id')->nullable()->after('product_variant_id')->index();
                if (! Schema::hasColumn('sale_return_items', 'product_batch_id')) $table->unsignedBigInteger('product_batch_id')->nullable()->after('warehouse_id')->index();
                if (! Schema::hasColumn('sale_return_items', 'disposition')) $table->string('disposition', 24)->default('restock')->after('product_batch_id')->index();
                if (! Schema::hasColumn('sale_return_items', 'original_unit_price')) $table->decimal('original_unit_price', 14, 2)->default(0)->after('unit_price');
                if (! Schema::hasColumn('sale_return_items', 'allocated_discount')) $table->decimal('allocated_discount', 14, 2)->default(0)->after('original_unit_price');
                if (! Schema::hasColumn('sale_return_items', 'allocated_vat')) $table->decimal('allocated_vat', 14, 2)->default(0)->after('allocated_discount');
                if (! Schema::hasColumn('sale_return_items', 'net_unit_price')) $table->decimal('net_unit_price', 14, 4)->default(0)->after('allocated_vat');
                if (! Schema::hasColumn('sale_return_items', 'batch_no')) $table->string('batch_no', 100)->nullable()->after('buy_total');
                if (! Schema::hasColumn('sale_return_items', 'lot_no')) $table->string('lot_no', 100)->nullable()->after('batch_no');
                if (! Schema::hasColumn('sale_return_items', 'mfg_date')) $table->date('mfg_date')->nullable()->after('lot_no');
                if (! Schema::hasColumn('sale_return_items', 'expiry_date')) $table->date('expiry_date')->nullable()->after('mfg_date');
            });
        }

        if (Schema::hasTable('sale_return_payments')) {
            Schema::table('sale_return_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_return_payments', 'direction')) $table->string('direction', 8)->default('out')->after('payment_method_id')->index();
            });
        }

        if (Schema::hasTable('sale_items')) {
            Schema::table('sale_items', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_items', 'warehouse_id')) $table->unsignedBigInteger('warehouse_id')->nullable()->after('variant_id')->index();
                if (! Schema::hasColumn('sale_items', 'product_batch_id')) $table->unsignedBigInteger('product_batch_id')->nullable()->after('warehouse_id')->index();
            });
        }

        if (Schema::hasTable('product_batches') && ! Schema::hasColumn('product_batches', 'lot_no')) {
            Schema::table('product_batches', function (Blueprint $table) {
                $table->string('lot_no', 100)->nullable()->after('batch_no')->index();
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive. These columns contain audit, settlement,
        // batch and void data that should not be silently dropped in production.
    }
};
