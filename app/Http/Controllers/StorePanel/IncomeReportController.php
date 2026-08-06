<?php

namespace App\Http\Controllers\StorePanel;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IncomeReportController extends Controller
{
    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return [$fromDate, $toDate];
    }

    /**
     * Daily income (cash-in) grouped by payment day
     * income = sale_payments (created_at day) + customer_payments (payment_date)
     */
    private function baseQuery(Carbon $fromDate, Carbon $toDate)
    {
        $from = $fromDate->toDateString();
        $to   = $toDate->toDateString();

        // ✅ Sale payments daily (POS cash/mixed etc) by created_at date
        $sp = DB::table('sale_payments')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->whereBetween(DB::raw('DATE(sale_payments.created_at)'), [$from, $to])
            ->selectRaw("
                DATE(sale_payments.created_at) as day,
                COUNT(DISTINCT sale_payments.sale_id) as invoices_count,
                SUM(sale_payments.amount) as amount
            ")
            ->groupBy('day');

        // ✅ Customer payments daily (credit collection) by payment_date
        $cp = DB::table('customer_payments')
            ->join('sales', 'sales.id', '=', 'customer_payments.sale_id')
            ->whereBetween('customer_payments.payment_date', [$from, $to])
            ->selectRaw("
                customer_payments.payment_date as day,
                COUNT(DISTINCT customer_payments.sale_id) as invoices_count,
                SUM(customer_payments.amount) as amount
            ")
            ->groupBy('day');

        // union and regroup
        return DB::query()
            ->fromSub($sp->unionAll($cp), 'u')
            ->selectRaw('
                u.day as report_date,
                SUM(u.invoices_count) as invoices_count,
                SUM(u.amount) as total_amount
            ')
            ->groupBy('u.day')
            ->orderByDesc('u.day');
    }

    /**
     * Totals for the same dataset (NO alias re-aggregation)
     */
    private function totals(Carbon $fromDate, Carbon $toDate): array
    {
        $from = $fromDate->toDateString();
        $to   = $toDate->toDateString();

        $sp = DB::table('sale_payments')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->whereBetween(DB::raw('DATE(sale_payments.created_at)'), [$from, $to])
            ->selectRaw("
                DATE(sale_payments.created_at) as day,
                COUNT(DISTINCT sale_payments.sale_id) as invoices_count,
                SUM(sale_payments.amount) as amount
            ")
            ->groupBy('day');

        $cp = DB::table('customer_payments')
            ->join('sales', 'sales.id', '=', 'customer_payments.sale_id')
            ->whereBetween('customer_payments.payment_date', [$from, $to])
            ->selectRaw("
                customer_payments.payment_date as day,
                COUNT(DISTINCT customer_payments.sale_id) as invoices_count,
                SUM(customer_payments.amount) as amount
            ")
            ->groupBy('day');

        // ✅ compute totals from union source directly
        $row = DB::query()
            ->fromSub($sp->unionAll($cp), 'u')
            ->selectRaw('
                COALESCE(SUM(u.amount),0) as totalIncome,
                COUNT(DISTINCT u.day) as totalDays
            ')
            ->first();

        $totalIncome = (float) ($row->totalIncome ?? 0);
        $totalDays   = (int) ($row->totalDays ?? 0);
        $avgDaily    = $totalDays > 0 ? ($totalIncome / $totalDays) : 0;

        return compact('totalIncome', 'totalDays', 'avgDaily');
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);

        $rows = $this->baseQuery($fromDate, $toDate)
            ->paginate(30)
            ->withQueryString();

        $totals = $this->totals($fromDate, $toDate);

        return view('store-panel::reports.income.index', array_merge(compact('fromDate', 'toDate', 'rows'), $totals));
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);

        $rows = $this->baseQuery($fromDate, $toDate)->get();
        $totals = $this->totals($fromDate, $toDate);

        return view('store-panel::reports.income.print', array_merge(compact('fromDate', 'toDate', 'rows'), $totals));
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);

        $rows = $this->baseQuery($fromDate, $toDate)->get();
        $filename = "income-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Invoices', 'Income']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    Carbon::parse($r->report_date)->format('Y-m-d'),
                    (int) ($r->invoices_count ?? 0),
                    number_format((float) $r->total_amount, 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
