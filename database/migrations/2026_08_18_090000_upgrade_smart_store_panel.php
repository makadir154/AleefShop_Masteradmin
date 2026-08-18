<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('sale_payments')) {
            Schema::table('sale_payments', function (Blueprint $table) {
                if (!Schema::hasColumn('sale_payments', 'source_type')) $table->string('source_type', 60)->nullable()->after('reference');
                if (!Schema::hasColumn('sale_payments', 'source_id')) $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            });
        }
        if (Schema::hasTable('courier_payments') && !Schema::hasColumn('courier_payments', 'account_id')) {
            Schema::table('courier_payments', fn (Blueprint $t) => $t->unsignedBigInteger('account_id')->nullable()->after('payment_method_id'));
        }
        if (Schema::hasTable('customer_payments') && Schema::hasColumn('customer_payments', 'sale_id')) {
            try { DB::statement('ALTER TABLE customer_payments MODIFY sale_id BIGINT UNSIGNED NULL'); } catch (\Throwable $e) {}
        }
        if (Schema::hasTable('store_account_transactions') && Schema::hasColumn('store_account_transactions', 'type')) {
            try { DB::statement('ALTER TABLE store_account_transactions MODIFY type VARCHAR(60) NOT NULL'); } catch (\Throwable $e) {}
        }
        if (Schema::hasTable('loyalty_point_transactions') && Schema::hasColumn('loyalty_point_transactions', 'transaction_type')) {
            try { DB::statement('ALTER TABLE loyalty_point_transactions MODIFY transaction_type VARCHAR(80) NOT NULL'); } catch (\Throwable $e) {}
        }

        if (Schema::hasTable('pos_register_sessions')) {
            Schema::table('pos_register_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('pos_register_sessions', 'cash_sales_total')) $table->decimal('cash_sales_total', 14, 2)->default(0)->after('sales_total');
                if (!Schema::hasColumn('pos_register_sessions', 'expected_cash')) $table->decimal('expected_cash', 14, 2)->default(0)->after('cash_out');
                if (!Schema::hasColumn('pos_register_sessions', 'cash_difference')) $table->decimal('cash_difference', 14, 2)->default(0)->after('expected_cash');
                if (!Schema::hasColumn('pos_register_sessions', 'closing_note')) $table->string('closing_note', 255)->nullable()->after('cash_difference');
                if (!Schema::hasColumn('pos_register_sessions', 'submitted_at')) $table->timestamp('submitted_at')->nullable()->after('closing_note');
            });
        }

        if (!Schema::hasTable('store_activity_logs')) {
            Schema::create('store_activity_logs', function (Blueprint $table) {
                $table->id(); $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('vendor_id')->nullable()->index();
                $table->string('actor_type', 40)->nullable(); $table->unsignedBigInteger('actor_id')->nullable()->index();
                $table->string('action', 80)->index(); $table->string('module', 60)->nullable()->index();
                $table->string('description', 255)->nullable(); $table->string('route_name', 160)->nullable();
                $table->string('method', 10)->nullable(); $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 500)->nullable(); $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('reference_no', 120)->nullable(); $table->json('meta')->nullable();
                $table->timestamp('occurred_at')->useCurrent()->index(); $table->timestamps();
            });
        }

        if (!Schema::hasTable('subscription_change_requests')) {
            Schema::create('subscription_change_requests', function (Blueprint $table) {
                $table->id(); $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('vendor_id')->nullable()->index();
                $table->unsignedBigInteger('current_package_id')->nullable(); $table->unsignedBigInteger('requested_package_id');
                $table->enum('direction', ['upgrade','downgrade','change'])->default('change');
                $table->enum('status', ['pending','approved','rejected','cancelled'])->default('pending')->index();
                $table->string('note', 255)->nullable(); $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable(); $table->string('admin_note', 255)->nullable();
                $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
            });
        }

        if (Schema::hasTable('ecommerce_orders')) {
            Schema::table('ecommerce_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('ecommerce_orders', 'sale_id')) $table->unsignedBigInteger('sale_id')->nullable()->index();
                if (!Schema::hasColumn('ecommerce_orders', 'converted_at')) $table->timestamp('converted_at')->nullable();
                if (!Schema::hasColumn('ecommerce_orders', 'converted_by')) $table->unsignedBigInteger('converted_by')->nullable();
            });
        }
        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (!Schema::hasColumn('sales', 'ecommerce_order_id')) $table->unsignedBigInteger('ecommerce_order_id')->nullable()->index();
                if (!Schema::hasColumn('sales', 'online_order_id')) $table->unsignedBigInteger('online_order_id')->nullable()->index();
                if (!Schema::hasColumn('sales', 'shipping_charge')) $table->decimal('shipping_charge', 14, 2)->default(0)->after('vat');
                if (!Schema::hasColumn('sales', 'checkout_started_at')) $table->timestamp('checkout_started_at')->nullable();
                if (!Schema::hasColumn('sales', 'checkout_duration_seconds')) $table->unsignedInteger('checkout_duration_seconds')->nullable();
            });
            try { DB::statement('CREATE UNIQUE INDEX sales_store_online_order_unique ON sales (store_id, online_order_id)'); } catch (\Throwable $e) {}
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_change_requests');
        Schema::dropIfExists('store_activity_logs');
    }
};
