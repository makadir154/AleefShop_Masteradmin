<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $accounts = [
        '1000' => ['GROUP-ASSET-CASH', 'Cash', 'asset', 'CASH-PETTY', 'Petty Cash', 'cash'],
        '1010' => ['GROUP-ASSET-BANK', 'Bank', 'asset', 'BANK-MAIN', 'Main Bank Account', 'bank'],
        '1100' => ['GROUP-ASSET-RECEIVABLE', 'Receivable', 'asset', 'AR-CUSTOMER', 'Accounts Receivable', 'asset'],
        '1200' => ['GROUP-ASSET-INVENTORY', 'Inventory', 'asset', 'INVENTORY-RESALE', 'Resale Items', 'asset'],
        '2000' => ['GROUP-LIABILITY-PAYABLE', 'Payable', 'liability', 'AP-SUPPLIER', 'Accounts Payable', 'liability'],
        '2100' => ['GROUP-LIABILITY-TAX', 'Tax', 'liability', 'TAX-COLLECTED', 'Tax Collected', 'liability'],
        '2200' => ['GROUP-LIABILITY-PAYABLE', 'Payable', 'liability', 'CUSTOMER-ADVANCE', 'Customer Advance / Deposit', 'liability'],
        '3000' => ['GROUP-EQUITY', 'Equity', 'equity', 'OWNERS-EQUITY', 'Owners Equity', 'equity'],
        '4000' => ['GROUP-INCOME-SALES', 'Sales', 'income', 'SALES', 'Sales', 'income'],
        '5000' => ['GROUP-EXPENSE-COS', 'Cost Of Sales', 'expense', 'COGS', 'Cost of Goods Sold', 'expense'],
        '5100' => ['GROUP-EXPENSE-GENERAL', 'Expense', 'expense', 'EXPENSE-GENERAL', 'General Expense', 'expense'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('accounts') || ! Schema::hasColumn('accounts', 'code')) {
            return;
        }

        $storeIds = DB::table('accounts')->whereIn('code', array_keys($this->accounts))
            ->pluck('store_id')->unique()->filter();

        foreach ($storeIds as $storeId) {
            DB::transaction(function () use ($storeId): void {
                foreach ($this->accounts as $legacyCode => $definition) {
                    [$parentCode, $parentName, $parentType, $targetCode, $targetName, $targetType] = $definition;
                    $source = DB::table('accounts')->where('store_id', $storeId)->where('code', $legacyCode)->first();
                    if (! $source) {
                        continue;
                    }

                    $parentId = $this->ensureAccount((int) $storeId, $parentCode, $parentName, $parentType, null, false, null);
                    $targetId = $this->ensureAccount(
                        (int) $storeId,
                        $targetCode,
                        $targetName,
                        $targetType,
                        $parentId,
                        true,
                        $source->payment_method_id ?? null
                    );

                    $this->mergeAccount((int) $source->id, $targetId, $parentId, $legacyCode === '1000');

                    if ($legacyCode === '1000') {
                        $extraCashIds = DB::table('accounts')
                            ->where('store_id', $storeId)
                            ->where('parent_id', $parentId)
                            ->where('type', 'cash')
                            ->where('allow_posting', 1)
                            ->where('id', '!=', $targetId)
                            ->pluck('id');

                        foreach ($extraCashIds as $extraCashId) {
                            $this->mergeAccount((int) $extraCashId, $targetId, $parentId, true);
                        }
                    }
                }
            });
        }
    }

    private function ensureAccount(
        int $storeId,
        string $code,
        string $name,
        string $type,
        ?int $parentId,
        bool $allowPosting,
        ?int $paymentMethodId
    ): int {
        $id = DB::table('accounts')->where('store_id', $storeId)->where('code', $code)->value('id');
        if ($id) {
            DB::table('accounts')->where('id', $id)->update([
                'parent_id' => $parentId,
                'allow_posting' => $allowPosting ? 1 : 0,
                'is_system' => 1,
                'is_active' => 1,
                'status' => 'active',
                'updated_at' => now(),
            ]);
            return (int) $id;
        }

        return (int) DB::table('accounts')->insertGetId([
            'store_id' => $storeId,
            'payment_method_id' => $paymentMethodId,
            'name' => $name,
            'opening_balance' => 0,
            'is_active' => 1,
            'is_primary' => $code === 'CASH-PETTY' ? 1 : 0,
            'parent_id' => $parentId,
            'code' => $code,
            'type' => $type,
            'journal_opening_balance' => 0,
            'current_balance' => 0,
            'status' => 'active',
            'is_system' => 1,
            'allow_posting' => $allowPosting ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function mergeAccount(int $sourceId, int $targetId, int $parentId, bool $makePrimary): void
    {
        if ($sourceId === $targetId) {
            return;
        }

        $source = DB::table('accounts')->where('id', $sourceId)->first();
        $target = DB::table('accounts')->where('id', $targetId)->first();
        if (! $source || ! $target) {
            return;
        }

        foreach ($this->accountReferenceColumns() as $reference) {
            DB::table($reference->table_name)
                ->where($reference->column_name, $sourceId)
                ->update([$reference->column_name => $targetId]);
        }

        DB::table('accounts')->where('id', $targetId)->update([
            'payment_method_id' => $target->payment_method_id ?: $source->payment_method_id,
            'opening_balance' => (float) $target->opening_balance + (float) $source->opening_balance,
            'journal_opening_balance' => (float) $target->journal_opening_balance + (float) $source->journal_opening_balance,
            'current_balance' => (float) $target->current_balance + (float) $source->current_balance,
            'is_primary' => $makePrimary ? 1 : (int) $target->is_primary,
            'updated_at' => now(),
        ]);

        DB::table('accounts')->where('id', $sourceId)->update([
            'parent_id' => $parentId,
            'code' => 'LEGACY-MERGED-' . $sourceId,
            'name' => 'Merged legacy account #' . $sourceId,
            'status' => 'inactive',
            'is_active' => 0,
            'is_primary' => 0,
            'is_system' => 1,
            'allow_posting' => 0,
            'opening_balance' => 0,
            'journal_opening_balance' => 0,
            'current_balance' => 0,
            'updated_at' => now(),
        ]);
    }

    private function accountReferenceColumns()
    {
        $columns = [
            'account_id', 'ledger_account_id', 'payment_account_id', 'from_account_id',
            'to_account_id', 'debit_account_id', 'credit_account_id',
        ];

        return DB::table('information_schema.columns')
            ->selectRaw('table_name as table_name, column_name as column_name')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', '!=', 'accounts')
            ->whereIn('column_name', $columns)
            ->get();
    }

    public function down(): void
    {
        // Account-reference consolidation is intentionally not reversed.
    }
};
