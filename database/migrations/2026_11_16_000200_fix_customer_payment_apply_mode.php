<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_payments') || !Schema::hasColumn('customer_payments', 'apply_mode')) {
            return;
        }

        // The payment allocator now records explicit manual allocations. The
        // original enum only allowed invoice/fifo, causing MySQL error 1265.
        // Widen it before writing the new value so existing rows are preserved.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `customer_payments` MODIFY `apply_mode` VARCHAR(20) NULL DEFAULT 'manual'");
            DB::table('customer_payments')->whereNull('apply_mode')->update(['apply_mode' => 'manual']);
            DB::statement("ALTER TABLE `customer_payments` MODIFY `apply_mode` VARCHAR(20) NOT NULL DEFAULT 'manual'");
            return;
        }

        DB::table('customer_payments')->whereNull('apply_mode')->update(['apply_mode' => 'manual']);
    }

    public function down(): void
    {
        if (!Schema::hasTable('customer_payments') || !Schema::hasColumn('customer_payments', 'apply_mode')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::table('customer_payments')
                ->whereNotIn('apply_mode', ['invoice', 'fifo'])
                ->update(['apply_mode' => 'fifo']);
            DB::statement("ALTER TABLE `customer_payments` MODIFY `apply_mode` ENUM('invoice','fifo') NOT NULL DEFAULT 'invoice'");
        }
    }
};
