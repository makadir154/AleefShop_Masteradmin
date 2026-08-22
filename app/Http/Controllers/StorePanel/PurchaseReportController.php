<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\StorePanel\Support\DateRangeFilter;

class PurchaseReportController extends Controller
{
    private function filters(Request $request): array
    {
        $range = DateRangeFilter::from($request);
        $fromDate = $range['from'];
        $toDate = $range['to'];

        $supplierId = $request->get('supplier_id');

        return [$fromDate, $toDate, $supplierId, $range];
    }

    private function baseQuery(Carbon $fromDate, Carbon $toDate, $supplierId)
    {
        return Purchase::query()
            ->with(['supplier'])
            ->whereBetween('purchase_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->when($supplierId, fn($q) => $q->where('supplier_id', $supplierId));
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate, $supplierId, $range] = $this->filters($request);

        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        // Summary
        $summaryQ = (clone $this->baseQuery($fromDate, $toDate, $supplierId));

        // ✅ use total (not total_amount)
        $totalPurchases = (clone $summaryQ)->sum('total');
        $totalOrders = (clone $summaryQ)->count();
        $avgOrder = $totalOrders > 0 ? ($totalPurchases / $totalOrders) : 0;

        $activeSuppliers = (clone $summaryQ)->distinct('supplier_id')->count('supplier_id');

        // Purchases by supplier
        $bySupplier = (clone $summaryQ)
            ->select(
                'supplier_id',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(total) as total_amount') // alias for view
            )
            ->groupBy('supplier_id')
            ->orderByDesc(DB::raw('SUM(total)'))
            ->get()
            ->map(function ($row) use ($totalPurchases) {
                $row->avg_order = $row->orders_count > 0 ? ($row->total_amount / $row->orders_count) : 0;
                $row->percent = $totalPurchases > 0 ? (($row->total_amount / $totalPurchases) * 100) : 0;
                return $row;
            });

        $supplierMap = $suppliers->keyBy('id');
        $bySupplier->each(function ($row) use ($supplierMap) {
            $row->supplier_name = $supplierMap[$row->supplier_id]->name ?? 'Unknown';
        });

        // Recent Purchase Orders
        $recent = (clone $summaryQ)
            ->withCount('items')
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('store-panel::reports.purchase.index', compact(
            'suppliers',
            'fromDate',
            'toDate',
            'supplierId',
            'totalPurchases',
            'totalOrders',
            'avgOrder',
            'activeSuppliers',
            'bySupplier',
            'recent',
            'range'
        ) + ['dateModes' => DateRangeFilter::modes()]);
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate, $supplierId, $range] = $this->filters($request);

        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);
        $summaryQ = (clone $this->baseQuery($fromDate, $toDate, $supplierId));

        $totalPurchases = (clone $summaryQ)->sum('total');
        $totalOrders = (clone $summaryQ)->count();
        $avgOrder = $totalOrders > 0 ? ($totalPurchases / $totalOrders) : 0;
        $activeSuppliers = (clone $summaryQ)->distinct('supplier_id')->count('supplier_id');

        $bySupplier = (clone $summaryQ)
            ->select(
                'supplier_id',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(total) as total_amount')
            )
            ->groupBy('supplier_id')
            ->orderByDesc(DB::raw('SUM(total)'))
            ->get()
            ->map(function ($row) use ($totalPurchases) {
                $row->avg_order = $row->orders_count > 0 ? ($row->total_amount / $row->orders_count) : 0;
                $row->percent = $totalPurchases > 0 ? (($row->total_amount / $totalPurchases) * 100) : 0;
                return $row;
            });

        $supplierMap = $suppliers->keyBy('id');
        $bySupplier->each(function ($row) use ($supplierMap) {
            $row->supplier_name = $supplierMap[$row->supplier_id]->name ?? 'Unknown';
        });

        $recent = (clone $summaryQ)
            ->withCount('items')
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('store-panel::reports.purchase.print', compact(
            'suppliers',
            'fromDate',
            'toDate',
            'supplierId',
            'totalPurchases',
            'totalOrders',
            'avgOrder',
            'activeSuppliers',
            'bySupplier',
            'recent',
            'range'
        ) + ['dateModes' => DateRangeFilter::modes()]);
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate, $supplierId, $range] = $this->filters($request);

        $rows = $this->baseQuery($fromDate, $toDate, $supplierId)
            ->withCount('items')
            ->orderBy('purchase_date')
            ->get();

        $filename = "purchase-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['PO Number','Date','Supplier','Items','Status','Subtotal','Total','Notes']);

            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->po_number,
                    optional($p->purchase_date)->format('Y-m-d'),
                    $p->supplier?->name,
                    $p->items_count ?? 0,
                    $p->status,
                    number_format((float)$p->subtotal, 2, '.', ''),
                    number_format((float)$p->total, 2, '.', ''),
                    (string)($p->notes ?? ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
