<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\Expense;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index()
    {
        return view('store-panel::expenses.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string)$request->get('q',''));

        $items = Expense::query()
            ->with([
                'account:id,name',
                'ledgerAccount:id,name,code'
            ])
            ->when($q, function($qr) use ($q){
                $qr->where('description','like',"%{$q}%")
                   ->orWhere('paid_to','like',"%{$q}%")
                   ->orWhere('amount','like',"%{$q}%")
                   ->orWhere('expense_date','like',"%{$q}%")
                   ->orWhere('reference_no','like',"%{$q}%")
                   ->orWhereHas('account', fn($a)=> $a->where('name','like',"%{$q}%"));
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q'=>$q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::expenses.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::expenses.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function create()
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        $accounts = Account::query()->paymentTransaction()->orderByDesc('is_primary')->orderBy('name')->get(['id','name','account_no','provider','type','is_primary']);
        $expenseLedgers = Account::where('status', 'active')->where('allow_posting', 1)->where('type', 'expense')->orderBy('code')->orderBy('name')->get(['id','code','name']);

        return view('store-panel::expenses.create', compact('accounts','expenseLedgers'));
    }

    public function edit(Expense $expense)
    {
        app(ChartOfAccountsService::class)->ensureDefaults();
        $accounts = Account::query()->paymentTransaction()->orderByDesc('is_primary')->orderBy('name')->get(['id','name','account_no','provider','type','is_primary']);
        $expenseLedgers = Account::where('status', 'active')->where('allow_posting', 1)->where('type', 'expense')->orderBy('code')->orderBy('name')->get(['id','code','name']);

        return view('store-panel::expenses.edit', compact('expense','accounts','expenseLedgers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'account_id' => ['required', Account::existsRuleForCurrentStore()],
            'paid_to' => ['nullable', 'string', 'max:120'],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'receipt' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.ledger_account_id' => ['required', Account::existsRuleForCurrentStore()],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $paymentAccount = Account::query()->paymentTransaction()->with('method:id,name,code,type')->whereKey((int) $data['account_id'])->first();
        if (! $paymentAccount) {
            throw ValidationException::withMessages(['account_id' => 'Select a valid cash, bank or mobile bank account.']);
        }
        $data['payment_method'] = $this->expensePaymentMethod($paymentAccount);

        foreach ($data['items'] as $index => $item) {
            $ledgerOk = Account::query()->whereKey((int) $item['ledger_account_id'])
                ->where('type', 'expense')->where('allow_posting', 1)->exists();
            if (! $ledgerOk) {
                throw ValidationException::withMessages([
                    "items.{$index}.ledger_account_id" => 'Select a valid expense ledger from Chart of Accounts.',
                ]);
            }
        }

        return DB::transaction(function () use ($request, $data) {
            $batchUuid = (string) Str::uuid();
            $reference = trim((string) ($data['reference_no'] ?? ''));
            if ($reference === '') {
                $reference = 'EXP-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            }
            $receiptPath = $request->hasFile('receipt')
                ? $this->saveReceiptToPublic($request->file('receipt'))
                : null;

            $created = collect();
            foreach ($data['items'] as $item) {
                $expense = Expense::create([
                    'expense_date' => $data['expense_date'],
                    'account_id' => $data['account_id'],
                    'ledger_account_id' => $item['ledger_account_id'],
                    'expense_type_id' => null,
                    'description' => $item['description'],
                    'paid_to' => $data['paid_to'] ?? null,
                    'amount' => $item['amount'],
                    'payment_method' => $data['payment_method'],
                    'receipt_path' => $receiptPath,
                    'group_uuid' => $batchUuid,
                    'reference_no' => $reference,
                    'is_active' => 1,
                ]);
                $this->syncAccountTx($expense);
                $created->push($expense);
            }

            return response()->json([
                'ok' => true,
                'message' => $created->count().' expense row(s) saved successfully.',
                'count' => $created->count(),
                'total' => round((float) $created->sum('amount'), 2),
                'reference_no' => $reference,
            ]);
        });
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $this->validateData($request);

        return DB::transaction(function() use ($request, $data, $expense){

            if (!$expense->group_uuid) {
                $data['group_uuid'] = (string) Str::uuid();
            }

            if (!$expense->reference_no) {
                $data['reference_no'] = $data['reference_no'] ?? ('EXP-' . date('Ymd') . '-' . strtoupper(Str::random(6)));
            }

            if ($request->hasFile('receipt')) {
                $oldReceipt = $expense->receipt_path;
                $data['receipt_path'] = $this->saveReceiptToPublic($request->file('receipt'));
                if ($oldReceipt
                    && ! Expense::query()->where('id', '!=', $expense->id)->where('receipt_path', $oldReceipt)->exists()
                    && file_exists(public_path($oldReceipt))) {
                    @unlink(public_path($oldReceipt));
                }
            }

            $expense->update($data);

            // ✅ Update account transaction
            $this->syncAccountTx($expense);

            return response()->json(['ok'=>true,'message'=>'Expense updated successfully.']);
        });
    }

    public function destroy(Expense $expense)
    {
        return DB::transaction(function () use ($expense) {

            // Delete only this expense line's legacy cash transaction. New multi-row
            // vouchers share group_uuid, so group_uuid alone must never delete siblings.
            AccountTransaction::where('type', 'expense')
                ->where(function ($query) use ($expense) {
                    $query->where('reference_id', $expense->id);
                    if ($expense->group_uuid) {
                        $query->orWhere(function ($legacy) use ($expense) {
                            $legacy->whereNull('reference_id')->where('group_uuid', $expense->group_uuid);
                        });
                    }
                })->delete();

            $receiptPath = $expense->receipt_path;
            $expense->delete();

            if ($receiptPath
                && ! Expense::query()->where('receipt_path', $receiptPath)->exists()
                && file_exists(public_path($receiptPath))) {
                @unlink(public_path($receiptPath));
            }

            return response()->json(['ok'=>true,'message'=>'Expense deleted successfully.']);
        });
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'expense_date' => ['required','date'],
            'account_id' => ['required', Account::existsRuleForCurrentStore()],
            'ledger_account_id' => ['required', Account::existsRuleForCurrentStore()],
            'description' => ['required','string','max:255'],
            'paid_to' => ['nullable','string','max:120'],
            'amount' => ['required','numeric','min:0.01'],
            'receipt' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
            'reference_no' => ['nullable','string','max:60'],
        ]);

        $paymentAccount = Account::query()->paymentTransaction()->with('method:id,name,code,type')->whereKey((int) $data['account_id'])->first();
        if (! $paymentAccount) {
            throw ValidationException::withMessages(['account_id' => 'Select a valid cash, bank or mobile bank account.']);
        }
        $data['payment_method'] = $this->expensePaymentMethod($paymentAccount);

        $ledgerOk = Account::query()->whereKey((int) $data['ledger_account_id'])
            ->where('type', 'expense')->where('allow_posting', 1)->exists();
        if (! $ledgerOk) {
            throw ValidationException::withMessages(['ledger_account_id' => 'Select a valid expense ledger from Chart of Accounts.']);
        }

        $data['expense_type_id'] = null;
        return $data;
    }

    private function expensePaymentMethod(Account $account): string
    {
        $type = strtolower((string) ($account->method?->type ?: $account->type ?: ''));
        $code = strtolower((string) ($account->method?->code ?: ''));
        $provider = strtolower((string) ($account->provider ?: ''));
        $haystack = trim($type.' '.$code.' '.$provider);

        if (str_contains($haystack, 'mobile') || str_contains($haystack, 'bkash') || str_contains($haystack, 'nagad') || str_contains($haystack, 'rocket')) {
            return 'mobile_banking';
        }
        if (str_contains($haystack, 'bank')) {
            return 'bank_transfer';
        }

        return 'cash';
    }

    private function syncAccountTx(Expense $expense): void
    {
        $transaction = AccountTransaction::query()
            ->where('type', 'expense')
            ->where('reference_id', $expense->id)
            ->first();

        if (! $transaction && $expense->group_uuid) {
            $transaction = AccountTransaction::query()
                ->where('type', 'expense')
                ->whereNull('reference_id')
                ->where('group_uuid', $expense->group_uuid)
                ->first();
        }

        $values = [
            'account_id' => $expense->account_id,
            'tx_date' => $expense->expense_date,
            'dc' => 'debit',
            'amount' => $expense->amount,
            'reference_no' => $expense->reference_no,
            'reference_id' => $expense->id,
            'reference_table' => 'expenses',
            'group_uuid' => $expense->group_uuid,
            'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            'remark' => trim(($expense->description ?? '') . ($expense->paid_to ? ' | Paid To: '.$expense->paid_to : '')),
        ];

        if ($transaction) {
            $transaction->update($values);
        } else {
            AccountTransaction::create(array_merge(['type' => 'expense'], $values));
        }
    }

    private function saveReceiptToPublic($file): string
    {
        $dir = public_path('expenses');
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        $name = 'rcpt_' . date('Ymd_His') . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);

        return 'expenses/' . $name;
    }
}
