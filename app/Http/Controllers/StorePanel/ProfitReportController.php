<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Sale;
use App\Models\StorePanel\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Support\DateRangeFilter;

class ProfitReportController extends Controller
{
    private function filters(Request $request): array
    {
        $range = DateRangeFilter::from($request);
        return [$range['from'], $range['to'], $range];
    }

    private function prevPeriod(Carbon $fromDate, Carbon $toDate): array
    {
        $days = $fromDate->diffInDays($toDate) + 1;
        $prevTo = $fromDate->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();
        return [$prevFrom, $prevTo];
    }

    /**
     * ✅ Salary Expense policy (based on your schema):
     * - Salary Expense = SUM(salary_payments.total_amount) within period by payment_date
     * - Salary Advance: you don't have separate "advance payout" table here,
     *   so keep it 0 (or implement staff_advances table later).
     */
    /**
     * Profit is calculated from the posted double-entry journal. This keeps the
     * result aligned with grocery/pharmacy/restaurant/e-commerce/courier sales,
     * returns, COGS, salary, loyalty and other operating expenses.
     */
    private function sums(Carbon $fromDate, Carbon $toDate): array
    {
        $storeId = storeConfigHelper::storeId();
        $from = $fromDate->toDateString();
        $to = $toDate->toDateString();

        $base = DB::table('store_journal_entries as e')
            ->join('store_journals as j', 'j.id', '=', 'e.journal_id')
            ->join('accounts as a', 'a.id', '=', 'e.account_id')
            ->where('e.store_id', $storeId)
            ->where('j.store_id', $storeId)
            ->where('j.status', 'posted')
            ->whereBetween('j.journal_date', [$from, $to]);

        $income = (float) (clone $base)
            ->where('a.type', 'income')
            ->selectRaw('COALESCE(SUM(e.credit - e.debit),0) as amount')
            ->value('amount');

        $cogs = (float) (clone $base)
            ->where('a.code', 'COGS')
            ->selectRaw('COALESCE(SUM(e.debit - e.credit),0) as amount')
            ->value('amount');

        $salaryPaid = (float) (clone $base)
            ->where('a.code', 'SALARY-EXPENSE')
            ->selectRaw('COALESCE(SUM(e.debit - e.credit),0) as amount')
            ->value('amount');

        $expenseTotal = (float) (clone $base)
            ->where('a.type', 'expense')
            ->selectRaw('COALESCE(SUM(e.debit - e.credit),0) as amount')
            ->value('amount');

        $otherOperatingExpenses = $expenseTotal - $cogs - $salaryPaid;

        return [$income, $cogs, $otherOperatingExpenses, $salaryPaid, 0.0];
    }

    private function buildReport(Carbon $fromDate, Carbon $toDate): array
    {
        [$sales, $cogs, $expenses, $salaryPaid, $salaryAdvance] = $this->sums($fromDate, $toDate);

        $grossProfit = $sales - $cogs;
        $grossMargin = $sales > 0 ? ($grossProfit / $sales) * 100 : 0;

        $opExpExpense = (float) $expenses;
        $opExpSalary  = (float) $salaryPaid;

        $totalOpExp   = $opExpExpense + $opExpSalary;

        $netProfit = $grossProfit - $totalOpExp;
        $netMargin = $sales > 0 ? ($netProfit / $sales) * 100 : 0;

        $salaryAdvanceOut = (float) $salaryAdvance; // currently 0

        return compact(
            'sales',
            'cogs',
            'grossProfit',
            'grossMargin',
            'opExpExpense',
            'opExpSalary',
            'totalOpExp',
            'netProfit',
            'netMargin',
            'salaryAdvanceOut'
        );
    }

    private function buildBreakdown(array $report): array
    {
        $sales = (float) ($report['sales'] ?? 0);

        return [
            ['key' => 'Total Revenue (Sales)', 'amount' => (float)$report['sales'], 'pct' => 100, 'status' => '—'],

            [
                'key' => 'Cost of Goods Sold (COGS)',
                'amount' => (float)$report['cogs'],
                'pct' => $sales > 0 ? ((float)$report['cogs'] / $sales) * 100 : 0,
                'status' => '—'
            ],

            [
                'key' => 'Gross Profit',
                'amount' => (float)$report['grossProfit'],
                'pct' => $sales > 0 ? ((float)$report['grossProfit'] / $sales) * 100 : 0,
                'status' => ((float)$report['grossProfit'] >= 0) ? 'Good' : 'Bad'
            ],

            [
                'key' => 'Operating Expenses (Expense)',
                'amount' => (float)$report['opExpExpense'],
                'pct' => $sales > 0 ? ((float)$report['opExpExpense'] / $sales) * 100 : 0,
                'status' => '—'
            ],

            [
                'key' => 'Operating Expenses (Salary Paid)',
                'amount' => (float)$report['opExpSalary'],
                'pct' => $sales > 0 ? ((float)$report['opExpSalary'] / $sales) * 100 : 0,
                'status' => '—'
            ],

            // Optional info line (kept, but currently 0)
            [
                'key' => 'Salary Advance Out (Not Expense)',
                'amount' => (float)($report['salaryAdvanceOut'] ?? 0),
                'pct' => $sales > 0 ? ((float)($report['salaryAdvanceOut'] ?? 0) / $sales) * 100 : 0,
                'status' => 'Info'
            ],

            [
                'key' => 'Net Profit',
                'amount' => (float)$report['netProfit'],
                'pct' => (float)$report['netMargin'],
                'status' => ((float)$report['netProfit'] >= 0) ? 'Excellent' : 'Loss'
            ],
        ];
    }

