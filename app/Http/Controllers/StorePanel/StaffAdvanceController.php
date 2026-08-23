<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\VendorEmployee;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\StaffAdvance;
use App\Models\StorePanel\AccountTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffAdvanceController extends Controller
{
    public function index()
    {
        return view('store-panel::staff_advances.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = StaffAdvance::query()
            ->with([
                'staff:id,f_name,l_name,employee_code,staff_status,status',
                'account:id,name',
            ])
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('salary_month', 'like', "%{$q}%")
                        ->orWhere('advance_date', 'like', "%{$q}%")
                        ->orWhere('amount', 'like', "%{$q}%")
                        ->orWhereHas('staff', function ($s) use ($q) {
                            $s->where('employee_code', 'like', "%{$q}%")
                                ->orWhere('f_name', 'like', "%{$q}%")
                                ->orWhere('l_name', 'like', "%{$q}%")
                                ->orWhere('phone', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%");
                        })
                        ->orWhereHas('account', function ($a) use ($q) {
                            $a->where('name', 'like', "%{$q}%");
                        });
                });
            })
            ->orderByDesc('advance_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::staff_advances.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::staff_advances.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function create()
    {
        $staff = VendorEmployee::query()
            ->where(function ($q) {
                $q->where('staff_status', 'active')
                    ->orWhere('status', 1);
            })
            ->orderBy('f_name')
            ->get([
                'id',
                'f_name',
                'l_name',
                'employee_code',
                'staff_status',
                'status',
            ]);

        $accounts = Account::query()
            ->paymentTransaction()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::staff_advances.create', compact('staff', 'accounts'));
    }

    public function edit(StaffAdvance $advance)
    {
        $advance->load(['staff', 'account']);

        $staff = VendorEmployee::query()
            ->where(function ($q) {
                $q->where('staff_status', 'active')
                    ->orWhere('status', 1);
            })
            ->orWhere('id', $advance->staff_id)
            ->orderBy('f_name')
            ->get([
                'id',
                'f_name',
                'l_name',
                'employee_code',
                'staff_status',
                'status',
            ]);

        $accounts = Account::query()
            ->paymentTransaction()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::staff_advances.edit', compact('advance', 'staff', 'accounts'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        return DB::transaction(function () use ($data) {
            $amount = round((float) $data['amount'], 2);

            $adv = StaffAdvance::create([
                'staff_id' => $data['staff_id'],
                'salary_month' => $data['salary_month'],
                'advance_date' => $data['advance_date'],
                'account_id' => $data['account_id'],
                'amount' => $amount,
                'note' => $data['note'] ?? null,
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            $refNo = $this->generateAdvanceNo();

            AccountTransaction::create([
                'account_id' => $adv->account_id,
                'dc' => 'debit',
                'amount' => $amount,
                'type' => 'staff_advance',

                'reference_no' => $refNo,
                'reference_id' => $adv->id,
                'reference_table' => 'staff_advances',

                'tx_date' => $adv->advance_date,
                'remark' => 'Staff advance (' . $adv->salary_month . ')',
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Advance saved successfully.',
            ]);
        });
    }

    public function update(Request $request, StaffAdvance $advance)
    {
        $data = $this->validateData($request);

        return DB::transaction(function () use ($data, $advance) {
            $amount = round((float) $data['amount'], 2);

            $advance->update([
                'staff_id' => $data['staff_id'],
                'salary_month' => $data['salary_month'],
                'advance_date' => $data['advance_date'],
                'account_id' => $data['account_id'],
                'amount' => $amount,
                'note' => $data['note'] ?? null,
            ]);

            $tx = AccountTransaction::where('type', 'staff_advance')
                ->where('reference_table', 'staff_advances')
                ->where('reference_id', $advance->id)
                ->first();

            if (!$tx) {
                $tx = new AccountTransaction();
                $tx->type = 'staff_advance';
                $tx->reference_table = 'staff_advances';
                $tx->reference_id = $advance->id;
                $tx->dc = 'debit';
                $tx->created_by = \App\StorePanel\Helpers\storeConfigHelper::actorId();
                $tx->reference_no = $this->generateAdvanceNo();
            }

            $tx->account_id = $advance->account_id;
            $tx->amount = $amount;
            $tx->tx_date = $advance->advance_date;
            $tx->remark = 'Staff advance (' . $advance->salary_month . ')';
            $tx->save();

            return response()->json([
                'ok' => true,
                'message' => 'Advance updated successfully.',
            ]);
        });
    }

    public function destroy(StaffAdvance $advance)
    {
        return DB::transaction(function () use ($advance) {
            AccountTransaction::where('type', 'staff_advance')
                ->where('reference_table', 'staff_advances')
                ->where('reference_id', $advance->id)
                ->delete();

            $advance->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Advance deleted successfully.',
            ]);
        });
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'staff_id' => ['required', 'integer', VendorEmployee::existsRuleForCurrentStore()],
            'salary_month' => ['required', 'date_format:Y-m'],
            'advance_date' => ['required', 'date'],
            'account_id' => ['required', 'integer', Account::existsRuleForCurrentStore()],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $validPaymentAccount = Account::query()
            ->paymentTransaction()
            ->whereKey($data['account_id'])
            ->exists();

        if (! $validPaymentAccount) {
            throw ValidationException::withMessages([
                'account_id' => ['Select a valid cash, bank or mobile bank account.'],
            ]);
        }

        return $data;
    }

    private function generateAdvanceNo(): string
    {
        $year = date('Y');

        $last = AccountTransaction::where('type', 'staff_advance')
            ->where('reference_no', 'like', "SADV-{$year}-%")
            ->orderByDesc('id')
            ->value('reference_no');

        $next = 1;

        if ($last && preg_match('/SADV-\d{4}-(\d{6})$/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return 'SADV-' . $year . '-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
