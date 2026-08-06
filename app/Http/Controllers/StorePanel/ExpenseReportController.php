<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Expense;
use App\Models\StorePanel\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExpenseReportController extends Controller
{
    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $typeId = $request->get('expense_type_id');

        return [$fromDate, $toDate, $typeId];
    }

    private function baseQuery(Carbon $fromDate, Carbon $toDate, $typeId)
    {
        return Expense::query()
            ->with('type')
            ->whereBetween('expense_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->when($typeId, fn($q) => $q->where('expense_type_id', $typeId));
    }

    private function buildReportData(Request $request): array
    {
        [$fromDate, $toDate, $typeId] = $this->filters($request);

        $types = ExpenseType::orderBy('name')->get(['id', 'name', 'status']);

        $q = $this->baseQuery($fromDate, $toDate, $typeId);

        $totalAmount = (clone $q)->sum('amount');
        $totalRows   = (clone $q)->count();

        // ✅ Details (normal list)
        $rows = (clone $q)
            ->select('expenses.*')
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        // ✅ Grouped by Category (for professional print)
        $grouped = $rows
            ->groupBy(fn($e) => $e->type?->name ?? 'Uncategorized')
            ->map(function ($items, $typeName) {
                return [
                    'type_name' => $typeName,
                    'items'     => $items,
                    'subtotal'  => $items->sum('amount'),
                ];
            })
            ->values();

        // ✅ Optional: only category totals list (no percent/entries)
        $byTypeSimple = (clone $q)
            ->join('expense_types', 'expenses.expense_type_id', '=', 'expense_types.id')
            ->select(
                'expense_types.name as type_name',
                DB::raw('SUM(expenses.amount) as total_amount')
            )
            ->groupBy('expense_types.name')
            ->orderByDesc(DB::raw('SUM(expenses.amount)'))
            ->get();

        return compact(
            'fromDate',
            'toDate',
            'typeId',
            'types',
            'totalAmount',
            'totalRows',
            'rows',
            'grouped',
            'byTypeSimple'
        );
    }


    public function index(Request $request)
    {
        $data = $this->buildReportData($request);
        return view('store-panel::reports.expense.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->buildReportData($request);
        return view('store-panel::reports.expense.print', $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildReportData($request);

        $fromDate = $data['fromDate'];
        $toDate   = $data['toDate'];

        $filename = "expense-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            // Summary header
            fputcsv($out, ['Expense Report']);
            fputcsv($out, ['From', $data['fromDate']->format('Y-m-d'), 'To', $data['toDate']->format('Y-m-d')]);
            fputcsv($out, ['Total Amount', (string) number_format($data['totalAmount'], 2, '.', '')]);
            fputcsv($out, []);
            fputcsv($out, ['Expenses by Category']);
            fputcsv($out, ['Category', 'Entries', 'Amount', 'Percent']);

            foreach ($data['byType'] as $r) {
                fputcsv($out, [
                    $r->type_name,
                    (string)$r->entries,
                    (string) number_format($r->total_amount, 2, '.', ''),
                    (string) number_format($r->percent, 2, '.', '') . '%',
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Expense Details']);
            fputcsv($out, ['Date', 'Type', 'Description', 'Paid To', 'Payment Method', 'Amount', 'Receipt']);

            foreach ($data['rows'] as $e) {
                fputcsv($out, [
                    optional($e->expense_date)->format('Y-m-d'),
                    $e->type?->name,
                    $e->description,
                    $e->paid_to,
                    $e->payment_method,
                    (string) number_format($e->amount, 2, '.', ''),
                    $e->receipt_path ? ('/storage/' . $e->receipt_path) : '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