    private function calcGrowth(array $current, array $prev): float
    {
        $growth = 0;

        $prevNet = (float)($prev['netProfit'] ?? 0);
        $curNet  = (float)($current['netProfit'] ?? 0);

        if (abs($prevNet) > 0.000001) {
            $growth = (($curNet - $prevNet) / abs($prevNet)) * 100;
        } elseif (abs($curNet) > 0.000001) {
            $growth = 100;
        }

        return (float) $growth;
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate, $range] = $this->filters($request);

        $report = $this->buildReport($fromDate, $toDate);

        [$pFrom, $pTo] = $this->prevPeriod($fromDate, $toDate);
        $prev = $this->buildReport($pFrom, $pTo);

        $growth = $this->calcGrowth($report, $prev);
        $breakdown = $this->buildBreakdown($report);

        return view('store-panel::reports.profit.index', compact(
            'fromDate', 'toDate', 'report', 'growth', 'breakdown', 'range'
        ) + ['dateModes' => DateRangeFilter::modes()]);
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate, $range] = $this->filters($request);

        $report = $this->buildReport($fromDate, $toDate);

        [$pFrom, $pTo] = $this->prevPeriod($fromDate, $toDate);
        $prev = $this->buildReport($pFrom, $pTo);

        $growth = $this->calcGrowth($report, $prev);
        $breakdown = $this->buildBreakdown($report);

        return view('store-panel::reports.profit.print', compact(
            'fromDate', 'toDate', 'report', 'growth', 'breakdown'
        ));
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate, $range] = $this->filters($request);
        $report = $this->buildReport($fromDate, $toDate);

        $filename = "profit-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($fromDate, $toDate, $report) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Profit Report']);
            fputcsv($out, ['Period', $fromDate->toDateString() . ' to ' . $toDate->toDateString()]);
            fputcsv($out, []);

            $sales = (float)($report['sales'] ?? 0);

            fputcsv($out, ['Metric', 'Amount', 'Percent']);

            fputcsv($out, ['Total Revenue (Sales)', number_format((float)$report['sales'], 2, '.', ''), '100%']);

            fputcsv($out, [
                'Cost of Goods Sold (COGS)',
                number_format((float)$report['cogs'], 2, '.', ''),
                ($sales > 0 ? number_format(((float)$report['cogs'] / $sales) * 100, 2) : '0.00') . '%'
            ]);

            fputcsv($out, [
                'Gross Profit',
                number_format((float)$report['grossProfit'], 2, '.', ''),
                number_format((float)$report['grossMargin'], 2) . '%'
            ]);

            fputcsv($out, [
                'Operating Expenses (Expense)',
                number_format((float)$report['opExpExpense'], 2, '.', ''),
                ($sales > 0 ? number_format(((float)$report['opExpExpense'] / $sales) * 100, 2) : '0.00') . '%'
            ]);

            fputcsv($out, [
                'Operating Expenses (Salary Paid)',
                number_format((float)$report['opExpSalary'], 2, '.', ''),
                ($sales > 0 ? number_format(((float)$report['opExpSalary'] / $sales) * 100, 2) : '0.00') . '%'
            ]);

            fputcsv($out, [
                'Salary Advance Out (Not Expense)',
                number_format((float)($report['salaryAdvanceOut'] ?? 0), 2, '.', ''),
                ($sales > 0 ? number_format(((float)($report['salaryAdvanceOut'] ?? 0) / $sales) * 100, 2) : '0.00') . '%'
            ]);

            fputcsv($out, [
                'Net Profit',
                number_format((float)$report['netProfit'], 2, '.', ''),
                number_format((float)$report['netMargin'], 2) . '%'
            ]);

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
