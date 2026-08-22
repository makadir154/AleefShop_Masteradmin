<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IncomeReportController extends Controller
{
    private function filters(Request $request): array
    {
        $range = DateRangeFilter::from($request);
        return [$range['from'], $range['to'], $range];
    }

    /**
     * Journal income is the canonical source: credit increases income and debit
     * reduces it (for example sales returns). This automatically includes every
     * module that posts through the Store Panel accounting bridge.
     */
    private function baseQuery(Carbon $fromDate, Carbon $toDate)
    {
        return DB::table('store_journal_entries as e')
            ->join('store_journals as j', 'j.id', '=', 'e.journal_id')
            ->join('accounts as a', 'a.id', '=', 'e.account_id')
            ->where('e.store_id', storeConfigHelper::storeId())
            ->where('j.store_id', storeConfigHelper::storeId())
            ->where('j.status', 'posted')
            ->where('a.type', 'income')
            ->whereBetween('j.journal_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->selectRaw('j.journal_date as report_date, COUNT(DISTINCT j.id) as invoices_count, COALESCE(SUM(e.credit - e.debit),0) as total_amount')
            ->groupBy('j.journal_date')
            ->orderByDesc('j.journal_date');
    }

    private function totals(Carbon $fromDate, Carbon $toDate): array
    {
        $row = DB::table('store_journal_entries as e')
            ->join('store_journals as j', 'j.id', '=', 'e.journal_id')
            ->join('accounts as a', 'a.id', '=', 'e.account_id')
            ->where('e.store_id', storeConfigHelper::storeId())
            ->where('j.store_id', storeConfigHelper::storeId())
            ->where('j.status', 'posted')
            ->where('a.type', 'income')
            ->whereBetween('j.journal_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->selectRaw('COALESCE(SUM(e.credit - e.debit),0) as totalIncome, COUNT(DISTINCT j.journal_date) as totalDays')
            ->first();

        $totalIncome = (float) ($row->totalIncome ?? 0);
        $totalDays = (int) ($row->totalDays ?? 0);
        $avgDaily = $totalDays > 0 ? ($totalIncome / $totalDays) : 0;

        return compact('totalIncome', 'totalDays', 'avgDaily');
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate, $range] = $this->filters($request);
        $rows = $this->baseQuery($fromDate, $toDate)->paginate(30)->withQueryString();
        $totals = $this->totals($fromDate, $toDate);

        return view('store-panel::reports.income.index', array_merge(
            compact('fromDate', 'toDate', 'rows', 'range'),
            ['dateModes' => DateRangeFilter::modes()],
            $totals
        ));
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate, $range] = $this->filters($request);
        $rows = $this->baseQuery($fromDate, $toDate)->get();
        $totals = $this->totals($fromDate, $toDate);

        return view('store-panel::reports.income.print', array_merge(compact('fromDate', 'toDate', 'rows', 'range'), $totals));
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);
        $rows = $this->baseQuery($fromDate, $toDate)->get();
        $filename = "income-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Posted Journals', 'Net Income']);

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
