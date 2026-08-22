<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_account_transactions')) {
            return;
        }

        $columns = [
            'store_id' => fn (Blueprint $t) => $t->unsignedBigInteger('store_id')->nullable()->index(),
            'reference_id' => fn (Blueprint $t) => $t->unsignedBigInteger('reference_id')->nullable(),
            'reference_table' => fn (Blueprint $t) => $t->string('reference_table', 80)->nullable(),
            'group_uuid' => fn (Blueprint $t) => $t->char('group_uuid', 36)->nullable()->index(),
            'created_by' => fn (Blueprint $t) => $t->unsignedBigInteger('created_by')->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn('store_account_transactions', $name)) {
                Schema::table('store_account_transactions', $definition);
            }
        }

        if (Schema::hasColumn('store_account_transactions', 'store_id')
            && Schema::hasTable('accounts')
            && Schema::hasColumn('accounts', 'store_id')) {
            DB::statement('UPDATE store_account_transactions t INNER JOIN accounts a ON a.id = t.account_id SET t.store_id = a.store_id WHERE t.store_id IS NULL OR t.store_id = 0');
        }

        // Existing AlefMart installs used shorter/enum transaction types. New paired
        // deposit/withdraw entries need a flexible VARCHAR column.
        try {
            DB::statement("ALTER TABLE `store_account_transactions` MODIFY `type` VARCHAR(60) NOT NULL DEFAULT 'other'");
        } catch (\Throwable $ignored) {
            // Keep migration compatible with engines that cannot ALTER in this form.
        }
    }

    public function down(): void
    {
        // Non-destructive: live financial transactions must not be removed.
    }
};
