<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\StockAdjustment;
use App\Models\StorePanel\StockMovement;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockAdjustmentController extends Controller
{
    public function index()
    {
        return view('store-panel::stock_adjustments.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = StockAdjustment::query()
            ->with(['user:id,name'])
            ->when($q, fn($qr) => $qr->where('adjustment_no', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok'              => true,
            'rows_html'       => view('store-panel::stock_adjustments.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::stock_adjustments.partials.pagination', compact('items'))->render(),
            'total'           => $items->total(),
        ]);
    }

    public function create()
    {
        $products = Product::orderBy('name')->get([
            'id','name','sku','price','buy_price','stock','unit_id'
        ]);

        $units = ProductUnit::orderBy('unit')->get(['id','unit']);

        return view('store-panel::stock_adjustments.create', compact('products', 'units'));
    }

    public function store(Request $request)
    {
        $data = $this->validateAdjustment($request);

        return DB::transaction(function () use ($data) {

            [$prepared, $totIn, $totOut, $totAmount] = $this->prepareItems($data['items']);

            $adj = StockAdjustment::create([
                'adjustment_no'   => $this->generateNo(),
                'adjustment_date' => $data['adjustment_date'],
                'type'            => $data['type'],
                'note'            => $data['note'] ?? null,
                'user_id'         => \App\StorePanel\Helpers\storeConfigHelper::actorId(),

                'total_in_qty'    => $totIn,
                'total_out_qty'   => $totOut,
                'total_amount'    => $totAmount,
            ]);

            foreach ($prepared as $it) {
                $adj->items()->create($it);
            }

            $this->applyStock($adj->id);

            return response()->json([
                'ok'       => true,
                'message'  => 'Stock adjustment created.',
                'redirect' => route('store-panel.stock_adjustments.index'),
            ]);
        });
    }

    public function show(StockAdjustment $stock_adjustment)
    {
        $stock_adjustment->load(['items.product:id,name,sku', 'items.unit:id,unit', 'user:id,name']);
        return view('store-panel::stock_adjustments.show', ['adj' => $stock_adjustment]);
    }

    public function destroy(StockAdjustment $stock_adjustment)
    {
        return DB::transaction(function () use ($stock_adjustment) {

            StockMovement::where('source', 'adjustment')
                ->where('source_id', $stock_adjustment->id)
                ->delete();

            $stock_adjustment->delete();

            return response()->json([
                'ok'      => true,
                'message' => 'Adjustment deleted.',
            ]);
        });
    }

    // ---------------- helpers ----------------

    private function validateAdjustment(Request $request): array
    {
        return $request->validate([
            'adjustment_date' => ['required','date'],
            'type'            => ['required', Rule::in([
                'Expired / Wastage',
                'Return',
                'Bonus Items Received',
                'Damage / Broken',
                'Production Consumption',
                'Unit Conversion',
            ])],
            'note'            => ['nullable','string','max:500'],

            'items'                 => ['required','array','min:1'],
            'items.*.product_id'    => [
                'required',
                Rule::exists('items', 'id')->where(fn ($query) => $query->where('store_id', $this->currentStoreId())),
            ],
            'items.*.product_unit_id'=> ['nullable','exists:units,id'],
            'items.*.direction'     => ['required', Rule::in(['in','out'])],
            'items.*.qty'           => ['required','numeric','min:0.000001'],
            'items.*.amount'        => ['nullable','numeric','min:0'],
        ]);
    }

    private function prepareItems(array $items): array
    {
        $unitIds = collect($items)->pluck('product_unit_id')->filter()->unique()->values();
        $unitMap = $unitIds->isEmpty()
            ? collect()
            : ProductUnit::whereIn('id', $unitIds)->get(['id','unit'])->keyBy('id');

        $prepared = [];
        $totIn = 0;
        $totOut = 0;
        $totAmount = 0;

        foreach ($items as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $uid = !empty($row['product_unit_id']) ? (int) $row['product_unit_id'] : null;

            $qty = (float) ($row['qty'] ?? 0);
            $dir = (string) ($row['direction'] ?? 'out');

            $baseValue = 1;
            if ($baseValue <= 0) $baseValue = 1;

            $qtyBase = $qty * $baseValue;

            $amount = (float)($row['amount'] ?? 0);
            $lineTotal = round($amount * $qty, 2);

            if ($dir === 'in') $totIn += $qtyBase;
            else $totOut += $qtyBase;

            $totAmount += $lineTotal;

            $prepared[] = [
                'product_id'       => $pid,
                'product_unit_id'  => $uid,
                'direction'        => $dir,
                'qty'              => $qty,
                'qty_base'         => $qtyBase,
                'amount'           => round($amount, 2),
                'line_total'       => $lineTotal,
            ];
        }

        return [$prepared, round($totIn, 6), round($totOut, 6), round($totAmount, 2)];
    }

    private function applyStock(int $adjId): void
    {
        InventoryService::reverseSource('adjustment', $adjId, storeConfigHelper::storeId());

        $adj = StockAdjustment::select('id','adjustment_date','type')->findOrFail($adjId);

        $items = DB::table('stock_adjustment_items')
            ->where('stock_adjustment_id', $adjId)
            ->get(['product_id','qty_base','direction']);

        $warehouseId = InventoryService::defaultWarehouseId(storeConfigHelper::storeId());
        foreach ($items as $it) {
            $isIn = $it->direction === 'in';
            InventoryService::move([
                'warehouse_id' => $warehouseId,
                'product_id' => (int) $it->product_id,
                'date' => $adj->adjustment_date,
                'movement_type' => $isIn ? 'adjustment_in' : 'adjustment_out',
                'qty' => (float) $it->qty_base,
                'source' => 'adjustment',
                'source_id' => (int) $adjId,
                'user_id' => storeConfigHelper::actorId(),
                'note' => 'Stock adjustment: ' . $adj->type,
            ]);
        }
    }

    private function generateNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'ADJ', targetTable: 'stock_adjustments', targetColumn: 'adjustment_no', storeId: storeConfigHelper::storeId()
        );
    }
}
