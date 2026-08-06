<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\KitchenProduction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ProductionReportController extends Controller
{
    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        // ✅ no category now
        return [$fromDate, $toDate];
    }

    private function baseQuery(Carbon $fromDate, Carbon $toDate)
    {
        return KitchenProduction::query()
            ->whereBetween('production_date', [$fromDate->toDateString(), $toDate->toDateString()]);
    }

    private function buildReportData(Request $request): array
    {
        [$fromDate, $toDate] = $this->filters($request);

        $q = $this->baseQuery($fromDate, $toDate);

        // ✅ Summary
        $totalAmount = (clone $q)->sum('amount');
        $totalRows   = (clone $q)->count();

        // ✅ Daily log (amount per day)
        $daily = (clone $q)
            ->selectRaw('production_date, SUM(amount) as amount, COUNT(*) as entries')
            ->groupBy('production_date')
            ->orderByDesc('production_date')
            ->get();

        // Recent list (optional: for print view if you have)
        $recent = (clone $q)
            ->orderByDesc('production_date')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return compact(
            'fromDate',
            'toDate',
            'totalAmount',
            'daily',
            'recent',
            'totalRows'
        );
    }

    public function index(Request $request)
    {
        $data = $this->buildReportData($request);
        return view('store-panel::reports.production.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->buildReportData($request);
        $data['isPrint'] = true;
        return view('store-panel::reports.production.print', $data);
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate] = $this->filters($request);

        $rows = $this->baseQuery($fromDate, $toDate)
            ->orderBy('production_date')
            ->orderBy('id')
            ->get(['production_date','amount','status','notes']);

        $filename = "production-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM (Excel friendly)
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'Date',
                'Amount',
                'Status',
                'Notes',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->production_date?->format('Y-m-d'),
                    (string)number_format((float)($r->amount ?? 0), 2, '.', ''),
                    $r->status,
                    $r->notes,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
