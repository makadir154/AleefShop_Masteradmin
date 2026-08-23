<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\SalaryPayment;
use App\Models\StorePanel\SalaryPaymentItem;
use App\Models\StorePanel\SalarySheet;
use App\Models\StorePanel\VendorEmployee;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SalaryPaymentController extends Controller
{
    public function index(Request $request)
    {
        $mode = $request->get('mode', 'unpaid'); // unpaid|due
        $search = trim((string) $request->get('q', ''));

        // Salary sheets that can still receive a payment.
        $sheetQuery = SalarySheet::query()
            ->withCount('items')
            ->orderByDesc('id');

        if ($mode === 'due') {
            $sheetQuery->where('total_due', '>', 0);
        } else {
            $sheetQuery->where('total_payment', '=', 0)
                ->where('total_due', '>', 0);
        }

        $sheets = $sheetQuery
            ->paginate(10, ['*'], 'sheet_page')
            ->appends([
                'mode' => $mode,
                'q' => $search,
            ]);

        // Actual salary-payment records. Previously these were never loaded on
        // the Salary Payments index, so completed payments disappeared after save.
        $paymentQuery = SalaryPayment::query()
            ->with([
                'sheet:id,salary_month',
                'account:id,name',
            ])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('payment_no', 'like', "%{$search}%")
                        ->orWhere('payment_date', 'like', "%{$search}%")
                        ->orWhere('total_amount', 'like', "%{$search}%")
                        ->orWhere('remark', 'like', "%{$search}%")
                        ->orWhereHas('sheet', function ($sheet) use ($search) {
                            $sheet->where('salary_month', 'like', "%{$search}%");
                        })
                        ->orWhereHas('account', function ($account) use ($search) {
                            $account->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        $payments = $paymentQuery
            ->paginate(10, ['*'], 'payment_page')
            ->appends([
                'mode' => $mode,
                'q' => $search,
            ]);

        return view('store-panel::salary_payments.index', compact(
            'sheets',
            'payments',
            'mode',
            'search'
        ));
    }

    public function create(SalarySheet $salary_sheet)
    {
        $salary_sheet->load([
            'items.staff:id,f_name,l_name,employee_code,staff_status,status',
        ]);

        $this->prepareStaffAliases($salary_sheet);

        $accounts = Account::query()
            ->paymentTransaction()
            ->orderBy('name')
            ->get(['id', 'name']);

        $advMap = DB::table('staff_advances')
            ->selectRaw('staff_id, COALESCE(SUM(amount),0) as total')
            ->where('salary_month', $salary_sheet->salary_month)
            ->groupBy('staff_id')
            ->pluck('total', 'staff_id')
            ->toArray();

        return view('store-panel::salary_payments.create', [
            'sheet' => $salary_sheet,
            'accounts' => $accounts,
            'advMap' => $advMap,
        ]);
    }

    public function store(Request $request, SalarySheet $salary_sheet)
    {
        $salary_sheet->load('items');

        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'account_id' => ['required', 'integer', Account::existsRuleForCurrentStore()],
            'remark' => ['nullable', 'string', 'max:255'],

            'rows' => ['required', 'array', 'min:1'],
            'rows.*.item_id' => ['required', 'integer'],
            'rows.*.staff_id' => ['required', 'integer', VendorEmployee::existsRuleForCurrentStore()],
            'rows.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validPaymentAccount = Account::query()
            ->paymentTransaction()
            ->whereKey($validated['account_id'])
            ->exists();

        if (! $validPaymentAccount) {
            throw ValidationException::withMessages([
                'account_id' => ['Select a valid cash, bank or mobile bank account.'],
            ]);
        }

        $itemsById = $salary_sheet->items->keyBy('id');

        $advMap = DB::table('staff_advances')
            ->selectRaw('staff_id, COALESCE(SUM(amount),0) as total')
            ->where('salary_month', $salary_sheet->salary_month)
            ->groupBy('staff_id')
            ->pluck('total', 'staff_id')
            ->toArray();

        return DB::transaction(function () use ($salary_sheet, $validated, $itemsById, $advMap) {
            $payment = SalaryPayment::create([
                'payment_no' => StoreDocumentNumberService::next(
                    channel: 'SALPAY', targetTable: 'salary_payments', targetColumn: 'payment_no', storeId: storeConfigHelper::storeId()
                ),
                'salary_sheet_id' => $salary_sheet->id,
                'payment_date' => $validated['payment_date'],
                'account_id' => $validated['account_id'],
                'remark' => $validated['remark'] ?? null,
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'total_amount' => 0,
            ]);


            $totalPayNow = 0;

            foreach ($validated['rows'] as $r) {
                $itemId = (int) $r['item_id'];
                $staffId = (int) $r['staff_id'];
                $amount = round((float) ($r['amount'] ?? 0), 2);

                if ($amount <= 0) {
                    continue;
                }

                $sheetItem = $itemsById->get($itemId);

                if (!$sheetItem || (int) $sheetItem->staff_id !== $staffId) {
                    continue;
                }

                $gross = round((float) ($sheetItem->gross_salary ?? 0), 2);
                $adv = round((float) ($advMap[$staffId] ?? 0), 2);
                $paid = round((float) ($sheetItem->paid_amount ?? 0), 2);

                $due = round($gross - ($adv + $paid), 2);

                if ($due <= 0) {
                    $sheetItem->update([
                        'advance_amount' => $adv,
                        'due_salary' => 0,
                    ]);
                    continue;
                }

                $amount = round(min($amount, $due), 2);

                if ($amount <= 0) {
                    continue;
                }

                SalaryPaymentItem::create([
                    'salary_payment_id' => $payment->id,
                    'salary_sheet_item_id' => $sheetItem->id,
                    'staff_id' => $staffId,
                    'amount' => $amount,
                ]);

                $newPaid = round($paid + $amount, 2);
                $newDue = round($gross - ($adv + $newPaid), 2);

                if ($newDue < 0) {
                    $newDue = 0;
                }

                $sheetItem->update([
                    'advance_amount' => $adv,
                    'paid_amount' => $newPaid,
                    'due_salary' => $newDue,
                ]);

                $totalPayNow += $amount;
            }

            $totalPayNow = round($totalPayNow, 2);

            if ($totalPayNow <= 0) {
                $payment->delete();

                return response()->json([
                    'ok' => false,
                    'message' => 'No valid payment amount found.',
                ], 422);
            }

            $payment->update(['total_amount' => $totalPayNow]);

            $salary_sheet->refresh()->load('items');

            $totalGross = round((float) $salary_sheet->items->sum('gross_salary'), 2);
            $totalAdvance = round((float) $salary_sheet->items->sum('advance_amount'), 2);
            $totalPayment = round((float) $salary_sheet->items->sum('paid_amount'), 2);
            $totalDue = round((float) $salary_sheet->items->sum('due_salary'), 2);

            $salary_sheet->update([
                'total_gross' => $totalGross,
                'total_advance' => $totalAdvance,
                'total_payment' => $totalPayment,
                'total_due' => $totalDue,
                'is_closed' => $totalDue <= 0,
                'closed_at' => $totalDue <= 0 ? now() : null,
            ]);

            AccountTransaction::create($this->transactionPayload([
                'account_id' => $payment->account_id,
                'dc' => 'debit',
                'amount' => $totalPayNow,
                'type' => 'staff_salary',
                'reference_no' => $payment->payment_no,
                'reference_id' => $payment->id,
                'reference_table' => 'salary_payments',
                'tx_date' => $payment->payment_date,
                'remark' => $payment->remark ?: ('Salary payment for sheet ' . $salary_sheet->salary_month),
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]));

            return response()->json([
                'ok' => true,
                'message' => 'Salary payment saved!',
                'payment_no' => $payment->payment_no,
                'back_url' => route('store-panel.salary-payments.index'),
            ]);
        });
    }

    public function show(SalaryPayment $salary_payment)
    {
        $salary_payment->load([
            'sheet',
            'account',
            'items.staff:id,f_name,l_name,employee_code,staff_status,status',
        ]);

        foreach ($salary_payment->items as $item) {
            if ($item->staff) {
                $this->prepareSingleStaffAlias($item->staff);
            }
        }

        return view('store-panel::salary_payments.show', compact('salary_payment'));
    }

    private function prepareStaffAliases(SalarySheet $sheet): void
    {
        foreach ($sheet->items as $item) {
            if ($item->staff) {
                $this->prepareSingleStaffAlias($item->staff);
            }
        }
    }

    private function prepareSingleStaffAlias($staff): void
    {
        $staff->setAttribute('first_name', $staff->f_name ?? '');
        $staff->setAttribute('last_name', $staff->l_name ?? '');

        $status = $staff->staff_status ?? $staff->status ?? 'inactive';

        if (is_numeric($status)) {
            $status = (int) $status === 1 ? 'active' : 'inactive';
        }

        $staff->setAttribute('status', $status);
    }

    private function transactionPayload(array $payload): array
    {
        if (!Schema::hasTable('store_account_transactions')) {
            return $payload;
        }

        return collect($payload)
            ->filter(fn ($value, $column) => Schema::hasColumn('store_account_transactions', $column))
            ->all();
    }
}