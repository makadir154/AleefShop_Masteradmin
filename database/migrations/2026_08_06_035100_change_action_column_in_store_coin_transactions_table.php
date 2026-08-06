<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convert the action column from ENUM to VARCHAR so new transaction
     * actions such as "shopping_rewards" can be stored safely.
     */
    public function up(): void
    {
        if (
            Schema::hasTable('store_coin_transactions')
            && Schema::hasColumn('store_coin_transactions', 'action')
        ) {
            DB::statement(
                "ALTER TABLE `store_coin_transactions`
                 MODIFY `action` VARCHAR(100) NOT NULL"
            );
        }
    }

    /**
     * A destructive rollback to the previous ENUM definition is intentionally
     * avoided because the complete historical ENUM value list is unknown and
     * newer action values could be lost.
     */
    public function down(): void
    {
        // Intentionally left unchanged to protect existing transaction data.
    }
};
