<?php

namespace App\Http\Controllers\StorePanel\Inventory;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Http\Controllers\StorePanel\Controller;
use App\Models\StorePanel\InventoryAlert;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\WarehouseStock;
use App\StorePanel\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function stocks(Request $request)
    {
        $warehouseIds = $this->warehouseIds();

        $search = trim((string) $request->get('q', ''));

        $stocks = WarehouseStock::query()
            ->with(['warehouse:id,name,type', 'product:id,name,product_code,sku,barcode,min_stock', 'variant:id,name,sku,barcode'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(function ($where) use ($like) {
                    $where->whereHas('product', function ($product) use ($like) {
                        $product->where(function ($fields) use ($like) {
                            $fields->where('name', 'like', $like)->orWhere('product_code', 'like', $like)
                                ->orWhere('sku', 'like', $like)->orWhere('barcode', 'like', $like);
                        });
                    })->orWhereHas('variant', function ($variant) use ($like) {
                        $variant->where(function ($fields) use ($like) {
                            $fields->where('name', 'like', $like)->orWhere('sku', 'like', $like)
                                ->orWhere('barcode', 'like', $like);
                        });
                    });
                });
            })
            ->when($request->low_stock, fn ($q) => $q->whereColumn('qty', '<=', 'reorder_point'))
            ->latest('id')
            ->paginate(max(1, min(100, (int) $request->get('per_page', 20))))->withQueryString();

        if (!$request->expectsJson()) {
            $warehouses = Warehouse::query()->whereIn('id', $warehouseIds)->orderBy('name')->get(['id', 'name']);
            $canViewLedger = app(\App\Http\Middleware\StorePanel\CheckPermission::class)->canViewCurrentActor(['stock_movements.view']);
            return view('store-panel::inventory.stocks.index', compact('stocks', 'warehouses', 'canViewLedger'));
        }

        return response()->json(['ok' => true, 'data' => $stocks]);
    }

    public function stockLedger(Request $request, int $stock)
    {
        $dates = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from_date') ? ['after_or_equal:from_date'] : []),
        ]);
        $from = $dates['from_date'] ?? null;
        $to = $dates['to_date'] ?? null;

        $data = DB::transaction(function () use ($stock, $from, $to) {
            $row = WarehouseStock::query()
                ->with(['warehouse:id,name', 'product:id,name,product_code,sku,barcode', 'variant:id,name,sku,barcode'])
                ->whereIn('warehouse_id', $this->warehouseIds())
                ->findOrFail($stock);

            // Match the exact warehouse and variant (including the base product).
            $history = StockMovement::query()
                ->where('warehouse_id', $row->warehouse_id)
                ->where('product_id', $row->product_id)
                ->when($row->product_variant_id !== null,
                    fn ($q) => $q->whereRaw('COALESCE(product_variant_id, variant_id) = ?', [$row->product_variant_id]),
                    fn ($q) => $q->whereNull('product_variant_id')->whereNull('variant_id'));

            // Older movement rows can have a zero/default signed_qty. Use direction
            // and quantity as a fallback. All arithmetic retains six decimals.
            $signed = "CASE WHEN signed_qty IS NULL OR signed_qty = 0 THEN CASE WHEN type = 'out' THEN -ABS(quantity) ELSE ABS(quantity) END ELSE signed_qty END";
            $net = static fn ($query) => (float) (clone $query)->selectRaw("COALESCE(SUM($signed), 0) AS net_qty")->first()->net_qty;

            // InventoryService can bootstrap legacy stock without creating a movement.
            // Infer the unrecorded baseline so the ledger reconciles to warehouse qty.
            $baseline = round((float) $row->qty - $net($history), 6);
            $opening = round($baseline + ($from ? $net((clone $history)->where('date', '<', $from)) : 0), 6);
            $period = (clone $history)
                ->when($from, fn ($q) => $q->where('date', '>=', $from))
                ->when($to, fn ($q) => $q->where('date', '<=', $to));

            $totals = (clone $period)->selectRaw("COALESCE(SUM(CASE WHEN ($signed) > 0 THEN ($signed) ELSE 0 END), 0) AS total_in, COALESCE(SUM(CASE WHEN ($signed) < 0 THEN -($signed) ELSE 0 END), 0) AS total_out")->first();
            $totalIn = (float) $totals->total_in;
            $totalOut = (float) $totals->total_out;
            $closing = round($opening + $totalIn - $totalOut, 6);

            $movements = (clone $period)->orderBy('date')->orderBy('id')->paginate(50)->withQueryString();
            $pageOpening = $opening;
            if ($movements->currentPage() > 1 && ($first = $movements->first())) {
                $firstDate = $first->date->toDateString();
                $pageOpening = round($opening + $net((clone $period)->where(function ($q) use ($firstDate, $first) {
                    $q->where('date', '<', $firstDate)->orWhere(function ($sameDay) use ($firstDate, $first) {
                        $sameDay->where('date', $firstDate)->where('id', '<', $first->id);
                    });
                })), 6);
            }

            $balance = $pageOpening;
            foreach ($movements as $movement) {
                $delta = (float) $movement->signed_qty;
                if ($delta == 0.0) {
                    $delta = abs((float) $movement->quantity) * ($movement->type === 'out' ? -1 : 1);
                }
                $movement->ledger_in = max(0, $delta);
                $movement->ledger_out = max(0, -$delta);
                $balance = round($balance + $delta, 6);
                $movement->ledger_balance = $balance;
            }

            return compact('row', 'baseline', 'opening', 'totalIn', 'totalOut', 'closing', 'movements', 'pageOpening', 'balance');
        });

        return view('store-panel::inventory.stocks.ledger', $data + compact('from', 'to'));
    }

    public function movements(Request $request)
    {
        $warehouseIds = $this->warehouseIds();

        $movements = StockMovement::query()
            ->with(['warehouse:id,name,type', 'product:id,name,sku,barcode', 'variant:id,name,sku,barcode'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->movement_type, fn ($q) => $q->where('movement_type', $request->movement_type))
            ->when($request->from_date, fn ($q) => $q->whereDate('date', '>=', $request->from_date))
            ->when($request->to_date, fn ($q) => $q->whereDate('date', '<=', $request->to_date))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate((int) $request->get('per_page', 30));

        if (!$request->expectsJson()) {
            $warehouses = Warehouse::query()->whereIn('id', $warehouseIds)->orderBy('name')->get(['id', 'name']);
            return view('store-panel::inventory.movements.index', compact('movements', 'warehouses'));
        }

        return response()->json(['ok' => true, 'data' => $movements]);
    }

    public function adjust(Request $request)
    {
        $storeId = (int) storeConfigHelper::storeId();
        $vendorId = (int) storeConfigHelper::vendorId();

        $data = $request->validate([
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(fn ($query) => $query
                    ->where('store_id', $storeId)
                    ->where('vendor_id', $vendorId)),
            ],
            'product_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where(fn ($query) => $query->where('store_id', $storeId)),
            ],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'movement_type' => ['required', Rule::in(['adjustment_in', 'adjustment_out', 'damage', 'scrap', 'expiry', 'return'])],
            'qty' => ['required', 'numeric', 'min:0.000001'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if (!empty($data['product_variant_id'])) {
            $variantBelongsToProduct = ProductVariant::query()
                ->whereKey($data['product_variant_id'])
                ->where('product_id', $data['product_id'])
                ->exists();

            if (!$variantBelongsToProduct) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Selected variant does not belong to the selected product.',
                ]);
            }
        }

        $movement = InventoryService::move($data + [
            'store_id' => $storeId,
            'source' => 'manual_adjustment',
            'user_id' => storeConfigHelper::actorId(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Stock adjusted.', 'data' => $movement]);
        }

        return back()->with('success', 'Stock adjusted.');
    }

    public function alerts(Request $request)
    {
        $warehouseIds = $this->warehouseIds();

        $alerts = InventoryAlert::query()
            ->with(['warehouse:id,name,type', 'product:id,name,sku,barcode', 'variant:id,name,sku,barcode'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($request->has('resolved') && $request->boolean('resolved') === false, fn ($q) => $q->where('is_resolved', false))
            ->latest('id')
            ->paginate((int) $request->get('per_page', 20));

        if (!$request->expectsJson()) {
            return view('store-panel::inventory.alerts.index', compact('alerts'));
        }

        return response()->json(['ok' => true, 'data' => $alerts]);
    }

    public function resolveAlert(Request $request, InventoryAlert $alert)
    {
        abort_unless(in_array((int) $alert->warehouse_id, $this->warehouseIds(), true), 403, 'Alert is outside current store.');

        $alert->update([
            'is_resolved' => true,
            'resolved_by' => storeConfigHelper::actorId(),
            'resolved_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Alert resolved.', 'data' => $alert->refresh()]);
        }

        return back()->with('success', 'Alert resolved.');
    }

    public function scanExpiry(Request $request)
    {
        $days = max(0, min(3650, (int) $request->get('days', 30)));
        $count = InventoryService::scanExpiryAlerts($days, $this->warehouseIds());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => "Expiry scan completed. {$count} alerts synced."]);
        }

        return back()->with('success', "Expiry scan completed. {$count} alerts synced.");
    }

    private function warehouseIds(): array
    {
        return Warehouse::query()
            ->where('store_id', storeConfigHelper::storeId())
            ->where('vendor_id', storeConfigHelper::vendorId())
            ->pluck('id')
            ->all();
    }
}
