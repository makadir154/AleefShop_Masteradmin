<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClosingReportController extends Controller
{
    private function dateFilter(Request $request): Carbon
    {
        $d = $request->get('date');

        return $d ? Carbon::parse($d)->startOfDay() : now()->startOfDay();
    }

    private function storeId(): ?int
    {
        return storeConfigHelper::storeId();
    }

    private function applyStore($query, string $table)
    {
        $storeId = $this->storeId();

        if ($storeId && Schema::hasColumn($table, 'store_id')) {
            $query->where($table . '.store_id', $storeId);
        }

        return $query;
    }

    private function accountBalances(Carbon $date): array
    {
        $day = $date->toDateString();

        $accounts = DB::table('accounts')
            ->leftJoin('payment_methods', 'payment_methods.id', '=', 'accounts.payment_method_id')
            ->select([
                'accounts.id',
                'accounts.name',
                'accounts.account_no',
                'accounts.provider',
                'accounts.opening_balance',
                'payment_methods.name as payment_method',
            ])
            ->where('accounts.is_active', 1);

        $this->applyStore($accounts, 'accounts');

        $accounts = $accounts->orderBy('accounts.name')->get();

        $accIds = $accounts->pluck('id')->all();

        if (empty($accIds)) {
            return [
                'rows' => collect(),
                'totalOpening' => 0,
                'totalIn' => 0,
                'totalOut' => 0,
                'totalClosing' => 0,
            ];
        }

        $before = DB::table('store_account_transactions')
            ->selectRaw("
                account_id,
                SUM(CASE WHEN dc = 'credit' THEN amount ELSE 0 END) AS credit_sum,
                SUM(CASE WHEN dc = 'debit' THEN amount ELSE 0 END) AS debit_sum
            ")
            ->whereIn('account_id', $accIds)
            ->where('tx_date', '<', $day);

        $this->applyStore($before, 'store_account_transactions');

        $before = $before->groupBy('account_id')->get()->keyBy('account_id');

        $today = DB::table('store_account_transactions')
            ->selectRaw("
                account_id,
                SUM(CASE WHEN dc = 'credit' THEN amount ELSE 0 END) AS credit_sum,
                SUM(CASE WHEN dc = 'debit' THEN amount ELSE 0 END) AS debit_sum
            ")
            ->whereIn('account_id', $accIds)
            ->where('tx_date', $day);

        $this->applyStore($today, 'store_account_transactions');

        $today = $today->groupBy('account_id')->get()->keyBy('account_id');

        $rows = $accounts->map(function ($a) use ($before, $today) {
            $b = $before[$a->id] ?? null;
            $t = $today[$a->id] ?? null;

            $opening = (float) ($a->opening_balance ?? 0)
                + (float) ($b->credit_sum ?? 0)
                - (float) ($b->debit_sum ?? 0);

            $in = (float) ($t->credit_sum ?? 0);
            $out = (float) ($t->debit_sum ?? 0);
            $closing = $opening + $in - $out;

            return (object) [
                'id' => $a->id,
                'name' => $a->name,
                'payment_method' => $a->payment_method,
                'account_no' => $a->account_no,
                'provider' => $a->provider,
                'opening' => $opening,
                'in' => $in,
                'out' => $out,
                'closing' => $closing,
            ];
        });

        return [
            'rows' => $rows,
            'totalOpening' => (float) $rows->sum('opening'),
            'totalIn' => (float) $rows->sum('in'),
            'totalOut' => (float) $rows->sum('out'),
            'totalClosing' => (float) $rows->sum('closing'),
        ];
    }

    private function receiptsAndPayments(Carbon $date): array
    {
        $day = $date->toDateString();

        $receipts = DB::table('store_account_transactions as at')
            ->leftJoin('accounts as a', 'a.id', '=', 'at.account_id')
            ->selectRaw('at.type, at.account_id, a.name AS account_name, SUM(at.amount) AS amount')
            ->where('at.tx_date', $day)
            ->where('at.dc', 'credit');

        if ($this->storeId()) {
            $receipts->where('at.store_id', $this->storeId());
        }

        $receipts = $receipts
            ->groupBy('at.type', 'at.account_id', 'a.name')
            ->orderBy('at.type')
            ->orderBy('a.name')
            ->get();

        $payments = DB::table('store_account_transactions as at')
            ->leftJoin('accounts as a', 'a.id', '=', 'at.account_id')
            ->selectRaw('at.type, at.account_id, a.name AS account_name, SUM(at.amount) AS amount')
            ->where('at.tx_date', $day)
            ->where('at.dc', 'debit');

        if ($this->storeId()) {
            $payments->where('at.store_id', $this->storeId());
        }

        $payments = $payments
            ->groupBy('at.type', 'at.account_id', 'a.name')
            ->orderBy('at.type')
            ->orderBy('a.name')
            ->get();

        return [
            'receipts' => $receipts,
            'payments' => $payments,
            'totalReceipts' => (float) $receipts->sum('amount'),
            'totalPayments' => (float) $payments->sum('amount'),
        ];
    }

    private function expenseBreakdown(Carbon $date): array
    {
        $day = $date->toDateString();

        if (! Schema::hasTable('expenses')) {
            return ['expenseRows' => collect(), 'expenseTotal' => 0];
        }

        $rows = DB::table('expenses as e')
            ->leftJoin('accounts as ledger', 'ledger.id', '=', 'e.ledger_account_id')
            ->leftJoin('accounts as a', 'a.id', '=', 'e.account_id')
            ->selectRaw('COALESCE(ledger.name, "Unassigned Expense Account") AS expense_type, e.account_id, a.name AS account_name, SUM(e.amount) AS amount')
            ->where('e.expense_date', $day);

        if ($this->storeId()) {
            $rows->where('e.store_id', $this->storeId());
        }

        $rows = $rows
            ->groupBy('expense_type', 'e.account_id', 'a.name')
            ->orderBy('expense_type')
            ->orderBy('a.name')
            ->get();

        return [
            'expenseRows' => $rows,
            'expenseTotal' => (float) $rows->sum('amount'),
        ];
    }

    private function salaryAndAdvance(Carbon $date): array
    {
        $day = $date->toDateString();

        $salaryRows = collect();
        $salaryTotal = 0;

        if (Schema::hasTable('salary_payments')) {
            $salaryAmountColumn = Schema::hasColumn('salary_payments', 'total_amount')
                ? 'sp.total_amount'
                : 'sp.amount';

            $q = DB::table('salary_payments as sp')
                ->leftJoin('accounts as a', 'a.id', '=', 'sp.account_id')
                ->selectRaw("sp.account_id, a.name AS account_name, SUM({$salaryAmountColumn}) AS amount")
                ->where('sp.payment_date', $day);

            if ($this->storeId() && Schema::hasColumn('salary_payments', 'store_id')) {
                $q->where('sp.store_id', $this->storeId());
            }

            $salaryRows = $q
                ->groupBy('sp.account_id', 'a.name')
                ->orderBy('a.name')
                ->get();

            $salaryTotal = (float) $salaryRows->sum('amount');
        }

        $advanceRows = collect();
        $advanceTotal = 0;

        if (Schema::hasTable('staff_advances')) {
            $q = DB::table('staff_advances as sa')
                ->leftJoin('accounts as a', 'a.id', '=', 'sa.account_id')
                ->selectRaw('sa.account_id, a.name AS account_name, SUM(sa.amount) AS amount')
                ->where('sa.advance_date', $day);

            if ($this->storeId() && Schema::hasColumn('staff_advances', 'store_id')) {
                $q->where('sa.store_id', $this->storeId());
            }

            $advanceRows = $q
                ->groupBy('sa.account_id', 'a.name')
                ->orderBy('a.name')
                ->get();

            $advanceTotal = (float) $advanceRows->sum('amount');
        }

        return compact('salaryRows', 'salaryTotal', 'advanceRows', 'advanceTotal');
    }

    private function receivablePayableAsOf(Carbon $date): array
    {
        $to = $date->toDateString();

        $receivableRows = collect();
        $netReceivable = 0;

        if (Schema::hasTable('sales') && Schema::hasTable('users')) {
            $cpSub = DB::table('customer_payments')
                ->selectRaw('sale_id, SUM(amount) AS paid, SUM(discount) AS discount')
                ->where('payment_date', '<=', $to)
                ->groupBy('sale_id');

            if ($this->storeId() && Schema::hasColumn('customer_payments', 'store_id')) {
                $cpSub->where('store_id', $this->storeId());
            }

            $q = DB::table('sales as s')
                ->join('users as u', 'u.id', '=', 's.customer_id')
                ->leftJoinSub($cpSub, 'cp', fn ($j) => $j->on('cp.sale_id', '=', 's.id'))
                ->whereNotNull('s.customer_id')
                ->where('s.sale_date', '<=', $to)
                ->where('s.status', '!=', 'cancelled');

            if ($this->storeId() && Schema::hasColumn('sales', 'store_id')) {
                $q->where('s.store_id', $this->storeId());
            }

            $openingExpr = Schema::hasColumn('users', 'opening_balance')
                ? 'COALESCE(u.opening_balance, 0)'
                : '0';

            $q->selectRaw("
                u.id AS customer_id,
                u.name AS customer_name,
                GREATEST(
                    {$openingExpr}
                    + COALESCE(SUM(s.total), 0)
                    - COALESCE(SUM(cp.paid), 0)
                    - COALESCE(SUM(cp.discount), 0),
                    0
                ) AS due
            ")
                ->groupBy('u.id', 'u.name');

            if (Schema::hasColumn('users', 'opening_balance')) {
                $q->groupBy('u.opening_balance');
            }

            $receivableRows = $q
                ->havingRaw('due > 0')
                ->orderBy('u.name')
                ->get();

            $netReceivable = (float) $receivableRows->sum('due');
        }

        $payableRows = collect();
        $netPayable = 0;

        if (Schema::hasTable('store_purchases') && Schema::hasTable('suppliers')) {
            $purchaseSub = DB::table('store_purchases')
                ->selectRaw('supplier_id, SUM(total) AS purchase_total')
                ->where('purchase_date', '<=', $to)
                ->where('status', '!=', 'cancelled')
                ->groupBy('supplier_id');

            if ($this->storeId() && Schema::hasColumn('store_purchases', 'store_id')) {
                $purchaseSub->where('store_id', $this->storeId());
            }

            $paymentSub = DB::table('supplier_payments')
                ->selectRaw('supplier_id, SUM(amount) AS paid_total')
                ->where('payment_date', '<=', $to)
                ->groupBy('supplier_id');

            if ($this->storeId() && Schema::hasColumn('supplier_payments', 'store_id')) {
                $paymentSub->where('store_id', $this->storeId());
            }

            $q = DB::table('suppliers as sup')
                ->leftJoinSub($purchaseSub, 'p', fn ($j) => $j->on('p.supplier_id', '=', 'sup.id'))
                ->leftJoinSub($paymentSub, 'sp', fn ($j) => $j->on('sp.supplier_id', '=', 'sup.id'));

            if (Schema::hasTable('purchase_returns')) {
                $returnSub = DB::table('purchase_returns')
                    ->selectRaw('supplier_id, SUM(total) AS returned_total')
                    ->where('return_date', '<=', $to)
                    ->where('status', '!=', 'cancelled')
                    ->groupBy('supplier_id');

                if ($this->storeId() && Schema::hasColumn('purchase_returns', 'store_id')) {
                    $returnSub->where('store_id', $this->storeId());
                }

                $q->leftJoinSub($returnSub, 'pr', fn ($j) => $j->on('pr.supplier_id', '=', 'sup.id'));
                $returnExpr = 'COALESCE(pr.returned_total, 0)';
            } else {
                $returnExpr = '0';
            }

            if ($this->storeId() && Schema::hasColumn('suppliers', 'store_id')) {
                $q->where('sup.store_id', $this->storeId());
            }

            $openingExpr = Schema::hasColumn('suppliers', 'opening_balance')
                ? 'COALESCE(sup.opening_balance, 0)'
                : '0';

            $payableRows = $q
                ->selectRaw("
                    sup.id AS supplier_id,
                    sup.name AS supplier_name,
                    GREATEST(
                        {$openingExpr}
                        + COALESCE(p.purchase_total, 0)
                        - {$returnExpr}
                        - COALESCE(sp.paid_total, 0),
                        0
                    ) AS due
                ")
                ->havingRaw('due > 0')
                ->orderBy('sup.name')
                ->get();

            $netPayable = (float) $payableRows->sum('due');
        }

        return compact('receivableRows', 'payableRows', 'netReceivable', 'netPayable');
    }

    private function build(Request $request): array
    {
        $date = $this->dateFilter($request);

        $acc = $this->accountBalances($date);
        $tx = $this->receiptsAndPayments($date);
        $exp = $this->expenseBreakdown($date);
        $sal = $this->salaryAndAdvance($date);
        $rp = $this->receivablePayableAsOf($date);

        $netCash = (float) $tx['totalReceipts'] - (float) $tx['totalPayments'];

        return array_merge(
            ['date' => $date, 'netCash' => $netCash],
            $acc,
            $tx,
            $exp,
            $sal,
            $rp
        );
    }

    public function index(Request $request)
    {
        return view('store-panel::reports.closing.index', $this->build($request));
    }

    public function print(Request $request)
    {
        return view('store-panel::reports.closing.print', $this->build($request));
    }
}