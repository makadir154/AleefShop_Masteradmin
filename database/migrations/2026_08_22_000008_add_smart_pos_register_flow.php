<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_register_sessions')) {
            $missing = [
                'cash_sales_total' => ! Schema::hasColumn('pos_register_sessions', 'cash_sales_total'),
                'expected_cash' => ! Schema::hasColumn('pos_register_sessions', 'expected_cash'),
                'cash_difference' => ! Schema::hasColumn('pos_register_sessions', 'cash_difference'),
                'closing_note' => ! Schema::hasColumn('pos_register_sessions', 'closing_note'),
                'submitted_at' => ! Schema::hasColumn('pos_register_sessions', 'submitted_at'),
            ];

            Schema::table('pos_register_sessions', function (Blueprint $table) use ($missing) {
                if ($missing['cash_sales_total']) {
                    $table->decimal('cash_sales_total', 14, 2)->default(0)->after('sales_total');
                }
                if ($missing['expected_cash']) {
                    $table->decimal('expected_cash', 14, 2)->default(0)->after('cash_out');
                }
                if ($missing['cash_difference']) {
                    $table->decimal('cash_difference', 14, 2)->default(0)->after('closing_cash');
                }
                if ($missing['closing_note']) {
                    $table->string('closing_note', 255)->nullable()->after('cash_difference');
                }
                if ($missing['submitted_at']) {
                    $table->dateTime('submitted_at')->nullable()->after('closed_at');
                }
            });
        }

        if (Schema::hasTable('restaurant_orders')) {
            $addRegister = ! Schema::hasColumn('restaurant_orders', 'pos_register_id');
            $addSession = ! Schema::hasColumn('restaurant_orders', 'pos_register_session_id');

            Schema::table('restaurant_orders', function (Blueprint $table) use ($addRegister, $addSession) {
                if ($addRegister) {
                    $table->unsignedBigInteger('pos_register_id')->nullable()->after('store_id')->index();
                }
                if ($addSession) {
                    $table->unsignedBigInteger('pos_register_session_id')->nullable()->after('pos_register_id')->index();
                }
            });
        }

        if (Schema::hasTable('store_account_transactions')
            && ! Schema::hasColumn('store_account_transactions', 'pos_register_session_id')) {
            Schema::table('store_account_transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('pos_register_session_id')->nullable()->after('account_id')->index();
            });
        }
    }

    public function down(): void
    {
        // Intentionally preserve register audit/history columns on rollback.
        // Removing them could destroy cashier closing and reconciliation records.
    }
};
