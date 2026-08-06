<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BalanceSheetController extends Controller
{
    private function asOf(Request $request): Carbon
    {
        $d = $request->get('as_of');

        return $d ? Carbon::parse($d)->endOfDay() : now()->endOfDay();
    }

    private function asOfDate(Carbon $asOf): string
    {
        return $asOf->toDateString();
    }

    private function storeId(): ?int
    {
        return storeConfigHelper::storeId();
    }

    private function hasTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function hasCol(string $table, string $col): bool
    {
        try {
            return Schema::hasColumn($table, $col);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function applyStore($query, string $table, ?string $alias = null)
    {
        $storeId = $this->storeId();

        if ($storeId && $this->hasCol($table, 'store_id')) {
            $query->where(($alias ?: $table) . '.store_id', $storeId);
        }

        return $query;
    }

    private function cashBankBalance(Carbon $asOf): float
    {
        $to = $this->asOfDate($asOf);

        $accounts = Account::query()
            ->where('is_active', 1);

        $this->applyStore($accounts, 'accounts');

        $accounts = $accounts->get(['id', 'opening_balance']);

        if ($accounts->isEmpty()) {
            return 0.0;
        }

        $accIds = $accounts->pluck('id')->all();

        $tx = DB::table('store_account_transactions')
            ->selectRaw("
                account_id,
                SUM(CASE WHEN dc = 'credit' THEN amount ELSE 0 END) AS credit_sum,
                SUM(CASE WHEN dc = 'debit' THEN amount ELSE 0 END) AS debit_sum
            ")
            ->whereIn('account_id', $accIds)
            ->where('tx_date', '<=', $to);

        $this->applyStore($tx, 'store_account_transactions');

        $tx = $tx->groupBy('account_id')->get()->keyBy('account_id');

        $total = 0.0;

        foreach ($accounts as $a) {
            $row = $tx[$a->id] ?? null;

            $total += (float) ($a->opening_balance ?? 0)
                + (float) ($row->credit_sum ?? 0)
                - (float) ($row->debit_sum ?? 0);
        }

        return $total;
    }

    private function accountsReceivable(Carbon $asOf): float
    {
        $to = $this->asOfDate($asOf);

        $sales = Sale::query()
            ->whereDate('sale_date', '<=', $to)
            ->where('status', '!=', 'cancelled');

        $this->applyStore($sales, 'sales');

        $salesTotal = (float) $sales->sum('total');

        $salePaid = 0.0;

        if ($this->hasTable('sale_payments')) {
            $q = DB::table('sale_payments')
                ->whereDate('created_at', '<=', $to);

            $this->applyStore($q, 'sale_payments');

            $salePaid = (float) $q->sum('amount');
        }

        $custPaid = 0.0;
        $custDiscount = 0.0;

        if ($this->hasTable('customer_payments')) {
            $q = DB::table('customer_payments')
                ->whereDate('payment_date', '<=', $to);

            $this->applyStore($q, 'customer_payments');

            $custPaid = (float) (clone $q)->sum('amount');
            $custDiscount = (float) (clone $q)->sum('discount');
        }

        $returnsReduce = 0.0;

        if ($this->hasTable('sale_returns')) {
            $q = DB::table('sale_returns')
                ->whereDate('return_date', '<=', $to)
                ->where('status', '!=', 'cancelled');

            $this->applyStore($q, 'sale_returns');

            $returnsReduce = (float) $q->sum(DB::raw('COALESCE(refund_amount, 0) + COALESCE(adjustment_amount, 0)'));
        }

        $opening = 0.0;

        if ($this->hasTable('users') && $this->hasCol('users', 'opening_balance')) {
            $q = DB::table('users');

            $opening = (float) $q->sum('opening_balance');
        }

        return max(0.0, $opening + $salesTotal - ($salePaid + $custPaid + $custDiscount) - $returnsReduce);
    }

    private function accountsPayable(Carbon $asOf): float
    {
        $to = $this->asOfDate($asOf);

        $purchases = Purchase::query()
            ->whereDate('purchase_date', '<=', $to)
            ->where('status', '!=', 'cancelled');

        $this->applyStore($purchases, 'store_purchases');

        $purchasesTotal = (float) $purchases->sum('total');

        $returns = 0.0;

        if ($this->hasTable('purchase_returns')) {
            $q = DB::table('purchase_returns')
                ->whereDate('return_date', '<=', $to)
                ->where('status', '!=', 'cancelled');

            $this->applyStore($q, 'purchase_returns');

            $returns = (float) $q->sum('total');
        }

        $paid = 0.0;

        if ($this->hasTable('supplier_payments')) {
            $q = DB::table('supplier_payments')
                ->whereDate('payment_date', '<=', $to);

            $this->applyStore($q, 'supplier_payments');

            $paid = (float) $q->sum('amount');
        }

        $opening = 0.0;

        if ($this->hasTable('suppliers') && $this->hasCol('suppliers', 'opening_balance')) {
            $q = Supplier::query();

            $this->applyStore($q, 'suppliers');

            $opening = (float) $q->sum('opening_balance');
        }

        return max(0.0, $opening + ($purchasesTotal - $returns) - $paid);
    }

    private function inventoryValue(): float
    {
        if (! $this->hasTable('items') || ! $this->hasCol('items', 'stock')) {
            return 0.0;
        }

        $q = Product::query();

        $this->applyStore($q, 'items');

        return (float) ($q
            ->selectRaw('SUM(COALESCE(warehouse_stocks.qty, 0) * COALESCE(warehouse_stocks.avg_cost, 0)) as total')
            ->value('total') ?? 0);
    }

    private function retainedEarnings(Carbon $asOf): float
    {
        $to = $this->asOfDate($asOf);

        $salesQuery = Sale::query()
            ->whereDate('sale_date', '<=', $to)
            ->where('status', '!=', 'cancelled');

        $this->applyStore($salesQuery, 'sales');

        $sales = (float) $salesQuery->sum('total');

        $cogs = 0.0;

        if ($this->hasTable('sale_items')) {
            $q = DB::table('sale_items as si')
                ->join('sales as s', 's.id', '=', 'si.sale_id')
                ->whereDate('s.sale_date', '<=', $to)
                ->where('s.status', '!=', 'cancelled');

            $this->applyStore($q, 'sales', 's');

            $cogs = (float) $q->sum(DB::raw('COALESCE(si.buy_total, 0)'));
        }

        $expenseQuery = Expense::query()
            ->whereDate('expense_date', '<=', $to);

        $this->applyStore($expenseQuery, 'expenses');

        $expenses = (float) $expenseQuery->sum('amount');

        $salary = 0.0;

        if ($this->hasTable('salary_payments')) {
            $amountCol = $this->hasCol('salary_payments', 'total_amount') ? 'total_amount' : 'amount';

            $q = DB::table('salary_payments')
                ->whereDate('payment_date', '<=', $to);

            $this->applyStore($q, 'salary_payments');

            $salary = (float) $q->sum($amountCol);
        }

        return $sales - $cogs - $expenses - $salary;
    }

    private function build(Request $request): array
    {
        $asOf = $this->asOf($request);

        $cashBank = $this->cashBankBalance($asOf);
        $ar = $this->accountsReceivable($asOf);
        $inventory = $this->inventoryValue();

        $assets = [
            ['key' => 'Cash & Bank (Accounts Balance)', 'amount' => $cashBank],
            ['key' => 'Accounts Receivable (Customer Due)', 'amount' => $ar],
            ['key' => 'Inventory (Stock Value)', 'amount' => $inventory],
        ];

        $totalAssets = array_sum(array_column($assets, 'amount'));

        $ap = $this->accountsPayable($asOf);

        $liabilities = [
            ['key' => 'Accounts Payable (Supplier Due)', 'amount' => $ap],
        ];

        $totalLiabilities = array_sum(array_column($liabilities, 'amount'));

        $retained = $this->retainedEarnings($asOf);
        $balancingEquity = $totalAssets - $totalLiabilities;

        $equity = [
            ['key' => 'Retained Earnings (Sales − COGS − Expense − Salary)', 'amount' => $retained],
            ['key' => 'Equity (Assets − Liabilities)', 'amount' => $balancingEquity],
        ];

        $totalEquity = array_sum(array_column($equity, 'amount'));

        return compact(
            'asOf',
            'assets',
            'totalAssets',
            'liabilities',
            'totalLiabilities',
            'equity',
            'totalEquity',
            'retained',
            'balancingEquity'
        );
    }

    public function index(Request $request)
    {
        return view('store-panel::reports.balance_sheet.index', $this->build($request));
    }

    public function print(Request $request)
    {
        $data = $this->build($request);
        $data['isPrint'] = true;

        return view('store-panel::reports.balance_sheet.print', $data);
    }
}