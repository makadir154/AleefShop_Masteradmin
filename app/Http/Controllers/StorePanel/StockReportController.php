<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockReportController extends Controller
{
    private function filters(Request $request): array
    {
        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $productId = $request->get('product_id');

        return [$fromDate, $toDate, $productId];
    }

    private function movementBaseQuery()
    {
        return DB::table('stock_movements')
            ->where('stock_movements.store_id', (int) storeConfigHelper::storeId());
    }

    private function reportRows(Carbon $fromDate, Carbon $toDate, $productId = null)
    {
        $storeId = (int) storeConfigHelper::storeId();
        $fromStr = $fromDate->toDateString();
        $toStr = $toDate->toDateString();

        // items.stock is the canonical current on-hand quantity. Historical
        // balances are reconstructed backwards from the movement ledger so we
        // never add movements to the current aggregate a second time.
        $afterSub = $this->movementBaseQuery()
            ->whereDate('stock_movements.date', '>', $toStr)
            ->selectRaw("
                stock_movements.product_id,
                COALESCE(SUM(COALESCE(stock_movements.signed_qty, CASE WHEN stock_movements.type = 'in' THEN stock_movements.quantity ELSE -stock_movements.quantity END)), 0) AS net_after
            ")
            ->groupBy('stock_movements.product_id');

        $periodSub = $this->movementBaseQuery()
            ->whereBetween('stock_movements.date', [$fromStr, $toStr])
            ->selectRaw("
                stock_movements.product_id,
                COALESCE(SUM(CASE WHEN stock_movements.type = 'in' THEN stock_movements.quantity ELSE 0 END), 0) AS stock_in,
                COALESCE(SUM(CASE WHEN stock_movements.type = 'out' THEN stock_movements.quantity ELSE 0 END), 0) AS stock_out
            ")
            ->groupBy('stock_movements.product_id');

        return DB::table('items')
            ->leftJoin('units', 'items.unit_id', '=', 'units.id')
            ->leftJoinSub($afterSub, 'aft', fn ($join) => $join->on('items.id', '=', 'aft.product_id'))
            ->leftJoinSub($periodSub, 'prd', fn ($join) => $join->on('items.id', '=', 'prd.product_id'))
            ->where('items.store_id', $storeId)
            ->when($productId, fn ($query) => $query->where('items.id', $productId))
            ->selectRaw(<<<'SQL'
                items.id,
                items.name,
                items.sku,
                items.buy_price,
                items.product_code,
                items.barcode,
                COALESCE(prd.stock_in, 0) AS stock_in,
                COALESCE(prd.stock_out, 0) AS stock_out,
                (COALESCE(items.stock, 0) - COALESCE(aft.net_after, 0)) AS closing_balance,
                ((COALESCE(items.stock, 0) - COALESCE(aft.net_after, 0)) - COALESCE(prd.stock_in, 0) + COALESCE(prd.stock_out, 0)) AS opening_balance,
                ((COALESCE(items.stock, 0) - COALESCE(aft.net_after, 0)) * COALESCE(items.buy_price, 0)) AS stock_value,
                COALESCE(units.unit, "-") AS unit_name,
                COALESCE(units.unit, "-") AS unit_short
            SQL)
            ->orderBy('items.name')
            ->get();
    }

    public function index(Request $request)
    {
        [$fromDate, $toDate, $productId] = $this->filters($request);

        $products = Product::orderBy('name')->get(['id', 'name', 'sku']);

        $rows = $this->reportRows($fromDate, $toDate, $productId);

        $summary = [
            'total_opening' => (float) $rows->sum('opening_balance'),
            'total_in'      => (float) $rows->sum('stock_in'),
            'total_out'     => (float) $rows->sum('stock_out'),
            'total_closing' => (float) $rows->sum('closing_balance'),
            'total_value'   => (float) $rows->sum('stock_value'),
        ];

        return view('store-panel::reports.stock.index', compact(
            'fromDate',
            'toDate',
            'productId',
            'products',
            'rows',
            'summary'
        ));
    }

    public function print(Request $request)
    {
        [$fromDate, $toDate, $productId] = $this->filters($request);

        $rows = $this->reportRows($fromDate, $toDate, $productId);

        $summary = [
            'total_opening' => (float) $rows->sum('opening_balance'),
            'total_in'      => (float) $rows->sum('stock_in'),
            'total_out'     => (float) $rows->sum('stock_out'),
            'total_closing' => (float) $rows->sum('closing_balance'),
            'total_value'   => (float) $rows->sum('stock_value'),
        ];

        return view('store-panel::reports.stock.print', compact(
            'fromDate',
            'toDate',
            'productId',
            'rows',
            'summary'
        ));
    }

    public function export(Request $request)
    {
        [$fromDate, $toDate, $productId] = $this->filters($request);

        $rows = $this->reportRows($fromDate, $toDate, $productId);

        $filename = "stock-report-{$fromDate->format('Ymd')}-{$toDate->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'SKU',
                'Product',
                'Unit',
                'Opening',
                'Stock In',
                'Stock Out',
                'Closing',
                'Buy Price',
                'Stock Value',
            ]);

            foreach ($rows as $r) {
                $unitLabel = $r->unit_name ?? '-';

                fputcsv($out, [
                    $r->sku,
                    $r->name,
                    $unitLabel,
                    (string) $r->opening_balance,
                    (string) $r->stock_in,
                    (string) $r->stock_out,
                    (string) $r->closing_balance,
                    number_format((float) $r->buy_price, 2, '.', ''),
                    number_format((float) $r->stock_value, 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}