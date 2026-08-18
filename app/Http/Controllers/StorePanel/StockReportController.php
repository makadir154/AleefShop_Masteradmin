<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\StorePanel\Helpers\storeConfigHelper;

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
        $storeId=(int) storeConfigHelper::storeId();
        return DB::table('stock_movements')->join('items as smi','stock_movements.product_id','=','smi.id')->where('smi.store_id',$storeId)
;
    }

    private function reportRows(Carbon $fromDate, Carbon $toDate, $productId = null)
    {
        $fromStr = $fromDate->toDateString();
        $toStr   = $toDate->toDateString();

        // items.stock is the live/current quantity. Reconstruct opening stock by
        // subtracting every movement from the requested start date through now.
        $netSinceFromSub = $this->movementBaseQuery()
            ->whereDate('stock_movements.date', '>=', $fromStr)
            ->selectRaw("
                stock_movements.product_id,
                COALESCE(SUM(CASE
                    WHEN stock_movements.type = 'in' THEN stock_movements.quantity
                    WHEN stock_movements.type = 'out' THEN -stock_movements.quantity
                    ELSE 0 END), 0) AS net_since_from
            ")
            ->groupBy('stock_movements.product_id');

        $inSub = $this->movementBaseQuery()
            ->whereBetween('stock_movements.date', [$fromStr, $toStr])
            ->where('stock_movements.type', 'in')
            ->selectRaw('
                stock_movements.product_id,
                COALESCE(SUM(stock_movements.quantity), 0) as stock_in
            ')
            ->groupBy('stock_movements.product_id');

        $outSub = $this->movementBaseQuery()
            ->whereBetween('stock_movements.date', [$fromStr, $toStr])
            ->where('stock_movements.type', 'out')
            ->selectRaw('
                stock_movements.product_id,
                COALESCE(SUM(stock_movements.quantity), 0) as stock_out
            ')
            ->groupBy('stock_movements.product_id');

        $storeId=(int) storeConfigHelper::storeId();
        return DB::table('items')
            ->where('items.store_id',$storeId)
            ->leftJoin('units', 'items.unit_id', '=', 'units.id')

            ->leftJoinSub($netSinceFromSub, 'nsf', fn ($j) => $j->on('items.id', '=', 'nsf.product_id'))
            ->leftJoinSub($inSub, 'pin', fn ($j) => $j->on('items.id', '=', 'pin.product_id'))
            ->leftJoinSub($outSub, 'pout', fn ($j) => $j->on('items.id', '=', 'pout.product_id'))

            ->when($productId, fn ($q) => $q->where('items.id', $productId))

            ->selectRaw('
                items.id,
                items.name,
                items.sku,
                items.buy_price,
                items.product_code,
                items.barcode,

                COALESCE(items.stock, 0) as base_opening,
                COALESCE(nsf.net_since_from, 0) as net_since_from,

                (COALESCE(items.stock, 0) - COALESCE(nsf.net_since_from, 0)) as opening_balance,

                COALESCE(pin.stock_in, 0) as stock_in,
                COALESCE(pout.stock_out, 0) as stock_out,

                (
                    (COALESCE(items.stock, 0) - COALESCE(nsf.net_since_from, 0))
                    + COALESCE(pin.stock_in, 0)
                    - COALESCE(pout.stock_out, 0)
                ) as closing_balance,

                (
                    (
                        (COALESCE(items.stock, 0) - COALESCE(nsf.net_since_from, 0))
                        + COALESCE(pin.stock_in, 0)
                        - COALESCE(pout.stock_out, 0)
                    ) * COALESCE(items.buy_price, 0)
                ) as stock_value,

                COALESCE(units.unit, "-") as unit_name,
                "" as unit_short
            ')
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