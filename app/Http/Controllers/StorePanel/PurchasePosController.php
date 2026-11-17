<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\GoodsReceivedNote;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseItem;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\WarehouseStock;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PurchasePosController extends Controller
{
    public function screen(Request $request)
    {
        $storeId = $this->currentStoreId();

        $units = ProductUnit::query()
            ->select('id', 'unit')
            ->orderBy('unit')
            ->get()
            ->map(function ($unit) {
                // Compatibility for old Blade/JS using name / short_name
                $unit->name = $unit->unit;
                $unit->short_name = $unit->unit;

                return $unit;
            });

        $warehouses = Warehouse::query()
            ->where('store_id', $storeId)
            ->where('vendor_id', storeConfigHelper::vendorId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $initialPoNumber = trim((string) $request->query('po_number', ''));
        if ($initialPoNumber !== '') {
            $valid = Purchase::query()
                ->where('store_id', $storeId)
                ->where('po_number', $initialPoNumber)
                ->exists();
            abort_unless($valid, 404, 'Purchase not found.');
        }

        $grnEnabled = storeConfigHelper::grnEnabled();

        return view('store-panel::purchases.pos_fullscreen', compact('units', 'warehouses', 'initialPoNumber', 'grnEnabled'));
    }

    public function searchProducts(Request $request)
    {
        $storeId = $this->currentStoreId();
        $q = trim((string) $request->get('q', ''));
        $warehouseId = (int) $request->get('warehouse_id', 0);

        if ($warehouseId > 0) {
            $validWarehouse = Warehouse::query()
                ->where('store_id', $storeId)
                ->where('vendor_id', storeConfigHelper::vendorId())
                ->where('is_active', true)
                ->whereKey($warehouseId)
                ->exists();

            abort_unless($validWarehouse, 422, 'Selected warehouse is invalid.');
        }

        $products = Product::query()
            ->with(['unit:id,unit', 'variants'])
            ->where('items.store_id', $storeId)
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . $q . '%';
                $query->where(function ($where) use ($like) {
                    $where->where('items.name', 'like', $like)
                        ->orWhere('items.sku', 'like', $like)
                        ->orWhere('items.barcode', 'like', $like)
                        ->orWhere('items.product_code', 'like', $like)
                        ->orWhere('items.variations', 'like', $like)
                        ->orWhereHas('variants', function ($variants) use ($like) {
                            $variants->where('name', 'like', $like)
                                ->orWhere('sku', 'like', $like)
                                ->orWhere('barcode', 'like', $like);
                        });
                });
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->orderByRaw(
                    'CASE WHEN items.barcode = ? THEN 0 WHEN items.product_code = ? THEN 1 WHEN items.sku = ? THEN 2 WHEN items.name = ? THEN 3 ELSE 4 END',
                    [$q, $q, $q, $q]
                );
            })
            ->orderBy('items.name')
            ->limit(40)
            ->get([
                'items.id', 'items.name', 'items.sku', 'items.barcode', 'items.product_code',
                'items.buy_price', 'items.price', 'items.unit_id', 'items.store_id', 'items.variations', 'items.stock',
            ]);

        // Older products may still keep variations only in items.variations JSON.
        // Normalize them once so purchase and GRN use the same variant IDs as inventory.
        foreach ($products as $product) {
            $this->ensurePurchaseProductVariants($product);
        }
        $products->load(['unit:id,unit', 'variants']);

        $productIds = $products->pluck('id')->all();
        $stockRows = WarehouseStock::query()
            ->whereIn('product_id', $productIds)
            ->when($warehouseId > 0, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->when($warehouseId <= 0, function ($query) use ($storeId) {
                $query->whereIn('warehouse_id', Warehouse::query()
                    ->where('store_id', $storeId)
                    ->where('vendor_id', storeConfigHelper::vendorId())
                    ->select('id'));
            })
            ->selectRaw('product_id, product_variant_id, COALESCE(SUM(qty), 0) as stock_qty')
            ->groupBy('product_id', 'product_variant_id')
            ->get();

        $stockMap = $stockRows->keyBy(fn ($row) => (int) $row->product_id . ':' . (int) ($row->product_variant_id ?? 0));
        $items = collect();

        foreach ($products as $product) {
            $parentMatches = $q === '' || $this->purchaseSearchMatches([
                $product->name, $product->sku, $product->barcode, $product->product_code,
            ], $q);

            if ($product->variants->isNotEmpty()) {
                foreach ($product->variants as $variant) {
                    if ($q !== '' && ! $parentMatches && ! $this->purchaseSearchMatches([
                        $variant->name, $variant->sku, $variant->barcode,
                    ], $q)) {
                        continue;
                    }

                    $stockKey = (int) $product->id . ':' . (int) $variant->id;
                    $stockRow = $stockMap->get($stockKey);
                    $items->push([
                        'id' => (int) $product->id,
                        'product_id' => (int) $product->id,
                        'product_variant_id' => (int) $variant->id,
                        'variant_name' => $variant->name,
                        'name' => $product->name,
                        'display_name' => $product->name . ' - ' . $variant->name,
                        'sku' => $variant->sku ?: $product->sku,
                        'barcode' => $variant->barcode ?: $product->barcode,
                        'product_code' => $product->product_code,
                        'stock' => (float) ($stockRow->stock_qty ?? $variant->stock ?? 0),
                        'buy_price' => (float) ($variant->buy_price ?? $product->buy_price ?? 0),
                        'sell_price' => (float) ($variant->sell_price ?? $product->price ?? 0),
                        'unit_id' => $product->unit_id,
                        'product_unit_id' => $product->unit_id,
                        'unit' => optional($product->unit)->unit,
                        'unit_name' => optional($product->unit)->unit,
                        'unit_short' => optional($product->unit)->unit,
                    ]);

                    if ($items->count() >= 100) {
                        break 2;
                    }
                }

                continue;
            }

            $stockKey = (int) $product->id . ':0';
            $stockRow = $stockMap->get($stockKey);
            $items->push([
                'id' => (int) $product->id,
                'product_id' => (int) $product->id,
                'product_variant_id' => null,
                'variant_name' => null,
                'name' => $product->name,
                'display_name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'product_code' => $product->product_code,
                'stock' => (float) ($stockRow->stock_qty ?? $product->stock ?? 0),
                'buy_price' => (float) ($product->buy_price ?? 0),
                'sell_price' => (float) ($product->price ?? 0),
                'unit_id' => $product->unit_id,
                'product_unit_id' => $product->unit_id,
                'unit' => optional($product->unit)->unit,
                'unit_name' => optional($product->unit)->unit,
                'unit_short' => optional($product->unit)->unit,
            ]);

            if ($items->count() >= 100) {
                break;
            }
        }

        return response()->json(['ok' => true, 'items' => $items->values()]);
    }

    public function searchSuppliers(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));

        if ($q === '') {
            return response()->json([
                'ok' => true,
                'items' => [],
            ]);
        }

        $items = Supplier::query()
            ->where('store_id', $storeId)
            ->select('id', 'name', 'code', 'phone', 'email', 'address')
            ->where(function ($qr) use ($q) {
                $qr->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get();

        return response()->json([
            'ok' => true,
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();

        $data = $this->recalculateTotals($this->validateData($request, $storeId));

        $purchase = null;

        $grnEnabled = storeConfigHelper::grnEnabled();

        DB::transaction(function () use ($data, $storeId, $grnEnabled, &$purchase) {
            $status = $this->normalizeStatus($data['status']);
            if ($grnEnabled && $status === 'received') {
                $status = 'ordered';
            }

            if ($status === 'received' && empty($data['warehouse_id'])) {
                abort(422, 'Warehouse is required when receiving a purchase.');
            }

            if (! empty($data['purchase_id'])) {
                $purchase = Purchase::query()
                    ->where('store_id', $storeId)
                    ->lockForUpdate()
                    ->find($data['purchase_id']);

                if (! $purchase) {
                    abort(404, 'Purchase not found');
                }

                if (! in_array($purchase->status, ['draft', 'ordered'], true)) {
                    abort(400, 'This purchase is not editable.');
                }
                if (GoodsReceivedNote::blocksPurchaseChange((int) $purchase->id)) {
                    abort(422, 'This purchase already has a completed GRN and cannot be changed.');
                }

                $purchase->update([
                    'supplier_id' => $data['supplier_id'],
                    'purchase_date' => $data['purchase_date'],
                    'warehouse_id' => $data['warehouse_id'] ?? null,
                    'notes' => $data['notes'] ?? null,

                    'subtotal' => $data['subtotal'],
                    'discount' => $data['discount'] ?? 0,
                    'discount_type' => $data['discount_type'] ?? 'fixed',
                    'discount_percent' => $data['discount_percent'] ?? 0,

                    'vat' => $data['vat'] ?? 0,
                    'vat_type' => $data['vat_type'] ?? 'fixed',
                    'vat_percent' => $data['vat_percent'] ?? 0,

                    'shipping_cost' => $data['shipping_cost'] ?? 0,
                    'other_cost' => $data['other_cost'] ?? 0,
                    'total' => $data['total'],

                    'status' => $status,
                    'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'received_at' => $status === 'received'
                        ? ($purchase->received_at ?? now())
                        : null,
                ]);

                $purchase->items()->delete();
            } else {
                $purchase = Purchase::create([
                    'store_id' => $storeId,
                    'po_number' => $this->nextPoNumber($storeId),
                    'purchase_date' => $data['purchase_date'],
                    'supplier_id' => $data['supplier_id'],
                    'warehouse_id' => $data['warehouse_id'] ?? null,
                    'status' => $status,

                    'subtotal' => $data['subtotal'],
                    'discount' => $data['discount'] ?? 0,
                    'discount_type' => $data['discount_type'] ?? 'fixed',
                    'discount_percent' => $data['discount_percent'] ?? 0,

                    'vat' => $data['vat'] ?? 0,
                    'vat_type' => $data['vat_type'] ?? 'fixed',
                    'vat_percent' => $data['vat_percent'] ?? 0,

                    'shipping_cost' => $data['shipping_cost'] ?? 0,
                    'other_cost' => $data['other_cost'] ?? 0,
                    'total' => $data['total'],

                    'notes' => $data['notes'] ?? null,
                    'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'received_at' => $status === 'received' ? now() : null,
                ]);
            }

            foreach ($data['items'] as $row) {
                $qty = (float) $row['qty'];
                $cost = (float) $row['unit_cost'];
                $unitId = (int) ($row['unit_id'] ?? 0);

                if ($unitId <= 0) {
                    abort(422, 'Unit is required for all items.');
                }

                $product = Product::query()
                    ->where('store_id', $storeId)
                    ->lockForUpdate()
                    ->findOrFail((int) $row['product_id']);
                $variantId = ! empty($row['product_variant_id']) ? (int) $row['product_variant_id'] : null;
                $variant = null;
                if ($variantId) {
                    $variant = ProductVariant::query()
                        ->whereKey($variantId)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();
                    abort_unless($variant, 422, 'Selected variation does not belong to the selected product.');
                } elseif (ProductVariant::query()->where('product_id', $product->id)->exists()) {
                    abort(422, 'Select a variation for ' . $product->name . '.');
                }

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => (int) $product->id,
                    'product_variant_id' => $variant?->id,
                    'unit_id' => $unitId,

                    'qty' => $qty,
                    'qty_base' => $qty,

                    'unit_cost' => $cost,
                    'unit_cost_base' => $cost,

                    'line_total' => round($qty * $cost, 2),
                    'line_total_base' => round($qty * $cost, 6),

                    'is_received' => $status === 'received',
                    'received_at' => $status === 'received' ? now() : null,
                ]);
            }

            if ($status === 'received' && ! $grnEnabled) {
                $purchaseItems = PurchaseItem::query()
                    ->where('purchase_id', $purchase->id)
                    ->get();

                $this->receiveIntoWarehouse($purchase, $purchaseItems, $storeId);
                $this->syncLatestBuyPricesForPurchaseItems($purchaseItems, $storeId);
            }
        });

        $editable = in_array($purchase->status, ['draft', 'ordered'], true);

        return response()->json([
            'ok' => true,
            'message' => $grnEnabled
                ? 'Purchase saved. Complete the GRN before stock is added.'
                : 'Saved',
            'purchase_id' => $purchase->id,
            'po_number' => $purchase->po_number,
            'status' => $purchase->status,
            'editable' => $editable,
            'print_url' => route('store-panel.purchases.print', ['purchase' => $purchase->id]),
            'grn_url' => ($grnEnabled && ! in_array($purchase->status, ['cancelled', 'received'], true))
                ? route('store-panel.grn.create', ['purchase_id' => $purchase->id])
                : null,
        ]);
    }

    public function find(Request $request)
    {
        $storeId = $this->currentStoreId();

        $request->validate([
            'po_number' => ['required', 'string', 'max:80'],
        ]);

        $purchase = Purchase::query()
            ->with([
                'supplier:id,name,phone,code',
                'items.product:id,name,sku,barcode,product_code,unit_id,store_id',
                'items.product.unit:id,unit',
                'items.variant:id,product_id,name,sku,barcode',
            ])
            ->where('store_id', $storeId)
            ->where('po_number', $request->po_number)
            ->first();

        if (! $purchase) {
            return response()->json([
                'ok' => false,
                'message' => 'Purchase not found',
            ]);
        }

        $editable = in_array($purchase->status, ['draft', 'ordered'], true);

        $productIds = $purchase->items
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $stockRows = WarehouseStock::query()
            ->whereIn('product_id', $productIds)
            ->when($purchase->warehouse_id, fn ($query) => $query->where('warehouse_id', $purchase->warehouse_id))
            ->when(!$purchase->warehouse_id, function ($query) use ($storeId) {
                $query->whereIn('warehouse_id', Warehouse::query()->where('store_id', $storeId)->where('vendor_id', storeConfigHelper::vendorId())->select('id'));
            })
            ->selectRaw('product_id, product_variant_id, COALESCE(SUM(qty), 0) as stock_qty')
            ->groupBy('product_id', 'product_variant_id')
            ->get();
        $stockMap = $stockRows->keyBy(fn ($row) => (int) $row->product_id . ':' . (int) ($row->product_variant_id ?? 0));

        return response()->json([
            'ok' => true,
            'purchase' => [
                'id' => $purchase->id,
                'po_number' => $purchase->po_number,
                'status' => $purchase->status,
                'purchase_date' => optional($purchase->purchase_date)->format('Y-m-d'),
                'notes' => $purchase->notes,

                'subtotal' => (float) $purchase->subtotal,
                'discount' => (float) $purchase->discount,
                'discount_type' => $purchase->discount_type,
                'discount_percent' => (float) $purchase->discount_percent,

                'vat' => (float) $purchase->vat,
                'vat_type' => $purchase->vat_type,
                'vat_percent' => (float) $purchase->vat_percent,

                'shipping_cost' => (float) $purchase->shipping_cost,
                'other_cost' => (float) $purchase->other_cost,
                'total' => (float) $purchase->total,

                'supplier' => [
                    'id' => $purchase->supplier?->id,
                    'name' => $purchase->supplier?->name,
                    'phone' => $purchase->supplier?->phone,
                    'code' => $purchase->supplier?->code,
                ],

                'warehouse_id' => $purchase->warehouse_id,
                'editable' => $editable,

                'items' => $purchase->items->map(function ($item) use ($stockMap) {
                    $product = $item->product;
                    $variant = $item->variant;
                    $stockKey = (int) $item->product_id . ':' . (int) ($item->product_variant_id ?? 0);
                    $stockRow = $stockMap->get($stockKey);

                    return [
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'variant_name' => $variant?->name,
                        'name' => $product?->name,
                        'sku' => $variant?->sku ?: $product?->sku,
                        'barcode' => $variant?->barcode ?: $product?->barcode,
                        'product_code' => $product?->product_code,
                        'unit_id' => $item->unit_id,
                        'unit' => optional($product?->unit)->unit,
                        'qty' => (float) $item->qty,
                        'unit_cost' => (float) $item->unit_cost,
                        'stock' => (float) ($stockRow->stock_qty ?? ($variant?->stock ?? $product?->stock ?? 0)),
                    ];
                })->values(),
            ],
        ]);
    }

    public function receive(Purchase $purchase)
    {
        if (storeConfigHelper::grnEnabled()) {
            return response()->json([
                'ok' => false,
                'message' => 'GRN is active. Stock is added only when the GRN is completed.',
                'grn_url' => route('store-panel.grn.create', ['purchase_id' => $purchase->id]),
            ], 422);
        }

        $storeId = $this->currentStoreId();

        $result = DB::transaction(function () use ($purchase, $storeId) {
            $purchase = Purchase::query()
                ->where('store_id', $storeId)
                ->lockForUpdate()
                ->findOrFail($purchase->id);

            if ($purchase->status === 'received') {
                return ['already_received' => true, 'purchase' => $purchase];
            }

            abort_if($purchase->status === 'cancelled', 422, 'Cancelled purchase cannot be received.');
            abort_unless(in_array($purchase->status, ['draft', 'ordered'], true), 422, 'Only draft or ordered purchases can be received.');
            abort_if(empty($purchase->warehouse_id), 422, 'Select a warehouse before receiving this purchase.');

            $items = PurchaseItem::query()
                ->where('purchase_id', $purchase->id)
                ->lockForUpdate()
                ->get();

            abort_if($items->isEmpty(), 422, 'Purchase has no items to receive.');

            $this->receiveIntoWarehouse($purchase, $items, $storeId);

            $purchase->update([
                'status' => 'received',
                'received_at' => now(),
                'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            $this->syncLatestBuyPricesForPurchaseItems($items, $storeId);

            return ['already_received' => false, 'purchase' => $purchase->fresh()];
        });

        return response()->json([
            'ok' => true,
            'message' => $result['already_received'] ? 'Purchase was already received.' : 'Purchase received successfully.',
            'purchase_id' => $result['purchase']->id,
            'status' => $result['purchase']->status,
            'received_at' => optional($result['purchase']->received_at)->toDateTimeString(),
        ]);
    }

    public function print(Purchase $purchase)
    {
        $storeId = $this->currentStoreId();

        abort_if(
            (int) $purchase->store_id !== (int) $storeId,
            403,
            'This purchase does not belong to your store.'
        );

        $purchase->load([
            'items.product',
            'items.product.unit',
            'supplier',
            'user',
            'items.unit',
            'items.variant',
        ]);

        return view('store-panel::purchases.print', compact('purchase'));
    }

    public function repairDuplicateStock()
    {
        $storeId = $this->currentStoreId();
        $warehouseIds = Warehouse::query()
            ->where('store_id', $storeId)
            ->where('vendor_id', storeConfigHelper::vendorId())
            ->pluck('id');

        $movements = StockMovement::query()
            ->where('store_id', $storeId)
            ->whereIn('warehouse_id', $warehouseIds)
            ->whereNotNull('warehouse_id')
            ->orderBy('date')
            ->orderBy('id')
            ->get([
                'id', 'warehouse_id', 'product_id', 'product_variant_id', 'variant_id',
                'type', 'movement_type', 'quantity', 'signed_qty', 'cost',
            ]);

        // Replay the ledger chronologically. A simple average of every inbound
        // movement is incorrect after stock has been sold between purchases.
        $states = [];
        foreach ($movements as $movement) {
            $variantId = $movement->product_variant_id ?? $movement->variant_id;
            $key = $this->warehouseStockKey(
                (int) $movement->warehouse_id,
                (int) $movement->product_id,
                $variantId ? (int) $variantId : null
            );

            $state = $states[$key] ?? [
                'warehouse_id' => (int) $movement->warehouse_id,
                'product_id' => (int) $movement->product_id,
                'product_variant_id' => $variantId ? (int) $variantId : null,
                'qty' => 0.0,
                'avg_cost' => 0.0,
            ];

            $signedQty = $movement->signed_qty !== null
                ? (float) $movement->signed_qty
                : ((string) $movement->type === 'out' ? -(float) $movement->quantity : (float) $movement->quantity);

            if ($signedQty > 0) {
                $newQty = $state['qty'] + $signedQty;
                if ($movement->cost !== null) {
                    $oldValue = $state['qty'] * $state['avg_cost'];
                    $newValue = $signedQty * (float) $movement->cost;
                    $state['avg_cost'] = $newQty > 0 ? ($oldValue + $newValue) / $newQty : 0.0;
                }
                $state['qty'] = $newQty;
            } else {
                $state['qty'] += $signedQty;
                abort_if(
                    $state['qty'] < -0.000001,
                    422,
                    'Stock movement ledger contains negative warehouse stock at movement #' . $movement->id . '.'
                );

                if ($state['qty'] <= 0.000001) {
                    $state['qty'] = 0.0;
                    $state['avg_cost'] = 0.0;
                }
            }

            $states[$key] = $state;
        }

        $fixedCount = DB::transaction(function () use ($states, $warehouseIds) {
            $existingGroups = WarehouseStock::query()
                ->whereIn('warehouse_id', $warehouseIds)
                ->lockForUpdate()
                ->get()
                ->groupBy(fn ($row) => $this->warehouseStockKey(
                    (int) $row->warehouse_id,
                    (int) $row->product_id,
                    $row->product_variant_id ? (int) $row->product_variant_id : null
                ));

            $keys = $existingGroups->keys()->merge(array_keys($states))->unique();
            $changed = 0;

            foreach ($keys as $key) {
                $state = $states[$key] ?? null;
                $rows = $existingGroups->get($key, collect());
                $stock = $rows->first();

                if (!$stock && $state) {
                    $stock = WarehouseStock::create([
                        'warehouse_id' => $state['warehouse_id'],
                        'product_id' => $state['product_id'],
                        'product_variant_id' => $state['product_variant_id'],
                        'qty' => 0,
                        'reserved_qty' => 0,
                        'available_qty' => 0,
                        'avg_cost' => 0,
                        'reorder_point' => 0,
                        'reorder_qty' => 0,
                    ]);
                    $changed++;
                }

                if (!$stock) {
                    continue;
                }

                // Remove duplicate nullable-variant rows, keeping the oldest row.
                $duplicates = $rows->slice(1);
                if ($duplicates->isNotEmpty()) {
                    $duplicates->each->delete();
                    $changed += $duplicates->count();
                }

                $qty = max(0, (float) ($state['qty'] ?? 0));
                $reserved = max(0, min((float) $rows->sum('reserved_qty'), $qty));
                $avgCost = $qty > 0 ? max(0, (float) ($state['avg_cost'] ?? 0)) : 0.0;

                if (abs((float) $stock->qty - $qty) > 0.000001
                    || abs((float) $stock->available_qty - ($qty - $reserved)) > 0.000001
                    || abs((float) $stock->avg_cost - $avgCost) > 0.000001
                    || abs((float) $stock->reserved_qty - $reserved) > 0.000001) {
                    $changed++;
                }

                $stock->update([
                    'qty' => $qty,
                    'reserved_qty' => $reserved,
                    'available_qty' => $qty - $reserved,
                    'avg_cost' => $avgCost,
                    'last_movement_at' => now(),
                ]);
            }

            return $changed;
        });

        return response()->json([
            'ok' => true,
            'message' => 'Warehouse stock reconciled by replaying the movement ledger.',
            'fixed_count' => $fixedCount,
        ]);
    }

    private function warehouseStockKey(int $warehouseId, int $productId, ?int $variantId): string
    {
        return $warehouseId . ':' . $productId . ':' . ($variantId ?: 0);
    }

    private function validateData(Request $request, int $storeId): array
    {
        return $request->validate([
            'purchase_id' => [
                'nullable',
                'integer',
                Rule::exists('store_purchases', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'purchase_date' => ['required', 'date'],
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId)
                        ->where('vendor_id', storeConfigHelper::vendorId())
                        ->where('is_active', true);
                }),
            ],
            'notes' => ['nullable', 'string'],

            // "pending" accepted for old UI, then converted to "draft"
            'status' => ['required', Rule::in(['draft', 'pending', 'ordered', 'received', 'cancelled'])],

            'subtotal' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['fixed', 'percent'])],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],

            'vat' => ['nullable', 'numeric', 'min:0'],
            'vat_type' => ['nullable', Rule::in(['fixed', 'percent'])],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],

            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'other_cost' => ['nullable', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],

            'items' => ['required', 'array', 'min:1'],

            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],
            'items.*.product_variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')],

            'items.*.unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);
    }

    private function recalculateTotals(array $data): array
    {
        $subtotal = 0.0;
        foreach ($data['items'] as $item) {
            $subtotal += round((float) $item['qty'] * (float) $item['unit_cost'], 2);
        }
        $subtotal = round($subtotal, 2);

        $discountType = $data['discount_type'] ?? 'fixed';
        $discount = $discountType === 'percent'
            ? round($subtotal * ((float) ($data['discount_percent'] ?? 0) / 100), 2)
            : round((float) ($data['discount'] ?? 0), 2);
        $discount = min(max(0, $discount), $subtotal);

        $afterDiscount = max(0, $subtotal - $discount);
        $vatType = $data['vat_type'] ?? 'fixed';
        $vat = $vatType === 'percent'
            ? round($afterDiscount * ((float) ($data['vat_percent'] ?? 0) / 100), 2)
            : round((float) ($data['vat'] ?? 0), 2);

        $data['subtotal'] = $subtotal;
        $data['discount'] = max(0, $discount);
        $data['vat'] = max(0, $vat);
        $data['shipping_cost'] = round(max(0, (float) ($data['shipping_cost'] ?? 0)), 2);
        $data['other_cost'] = round(max(0, (float) ($data['other_cost'] ?? 0)), 2);
        $data['total'] = round(
            $afterDiscount + $data['vat'] + $data['shipping_cost'] + $data['other_cost'],
            2
        );

        return $data;
    }

    private function receiveIntoWarehouse(Purchase $purchase, $items, int $storeId): void
    {
        abort_if(empty($purchase->warehouse_id), 422, 'Warehouse is required for purchase receipt.');

        foreach ($items as $item) {
            $alreadyMoved = StockMovement::query()
                ->where('store_id', $storeId)
                ->where('source', 'purchase')
                ->where('source_id', $purchase->id)
                ->where('reference_id', $item->id)
                ->exists();

            if (!$alreadyMoved) {
                InventoryService::move([
                    'store_id' => $storeId,
                    'warehouse_id' => (int) $purchase->warehouse_id,
                    'product_id' => (int) $item->product_id,
                    'product_variant_id' => $item->product_variant_id ? (int) $item->product_variant_id : null,
                    'movement_type' => 'purchase',
                    'qty' => (float) ($item->qty_base ?: $item->qty),
                    'cost' => (float) $item->unit_cost,
                    'date' => optional($purchase->purchase_date)->format('Y-m-d') ?: now()->toDateString(),
                    'product_unit_id' => $item->unit_id,
                    'source' => 'purchase',
                    'source_id' => $purchase->id,
                    'reference_type' => PurchaseItem::class,
                    'reference_id' => $item->id,
                    'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'note' => 'Received via Purchase POS: ' . $purchase->po_number,
                ]);
            }

            $item->update(['is_received' => true, 'received_at' => $item->received_at ?: now()]);
        }
    }

    private function nextPoNumber(int $storeId): string
    {
        return StoreDocumentNumberService::next(
            channel: 'PO', targetTable: 'store_purchases', targetColumn: 'po_number', storeId: $storeId
        );
    }

    private function syncLatestBuyPricesForPurchaseItems($items, int $storeId): void
    {
        $pairs = collect($items)->map(fn ($item) => [
            'product_id' => (int) $item->product_id,
            'product_variant_id' => $item->product_variant_id ? (int) $item->product_variant_id : null,
        ])->unique(fn ($row) => $row['product_id'] . ':' . ($row['product_variant_id'] ?? 0));

        foreach ($pairs as $pair) {
            $query = DB::table('purchase_items as pi')
                ->join('store_purchases as p', 'p.id', '=', 'pi.purchase_id')
                ->where('p.store_id', $storeId)
                ->where('p.status', 'received')
                ->where('pi.product_id', $pair['product_id']);

            if ($pair['product_variant_id']) {
                $query->where('pi.product_variant_id', $pair['product_variant_id']);
            } else {
                $query->whereNull('pi.product_variant_id');
            }

            $latestCost = $query
                ->orderByDesc('p.purchase_date')
                ->orderByDesc('p.id')
                ->orderByDesc('pi.id')
                ->value('pi.unit_cost');

            if ($latestCost === null) {
                continue;
            }

            if ($pair['product_variant_id']) {
                ProductVariant::query()
                    ->whereKey($pair['product_variant_id'])
                    ->where('product_id', $pair['product_id'])
                    ->update(['buy_price' => round((float) $latestCost, 2)]);
            } else {
                Product::query()
                    ->where('store_id', $storeId)
                    ->whereKey($pair['product_id'])
                    ->update(['buy_price' => round((float) $latestCost, 2)]);
            }
        }
    }

    private function ensurePurchaseProductVariants(Product $product): void
    {
        $variations = is_array($product->variations) ? $product->variations : [];
        if (! $variations) {
            return;
        }

        $existing = ProductVariant::query()->where('product_id', $product->id)->get();
        foreach ($variations as $variation) {
            if (! is_array($variation)) {
                continue;
            }
            $name = trim((string) ($variation['type'] ?? ''));
            if ($name === '' || mb_strlen($name) > 120) {
                continue;
            }

            $exists = $existing->contains(fn ($variant) => strcasecmp(trim((string) $variant->name), $name) === 0);
            if ($exists) {
                continue;
            }

            $created = ProductVariant::create([
                'product_id' => $product->id,
                'name' => $name,
                'sku' => ! empty($variation['sku']) ? trim((string) $variation['sku']) : null,
                'barcode' => ! empty($variation['barcode']) ? trim((string) $variation['barcode']) : null,
                'sell_price' => (float) ($variation['retail_price'] ?? $variation['price'] ?? $product->price ?? 0),
                'buy_price' => (float) ($variation['buy_price'] ?? $variation['cost_price'] ?? $product->buy_price ?? 0),
                'stock' => max(0, (float) ($variation['stock'] ?? 0)),
                'b2b_price' => (float) ($variation['b2b_price'] ?? $product->b2b_price ?? 0),
            ]);
            $existing->push($created);
        }
    }

    private function purchaseSearchMatches(array $values, string $query): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '' && stripos((string) $value, $query) !== false) {
                return true;
            }
        }

        return false;
    }

    private function normalizeStatus(?string $status): ?string
    {
        if (! $status) {
            return null;
        }

        return $status === 'pending' ? 'draft' : $status;
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(! $storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }
}
