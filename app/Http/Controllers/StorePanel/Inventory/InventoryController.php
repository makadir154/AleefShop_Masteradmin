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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function stocks(Request $request)
    {
        $warehouseIds = $this->warehouseIds();

        $stocks = WarehouseStock::query()
            ->with(['warehouse:id,name,type', 'product:id,name,sku,barcode,min_stock', 'variant:id,name,sku,barcode'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->low_stock, fn ($q) => $q->whereColumn('qty', '<=', 'reorder_point'))
            ->latest('id')
            ->paginate((int) $request->get('per_page', 20));

        if (!$request->expectsJson()) {
            $warehouses = Warehouse::query()->whereIn('id', $warehouseIds)->orderBy('name')->get(['id', 'name']);
            return view('store-panel::inventory.stocks.index', compact('stocks', 'warehouses'));
        }

        return response()->json(['ok' => true, 'data' => $stocks]);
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
