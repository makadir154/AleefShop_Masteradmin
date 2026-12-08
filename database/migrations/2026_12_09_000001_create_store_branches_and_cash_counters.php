<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('branches')) {
            Schema::create('branches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->string('code', 64);
                $table->string('name');
                $table->string('branch_type', 40)->default('retail');
                $table->unsignedBigInteger('country_id')->nullable()->index();
                $table->unsignedBigInteger('state_id')->nullable()->index();
                $table->unsignedBigInteger('city_id')->nullable()->index();
                $table->unsignedBigInteger('zone_id')->nullable()->index();
                $table->string('country_code', 2)->nullable()->index();
                $table->string('address')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email')->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['store_id', 'code'], 'branches_store_code_unique');
                $table->index(['store_id', 'is_active'], 'branches_store_active_idx');
            });
        }

        if (! Schema::hasTable('cash_counters')) {
            Schema::create('cash_counters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('code', 64);
                $table->string('name');
                $table->string('counter_type', 32)->default('pos');
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->json('settings')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['branch_id', 'code'], 'cash_counters_branch_code_unique');
                $table->index(['store_id', 'branch_id', 'is_active'], 'cash_counters_scope_idx');
            });
        }

        $this->addNullableLocationColumn('warehouses', 'branch_id', 'warehouses_branch_id_idx');
        $this->addNullableLocationColumn('pos_registers', 'branch_id', 'pos_registers_branch_id_idx');
        $this->addNullableLocationColumn('pos_registers', 'cash_counter_id', 'pos_registers_cash_counter_id_idx');
        $this->addNullableLocationColumn('pos_registers', 'warehouse_id', 'pos_registers_warehouse_id_idx');
        $this->addNullableLocationColumn('pos_register_sessions', 'branch_id', 'pos_sessions_branch_id_idx');
        $this->addNullableLocationColumn('pos_register_sessions', 'cash_counter_id', 'pos_sessions_counter_id_idx');
        $this->addNullableLocationColumn('orders', 'branch_id', 'orders_branch_id_idx');
        $this->addNullableLocationColumn('orders', 'warehouse_id', 'orders_warehouse_id_idx');
        $this->addNullableLocationColumn('orders', 'pos_register_id', 'orders_pos_register_id_idx');
        $this->addNullableLocationColumn('orders', 'pos_register_session_id', 'orders_pos_session_id_idx');
        $this->addNullableLocationColumn('orders', 'cash_counter_id', 'orders_cash_counter_id_idx');
    }

    private function addNullableLocationColumn(string $tableName, string $column, string $index): void
    {
        if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, $column)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($column, $index) {
            $table->unsignedBigInteger($column)->nullable();
            $table->index($column, $index);
        });
    }

    public function down(): void
    {
        foreach ([
            'orders' => ['branch_id', 'warehouse_id', 'pos_register_id', 'pos_register_session_id', 'cash_counter_id'],
            'pos_register_sessions' => ['branch_id', 'cash_counter_id'],
            'pos_registers' => ['branch_id', 'cash_counter_id', 'warehouse_id'],
            'warehouses' => ['branch_id'],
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

        Schema::dropIfExists('cash_counters');
        Schema::dropIfExists('branches');
    }
};
