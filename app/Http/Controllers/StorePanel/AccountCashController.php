<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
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
        app(ChartOfAccountsService::class)->ensureDefaults();
        return Account::query()->with('paymentMethod:id,name,code,type')
            ->where('is_active', 1)->where('allow_posting', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'opening_balance', 'current_balance', 'type', 'payment_method_id']);
    }

    private function bankAccounts()
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        return Account::query()->with('paymentMethod:id,name,code,type')
            ->where('is_active', 1)->where('allow_posting', 1)
            ->where(function ($q) {
                $q->where('type', 'bank')
                    ->orWhereHas('paymentMethod', fn ($pm) => $pm->where('type', 'bank'));
            })->orderBy('name')->get(['id','name','opening_balance','current_balance','type','payment_method_id']);
    }

    private function cashMobileAccounts()
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        return Account::query()->with('paymentMethod:id,name,code,type')
            ->where('is_active', 1)->where('allow_posting', 1)
            ->where(function ($q) {
                $q->where('type', 'cash')
                    ->orWhereHas('paymentMethod', fn ($pm) => $pm->whereIn('type', ['cash','mobile']));
            })->orderBy('name')->get(['id','name','opening_balance','current_balance','type','payment_method_id']);
    }

    private function assertAccountIn($accountId, $accounts, string $field, string $message): Account
    {
        $account = $accounts->firstWhere('id', (int) $accountId);
        if (! $account) {
            throw ValidationException::withMessages([$field => $message]);
        }
        return $account;
    }

    /* -----------------------------
        Deposit CRUD
    ----------------------------- */

    public function depositIndex(Request $request)
    {
        $accountId = $request->get('account_id');
        $from = $request->get('from');
        $to = $request->get('to');

        $accounts = $this->bankAccounts();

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
        return view('store-panel::account_cash.deposit_form', [
            'mode' => 'create', 'tx' => null, 'sourceAccountId' => null,
            'sourceAccounts' => $this->cashMobileAccounts(),
            'targetAccounts' => $this->bankAccounts(),
            'action' => route('store-panel.cash.deposits.store'),
        ]);
    }

    public function depositStore(Request $request)
    {
        $v = $request->validate([
            'source_account_id' => ['required', 'different:account_id', Account::existsRuleForCurrentStore()],
            'account_id' => ['required', Account::existsRuleForCurrentStore()],
            'amount' => ['required', 'numeric', 'min:0.01'], 'tx_date' => ['required', 'date'],
            'reference_no' => ['nullable','string','max:80'], 'remark' => ['nullable','string','max:255'],
        ]);
        DB::transaction(function () use ($v) {
            $source = $this->assertAccountIn($v['source_account_id'], $this->cashMobileAccounts(), 'source_account_id', 'From Account must be a Cash or Mobile Bank account.');
            $target = $this->assertAccountIn($v['account_id'], $this->bankAccounts(), 'account_id', 'To Account must be a Bank account.');
            if ((float)$v['amount'] > $this->accountBalance((int)$source->id)) throw ValidationException::withMessages(['amount'=>'Insufficient cash/mobile account balance.']);
            $group=(string)Str::uuid();
            AccountTransaction::create(['account_id'=>$target->id,'dc'=>'credit','amount'=>$v['amount'],'type'=>'cash_deposit','reference_no'=>$v['reference_no']??null,'tx_date'=>$v['tx_date'],'remark'=>'Deposit from '.$source->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group,'created_by'=>\App\StorePanel\Helpers\storeConfigHelper::actorId()]);
            AccountTransaction::create(['account_id'=>$source->id,'dc'=>'debit','amount'=>$v['amount'],'type'=>'cash_deposit_source','reference_no'=>$v['reference_no']??null,'tx_date'=>$v['tx_date'],'remark'=>'Deposit to '.$target->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group,'created_by'=>\App\StorePanel\Helpers\storeConfigHelper::actorId()]);
        });
        return redirect()->route('store-panel.cash.deposits.index')->with('success','Deposit created: Cash/Mobile → Bank.');
    }

    public function depositEdit(AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_deposit', 404);
        $sourceTx=$tx->group_uuid?AccountTransaction::where('group_uuid',$tx->group_uuid)->where('type','cash_deposit_source')->first():null;
        return view('store-panel::account_cash.deposit_form', [
            'mode'=>'edit','tx'=>$tx->load('account:id,name'),'sourceAccountId'=>$sourceTx?->account_id,
            'sourceAccounts'=>$this->cashMobileAccounts(),'targetAccounts'=>$this->bankAccounts(),
            'action'=>route('store-panel.cash.deposits.update',$tx),
        ]);
    }

    public function depositUpdate(Request $request, AccountTransaction $tx)
    {
        abort_unless($tx->type === 'cash_deposit',404);
        $v=$request->validate(['source_account_id'=>['required','different:account_id',Account::existsRuleForCurrentStore()],'account_id'=>['required',Account::existsRuleForCurrentStore()],'amount'=>['required','numeric','min:0.01'],'tx_date'=>['required','date'],'reference_no'=>['nullable','string','max:80'],'remark'=>['nullable','string','max:255']]);
        DB::transaction(function()use($v,$tx){
            $oldSource=$tx->group_uuid?AccountTransaction::where('group_uuid',$tx->group_uuid)->where('type','cash_deposit_source')->lockForUpdate()->first():null;
            $source=$this->assertAccountIn($v['source_account_id'],$this->cashMobileAccounts(),'source_account_id','From Account must be Cash or Mobile Bank.');
            $target=$this->assertAccountIn($v['account_id'],$this->bankAccounts(),'account_id','To Account must be Bank.');
            $available=$this->accountBalance((int)$source->id,$oldSource?->id); if((float)$v['amount']>$available)throw ValidationException::withMessages(['amount'=>'Insufficient source balance.']);
            $group=$tx->group_uuid?:(string)Str::uuid();
            $tx->update(['account_id'=>$target->id,'amount'=>$v['amount'],'tx_date'=>$v['tx_date'],'reference_no'=>$v['reference_no']??null,'remark'=>'Deposit from '.$source->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group]);
            $payload=['account_id'=>$source->id,'dc'=>'debit','amount'=>$v['amount'],'type'=>'cash_deposit_source','reference_no'=>$v['reference_no']??null,'tx_date'=>$v['tx_date'],'remark'=>'Deposit to '.$target->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group,'created_by'=>\App\StorePanel\Helpers\storeConfigHelper::actorId()];
            $oldSource?$oldSource->update($payload):AccountTransaction::create($payload);
        });
        return redirect()->route('store-panel.cash.deposits.index')->with('success','Deposit updated.');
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

        $accounts = $this->bankAccounts();

        $items = AccountTransaction::query()
            ->with(['account:id,name'])
            ->where('type', 'cash_withdraw')
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->when($from, fn ($q) => $q->whereDate('tx_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('tx_date', '<=', $to))
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($request->all());

        $destinationAccounts = AccountTransaction::query()
            ->whereIn('group_uuid', $items->getCollection()->pluck('group_uuid')->filter()->all())
            ->where('type', 'cash_withdraw_destination')
            ->with('account:id,name')
            ->get()
            ->keyBy('group_uuid');

        return view('store-panel::account_cash.withdraw_index', compact('items', 'accounts', 'accountId', 'from', 'to', 'destinationAccounts'));
    }

    public function withdrawCreate()
    {
        return view('store-panel::account_cash.withdraw_form', [
            'mode'=>'create','tx'=>null,'destinationAccountId'=>null,
            'sourceAccounts'=>$this->bankAccounts(),'destinationAccounts'=>$this->cashMobileAccounts(),
            'action'=>route('store-panel.cash.withdraws.store'),
        ]);
    }

    public function withdrawStore(Request $request)
    {
        $v=$request->validate(['account_id'=>['required',Account::existsRuleForCurrentStore()],'destination_account_id'=>['required','different:account_id',Account::existsRuleForCurrentStore()],'amount'=>['required','numeric','min:0.01'],'tx_date'=>['required','date'],'reference_no'=>['nullable','string','max:80'],'remark'=>['nullable','string','max:255']]);
        DB::transaction(function()use($v){
            $source=$this->assertAccountIn($v['account_id'],$this->bankAccounts(),'account_id','From Account must be a Bank account.');
            $destination=$this->assertAccountIn($v['destination_account_id'],$this->cashMobileAccounts(),'destination_account_id','To Account must be Cash or Mobile Bank.');
            $balance=$this->accountBalance((int)$source->id); if((float)$v['amount']>$balance)throw ValidationException::withMessages(['amount'=>'Insufficient bank balance. Available: '.number_format($balance,2)]);
            $group=(string)Str::uuid();
            AccountTransaction::create(['account_id'=>$source->id,'dc'=>'debit','amount'=>$v['amount'],'type'=>'cash_withdraw','reference_no'=>$v['reference_no']??null,'tx_date'=>$v['tx_date'],'remark'=>'Withdraw to '.$destination->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group,'created_by'=>\App\StorePanel\Helpers\storeConfigHelper::actorId()]);
            AccountTransaction::create(['account_id'=>$destination->id,'dc'=>'credit','amount'=>$v['amount'],'type'=>'cash_withdraw_destination','reference_no'=>$v['reference_no']??null,'tx_date'=>$v['tx_date'],'remark'=>'Withdraw from '.$source->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group,'created_by'=>\App\StorePanel\Helpers\storeConfigHelper::actorId()]);
        });
        return redirect()->route('store-panel.cash.withdraws.index')->with('success','Cash withdrawal created: Bank → Cash/Mobile.');
    }

    public function withdrawEdit(AccountTransaction $tx)
    {
        abort_unless($tx->type==='cash_withdraw',404);
        $destination=$tx->group_uuid?AccountTransaction::where('group_uuid',$tx->group_uuid)->where('type','cash_withdraw_destination')->first():null;
        return view('store-panel::account_cash.withdraw_form',['mode'=>'edit','tx'=>$tx->load('account:id,name'),'destinationAccountId'=>$destination?->account_id,'sourceAccounts'=>$this->bankAccounts(),'destinationAccounts'=>$this->cashMobileAccounts(),'action'=>route('store-panel.cash.withdraws.update',$tx)]);
    }

    public function withdrawUpdate(Request $request, AccountTransaction $tx)
    {
        abort_unless($tx->type==='cash_withdraw',404);
        $v=$request->validate(['account_id'=>['required',Account::existsRuleForCurrentStore()],'destination_account_id'=>['required','different:account_id',Account::existsRuleForCurrentStore()],'amount'=>['required','numeric','min:0.01'],'tx_date'=>['required','date'],'reference_no'=>['nullable','string','max:80'],'remark'=>['nullable','string','max:255']]);
        DB::transaction(function()use($v,$tx){
            $destinationTx=$tx->group_uuid?AccountTransaction::where('group_uuid',$tx->group_uuid)->where('type','cash_withdraw_destination')->lockForUpdate()->first():null;
            $source=$this->assertAccountIn($v['account_id'],$this->bankAccounts(),'account_id','From Account must be Bank.');
            $destination=$this->assertAccountIn($v['destination_account_id'],$this->cashMobileAccounts(),'destination_account_id','To Account must be Cash or Mobile Bank.');
            $available=$this->accountBalance((int)$source->id,$tx->id); if((float)$v['amount']>$available)throw ValidationException::withMessages(['amount'=>'Insufficient bank balance.']);
            $group=$tx->group_uuid?:(string)Str::uuid();
            $tx->update(['account_id'=>$source->id,'amount'=>$v['amount'],'tx_date'=>$v['tx_date'],'reference_no'=>$v['reference_no']??null,'remark'=>'Withdraw to '.$destination->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group]);
            $payload=['account_id'=>$destination->id,'dc'=>'credit','amount'=>$v['amount'],'type'=>'cash_withdraw_destination','reference_no'=>$v['reference_no']??null,'tx_date'=>$v['tx_date'],'remark'=>'Withdraw from '.$source->name.(!empty($v['remark'])?' — '.$v['remark']:''),'group_uuid'=>$group,'created_by'=>\App\StorePanel\Helpers\storeConfigHelper::actorId()];
            $destinationTx?$destinationTx->update($payload):AccountTransaction::create($payload);
        });
        return redirect()->route('store-panel.cash.withdraws.index')->with('success','Withdrawal updated.');
    }

    public function withdrawDestroy(AccountTransaction $tx)
    {
        abort_unless($tx->type==='cash_withdraw',404);
        DB::transaction(function()use($tx){$group=$tx->group_uuid;if($group)AccountTransaction::where('group_uuid',$group)->where('id','!=',$tx->id)->delete();$tx->delete();});
        return back()->with('success','Withdrawal deleted.');
    }

    /* -----------------------------
        Transfer CRUD (Bank → Bank)
    ----------------------------- */

    public function transferIndex(Request $request)
    {
        $fromAcc=$request->get('from_account_id');$toAcc=$request->get('to_account_id');$from=$request->get('from');$to=$request->get('to');
        $accounts=$this->bankAccounts();$storeId=(int)\App\StorePanel\Helpers\storeConfigHelper::storeId();
        $items=DB::table('store_account_transactions as d')
            ->join('store_account_transactions as c',function($j){$j->on('c.group_uuid','=','d.group_uuid')->where('c.type','=','transfer')->where('c.dc','=','credit');})
            ->join('accounts as a_from','a_from.id','=','d.account_id')->join('accounts as a_to','a_to.id','=','c.account_id')
            ->where('a_from.store_id',$storeId)->where('a_to.store_id',$storeId)->where('d.type','transfer')->where('d.dc','debit')
            ->when($fromAcc,fn($q)=>$q->where('d.account_id',$fromAcc))->when($toAcc,fn($q)=>$q->where('c.account_id',$toAcc))
            ->when($from,fn($q)=>$q->whereDate('d.tx_date','>=',$from))->when($to,fn($q)=>$q->whereDate('d.tx_date','<=',$to))
            ->select(['d.id','d.group_uuid','d.account_id','d.tx_date','d.reference_no','d.remark','d.amount','d.created_at',DB::raw('a_from.name as from_account_name'),DB::raw('a_to.name as to_account_name')])
            ->orderByDesc('d.id')->paginate(15)->appends($request->all());
        return view('store-panel::account_cash.transfer_index',compact('items','accounts','fromAcc','toAcc','from','to'));
    }

    public function transferCreate()
    {
        return view('store-panel::account_cash.transfer_form',['mode'=>'create','debitRow'=>null,'creditRow'=>null,'accounts'=>$this->bankAccounts(),'action'=>route('store-panel.cash.transfers.store')]);
    }

    public function transferStore(Request $request)
    {
        $v = $request->validate([
            'from_account_id' => ['required', Account::existsRuleForCurrentStore(), 'different:to_account_id'],
            'to_account_id'   => ['required', Account::existsRuleForCurrentStore()],
            'amount'          => ['required', 'numeric', 'min:0.01'],
            'tx_date'         => ['required', 'date'],
            'reference_no'    => ['nullable', 'string', 'max:80'],
            'remark'          => ['nullable', 'string', 'max:255'],
        ]);

        $banks = $this->bankAccounts();
        $this->assertAccountIn($v['from_account_id'], $banks, 'from_account_id', 'From Account must be a Bank account.');
        $this->assertAccountIn($v['to_account_id'], $banks, 'to_account_id', 'To Account must be a Bank account.');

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

        $accounts = $this->bankAccounts();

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
            'from_account_id' => ['required', Account::existsRuleForCurrentStore(), 'different:to_account_id'],
            'to_account_id'   => ['required', Account::existsRuleForCurrentStore()],
            'amount'          => ['required', 'numeric', 'min:0.01'],
            'tx_date'         => ['required', 'date'],
            'reference_no'    => ['nullable', 'string', 'max:80'],
            'remark'          => ['nullable', 'string', 'max:255'],
        ]);

        $banks = $this->bankAccounts();
        $this->assertAccountIn($v['from_account_id'], $banks, 'from_account_id', 'From Account must be a Bank account.');
        $this->assertAccountIn($v['to_account_id'], $banks, 'to_account_id', 'To Account must be a Bank account.');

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

            $debitRow = $rows->firstWhere('dc', 'debit');
            if ($debitRow) {
                app(\App\StorePanel\Services\Accounting\AccountingJournalService::class)
                    ->void('cash_transfer', (int) $debitRow->id, 'posted', (int) $debitRow->store_id);
            }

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