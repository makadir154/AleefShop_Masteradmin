<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\User;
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
        $salesTotal = (float) $sales->sum('total');

        // CustomerPayment allocations are mirrored into sale_payments. Counting
        // customer_payments again would count the same cash twice.
        $salePaid = 0.0;
        if ($this->hasTable('sale_payments')) {
            $q = DB::table('sale_payments as sp')
                ->join('sales as s', 's.id', '=', 'sp.sale_id')
                ->where('s.store_id', $this->storeId())
                ->whereDate('sp.created_at', '<=', $to)
                ->where('s.status', '!=', 'cancelled');
            $salePaid = (float) $q->sum('sp.amount');
        }

        $allocatedDiscount = 0.0;
        if ($this->hasTable('customer_payment_allocations')) {
            $q = DB::table('customer_payment_allocations as cpa')
                ->join('customer_payments as cp', 'cp.id', '=', 'cpa.customer_payment_id')
                ->where('cp.store_id', $this->storeId())
                ->where('cpa.kind', 'sale')
                ->whereDate('cp.payment_date', '<=', $to);
            $allocatedDiscount = (float) $q->sum('cpa.discount');
        }

        $returnsReduce = 0.0;
        if ($this->hasTable('sale_returns')) {
            $q = DB::table('sale_returns')
                ->where('store_id', $this->storeId())
                ->whereDate('return_date', '<=', $to)
                ->where('status', '!=', 'cancelled');
            // A return reduces the customer's invoice liability by the returned
            // sale value, not merely by the amount immediately refunded in cash.
            $returnsReduce = (float) $q->sum('total');
        }

        $opening = 0.0;
        if ($this->hasTable('users') && $this->hasCol('users', 'opening_balance')) {
            $opening = (float) User::forCurrentStore()->sum('opening_balance');
        }

        // Opening-balance payments are not attached to a sale, so subtract them
        // separately. Sale-linked collections are already represented above.
        $openingPaid = 0.0;
        $openingDiscount = 0.0;
        if ($this->hasTable('customer_payment_allocations')) {
            $q = DB::table('customer_payment_allocations as cpa')
                ->join('customer_payments as cp', 'cp.id', '=', 'cpa.customer_payment_id')
                ->where('cp.store_id', $this->storeId())
                ->where('cpa.kind', 'opening')
                ->whereDate('cp.payment_date', '<=', $to);
            $openingPaid = (float) (clone $q)->sum('cpa.amount');
            $openingDiscount = (float) (clone $q)->sum('cpa.discount');
        }

        return max(0.0,
            ($opening - $openingPaid - $openingDiscount)
            + $salesTotal - $salePaid - $allocatedDiscount - $returnsReduce
        );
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
        // Warehouse stock is the preferred inventory source when the warehouse
        // module exists. Scope it through warehouses.store_id because
        // warehouse_stocks itself intentionally has no store_id column.
        if ($this->hasTable('warehouse_stocks') && $this->hasTable('warehouses')) {
            return (float) (DB::table('warehouse_stocks as ws')
                ->join('warehouses as w', 'w.id', '=', 'ws.warehouse_id')
                ->where('w.store_id', $this->storeId())
                ->selectRaw('COALESCE(SUM(ws.qty * ws.avg_cost),0) as total')
                ->value('total') ?? 0);
        }

        // Compatibility fallback for installations not yet using warehouses.
        if ($this->hasTable('items') && $this->hasCol('items', 'stock')) {
            $costCol = $this->hasCol('items', 'buy_price') ? 'buy_price'
                : ($this->hasCol('items', 'purchase_price') ? 'purchase_price' : null);

            if ($costCol) {
                $q = DB::table('items')->where('store_id', $this->storeId());
                return (float) ($q->selectRaw("COALESCE(SUM(stock * {$costCol}),0) as total")->value('total') ?? 0);
            }
        }

        return 0.0;
    }

    private function retainedEarnings(Carbon $asOf): float
    {
        $to = $this->asOfDate($asOf);

        $sales = (float) Sale::query()
            ->whereDate('sale_date', '<=', $to)
            ->where('status', '!=', 'cancelled')
            ->sum('total');

        $cogs = 0.0;
        if ($this->hasTable('sale_items')) {
            $q = DB::table('sale_items as si')
                ->join('sales as s', 's.id', '=', 'si.sale_id')
                ->where('s.store_id', $this->storeId())
                ->whereDate('s.sale_date', '<=', $to)
                ->where('s.status', '!=', 'cancelled');
            $cogs = (float) $q->sum(DB::raw('COALESCE(si.buy_total, 0)'));
        }

        $returnedSales = 0.0;
        $returnedCogs = 0.0;
        if ($this->hasTable('sale_returns')) {
            $rq = DB::table('sale_returns as sr')
                ->where('sr.store_id', $this->storeId())
                ->whereDate('sr.return_date', '<=', $to)
                ->where('sr.status', '!=', 'cancelled');
            $returnedSales = (float) (clone $rq)->sum('sr.total');

            if ($this->hasTable('sale_return_items')) {
                $returnedCogs = (float) DB::table('sale_return_items as sri')
                    ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
                    ->where('sr.store_id', $this->storeId())
                    ->whereDate('sr.return_date', '<=', $to)
                    ->where('sr.status', '!=', 'cancelled')
                    ->sum(DB::raw('COALESCE(sri.buy_total, 0)'));
            }
        }

        $expenseQuery = Expense::query()->whereDate('expense_date', '<=', $to);
        $expenses = (float) $expenseQuery->sum('amount');

        $salary = 0.0;
        if ($this->hasTable('salary_payments')) {
            $amountCol = $this->hasCol('salary_payments', 'total_amount') ? 'total_amount' : 'amount';
            $q = DB::table('salary_payments')->whereDate('payment_date', '<=', $to);
            $this->applyStore($q, 'salary_payments');
            $salary = (float) $q->sum($amountCol);
        }

        $netSales = $sales - $returnedSales;
        $netCogs = max(0.0, $cogs - $returnedCogs);

        return $netSales - $netCogs - $expenses - $salary;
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
        $totalEquity = $totalAssets - $totalLiabilities;
        // Retained earnings is a component of equity, not an amount to add on top
        // of Assets - Liabilities. The remainder is presented as contributed /
        // prior-period equity so the statement always balances.
        $balancingEquity = $totalEquity - $retained;

        $equity = [
            ['key' => 'Retained Earnings (Net Sales − Net COGS − Expense − Salary)', 'amount' => $retained],
            ['key' => 'Contributed / Other Equity', 'amount' => $balancingEquity],
        ];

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