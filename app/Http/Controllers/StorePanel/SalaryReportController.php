<?php

namespace App\Http\Controllers\StorePanel;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\StorePanel\Helpers\storeConfigHelper;

class SalaryReportController extends Controller
{
    private string $staffTable = 'vendor_employees';

    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return [$fromDate, $toDate];
    }

    private function baseQuery(Carbon $fromDate, Carbon $toDate)
    {
        return DB::table('salary_sheet_items as ssi')
            ->join('salary_sheets as ss', 'ssi.salary_sheet_id', '=', 'ss.id')
            ->join($this->staffTable . ' as st', 'ssi.staff_id', '=', 'st.id')
            ->leftJoin('designations as d', 'st.designation_id', '=', 'd.id')
            ->where('ss.store_id', (int) storeConfigHelper::storeId())
            ->whereBetween('ss.sheet_date', [
                $fromDate->toDateString(),
                $toDate->toDateString(),
            ]);
    }

    private function rows(Carbon $fromDate, Carbon $toDate)
    {
        return $this->baseQuery($fromDate, $toDate)
            ->select([
                'ss.salary_month',
                'ss.sheet_date',

                'st.id as staff_id',
                'st.employee_code',

                // aliases for old report blade compatibility
                'st.f_name as first_name',
                'st.l_name as last_name',

                'st.f_name',
                'st.l_name',
                'st.staff_status',
                'st.status',

                'd.name as designation_name',

                'ssi.basic_salary',
                'ssi.bonus',
                'ssi.deduction',
                'ssi.adjustment',
                'ssi.gross_salary',
                'ssi.advance_amount',
                'ssi.paid_amount',
                'ssi.due_salary',
            ])
            ->orderByDesc('ss.sheet_date')
            ->orderByDesc('ss.salary_month')
            ->orderBy('st.f_name');
    }

    private function stats(Carbon $fromDate, Carbon $toDate): array
    {
        $agg = $this->baseQuery($fromDate, $toDate)
            ->selectRaw('
                COALESCE(SUM(ssi.basic_salary), 0) as total_basic,
                COALESCE(SUM(ssi.bonus), 0) as total_bonus,
                COALESCE(SUM(ssi.deduction), 0) as total_deduction,
                COALESCE(SUM(ssi.adjustment), 0) as total_adjustment,
                COALESCE(SUM(ssi.gross_salary), 0) as total_gross,
                COALESCE(SUM(ssi.advance_amount), 0) as total_advance,
                COALESCE(SUM(ssi.paid_amount), 0) as total_paid,
                COALESCE(SUM(ssi.due_salary), 0) as total_due
            ')
            ->first();

        $totalStaff = $this->baseQuery($fromDate, $toDate)
            ->distinct('st.id')
            ->count('st.id');

        $avgSalary = $totalStaff > 0
            ? ((float) $agg->total_paid / $totalStaff)
            : 0;

        return [
            'totalBasic' => (float) $agg->total_basic,
            'totalBonus' => (float) $agg->total_bonus,
            'totalDeduction' => (float) $agg->total_deduction,
            'totalAdjustment' => (float) $agg->total_adjustment,
            'totalGross' => (float) $agg->total_gross,
            'totalAdvance' => (float) $agg->total_advance,
            'totalPaid' => (float) $agg->total_paid,
            'totalDue' => (float) $agg->total_due,
            'totalStaff' => (int) $totalStaff,
            'avgSalary' => (float) $avgSalary,
        ];
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);

        $rows = $this->rows($fromDate, $toDate)
            ->paginate(50)
            ->withQueryString();

        $s = $this->stats($fromDate, $toDate);

        return view('store-panel::reports.salary.index', compact('fromDate', 'toDate', 'rows', 's'));
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);

        $rows = $this->rows($fromDate, $toDate)->get();
        $s = $this->stats($fromDate, $toDate);

        return view('store-panel::reports.salary.print', compact('fromDate', 'toDate', 'rows', 's'));
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);

        $rows = $this->rows($fromDate, $toDate)->get();

        $filename = "salary-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'Month',
                'Sheet Date',
                'Employee Code',
                'Employee',
                'Designation',
                'Basic',
                'Bonus',
                'Deduction',
                'Adjustment(Prev)',
                'Gross',
                'Advance Amount',
                'Paid Amount',
                'Due',
            ]);

            foreach ($rows as $r) {
                $monthLabel = $r->salary_month
                    ? Carbon::createFromFormat('Y-m', $r->salary_month)->format('F Y')
                    : '';

                $name = trim(($r->f_name ?? $r->first_name ?? '') . ' ' . ($r->l_name ?? $r->last_name ?? ''));

                fputcsv($out, [
                    $monthLabel,
                    Carbon::parse($r->sheet_date)->format('Y-m-d'),
                    $r->employee_code,
                    $name,
                    $r->designation_name,
                    number_format((float) $r->basic_salary, 2, '.', ''),
                    number_format((float) $r->bonus, 2, '.', ''),
                    number_format((float) $r->deduction, 2, '.', ''),
                    number_format((float) $r->adjustment, 2, '.', ''),
                    number_format((float) $r->gross_salary, 2, '.', ''),
                    number_format((float) $r->advance_amount, 2, '.', ''),
                    number_format((float) $r->paid_amount, 2, '.', ''),
                    number_format((float) $r->due_salary, 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}