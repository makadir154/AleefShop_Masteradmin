<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->scopeSharedMasterTables();
        $this->hardenInventorySchema();
        $this->hardenRegisterSessions();
        $this->fixRestaurantTableUniqueness();
        $this->hardenOnlineOrderConversion();
    }

    private function scopeSharedMasterTables(): void
    {
        foreach (['payment_methods', 'expense_types', 'designations', 'units'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'store_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('store_id')->default(0)->index();
                });
            }
        }

        if ($this->isMysql()) {
            // The legacy schema used global uniqueness. Store-specific overlay
            // records need uniqueness inside a store while store_id=0 remains
            // the shared/global namespace.
            $this->dropIndexIfExists('payment_methods', 'payment_methods_name_unique');
            $this->dropIndexIfExists('payment_methods', 'payment_methods_code_unique');
            $this->addUniqueIfMissing('payment_methods', 'payment_methods_store_name_unique', ['store_id', 'name']);
            $this->addUniqueIfMissing('payment_methods', 'payment_methods_store_code_unique', ['store_id', 'code']);

            $this->dropIndexIfExists('expense_types', 'expense_types_name_unique');
            $this->addUniqueIfMissing('expense_types', 'expense_types_store_name_unique', ['store_id', 'name']);

            $this->dropIndexIfExists('designations', 'designations_name_unique');
            $this->addUniqueIfMissing('designations', 'designations_store_name_unique', ['store_id', 'name']);

            $this->addUniqueIfMissing('units', 'units_store_unit_unique', ['store_id', 'unit']);
        }
    }

    private function hardenInventorySchema(): void
    {
        if (! Schema::hasTable('items')) {
            return;
        }

        if ($this->isMysql() && Schema::hasColumn('items', 'stock')) {
            DB::statement('ALTER TABLE `items` MODIFY `stock` DECIMAL(18,6) NOT NULL DEFAULT 0.000000');
        }

        if ($this->isMysql()) {
            $this->addIndexIfMissing('items', 'items_store_id_index', ['store_id']);
            $this->addIndexIfMissing('items', 'items_category_id_index', ['category_id']);
            $this->addIndexIfMissing('items', 'items_unit_id_index', ['unit_id']);
            $this->addIndexIfMissing('stock_movements', 'stock_movements_store_product_date_index', ['store_id', 'product_id', 'date']);
        }
    }

    private function hardenRegisterSessions(): void
    {
        if (! Schema::hasTable('pos_register_sessions')) {
            return;
        }

        Schema::table('pos_register_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
                $table->string('opened_by_type', 30)->nullable()->after('opened_by')->index();
            }
            if (! Schema::hasColumn('pos_register_sessions', 'closed_by_type')) {
                $table->string('closed_by_type', 30)->nullable()->after('closed_by')->index();
            }
        });

        // Existing rows predate actor-type tracking. Vendor is the safest
        // historical default because this StorePanel was primarily vendor-side.
        DB::table('pos_register_sessions')->whereNull('opened_by_type')->update(['opened_by_type' => 'vendor']);
        DB::table('pos_register_sessions')
            ->whereNotNull('closed_by')
            ->whereNull('closed_by_type')
            ->update(['closed_by_type' => 'vendor']);

        if ($this->isMysql()) {
            $this->addIndexIfMissing(
                'pos_register_sessions',
                'pos_register_sessions_actor_status_index',
                ['store_id', 'opened_by_type', 'opened_by', 'status']
            );
        }
    }

    private function fixRestaurantTableUniqueness(): void
    {
        if (! $this->isMysql() || ! Schema::hasTable('restaurant_tables')) {
            return;
        }

        $this->dropIndexIfExists('restaurant_tables', 'restaurant_tables_name_floor_unique');
        $this->addUniqueIfMissing(
            'restaurant_tables',
            'restaurant_tables_store_name_floor_unique',
            ['store_id', 'name', 'floor']
        );
    }

    private function hardenOnlineOrderConversion(): void
    {
        if (! $this->isMysql() || ! Schema::hasTable('sales') || ! Schema::hasColumn('sales', 'online_order_id')) {
            return;
        }

        $duplicates = DB::table('sales')
            ->select('online_order_id')
            ->whereNotNull('online_order_id')
            ->groupBy('online_order_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (! $duplicates) {
            $this->addUniqueIfMissing('sales', 'sales_online_order_id_unique', ['online_order_id']);
        }
    }

    private function isMysql(): bool
    {
        return Schema::getConnection()->getDriverName() === 'mysql';
    }

    private function indexExists(string $table, string $index): bool
    {
        if (! $this->isMysql() || ! Schema::hasTable($table)) {
            return false;
        }

        return count(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index])) > 0;
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if ($this->indexExists($table, $index)) {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$index}`");
        }
    }

    private function addIndexIfMissing(string $table, string $index, array $columns): void
    {
        if (! Schema::hasTable($table) || $this->indexExists($table, $index)) {
            return;
        }

        $columnSql = implode(', ', array_map(fn ($column) => "`{$column}`", $columns));
        DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$index}` ({$columnSql})");
    }

    private function addUniqueIfMissing(string $table, string $index, array $columns): void
    {
        if (! Schema::hasTable($table) || $this->indexExists($table, $index)) {
            return;
        }

        $columnSql = implode(', ', array_map(fn ($column) => "`{$column}`", $columns));
        DB::statement("ALTER TABLE `{$table}` ADD UNIQUE INDEX `{$index}` ({$columnSql})");
    }

    public function down(): void
    {
        // Intentionally non-destructive. This migration reconciles live tenant,
        // inventory and register data and should not delete those fields on rollback.
    }
};
