<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\SalarySheet;
use App\Models\StorePanel\SalarySheetItem;
use App\Models\StorePanel\VendorEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalarySheetController extends Controller
{
    public function index()
    {
        $sheets = SalarySheet::query()
            ->latest('id')
            ->paginate(10);

        return view('store-panel::salary_sheets.index', compact('sheets'));
    }

    /**
     * Carry map: staff_id => last due_salary (can be + or -)
     */
    private function lastDueMap(): array
    {
        $lastIds = SalarySheetItem::query()
            ->selectRaw('staff_id, MAX(salary_sheet_id) as last_sheet_id')
            ->groupBy('staff_id');

        $rows = SalarySheetItem::query()
            ->joinSub($lastIds, 'x', function ($join) {
                $join->on('salary_sheet_items.staff_id', '=', 'x.staff_id')
                    ->on('salary_sheet_items.salary_sheet_id', '=', 'x.last_sheet_id');
            })
            ->get(['salary_sheet_items.staff_id', 'salary_sheet_items.due_salary']);

        return $rows->pluck('due_salary', 'staff_id')->toArray();
    }

    public function create()
    {
        $staff = VendorEmployee::query()
            ->where('staff_status', 'active')
            ->orderBy('id')
            ->get();

        $carry = $this->lastDueMap(); // staff_id => prev due (+/-)

        return view('store-panel::salary_sheets.create', compact('staff', 'carry'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sheet_date'   => ['required', 'date'],
            'salary_month' => [
                'required',
                'date_format:Y-m',
                Rule::unique('salary_sheets', 'salary_month')
                    ->where(fn ($query) => $query->where('store_id', storeConfigHelper::storeId())),
            ],
            'remark'       => ['nullable', 'string', 'max:255'],

            'items'                => ['required', 'array', 'min:1'],
            'items.*.staff_id'     => ['required', 'integer', VendorEmployee::existsRuleForCurrentStore()],
            'items.*.basic_salary' => ['required', 'numeric', 'min:0'],

            'items.*.bonus'     => ['nullable', 'numeric', 'min:0'],
            'items.*.deduction' => ['nullable', 'numeric', 'min:0'],

            // adjustment will be trusted from DB carry-forward (we accept post but override)
            'items.*.adjustment' => ['nullable', 'numeric'],
        ]);

        $carry = $this->lastDueMap();

        $sheet = DB::transaction(function () use ($validated, $carry) {

            $totals = [
                'basic' => 0,
                'bonus' => 0,
                'deduction' => 0,
                'adjustment' => 0,
                'gross' => 0,
                'advance' => 0, // computed later by advance module
                'payment' => 0, // computed later by salary payment module
                'due' => 0,
            ];

            $sheet = SalarySheet::create([
                'sheet_date'   => $validated['sheet_date'],
                'salary_month' => $validated['salary_month'],
                'remark'       => $validated['remark'] ?? null,
                'created_by'   => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            foreach ($validated['items'] as $row) {

                $staffId   = (int) $row['staff_id'];
                $basic     = (float) ($row['basic_salary'] ?? 0);
                $bonus     = (float) ($row['bonus'] ?? 0);
                $deduction = (float) ($row['deduction'] ?? 0);

                // ✅ trusted carry-forward from previous month due (+/-)
                $adjustment = (float) ($carry[$staffId] ?? 0);

                $gross = ($basic + $bonus + $adjustment) - $deduction;

                // ✅ NO advance/payment here (those are separate modules)
                $advanceAmount = 0.0;
                $paidAmount    = 0.0;

                $due = $gross - ($advanceAmount + $paidAmount);

                SalarySheetItem::create([
                    'salary_sheet_id' => $sheet->id,
                    'staff_id'        => $staffId,
                    'basic_salary'    => $basic,
                    'bonus'           => $bonus,
                    'deduction'       => $deduction,
                    'adjustment'      => $adjustment,
                    'gross_salary'    => $gross,

                    // ✅ new columns (from your updated migration)
                    'advance_amount'  => $advanceAmount,
                    'paid_amount'     => $paidAmount,

                    'due_salary'      => $due,
                ]);

                $totals['basic']      += $basic;
                $totals['bonus']      += $bonus;
                $totals['deduction']  += $deduction;
                $totals['adjustment'] += $adjustment;
                $totals['gross']      += $gross;
                $totals['due']        += $due;
            }

            $sheet->update([
                'total_basic'      => $totals['basic'],
                'total_bonus'      => $totals['bonus'],
                'total_deduction'  => $totals['deduction'],
                'total_adjustment' => $totals['adjustment'],
                'total_gross'      => $totals['gross'],

                // ✅ these remain 0 until modules update
                'total_advance'    => 0,
                'total_payment'    => 0,

                'total_due'        => $totals['due'],
            ]);

            return $sheet;
        });

        return response()->json([
            'ok' => true,
            'message' => 'Salary sheet created!',
            'id' => $sheet->id,
            'print_url' => route('store-panel.salary-sheets.print', $sheet),
        ]);
    }

    public function show(SalarySheet $salary_sheet)
    {
        $salary_sheet->load(['items.staff']);
        return view('store-panel::salary_sheets.show', ['sheet' => $salary_sheet]);
    }

    public function edit(SalarySheet $salary_sheet)
    {
        $salary_sheet->load(['items.staff']);
        return view('store-panel::salary_sheets.edit', ['sheet' => $salary_sheet]);
    }

    public function update(Request $request, SalarySheet $salary_sheet)
    {
        $validated = $request->validate([
            'sheet_date'   => ['required', 'date'],
            'salary_month' => [
                'required',
                'date_format:Y-m',
                Rule::unique('salary_sheets', 'salary_month')
                    ->where(fn ($query) => $query->where('store_id', storeConfigHelper::storeId()))
                    ->ignore($salary_sheet->id),
            ],
            'remark' => ['nullable', 'string', 'max:255'],

            'items'            => ['required', 'array', 'min:1'],
            'items.*.id'       => ['required', 'exists:salary_sheet_items,id'],

            // optional inputs
            'items.*.bonus'     => ['nullable', 'numeric', 'min:0'],
            'items.*.deduction' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($salary_sheet, $validated) {

            $salary_sheet->load('items'); // includes staff_id/basic_salary/adjustment + advance_amount/paid_amount stored

            $postedById = collect($validated['items'])->keyBy('id');

            $totals = [
                'basic' => 0,
                'bonus' => 0,
                'deduction' => 0,
                'adjustment' => 0,
                'gross' => 0,
                'advance' => 0, // keep as sum of stored advance_amount
                'payment' => 0, // keep as sum of stored paid_amount
                'due' => 0,
            ];

            foreach ($salary_sheet->items as $item) {
                $p = $postedById->get($item->id);
                if (!$p) continue;

                $basic     = (float) $item->basic_salary; // locked
                $bonus     = (float) ($p['bonus'] ?? $item->bonus ?? 0);
                $deduction = (float) ($p['deduction'] ?? $item->deduction ?? 0);

                // ✅ adjustment locked (carry-forward already saved)
                $adjustment = (float) ($item->adjustment ?? 0);

                $gross = ($basic + $bonus + $adjustment) - $deduction;

                // ✅ keep current computed amounts (will be updated by other modules)
                $advanceAmount = (float) ($item->advance_amount ?? 0);
                $paidAmount    = (float) ($item->paid_amount ?? 0);

                $due = $gross - ($advanceAmount + $paidAmount);

                $item->update([
                    'bonus'        => $bonus,
                    'deduction'    => $deduction,
                    'gross_salary' => $gross,
                    'due_salary'   => $due,
                ]);

                $totals['basic']      += $basic;
                $totals['bonus']      += $bonus;
                $totals['deduction']  += $deduction;
                $totals['adjustment'] += $adjustment;
                $totals['gross']      += $gross;

                $totals['advance']    += $advanceAmount;
                $totals['payment']    += $paidAmount;

                $totals['due']        += $due;
            }

            $salary_sheet->update([
                'sheet_date'   => $validated['sheet_date'],
                'salary_month' => $validated['salary_month'],
                'remark'       => $validated['remark'] ?? null,

                'total_basic'      => $totals['basic'],
                'total_bonus'      => $totals['bonus'],
                'total_deduction'  => $totals['deduction'],
                'total_adjustment' => $totals['adjustment'],
                'total_gross'      => $totals['gross'],

                // ✅ computed totals based on stored values
                'total_advance'    => $totals['advance'],
                'total_payment'    => $totals['payment'],

                'total_due'        => $totals['due'],
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Salary sheet updated successfully',
            'print_url' => route('store-panel.salary-sheets.print', $salary_sheet),
        ]);
    }

    public function destroy(SalarySheet $salary_sheet)
    {
        DB::transaction(function () use ($salary_sheet) {
            $salary_sheet->items()->delete();
            $salary_sheet->delete();
        });

        return response()->json([
            'ok' => true,
            'message' => 'Salary sheet deleted successfully',
        ]);
    }

    public function print(SalarySheet $salary_sheet)
    {
        $salary_sheet->load(['items.staff']);
        return view('store-panel::salary_sheets.print', ['sheet' => $salary_sheet]);
    }
}
