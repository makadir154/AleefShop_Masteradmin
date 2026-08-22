<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\PaymentMethod;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use App\Models\StorePanel\StoreJournalEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(ChartOfAccountsService $coa)
    {
        $coa->ensureDefaults();
        $methods = PaymentMethod::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'code', 'type']);
        $tabs = ChartOfAccountsService::accountTabs();
        $groups = [];
        foreach (array_keys($tabs) as $tab) {
            $groups[$tab] = $coa->rootsForTab($tab);
        }
        $parents = Account::query()->where('allow_posting', 0)->whereNull('parent_id')->where('status', 'active')->orderBy('name')->get();
        $settings = $coa->settingMap();
        return view('store-panel::accounts.index', compact('methods', 'tabs', 'groups', 'parents', 'settings'));
    }

    public function create(ChartOfAccountsService $coa)
    {
        $coa->ensureDefaults();
        $methods = PaymentMethod::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'code', 'type']);
        $parents = Account::query()->where('allow_posting', 0)->whereNull('parent_id')->where('status', 'active')->orderBy('type')->orderBy('name')->get();

        return view('store-panel::accounts.create', compact('methods', 'parents'));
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
            ->addSelect(DB::raw('COALESCE(accounts.current_balance, accounts.opening_balance, 0) as balance'))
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

    public function store(Request $request, ChartOfAccountsService $coa)
    {
        $v = $request->validate([
            'account_kind' => ['nullable', Rule::in(['ledger', 'group'])],
            'parent_id' => ['nullable', Account::existsRuleForCurrentStore()],
            'payment_method_id' => ['nullable', PaymentMethod::existsRuleForCurrentOrGlobalStore()],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:80'],
            'type' => ['required', Rule::in(['asset','cash','bank','liability','equity','income','expense'])],
            'account_no' => ['nullable', 'string', 'max:80'],
            'provider' => ['nullable', 'string', 'max:80'],
            'opening_balance' => ['nullable', 'numeric'],
            'note' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $kind = $v['account_kind'] ?? 'ledger';
        $parent = null;
        if ($kind === 'ledger') {
            if (empty($v['parent_id'])) {
                return back()->withInput()->withErrors(['parent_id' => 'Select a parent group for a ledger account.']);
            }
            $parent = Account::query()->whereKey((int) $v['parent_id'])->whereNull('parent_id')->where('allow_posting', 0)->first();
            if (! $parent) {
                return back()->withInput()->withErrors(['parent_id' => 'Select a valid Chart of Accounts group.']);
            }
            if ($parent->code === 'GROUP-ASSET-CASH'
                && Account::query()->where('parent_id', $parent->id)->where('allow_posting', 1)->exists()) {
                return back()->withInput()->withErrors([
                    'parent_id' => 'Only one cash account is allowed. Edit the existing cash account instead.',
                ]);
            }
        } elseif (in_array($v['type'], ['cash', 'bank'], true)) {
            return back()->withInput()->withErrors(['type' => 'Cash and Bank are posting ledger types. Use Asset for a custom group.']);
        }

        $opening = $kind === 'ledger' ? round((float)($v['opening_balance'] ?? 0), 2) : 0.0;
        $code = strtoupper(trim((string)($v['code'] ?? '')));
        if ($code === '') {
            $prefix = $kind === 'group' ? 'CUSTOM-GROUP-' : 'CUSTOM-';
            $code = $prefix.str_pad((string)((int)Account::query()->max('id') + 1), 5, '0', STR_PAD_LEFT);
        }
        if (Account::query()->where('code', $code)->exists()) {
            return back()->withInput()->withErrors(['code' => 'Account code already exists for this store.']);
        }

        Account::create([
            'parent_id' => $parent?->id,
            'payment_method_id' => $kind === 'ledger' ? ($v['payment_method_id'] ?? null) : null,
            'name' => $v['name'],
            'code' => $code,
            'type' => $v['type'],
            'account_no' => $kind === 'ledger' ? ($v['account_no'] ?? null) : null,
            'provider' => $kind === 'ledger' ? ($v['provider'] ?? null) : null,
            'opening_balance' => $opening,
            'journal_opening_balance' => $opening,
            'current_balance' => $opening,
            'note' => $v['note'] ?? null,
            'status' => $v['status'],
            'is_active' => $v['status'] === 'active',
            'is_primary' => 0,
            'is_system' => 0,
            'allow_posting' => $kind === 'ledger',
        ]);

        $coa->ensureDefaults();

        return redirect()->route('store-panel.accounts.index')->with('success', ucfirst($kind).' account created successfully.');
    }

    public function update(Request $request, Account $account)
    {
        abort_if(!$account->allow_posting, 422, 'Group accounts are controlled by the Chart of Accounts.');
        $v = $request->validate([
            'parent_id' => ['required', Account::existsRuleForCurrentStore()],
            'payment_method_id' => ['nullable', PaymentMethod::existsRuleForCurrentOrGlobalStore()],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['asset','cash','bank','liability','equity','income','expense'])],
            'account_no' => ['nullable', 'string', 'max:80'], 'provider' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:255'], 'status' => ['required', Rule::in(['active','inactive'])],
        ]);
        $parent = Account::query()->whereKey($v['parent_id'])->whereNull('parent_id')->where('allow_posting',0)->firstOrFail();
        if ($parent->code === 'GROUP-ASSET-CASH'
            && Account::query()->where('parent_id', $parent->id)->where('allow_posting', 1)->where('id', '!=', $account->id)->exists()) {
            return back()->withInput()->withErrors([
                'parent_id' => 'Only one cash account is allowed. Edit the existing cash account instead.',
            ]);
        }
        $account->update([
            'parent_id'=>$parent->id,'payment_method_id'=>$v['payment_method_id']??null,'name'=>$v['name'],'type'=>$v['type'],
            'account_no'=>$v['account_no']??null,'provider'=>$v['provider']??null,'note'=>$v['note']??null,'status'=>$v['status'],'is_active'=>$v['status']==='active',
        ]);
        return redirect()->route('store-panel.accounts.index')->with('success', 'Ledger account updated successfully.');
    }
    

    public function destroy(Account $account)
    {
        if ($account->is_system) return back()->withErrors(['account' => 'System chart accounts cannot be deleted.']);
        $hasTransactions = DB::table('store_account_transactions')->where('account_id',$account->id)->exists()
            || StoreJournalEntry::query()->where('account_id',$account->id)->exists();
        if ($hasTransactions) return back()->withErrors(['account' => 'This account has ledger transactions. Mark it inactive instead.']);
        $account->delete();
        return back()->with('success', 'Account deleted.');
    }

    public function ledger(Account $account, Request $request)
    {
        return redirect()->route('store-panel.accounting.reports.index', array_merge($request->query(), [
            'report' => 'general-ledger', 'account_id' => $account->id,
        ]));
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
