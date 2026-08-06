<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index()
    {
        $methods = PaymentMethod::where('is_active', 1)->orderBy('name')->get(['id', 'name']);
        return view('store-panel::accounts.index', compact('methods'));
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $methodId = $request->get('payment_method_id');
        $status = $request->get('status');
        $items = Account::query()
            ->leftJoin('payment_methods', 'accounts.payment_method_id', '=', 'payment_methods.id')
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('accounts.name', 'like', "%{$q}%")
                        ->orWhere('accounts.account_no', 'like', "%{$q}%")
                        ->orWhere('accounts.provider', 'like', "%{$q}%");
                });
            })
            ->when($methodId, fn($qr) => $qr->where('accounts.payment_method_id', $methodId))
            ->when($status !== null && $status !== '', function ($qr) use ($status) {
                // status filter: active/inactive => is_active boolean
                $qr->where('accounts.is_active', $status === 'active' ? 1 : 0);
            })
            ->select('accounts.*')
            ->addSelect(DB::raw('COALESCE(payment_methods.name, "-") as method_name'))
            ->addSelect(DB::raw("
        (
            COALESCE(accounts.opening_balance,0)
            + COALESCE((SELECT SUM(t.amount) FROM store_account_transactions t WHERE t.account_id = accounts.id AND t.store_id = accounts.store_id AND t.dc='credit'),0)
            - COALESCE((SELECT SUM(t.amount) FROM store_account_transactions t WHERE t.account_id = accounts.id AND t.store_id = accounts.store_id AND t.dc='debit'),0)
        ) as balance
    "))
            ->orderByDesc('accounts.id')
            ->paginate(10)
            ->appends([
                'q' => $q,
                'payment_method_id' => $methodId,
                'status' => $status,
            ]);

        $rowsHtml = view('store-panel::accounts.partials.rows', compact('items'))->render();
        $paginationHtml = view('store-panel::accounts.partials.pagination', compact('items'))->render();

        return response()->json([
            'ok' => true,
            'rows_html' => $rowsHtml,
            'pagination_html' => $paginationHtml,
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'name' => ['required', 'string', 'max:120'],
            'account_no' => ['nullable', 'string', 'max:80'],
            'provider' => ['nullable', 'string', 'max:80'],
            'opening_balance' => ['nullable', 'numeric'],
            'note' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $v['opening_balance'] = $v['opening_balance'] ?? 0;

        // map status => is_active
        $v['is_active'] = ($v['status'] === 'active') ? 1 : 0;
        unset($v['status']);

        // checkbox handling
        $v['is_primary'] = !empty($v['is_primary']) ? 1 : 0;

        return DB::transaction(function () use ($v) {
            // if setting this one primary, reset others
            if (!empty($v['is_primary'])) {
                Account::query()->update(['is_primary' => 0]);
            } else {
                // if no primary exists yet, make first one primary automatically (optional)
                $hasPrimary = Account::where('is_primary', 1)->exists();
                if (!$hasPrimary) {
                    $v['is_primary'] = 1;
                    Account::query()->update(['is_primary' => 0]);
                }
            }

            Account::create($v);

            return response()->json([
                'ok' => true,
                'message' => 'Account created successfully.',
            ]);
        });
    }

    public function update(Request $request, Account $account)
    {
        $v = $request->validate([
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'name' => ['required', 'string', 'max:120'],
            'account_no' => ['nullable', 'string', 'max:80'],
            'provider' => ['nullable', 'string', 'max:80'],
            'opening_balance' => ['nullable', 'numeric'],
            'note' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $v['opening_balance'] = $v['opening_balance'] ?? 0;

        $v['is_active'] = ($v['status'] === 'active') ? 1 : 0;
        unset($v['status']);

        $v['is_primary'] = !empty($v['is_primary']) ? 1 : 0;

        return DB::transaction(function () use ($account, $v) {

            // if making primary, reset all others
            if (!empty($v['is_primary'])) {
                Account::query()->where('id', '!=', $account->id)->update(['is_primary' => 0]);
            } else {
                // optional: prevent "no primary" situation
                $wasPrimary = (bool)$account->is_primary;
                if ($wasPrimary) {
                    // keep it primary if user tries to uncheck and no other primary exists
                    // (you can remove this if you want allow no-primary)
                    $v['is_primary'] = 1;
                }
            }

            $account->update($v);

            return response()->json([
                'ok' => true,
                'message' => 'Account updated successfully.',
            ]);
        });
    }
    

    public function destroy(Account $account)
    {
        return DB::transaction(function () use ($account) {
            $account = Account::query()->lockForUpdate()->findOrFail($account->id);
            $hasTransactions = DB::table('store_account_transactions')
                ->where('account_id', $account->id)
                ->exists();

            if ($hasTransactions) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This account has ledger transactions and cannot be deleted. Mark it inactive instead.',
                ], 422);
            }

            $wasPrimary = (bool) $account->is_primary;
            $account->delete();

            if ($wasPrimary) {
                $next = Account::query()->where('is_active', 1)->orderBy('id')->first();
                if ($next) {
                    Account::query()->update(['is_primary' => 0]);
                    $next->update(['is_primary' => 1]);
                }
            }

            return response()->json([
                'ok' => true,
                'message' => 'Account deleted successfully.',
            ]);
        });
    }

    public function ledger(Account $account, Request $request)
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate   = $to   ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return view('store-panel::accounts.ledger', compact('account', 'fromDate', 'toDate'));
    }

    // AJAX fetch for ledger table
    public function ledgerFetch(Account $account, Request $request)
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate   = $to   ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $perPage = (int)($request->get('per_page') ?? 20);
        $perPage = max(10, min(200, $perPage));

        // ✅ opening balance BEFORE from_date
        $opening = (float)$account->opening_balance;

        $creditBefore = (float) DB::table('store_account_transactions')
            ->where('account_id', $account->id)
            ->where('dc', 'credit')
            ->whereDate('tx_date', '<', $fromDate->toDateString())
            ->sum('amount');

        $debitBefore = (float) DB::table('store_account_transactions')
            ->where('account_id', $account->id)
            ->where('dc', 'debit')
            ->whereDate('tx_date', '<', $fromDate->toDateString())
            ->sum('amount');

        // ✅ Account logic: credit increases, debit decreases
        $openingBalance = $opening + $creditBefore - $debitBefore;

        // ✅ transactions within range
        $items = DB::table('store_account_transactions')
            ->where('account_id', $account->id)
            ->whereBetween('tx_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->orderBy('tx_date')
            ->orderBy('id')
            ->paginate($perPage)
            ->appends([
                'from_date' => $fromDate->format('Y-m-d'),
                'to_date' => $toDate->format('Y-m-d'),
                'per_page' => $perPage,
            ]);

        // ✅ running balance (only for this page, start from openingBalance)
        $running = $openingBalance;
        $rows = [];
        foreach ($items->items() as $t) {
            $debit = $t->dc === 'debit' ? (float)$t->amount : 0;
            $credit = $t->dc === 'credit' ? (float)$t->amount : 0;
            $running = $running + $credit - $debit;

            $t->debit = $debit;
            $t->credit = $credit;
            $t->running_balance = $running;

            $rows[] = $t;
        }

        $rowsHtml = view('store-panel::accounts.partials.ledger_rows', [
            'account' => $account,
            'rows' => $rows,
            'openingBalance' => $openingBalance,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'isFirstPage' => $items->currentPage() === 1,
        ])->render();

        $paginationHtml = view('store-panel::accounts.partials.ledger_pagination', [
            'items' => $items
        ])->render();

        return response()->json([
            'ok' => true,
            'rows_html' => $rowsHtml,
            'pagination_html' => $paginationHtml,
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
            'per_page' => $items->perPage(),
            'from' => $fromDate->format('Y-m-d'),
            'to' => $toDate->format('Y-m-d'),
            'opening_balance' => $openingBalance,
            'closing_balance' => $running,
            'total' => $items->total(),
        ]);
    }

    // Print page
    public function ledgerPrint(Account $account, Request $request)
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate   = $to   ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $opening = (float)$account->opening_balance;

        $creditBefore = (float) DB::table('store_account_transactions')
            ->where('account_id', $account->id)
            ->where('dc', 'credit')
            ->whereDate('tx_date', '<', $fromDate->toDateString())
            ->sum('amount');

        $debitBefore = (float) DB::table('store_account_transactions')
            ->where('account_id', $account->id)
            ->where('dc', 'debit')
            ->whereDate('tx_date', '<', $fromDate->toDateString())
            ->sum('amount');

        $openingBalance = $opening + $creditBefore - $debitBefore;

        $rows = DB::table('store_account_transactions')
            ->where('account_id', $account->id)
            ->whereBetween('tx_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->orderBy('tx_date')
            ->orderBy('id')
            ->get();

        $running = $openingBalance;
        foreach ($rows as $t) {
            $debit = $t->dc === 'debit' ? (float)$t->amount : 0;
            $credit = $t->dc === 'credit' ? (float)$t->amount : 0;
            $running = $running + $credit - $debit;

            $t->debit = $debit;
            $t->credit = $credit;
            $t->running_balance = $running;
        }

        $closingBalance = $running;

        return view('store-panel::accounts.ledger_print', compact(
            'account',
            'fromDate',
            'toDate',
            'openingBalance',
            'closingBalance',
            'rows'
        ));
    }
}
