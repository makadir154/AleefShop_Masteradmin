<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounts')) {
            Schema::create('accounts', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('payment_method_id')->nullable()->index();
                $table->string('name', 120);
                $table->string('account_no', 80)->nullable();
                $table->string('provider', 80)->nullable();
                $table->decimal('opening_balance', 14, 2)->default(0);
                $table->string('branch', 80)->nullable();
                $table->string('note', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
            });
        } else {
            $this->ensureAccountsColumns();
        }

        if (!Schema::hasTable('store_account_transactions')) {
            Schema::create('store_account_transactions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('account_id')->index();
                $table->string('dc', 10);
                $table->decimal('amount', 14, 2);
                $table->string('type', 40)->default('other');
                $table->string('reference_no', 80)->nullable()->index();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('reference_table', 80)->nullable();
                $table->date('tx_date')->index();
                $table->string('remark', 255)->nullable();
                $table->uuid('group_uuid')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['store_id', 'account_id', 'tx_date'], 'store_account_tx_store_account_date_idx');
            });
        } else {
            $this->ensureTransactionColumns();
        }
    }

    private function ensureAccountsColumns(): void
    {
        $columns = [
            'store_id' => fn (Blueprint $table) => $table->unsignedBigInteger('store_id')->default(0)->index(),
            'payment_method_id' => fn (Blueprint $table) => $table->unsignedBigInteger('payment_method_id')->nullable()->index(),
            'name' => fn (Blueprint $table) => $table->string('name', 120)->default('Account'),
            'account_no' => fn (Blueprint $table) => $table->string('account_no', 80)->nullable(),
            'provider' => fn (Blueprint $table) => $table->string('provider', 80)->nullable(),
            'opening_balance' => fn (Blueprint $table) => $table->decimal('opening_balance', 14, 2)->default(0),
            'branch' => fn (Blueprint $table) => $table->string('branch', 80)->nullable(),
            'note' => fn (Blueprint $table) => $table->string('note', 255)->nullable(),
            'is_active' => fn (Blueprint $table) => $table->boolean('is_active')->default(true),
            'is_primary' => fn (Blueprint $table) => $table->boolean('is_primary')->default(false),
            'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            if (!Schema::hasColumn('accounts', $column)) {
                Schema::table('accounts', $definition);
            }
        }
    }

    private function ensureTransactionColumns(): void
    {
        $columns = [
            'store_id' => fn (Blueprint $table) => $table->unsignedBigInteger('store_id')->default(0)->index(),
            'account_id' => fn (Blueprint $table) => $table->unsignedBigInteger('account_id')->default(0)->index(),
            'dc' => fn (Blueprint $table) => $table->string('dc', 10)->default('debit'),
            'amount' => fn (Blueprint $table) => $table->decimal('amount', 14, 2)->default(0),
            'type' => fn (Blueprint $table) => $table->string('type', 40)->default('other'),
            'reference_no' => fn (Blueprint $table) => $table->string('reference_no', 80)->nullable(),
            'reference_id' => fn (Blueprint $table) => $table->unsignedBigInteger('reference_id')->nullable(),
            'reference_table' => fn (Blueprint $table) => $table->string('reference_table', 80)->nullable(),
            'tx_date' => fn (Blueprint $table) => $table->date('tx_date')->nullable(),
            'remark' => fn (Blueprint $table) => $table->string('remark', 255)->nullable(),
            'group_uuid' => fn (Blueprint $table) => $table->uuid('group_uuid')->nullable(),
            'created_by' => fn (Blueprint $table) => $table->unsignedBigInteger('created_by')->nullable(),
            'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            if (!Schema::hasColumn('store_account_transactions', $column)) {
                Schema::table('store_account_transactions', $definition);
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: these tables can contain live accounting data.
    }
};
