<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['branches', 'cash_counters', 'warehouses', 'pos_registers', 'pos_register_sessions', 'sales', 'pos_session_reconciliations', 'aleefshop_audit_events'] as $required) {
            if (! Schema::hasTable($required)) {
                throw new RuntimeException("AleefShop POS migration prerequisite is missing: {$required}. Run the earlier Store ERP and AleefShop location/reconciliation migrations first.");
            }
        }

        $this->addColumn('pos_register_sessions', 'warehouse_id', fn (Blueprint $table) => $table->unsignedBigInteger('warehouse_id')->nullable()->index());
        $this->addColumn('pos_register_sessions', 'finance_approved_cash', fn (Blueprint $table) => $table->decimal('finance_approved_cash', 14, 2)->nullable());

        $this->addColumn('sales', 'branch_id', fn (Blueprint $table) => $table->unsignedBigInteger('branch_id')->nullable()->index());
        $this->addColumn('sales', 'cash_counter_id', fn (Blueprint $table) => $table->unsignedBigInteger('cash_counter_id')->nullable()->index());
        $this->addColumn('sales', 'warehouse_id', fn (Blueprint $table) => $table->unsignedBigInteger('warehouse_id')->nullable()->index());

        $this->addColumn('pos_session_reconciliations', 'approved_cash', fn (Blueprint $table) => $table->decimal('approved_cash', 14, 2)->nullable());
        $this->addColumn('pos_session_reconciliations', 'approved_variance', fn (Blueprint $table) => $table->decimal('approved_variance', 14, 2)->nullable());
        $this->addColumn('pos_session_reconciliations', 'adjustment_reason', fn (Blueprint $table) => $table->text('adjustment_reason')->nullable());
    }

    private function addColumn(string $tableName, string $column, Closure $definition): void
    {
        if (! Schema::hasColumn($tableName, $column)) {
            Schema::table($tableName, $definition);
        }
    }

    public function down(): void
    {
        foreach ([
            'pos_session_reconciliations' => ['approved_cash', 'approved_variance', 'adjustment_reason'],
            'sales' => ['branch_id', 'cash_counter_id', 'warehouse_id'],
            'pos_register_sessions' => ['warehouse_id', 'finance_approved_cash'],
        ] as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            foreach ($columns as $column) {
                if (Schema::hasColumn($tableName, $column)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }
};
