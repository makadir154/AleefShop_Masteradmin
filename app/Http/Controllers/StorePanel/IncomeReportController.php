<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IncomeReportController extends Controller
{
    private const CASH_IN_TYPES = ['sale', 'sale_payment', 'customer_payment', 'courier_payment', 'income'];

    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return [$fromDate, $toDate];
    }

    /**
     * Cash-in must have one accounting source of truth. Sale payments created by
     * CustomerPayment are mirrored into sale_payments, so summing both payment
     * tables double-counts collections. The account ledger records the actual
     * movement once and is therefore the canonical source for this report.
     */
    private function baseQuery(Carbon $fromDate, Carbon $toDate)
    {
        $from = $fromDate->toDateString();
        $to   = $toDate->toDateString();

        return DB::table('store_account_transactions as t')
            ->where('t.store_id', storeConfigHelper::storeId())
            ->where('t.dc', 'credit')
            ->whereIn('t.type', self::CASH_IN_TYPES)
            ->whereBetween('t.tx_date', [$from, $to])
            ->selectRaw("\n                t.tx_date as report_date,\n                COUNT(DISTINCT CASE\n                    WHEN t.reference_id IS NOT NULL THEN CONCAT(COALESCE(t.reference_table, t.type), ':', t.reference_id)\n                    ELSE CONCAT('tx:', t.id)\n                END) as invoices_count,\n                COALESCE(SUM(t.amount), 0) as total_amount\n            ")
            ->groupBy('t.tx_date')
            ->orderByDesc('t.tx_date');
    }

    private function totals(Carbon $fromDate, Carbon $toDate): array
    {
        $from = $fromDate->toDateString();
        $to   = $toDate->toDateString();

        $row = DB::table('store_account_transactions as t')
            ->where('t.store_id', storeConfigHelper::storeId())
            ->where('t.dc', 'credit')
            ->whereIn('t.type', self::CASH_IN_TYPES)
            ->whereBetween('t.tx_date', [$from, $to])
            ->selectRaw('COALESCE(SUM(t.amount),0) as totalIncome, COUNT(DISTINCT t.tx_date) as totalDays')
            ->first();

        $totalIncome = (float) ($row->totalIncome ?? 0);
        $totalDays   = (int) ($row->totalDays ?? 0);
        $avgDaily    = $totalDays > 0 ? ($totalIncome / $totalDays) : 0;

        return compact('totalIncome', 'totalDays', 'avgDaily');
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);
        $rows = $this->baseQuery($fromDate, $toDate)->paginate(30)->withQueryString();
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
            fputcsv($out, ['Date', 'References', 'Income']);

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
