<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AccountCashController extends Controller
{
    /* -----------------------------
        Helpers (balance from tx)
    ----------------------------- */

    private function accountBalance(int $accountId, ?int $ignoreTxId = null): float
    {
        $opening = (float) DB::table('accounts')
            ->where('id', $accountId)
            ->value('opening_balance');

        $credit = (float) DB::table('store_account_transactions')
            ->where('account_id', $accountId)
            ->where('dc', 'credit')
            ->when($ignoreTxId, fn ($q) => $q->where('id', '!=', $ignoreTxId))
            ->sum('amount');

        $debit = (float) DB::table('store_account_transactions')
            ->where('account_id', $accountId)
            ->where('dc', 'debit')
            ->when($ignoreTxId, fn ($q) => $q->where('id', '!=', $ignoreTxId))
            ->sum('amount');

        return $opening + $credit - $debit;
    }

    private function accountsForSelect()
    {
        return Account::where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'opening_balance']);
    }

    /* -----------------------------
        Deposit CRUD
    ----------------------------- */

    public function depositIndex(Request $request)
    {
        $accountId = $request->get('account_id');
        $from = $request->get('from');
        $to = $request->get('to');

        $accounts = $this->accountsForSelect();

        $items = AccountTransaction::query()
            ->with(['account:id,name'])
            ->where('type', 'cash_deposit')
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->when($from, fn ($q) => $q->whereDate('tx_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('tx_date', '<=', $to))
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($request->all());

        $sourceAccounts = AccountTransaction::query()
            ->whereIn('group_uuid', $items->getCollection()->pluck('group_uuid')->filter()->all())
            ->where('type', 'cash_deposit_source')
            ->with('account:id,name')
            ->get()
            ->keyBy('group_uuid');

        return view('store-panel::account_cash.deposit_index', compact('items', 'accounts', 'accountId', 'from', 'to', 'sourceAccounts'));
    }

    public function depositCreate()
    {
        $accounts = $this->accountsForSelect();

        return view('store-panel::account_cash.deposit_form', [
            'mode' => 'create',
            'tx' => null,
            'accounts' => $accounts,
            'action' => route('store-panel.cash.deposits.store'),
        ]);
    }

    public function depositStore(Request $request)
    {
        $v = $request->validate([
            'account_id'   => ['required', Account::existsRuleForCurrentStore()],
            'source_account_id' => ['nullable', 'different:account_id', 'exists:accounts,id'],
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'tx_date'      => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'remark'       => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($v) {
            $ids = collect([(int) $v['account_id'], (int) ($v['source_account_id'] ?? 0)])->filter()->unique()->sort()->values();
            $accounts = Account::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $target = $accounts->get((int) $v['account_id']);
            $source = !empty($v['source_account_id']) ? $accounts->get((int) $v['source_account_id']) : null;

            if (!$target) {
                throw ValidationException::withMessages(['account_id' => 'Deposit account was not found.']);
            }
            if (!empty($v['source_account_id']) && !$source) {
                throw ValidationException::withMessages(['source_account_id' => 'Source account was not found for this store.']);
            }
            if ($source && (float) $v['amount'] > $this->accountBalance((int) $source->id)) {
                throw ValidationException::withMessages(['amount' => 'Insufficient source account balance.']);
            }

            $group = $source ? (string) Str::uuid() : null;
            AccountTransaction::create([
                'account_id' => $target->id, 'dc' => 'credit', 'amount' => $v['amount'],
                'type' => 'cash_deposit', 'reference_no' => $v['reference_no'] ?? null,
                'tx_date' => $v['tx_date'], 'remark' => $v['remark'] ?? ($source ? 'Deposit from '.$source->name : null),
                'group_uuid' => $group, 'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);
            if ($source) {
                AccountTransaction::create([
                    'account_id' => $source->id, 'dc' => 'debit', 'amount' => $v['amount'],
                    'type' => 'cash_deposit_source', 'reference_no' => $v['reference_no'] ?? null,
                    'tx_date' => $v['tx_date'], 'remark' => 'Deposit to '.$target->name.($v['remark'] ? ' — '.$v['remark'] : ''),
                    'group_uuid' => $group, 'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                ]);
            }
        });

        return redirect()->route('store-panel.cash.deposits.index')->with('success', 'Deposit added successfully.');
    }

    public function depositEdit(AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_deposit', 404);

        $accounts = $this->accountsForSelect();
        $sourceTx = $tx->group_uuid ? AccountTransaction::where('group_uuid', $tx->group_uuid)->where('type', 'cash_deposit_source')->first() : null;

        return view('store-panel::account_cash.deposit_form', [
            'mode' => 'edit',
            'tx' => $tx->load('account:id,name'),
            'accounts' => $accounts,
            'sourceAccountId' => $sourceTx?->account_id,
            'action' => route('store-panel.cash.deposits.update', $tx),
        ]);
    }

    public function depositUpdate(Request $request, AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_deposit', 404);
        $v = $request->validate([
            'account_id' => ['required', 'exists:accounts,id'],
            'source_account_id' => ['nullable', 'different:account_id', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'tx_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($v, $tx) {
            $oldSource = $tx->group_uuid ? AccountTransaction::where('group_uuid', $tx->group_uuid)->where('type', 'cash_deposit_source')->lockForUpdate()->first() : null;
            $ids = collect([$tx->account_id, $oldSource?->account_id, (int)$v['account_id'], (int)($v['source_account_id'] ?? 0)])->filter()->unique()->sort()->values();
            $accounts = Account::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $target = $accounts->get((int)$v['account_id']);
            $source = !empty($v['source_account_id']) ? $accounts->get((int)$v['source_account_id']) : null;
            if (!$target) throw ValidationException::withMessages(['account_id' => 'Deposit account was not found.']);
            if (!empty($v['source_account_id']) && !$source) throw ValidationException::withMessages(['source_account_id' => 'Source account was not found for this store.']);
            if ($source) {
                $available = $this->accountBalance((int)$source->id, $oldSource?->id);
                if ((float)$v['amount'] > $available) throw ValidationException::withMessages(['amount' => 'Insufficient source account balance.']);
            }
            $group = $source ? ($tx->group_uuid ?: (string)Str::uuid()) : null;
            $tx->update([
                'account_id'=>$target->id,'amount'=>$v['amount'],'tx_date'=>$v['tx_date'],
                'reference_no'=>$v['reference_no']??null,'remark'=>$v['remark']??($source?'Deposit from '.$source->name:null),'group_uuid'=>$group,
            ]);
            if ($source) {
                $sourcePayload = [
                    'account_id'=>$source->id,'dc'=>'debit','amount'=>$v['amount'],'type'=>'cash_deposit_source',
                    'reference_no'=>$v['reference_no']??null,'tx_date'=>$v['tx_date'],
                    'remark'=>'Deposit to '.$target->name.($v['remark']?' — '.$v['remark']:''),
                    'group_uuid'=>$group,'created_by'=>\App\StorePanel\Helpers\storeConfigHelper::actorId(),
                ];
                if ($oldSource) {
                    $oldSource->update($sourcePayload);
                } else {
                    AccountTransaction::create($sourcePayload);
                }
            } elseif ($oldSource) {
                $oldSource->delete();
            }
        });
        return redirect()->route('store-panel.cash.deposits.index')->with('success', 'Deposit updated successfully.');
    }

    public function depositDestroy(AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_deposit', 404);
        DB::transaction(function () use ($tx) {
            $group = $tx->group_uuid;
            if ($group) {
                AccountTransaction::where('group_uuid', $group)->where('id', '!=', $tx->id)->delete();
            }
            $tx->delete();
        });
        return back()->with('success', 'Deposit deleted.');
    }

    /* -----------------------------
        Withdraw CRUD
    ----------------------------- */

    public function withdrawIndex(Request $request)
    {
        $accountId = $request->get('account_id');
        $from = $request->get('from');
        $to = $request->get('to');

        $accounts = $this->accountsForSelect();

        $items = AccountTransaction::query()
            ->with(['account:id,name'])
            ->where('type', 'cash_withdraw')
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->when($from, fn ($q) => $q->whereDate('tx_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('tx_date', '<=', $to))
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($request->all());

        return view('store-panel::account_cash.withdraw_index', compact('items', 'accounts', 'accountId', 'from', 'to'));
    }

    public function withdrawCreate()
    {
        $accounts = $this->accountsForSelect();

        return view('store-panel::account_cash.withdraw_form', [
            'mode' => 'create',
            'tx' => null,
            'accounts' => $accounts,
            'action' => route('store-panel.cash.withdraws.store'),
        ]);
    }

    public function withdrawStore(Request $request)
    {
        $v = $request->validate([
            'account_id'   => ['required', Account::existsRuleForCurrentStore()],
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'tx_date'      => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'remark'       => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($v) {
            $account = Account::where('id', $v['account_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $balance = $this->accountBalance((int) $account->id);

            if ((float) $v['amount'] > $balance) {
                throw ValidationException::withMessages([
                    'amount' => 'Insufficient balance. Available balance: ' . number_format($balance, 2),
                ]);
            }

            AccountTransaction::create([
                'account_id'   => $account->id,
                'dc'           => 'debit',
                'amount'       => $v['amount'],
                'type'         => 'cash_withdraw',
                'reference_no' => $v['reference_no'] ?? null,
                'tx_date'      => $v['tx_date'],
                'remark'       => $v['remark'] ?? null,
                'created_by'   => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);
        });

        return redirect()->route('store-panel.cash.withdraws.index')->with('success', 'Withdraw added successfully.');
    }

    public function withdrawEdit(AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_withdraw', 404);

        $accounts = $this->accountsForSelect();

        return view('store-panel::account_cash.withdraw_form', [
            'mode' => 'edit',
            'tx' => $tx->load('account:id,name'),
            'accounts' => $accounts,
            'action' => route('store-panel.cash.withdraws.update', $tx),
        ]);
    }

    public function withdrawUpdate(Request $request, AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_withdraw', 404);

        $v = $request->validate([
            'account_id'   => ['required', Account::existsRuleForCurrentStore()],
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'tx_date'      => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'remark'       => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($v, $tx) {
            $ids = collect([
                (int) $tx->account_id,
                (int) $v['account_id'],
            ])->unique()->sort()->values();

            Account::whereIn('id', $ids)->lockForUpdate()->get();

            $balanceIgnoringOld = $this->accountBalance((int) $v['account_id'], $tx->id);

            if ((float) $v['amount'] > $balanceIgnoringOld) {
                throw ValidationException::withMessages([
                    'amount' => 'Insufficient balance. Available balance: ' . number_format($balanceIgnoringOld, 2),
                ]);
            }

            $tx->update([
                'account_id'   => $v['account_id'],
                'amount'       => $v['amount'],
                'tx_date'      => $v['tx_date'],
                'reference_no' => $v['reference_no'] ?? null,
                'remark'       => $v['remark'] ?? null,
            ]);
        });

        return redirect()->route('store-panel.cash.withdraws.index')->with('success', 'Withdraw updated successfully.');
    }

    public function withdrawDestroy(AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_withdraw', 404);

        DB::transaction(function () use ($tx) {
            Account::where('id', $tx->account_id)->lockForUpdate()->first();
            $tx->delete();
        });

        return back()->with('success', 'Withdraw deleted.');
    }

    /* -----------------------------
        Transfer CRUD (group_uuid)
    ----------------------------- */

    public function transferIndex(Request $request)
    {
        $fromAcc = $request->get('from_account_id');
        $toAcc   = $request->get('to_account_id');
        $from    = $request->get('from');
        $to      = $request->get('to');

        $accounts = $this->accountsForSelect();

        $items = AccountTransaction::query()
            ->from('store_account_transactions as d')
            ->join('store_account_transactions as c', function ($j) {
                $j->on('c.group_uuid', '=', 'd.group_uuid')
                    ->where('c.type', '=', 'transfer')
                    ->where('c.dc', '=', 'credit');
            })
            ->join('accounts as a_from', 'a_from.id', '=', 'd.account_id')
            ->join('accounts as a_to', 'a_to.id', '=', 'c.account_id')
            ->where('d.type', 'transfer')
            ->where('d.dc', 'debit')
            ->when($fromAcc, fn ($q) => $q->where('d.account_id', $fromAcc))
            ->when($toAcc, fn ($q) => $q->where('c.account_id', $toAcc))
            ->when($from, fn ($q) => $q->whereDate('d.tx_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('d.tx_date', '<=', $to))
            ->select([
                'd.id',
                'd.group_uuid',
                'd.account_id',
                'd.tx_date',
                'd.reference_no',
                'd.remark',
                'd.amount',
                'd.created_at',
                DB::raw('a_from.name as from_account_name'),
                DB::raw('a_to.name as to_account_name'),
            ])
            ->orderByDesc('d.id')
            ->paginate(15)
            ->appends($request->all());

        return view('store-panel::account_cash.transfer_index', compact('items', 'accounts', 'fromAcc', 'toAcc', 'from', 'to'));
    }

    public function transferCreate()
    {
        $accounts = $this->accountsForSelect();

        return view('store-panel::account_cash.transfer_form', [
            'mode' => 'create',
            'debitRow' => null,
            'creditRow' => null,
            'accounts' => $accounts,
            'action' => route('store-panel.cash.transfers.store'),
        ]);
    }

    public function transferStore(Request $request)
    {
        $v = $request->validate([
            'from_account_id' => ['required', 'exists:accounts,id', 'different:to_account_id'],
            'to_account_id'   => ['required', 'exists:accounts,id'],
            'amount'          => ['required', 'numeric', 'min:0.01'],
            'tx_date'         => ['required', 'date'],
            'reference_no'    => ['nullable', 'string', 'max:80'],
            'remark'          => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($v) {
            $ids = collect([(int) $v['from_account_id'], (int) $v['to_account_id']])->sort()->values();
            Account::whereIn('id', $ids)->lockForUpdate()->get();

            $fromBal = $this->accountBalance((int) $v['from_account_id']);
            if ($fromBal < (float) $v['amount']) {
                throw ValidationException::withMessages([
                    'amount' => 'Insufficient balance for transfer. Available balance: ' . number_format($fromBal, 2),
                ]);
            }

            $uuid = (string) Str::uuid();

            $fromName = Account::where('id', $v['from_account_id'])->value('name');
            $toName   = Account::where('id', $v['to_account_id'])->value('name');

            AccountTransaction::create([
                'account_id'   => $v['from_account_id'],
                'dc'           => 'debit',
                'amount'       => $v['amount'],
                'type'         => 'transfer',
                'reference_no' => $v['reference_no'] ?? null,
                'tx_date'      => $v['tx_date'],
                'remark'       => $v['remark'] ? "Transfer to {$toName} - {$v['remark']}" : "Transfer to {$toName}",
                'group_uuid'   => $uuid,
                'created_by'   => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            AccountTransaction::create([
                'account_id'   => $v['to_account_id'],
                'dc'           => 'credit',
                'amount'       => $v['amount'],
                'type'         => 'transfer',
                'reference_no' => $v['reference_no'] ?? null,
                'tx_date'      => $v['tx_date'],
                'remark'       => $v['remark'] ? "Transfer from {$fromName} - {$v['remark']}" : "Transfer from {$fromName}",
                'group_uuid'   => $uuid,
                'created_by'   => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);
        });

        return redirect()->route('store-panel.cash.transfers.index')->with('success', 'Transfer created.');
    }

    public function transferEdit(string $group_uuid)
    {
        $debitRow = AccountTransaction::where('type', 'transfer')
            ->where('group_uuid', $group_uuid)
            ->where('dc', 'debit')
            ->firstOrFail();

        $creditRow = AccountTransaction::where('type', 'transfer')
            ->where('group_uuid', $group_uuid)
            ->where('dc', 'credit')
            ->firstOrFail();

        $accounts = $this->accountsForSelect();

        return view('store-panel::account_cash.transfer_form', [
            'mode' => 'edit',
            'debitRow' => $debitRow,
            'creditRow' => $creditRow,
            'accounts' => $accounts,
            'action' => route('store-panel.cash.transfers.update', $group_uuid),
        ]);
    }

    public function transferUpdate(Request $request, string $group_uuid)
    {
        $debitRow = AccountTransaction::where('type', 'transfer')
            ->where('group_uuid', $group_uuid)
            ->where('dc', 'debit')
            ->firstOrFail();

        $creditRow = AccountTransaction::where('type', 'transfer')
            ->where('group_uuid', $group_uuid)
            ->where('dc', 'credit')
            ->firstOrFail();

        $v = $request->validate([
            'from_account_id' => ['required', 'exists:accounts,id', 'different:to_account_id'],
            'to_account_id'   => ['required', 'exists:accounts,id'],
            'amount'          => ['required', 'numeric', 'min:0.01'],
            'tx_date'         => ['required', 'date'],
            'reference_no'    => ['nullable', 'string', 'max:80'],
            'remark'          => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($v, $debitRow, $creditRow) {
            $ids = collect([
                (int) $debitRow->account_id,
                (int) $creditRow->account_id,
                (int) $v['from_account_id'],
                (int) $v['to_account_id'],
            ])->unique()->sort()->values();

            Account::whereIn('id', $ids)->lockForUpdate()->get();

            $balIgnoringOldDebit = $this->accountBalance((int) $v['from_account_id'], $debitRow->id);
            if ($balIgnoringOldDebit < (float) $v['amount']) {
                throw ValidationException::withMessages([
                    'amount' => 'Insufficient balance for transfer. Available balance: ' . number_format($balIgnoringOldDebit, 2),
                ]);
            }

            $fromName = Account::where('id', $v['from_account_id'])->value('name');
            $toName   = Account::where('id', $v['to_account_id'])->value('name');

            $debitRow->update([
                'account_id'   => $v['from_account_id'],
                'amount'       => $v['amount'],
                'tx_date'      => $v['tx_date'],
                'reference_no' => $v['reference_no'] ?? null,
                'remark'       => $v['remark'] ? "Transfer to {$toName} - {$v['remark']}" : "Transfer to {$toName}",
            ]);

            $creditRow->update([
                'account_id'   => $v['to_account_id'],
                'amount'       => $v['amount'],
                'tx_date'      => $v['tx_date'],
                'reference_no' => $v['reference_no'] ?? null,
                'remark'       => $v['remark'] ? "Transfer from {$fromName} - {$v['remark']}" : "Transfer from {$fromName}",
            ]);
        });

        return redirect()->route('store-panel.cash.transfers.index')->with('success', 'Transfer updated.');
    }

    public function transferDestroy(string $group_uuid)
    {
        DB::transaction(function () use ($group_uuid) {
            $rows = AccountTransaction::where('type', 'transfer')
                ->where('group_uuid', $group_uuid)
                ->get();

            if ($rows->isEmpty()) {
                abort(404);
            }

            $ids = $rows->pluck('account_id')->unique()->sort()->values();
            Account::whereIn('id', $ids)->lockForUpdate()->get();

            AccountTransaction::where('type', 'transfer')
                ->where('group_uuid', $group_uuid)
                ->delete();
        });

        return back()->with('success', 'Transfer deleted.');
    }

    public function ledger(Request $request)
    {
        $accounts = Account::where('is_active', 1)->orderBy('name')->get(['id', 'name']);

        $accountId = $request->get('account_id');
        $type      = $request->get('type');
        $from      = $request->get('from');
        $to        = $request->get('to');

        $q = AccountTransaction::query()
            ->with(['account:id,name'])
            ->when($accountId, fn ($qr) => $qr->where('account_id', $accountId))
            ->when($type, fn ($qr) => $qr->where('type', $type))
            ->when($from, fn ($qr) => $qr->whereDate('tx_date', '>=', $from))
            ->when($to, fn ($qr) => $qr->whereDate('tx_date', '<=', $to))
            ->latest('id')
            ->paginate(20)
            ->appends($request->all());

        $uuids = $q->getCollection()->pluck('group_uuid')->filter()->unique()->values();
        $transferPairs = $uuids->isEmpty()
            ? collect()
            : AccountTransaction::query()
                ->with(['account:id,name'])
                ->where('type', 'transfer')
                ->whereIn('group_uuid', $uuids)
                ->get()
                ->groupBy('group_uuid')
                ->map(fn ($rows) => [
                    'debit' => $rows->firstWhere('dc', 'debit'),
                    'credit' => $rows->firstWhere('dc', 'credit'),
                ]);

        return view('store-panel::account_cash.ledger', compact('q', 'accounts', 'accountId', 'type', 'from', 'to', 'transferPairs'));
    }
}