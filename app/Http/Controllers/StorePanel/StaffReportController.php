<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Designation;
use App\Models\StorePanel\VendorEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffReportController extends Controller
{
    private function filters(Request $request): array
    {
        $designationId = $request->get('designation_id');
        $status = $request->get('status');

        return [$designationId, $status];
    }

    private function baseQuery($designationId, $status)
    {
        return VendorEmployee::query()
            ->with('designation')
            ->when($designationId, fn ($q) => $q->where('designation_id', $designationId))
            ->when($status, fn ($q) => $q->where('staff_status', $status));
    }

    private function buildData(Request $request): array
    {
        [$designationId, $status] = $this->filters($request);

        $table = (new VendorEmployee())->getTable(); // vendor_employees

        $designations = Designation::orderBy('name')->get(['id', 'name']);

        $q = $this->baseQuery($designationId, $status);

        $rows = (clone $q)
            ->select("{$table}.*")
            ->addSelect([
                DB::raw("COALESCE({$table}.monthly_salary, 0) as basic_salary"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.gross_salary)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_salary"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.advance_amount)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_advance"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.deduction)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_deduction"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.paid_amount)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_paid"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.due_salary)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as due_salary"),

                DB::raw("
                    (
                        COALESCE((
                            SELECT SUM(ssi.gross_salary)
                            FROM salary_sheet_items ssi
                            WHERE ssi.staff_id = {$table}.id
                        ), 0)
                        -
                        COALESCE((
                            SELECT SUM(ssi.deduction)
                            FROM salary_sheet_items ssi
                            WHERE ssi.staff_id = {$table}.id
                        ), 0)
                    ) as net_salary
                "),
            ])
            ->orderBy("{$table}.staff_status")
            ->orderBy("{$table}.designation_id")
            ->orderBy("{$table}.f_name")
            ->orderBy("{$table}.l_name")
            ->get();

        $totalStaff = $rows->count();

        $sumBasic   = (float) $rows->sum('basic_salary');
        $sumTotal   = (float) $rows->sum('total_salary');
        $sumAdvance = (float) $rows->sum('total_advance');
        $sumDeduct  = (float) $rows->sum('total_deduction');
        $sumPaid    = (float) $rows->sum('total_paid');
        $sumNet     = (float) $rows->sum('net_salary');
        $sumDue     = (float) $rows->sum('due_salary');

        $avgSalary = $totalStaff > 0 ? ($sumBasic / $totalStaff) : 0;

        $activeCount = VendorEmployee::where('staff_status', 'active')->count();
        $inactiveCount = VendorEmployee::where('staff_status', 'inactive')->count();
        $onLeaveCount = VendorEmployee::where('staff_status', 'on_leave')->count();

        return compact(
            'designationId',
            'status',
            'designations',
            'rows',
            'totalStaff',
            'avgSalary',
            'sumBasic',
            'sumTotal',
            'sumAdvance',
            'sumDeduct',
            'sumPaid',
            'sumNet',
            'sumDue',
            'activeCount',
            'inactiveCount',
            'onLeaveCount'
        );
    }

    public function index(Request $request)
    {
        $data = $this->buildData($request);

        return view('store-panel::reports.staff.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->buildData($request);

        return view('store-panel::reports.staff.print', $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildData($request);

        $filename = 'staff-report-' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Staff Report']);
            fputcsv($out, ['Generated', now()->format('Y-m-d h:i A')]);
            fputcsv($out, ['Designation Filter', $data['designationId'] ?: 'All']);
            fputcsv($out, ['Status Filter', $data['status'] ?: 'All']);
            fputcsv($out, []);

            fputcsv($out, ['Total Staff', (string) $data['totalStaff']]);
            fputcsv($out, ['Sum Basic Salary', number_format($data['sumBasic'], 2, '.', '')]);
            fputcsv($out, ['Sum Total Salary (Gross)', number_format($data['sumTotal'], 2, '.', '')]);
            fputcsv($out, ['Sum Advance', number_format($data['sumAdvance'], 2, '.', '')]);
            fputcsv($out, ['Sum Deduction', number_format($data['sumDeduct'], 2, '.', '')]);
            fputcsv($out, ['Sum Net Salary', number_format($data['sumNet'], 2, '.', '')]);
            fputcsv($out, ['Sum Paid', number_format($data['sumPaid'], 2, '.', '')]);
            fputcsv($out, ['Sum Due', number_format($data['sumDue'], 2, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, [
                'Employee Code',
                'Name',
                'Designation',
                'Phone',
                'Email',
                'Status',
                'Joining Date',
                'Basic Salary',
                'Total Salary',
                'Advance',
                'Deduction',
                'Net Salary',
                'Paid',
                'Due',
            ]);

            foreach ($data['rows'] as $s) {
                $name = trim(($s->f_name ?? '') . ' ' . ($s->l_name ?? ''));

                fputcsv($out, [
                    $s->employee_code,
                    $name,
                    $s->designation?->name,
                    $s->phone,
                    $s->email,
                    $s->staff_status,
                    optional($s->joining_date)->format('Y-m-d'),
                    number_format((float) $s->basic_salary, 2, '.', ''),
                    number_format((float) $s->total_salary, 2, '.', ''),
                    number_format((float) $s->total_advance, 2, '.', ''),
                    number_format((float) $s->total_deduction, 2, '.', ''),
                    number_format((float) $s->net_salary, 2, '.', ''),
                    number_format((float) $s->total_paid, 2, '.', ''),
                    number_format((float) $s->due_salary, 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
