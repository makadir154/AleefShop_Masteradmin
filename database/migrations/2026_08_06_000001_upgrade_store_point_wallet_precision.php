<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Store and customer rewards may contain fractional points. The original
        // AleefMart schema used INT, which silently truncated StorePanel values.
        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasTable('stores') && Schema::hasColumn('stores', 'coin')) {
                DB::statement('ALTER TABLE `stores` MODIFY `coin` DECIMAL(20,3) NOT NULL DEFAULT 0.000');
            }

            if (Schema::hasTable('store_coin_transactions')) {
                foreach (['debit', 'credit', 'current_coin'] as $column) {
                    if (Schema::hasColumn('store_coin_transactions', $column)) {
                        DB::statement("ALTER TABLE `store_coin_transactions` MODIFY `{$column}` DECIMAL(20,3) NOT NULL DEFAULT 0.000");
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Precision downgrade is intentionally omitted to prevent point loss.
    }
};
