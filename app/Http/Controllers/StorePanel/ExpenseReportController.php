<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\Expense;
use App\StorePanel\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExpenseReportController extends Controller
{
    private function filters(Request $request): array
    {
        $range = DateRangeFilter::from($request);
        return [$range['from'], $range['to'], $request->get('ledger_account_id'), $range];
    }

    private function baseQuery(Carbon $fromDate, Carbon $toDate, $ledgerId)
    {
        return Expense::query()
            ->with(['ledgerAccount:id,name,code', 'account:id,name'])
            ->whereBetween('expense_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->when($ledgerId, fn ($q) => $q->where('ledger_account_id', $ledgerId));
    }

    private function buildReportData(Request $request): array
    {
        [$fromDate, $toDate, $ledgerId, $range] = $this->filters($request);

        $expenseAccounts = Account::query()
            ->where('allow_posting', 1)->where('status', 'active')->where('type', 'expense')
            ->orderBy('code')->orderBy('name')->get(['id','code','name']);

        $q = $this->baseQuery($fromDate, $toDate, $ledgerId);
        $totalAmount = (clone $q)->sum('amount');
        $totalRows = (clone $q)->count();
        $rows = (clone $q)->orderBy('expense_date')->orderBy('id')->get();

        $grouped = $rows->groupBy(fn ($e) => $e->ledgerAccount?->name ?? 'Unassigned Expense Account')
            ->map(fn ($items, $name) => [
                'type_name' => $name,
                'items' => $items,
                'subtotal' => $items->sum('amount'),
            ])->values();

        $byTypeSimple = $grouped->map(fn ($g) => (object) [
            'type_name' => $g['type_name'],
            'total_amount' => $g['subtotal'],
            'entries' => $g['items']->count(),
        ])->sortByDesc('total_amount')->values();

        // Keep old variable aliases for print templates while the filter now uses COA ledgers.
        $types = $expenseAccounts;
        $typeId = $ledgerId;

        return compact('fromDate','toDate','ledgerId','expenseAccounts','typeId','types','totalAmount','totalRows','rows','grouped','byTypeSimple','range')
            + ['dateModes' => DateRangeFilter::modes()];
    }

    public function index(Request $request)
    {
        return view('store-panel::reports.expense.index', $this->buildReportData($request));
    }

    public function print(Request $request)
    {
        return view('store-panel::reports.expense.print', $this->buildReportData($request));
    }

    public function export(Request $request)
    {
        $data = $this->buildReportData($request);
        $filename = 'expense-report-'.$data['fromDate']->format('Ymd').'-'.$data['toDate']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Expense Report']);
            fputcsv($out, ['From',$data['fromDate']->format('Y-m-d'),'To',$data['toDate']->format('Y-m-d')]);
            fputcsv($out, ['Total Amount', number_format($data['totalAmount'],2,'.','')]);
            fputcsv($out, []);
            fputcsv($out, ['Expenses by Account']);
            fputcsv($out, ['Expense Account','Entries','Amount']);
            foreach ($data['byTypeSimple'] as $r) {
                fputcsv($out, [$r->type_name, $r->entries, number_format($r->total_amount,2,'.','')]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Expense Details']);
            fputcsv($out, ['Date','Expense Account','Description','Paid To','Payment Account','Payment Method','Amount','Receipt']);
            foreach ($data['rows'] as $e) {
                fputcsv($out, [
                    optional($e->expense_date)->format('Y-m-d'),
                    $e->ledgerAccount?->name ?? 'Unassigned',
                    $e->description,
                    $e->paid_to,
                    $e->account?->name,
                    $e->payment_method,
                    number_format($e->amount,2,'.',''),
                    $e->receipt_path ?: '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
