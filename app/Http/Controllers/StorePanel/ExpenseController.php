<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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
                'type:id,name',
                'account:id,name'
            ])
            ->when($q, function($qr) use ($q){
                $qr->where('description','like',"%{$q}%")
                   ->orWhere('paid_to','like',"%{$q}%")
                   ->orWhere('amount','like',"%{$q}%")
                   ->orWhere('expense_date','like',"%{$q}%")
                   ->orWhere('reference_no','like',"%{$q}%")
                   ->orWhereHas('type', fn($t)=> $t->where('name','like',"%{$q}%"))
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
        $types = ExpenseType::where('status','active')->orderBy('name')->get(['id','name']);
        $accounts = Account::where('is_active', 1)->orderBy('name')->get(['id','name']);

        return view('store-panel::expenses.create', compact('types','accounts'));
    }

    public function edit(Expense $expense)
    {
        $types = ExpenseType::where('status','active')->orderBy('name')->get(['id','name']);
        $accounts = Account::where('is_active', 1)->orderBy('name')->get(['id','name']);

        return view('store-panel::expenses.edit', compact('expense','types','accounts'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        return DB::transaction(function() use ($request, $data){
            $data['group_uuid'] = (string) Str::uuid();
            $data['reference_no'] = $data['reference_no'] ?? ('EXP-' . date('Ymd') . '-' . strtoupper(Str::random(6)));

            if ($request->hasFile('receipt')) {
                $data['receipt_path'] = $this->saveReceiptToPublic($request->file('receipt'));
            }

            $expense = Expense::create($data);

            // ✅ Create account transaction (cash decreases => CREDIT)
            $this->syncAccountTx($expense);

            return response()->json(['ok'=>true,'message'=>'Expense saved successfully.']);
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
                if ($expense->receipt_path && file_exists(public_path($expense->receipt_path))) {
                    @unlink(public_path($expense->receipt_path));
                }
                $data['receipt_path'] = $this->saveReceiptToPublic($request->file('receipt'));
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

            // ✅ delete linked tx first
            AccountTransaction::where('group_uuid', $expense->group_uuid)
                ->where('type', 'expense')
                ->delete();

            if ($expense->receipt_path && file_exists(public_path($expense->receipt_path))) {
                @unlink(public_path($expense->receipt_path));
            }

            $expense->delete();

            return response()->json(['ok'=>true,'message'=>'Expense deleted successfully.']);
        });
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'expense_date' => ['required','date'],
            'account_id' => ['required','exists:accounts,id'],
            'expense_type_id' => ['required','exists:expense_types,id'],
            'description' => ['required','string','max:255'],
            'paid_to' => ['nullable','string','max:120'],
            'amount' => ['required','numeric','min:0.01'],
            'payment_method' => ['required', Rule::in(['cash','bank_transfer','check','credit_card'])],
            'receipt' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
            'reference_no' => ['nullable','string','max:60'],
        ]);
    }

    private function syncAccountTx(Expense $expense): void
    {
        // If you have different column names in store_account_transactions, tell me.
        AccountTransaction::updateOrCreate(
            [
                'group_uuid' => $expense->group_uuid,
                'type'       => 'expense',
            ],
            [
                'account_id'    => $expense->account_id,
                'tx_date'       => $expense->expense_date,
                'dc'            => 'debit', // cash decreases
                'amount'        => $expense->amount,
                'reference_no'  => $expense->reference_no,
                'remark'        => trim(($expense->description ?? '') . ($expense->paid_to ? ' | Paid To: '.$expense->paid_to : '')),
            ]
        );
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
