<?php

namespace App\Http\Controllers\StorePanel\Inventory;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Http\Controllers\StorePanel\Controller;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\StockTransfer;
use App\Models\StorePanel\Store;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\WarehouseStock;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            return $this->fetch($request);
        }

        $warehouses = $this->warehousesForSelect();
        $stores = $this->storesForSelect();

        return view('store-panel::inventory.stock_transfers.index', compact('warehouses', 'stores'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));
        $transferType = trim((string) $request->get('transfer_type', ''));
        $fromWarehouseId = (int) $request->get('from_warehouse_id', 0);
        $toWarehouseId = (int) $request->get('to_warehouse_id', 0);
        $from = trim((string) $request->get('from_date', ''));
        $to = trim((string) $request->get('to_date', ''));
        $perPage = (int) $request->get('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10;

        $items = StockTransfer::query()
            ->with(['fromWarehouse:id,name,type', 'toWarehouse:id,name,type', 'toStore:id,name,phone'])
            ->withCount('items')
            ->withSum('items as total_qty_sum', 'qty')
            ->where('store_id', $storeId)
            ->when($q, fn ($qr) => $qr->where('transfer_no', 'like', "%{$q}%"))
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->when($transferType, fn ($qr) => $qr->where('transfer_type', $transferType))
            ->when($fromWarehouseId, fn ($qr) => $qr->where('from_warehouse_id', $fromWarehouseId))
            ->when($toWarehouseId, fn ($qr) => $qr->where('to_warehouse_id', $toWarehouseId))
            ->when($from, fn ($qr) => $qr->whereDate('transfer_date', '>=', $from))
            ->when($to, fn ($qr) => $qr->whereDate('transfer_date', '<=', $to))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::inventory.stock_transfers.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::inventory.stock_transfers.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
            'per_page' => $items->perPage(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]);
    }

    public function create()
    {
        return $this->formView(new StockTransfer(['transfer_date' => now()->toDateString(), 'status' => 'pending']));
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();
        $data = $this->validated($request, $storeId);

        try {
            $transfer = DB::transaction(function () use ($data, $storeId) {
                $transfer = $this->saveTransfer(new StockTransfer(), $data, $storeId, true);
                $this->applyRequestedStatus($transfer, (string) ($data['status'] ?? 'pending'));

                return $transfer->refresh()->load(['items.product.unit', 'fromWarehouse', 'toWarehouse', 'toStore']);
            });
        } catch (InvalidArgumentException $e) {
            return $this->fail($request, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Stock transfer saved successfully.',
                'stock_transfer_id' => $transfer->id,
                'transfer_no' => $transfer->transfer_no,
                'status' => $transfer->status,
                'editable' => $this->isEditable($transfer),
                'print_url' => route('store-panel.inventory.stock-transfers.print', $transfer),
                'redirect' => route('store-panel.inventory.stock-transfers.index'),
            ], 201);
        }

        return redirect()->route('store-panel.inventory.stock-transfers.index')->with('success', 'Stock transfer saved successfully.');
    }

    public function show(Request $request, StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        $stockTransfer->load(['fromWarehouse', 'toWarehouse', 'toStore', 'items.product.unit', 'items.unit', 'items.variant:id,name,sku,barcode']);

        if (!$request->expectsJson()) {
            return view('store-panel::inventory.stock_transfers.show', compact('stockTransfer'));
        }

        return response()->json(['ok' => true, 'data' => $stockTransfer]);
    }

    public function edit(StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        abort_unless($this->isEditable($stockTransfer), 422, 'Shipped/received transfer cannot be edited.');

        $stockTransfer->load([
            'items.product:id,name,sku,barcode,product_code,unit_id,buy_price,price,stock,store_id',
            'items.product.unit:id,unit',
            'items.unit:id,unit',
            'items.variant:id,product_id,name,sku,barcode,buy_price,sell_price,stock',
        ]);

        return $this->formView($stockTransfer);
    }

    public function update(Request $request, StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        abort_unless($this->isEditable($stockTransfer), 422, 'Shipped/received transfer cannot be edited.');

        $storeId = $this->currentStoreId();
        $data = $this->validated($request, $storeId, $stockTransfer->id);

        try {
            $transfer = DB::transaction(function () use ($stockTransfer, $data, $storeId) {
                $locked = StockTransfer::query()->lockForUpdate()->findOrFail($stockTransfer->id);
                if (!$this->isEditable($locked)) {
                    throw new InvalidArgumentException('Shipped/received transfer cannot be edited.');
                }
                $transfer = $this->saveTransfer($locked, $data, $storeId, false);
                $this->applyRequestedStatus($transfer, (string) ($data['status'] ?? $transfer->status));

                return $transfer->refresh()->load(['items.product.unit', 'fromWarehouse', 'toWarehouse', 'toStore']);
            });
        } catch (InvalidArgumentException $e) {
            return $this->fail($request, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Stock transfer updated successfully.',
                'stock_transfer_id' => $transfer->id,
                'transfer_no' => $transfer->transfer_no,
                'status' => $transfer->status,
                'editable' => $this->isEditable($transfer),
                'print_url' => route('store-panel.inventory.stock-transfers.print', $transfer),
                'redirect' => route('store-panel.inventory.stock-transfers.index'),
            ]);
        }

        return redirect()->route('store-panel.inventory.stock-transfers.index')->with('success', 'Stock transfer updated successfully.');
    }

    public function approve(Request $request, StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        $stockTransfer = InventoryService::approveTransfer($stockTransfer, storeConfigHelper::actorId());

        return $this->ok($request, 'Transfer approved.', $stockTransfer);
    }

    public function ship(Request $request, StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);

        try {
            $stockTransfer = InventoryService::shipTransfer($stockTransfer, storeConfigHelper::actorId());
        } catch (InvalidArgumentException $e) {
            return $this->fail($request, $e->getMessage());
        }

        return $this->ok($request, 'Transfer shipped and stock reduced from source warehouse.', $stockTransfer);
    }

    public function receivingIndex(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'shipped');
        $base = StockTransfer::query()->where('store_id', $this->currentStoreId())->whereIn('status', ['shipped', 'received']);
        $counts = ['shipped' => (clone $base)->where('status', 'shipped')->count(), 'received' => (clone $base)->where('status', 'received')->count()];
        $items = $base->with(['fromWarehouse', 'toWarehouse', 'toStore'])->withCount('items')
            ->withSum('items as received_qty_sum', 'received_qty')
            ->when(in_array($status, ['shipped', 'received'], true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where('transfer_no', 'like', '%'.$q.'%'))
            ->orderByDesc('id')->paginate(20)->withQueryString();
        return view('store-panel::inventory.stock_transfers.receiving_index', compact('items', 'counts', 'status', 'q'));
    }

    public function receivingShow(StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        abort_unless(in_array($stockTransfer->status, ['shipped', 'received'], true), 422, 'Only shipped transfers can be reviewed for receipt.');
        $stockTransfer->load(['fromWarehouse', 'toWarehouse', 'toStore', 'items.product.unit', 'items.unit', 'items.variant']);
        return view('store-panel::inventory.stock_transfers.receiving_show', compact('stockTransfer'));
    }

    public function receive(Request $request, StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        $data = $request->validate([
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['required', 'numeric', 'min:0', 'regex:/^\d+(?:\.\d{1,6})?$/'],
            'receipt_note' => ['nullable', 'string', 'max:2000'],
            'verified' => ['accepted'],
        ]);
        try {
            InventoryService::receiveTransfer($stockTransfer, storeConfigHelper::actorId(), $data['quantities'], $data['receipt_note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return $this->fail($request, $e->getMessage());
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Verified receipt saved.']);
        }
        return redirect()->route('store-panel.inventory.stock-receives.show', $stockTransfer)->with('success', 'Verified receipt saved. Destination stock updated.');
    }

    public function destroy(Request $request, StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        $deleted = DB::transaction(function () use ($stockTransfer) {
            $locked = StockTransfer::query()->lockForUpdate()->findOrFail($stockTransfer->id);
            if (!$this->isEditable($locked)) return false;
            $locked->items()->delete();
            $locked->delete();
            return true;
        });
        return $deleted ? $this->ok($request, 'Transfer deleted.') : $this->fail($request, 'Shipped/received transfer cannot be deleted.');
    }

    public function print(Request $request, StockTransfer $stockTransfer)
    {
        $this->ensureOwnTransfer($stockTransfer);
        $slip = $request->query('slip', 'transfer');
        abort_unless(in_array($slip, ['transfer', 'shipment', 'receipt'], true), 404);
        abort_if($slip === 'shipment' && !in_array($stockTransfer->status, ['shipped', 'received'], true), 422, 'Transfer has not shipped.');
        abort_if($slip === 'receipt' && $stockTransfer->status !== 'received', 422, 'Transfer has not been received.');
        $stockTransfer->load(['fromWarehouse', 'toWarehouse', 'toStore', 'items.product.unit', 'items.unit', 'items.variant:id,name,sku,barcode']);
        return view('store-panel::inventory.stock_transfers.print', compact('stockTransfer', 'slip'));
    }

    public function searchProducts(Request $request)
    {
        $storeId = $this->currentStoreId();
        $q = trim((string) $request->get('q', ''));
        $warehouseId = (int) $request->get('warehouse_id', 0);

        if ($q === '') {
            return response()->json(['ok' => true, 'items' => []]);
        }

        if (!$warehouseId) {
            return response()->json([
                'ok' => false,
                'message' => 'Select source warehouse first.',
                'items' => [],
            ], 422);
        }

        $this->ensureOwnWarehouseId($warehouseId);

        // Escape LIKE wildcards so barcode/SKU searches containing % or _ remain literal.
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $like = '%' . $escaped . '%';

        // Standard products (products without child variants).
        $products = Product::query()
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->where('items.store_id', $storeId)
            ->whereDoesntHave('variants')
            ->where(function ($qr) use ($like) {
                $qr->where('items.name', 'like', $like)
                    ->orWhere('items.sku', 'like', $like)
                    ->orWhere('items.barcode', 'like', $like)
                    ->orWhere('items.product_code', 'like', $like);
            })
            ->limit(30)
            ->get([
                'items.id',
                'items.name',
                'items.sku',
                'items.barcode',
                'items.product_code',
                'items.buy_price',
                'items.price',
                'items.stock',
                'items.unit_id',
                'items.store_id',
                'item_units.unit as unit_name',
            ])
            ->map(fn ($product) => [
                'product_id' => (int) $product->id,
                'product_variant_id' => null,
                'name' => (string) ($product->name ?? ''),
                'variant_name' => null,
                'sku' => (string) ($product->sku ?? ''),
                'barcode' => (string) ($product->barcode ?? ''),
                'product_code' => (string) ($product->product_code ?? ''),
                'buy_price' => (float) ($product->buy_price ?? 0),
                'sell_price' => (float) ($product->price ?? 0),
                'unit_id' => $product->unit_id ? (int) $product->unit_id : null,
                'unit_name' => (string) ($product->unit_name ?? ''),
            ]);

        // Variant products: search both parent identity and variant identity.
        $variants = ProductVariant::query()
            ->join('items', 'product_variants.product_id', '=', 'items.id')
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->where('items.store_id', $storeId)
            ->where(function ($qr) use ($like) {
                $qr->where('items.name', 'like', $like)
                    ->orWhere('items.product_code', 'like', $like)
                    ->orWhere('items.sku', 'like', $like)
                    ->orWhere('items.barcode', 'like', $like)
                    ->orWhere('product_variants.name', 'like', $like)
                    ->orWhere('product_variants.sku', 'like', $like)
                    ->orWhere('product_variants.barcode', 'like', $like);
            })
            ->limit(30)
            ->get([
                'items.id as product_id',
                'items.name as product_name',
                'items.product_code',
                'items.sku as product_sku',
                'items.barcode as product_barcode',
                'items.buy_price as product_buy_price',
                'items.price as product_sell_price',
                'items.unit_id',
                'item_units.unit as unit_name',
                'product_variants.id as product_variant_id',
                'product_variants.name as variant_name',
                'product_variants.sku as variant_sku',
                'product_variants.barcode as variant_barcode',
                'product_variants.buy_price as variant_buy_price',
                'product_variants.sell_price as variant_sell_price',
            ])
            ->map(fn ($variant) => [
                'product_id' => (int) $variant->product_id,
                'product_variant_id' => (int) $variant->product_variant_id,
                'name' => (string) ($variant->product_name ?? ''),
                'variant_name' => (string) ($variant->variant_name ?? ''),
                'sku' => (string) ($variant->variant_sku ?: $variant->product_sku ?: ''),
                'barcode' => (string) ($variant->variant_barcode ?: $variant->product_barcode ?: ''),
                'product_code' => (string) ($variant->product_code ?? ''),
                'buy_price' => (float) ($variant->variant_buy_price ?? $variant->product_buy_price ?? 0),
                'sell_price' => (float) ($variant->variant_sell_price ?? $variant->product_sell_price ?? 0),
                'unit_id' => $variant->unit_id ? (int) $variant->unit_id : null,
                'unit_name' => (string) ($variant->unit_name ?? ''),
            ]);

        $rawItems = $products->concat($variants)->values();
        $productIds = $rawItems->pluck('product_id')->filter()->unique()->values();

        $stockMap = WarehouseStock::query()
            ->where('warehouse_id', $warehouseId)
            ->whereIn('product_id', $productIds->all())
            ->get()
            ->keyBy(function (WarehouseStock $stock) {
                return ((int) $stock->product_id) . ':' . ((int) ($stock->product_variant_id ?? 0));
            });

        $needle = mb_strtolower($q);
        $items = $rawItems->map(function (array $row) use ($stockMap, $needle) {
            $variantId = (int) ($row['product_variant_id'] ?? 0);
            $key = ((int) $row['product_id']) . ':' . $variantId;
            $stock = $stockMap->get($key);
            $warehouseQty = $stock ? (float) $stock->qty : 0.0;
            $availableQty = $stock ? (float) $stock->available_qty : $warehouseQty;
            $avgCost = $stock ? (float) $stock->avg_cost : 0.0;

            $displayName = $row['name'];
            if (!empty($row['variant_name'])) {
                $displayName .= ' — ' . $row['variant_name'];
            }

            $exactValues = [
                mb_strtolower((string) ($row['sku'] ?? '')),
                mb_strtolower((string) ($row['barcode'] ?? '')),
                mb_strtolower((string) ($row['product_code'] ?? '')),
            ];
            $score = in_array($needle, $exactValues, true) ? 0 : (str_starts_with(mb_strtolower($displayName), $needle) ? 1 : 2);

            return [
                'id' => (int) $row['product_id'],
                'product_id' => (int) $row['product_id'],
                'product_variant_id' => $variantId ?: null,
                'name' => $row['name'],
                'display_name' => $displayName,
                'variant_name' => $row['variant_name'] ?: null,
                'sku' => $row['sku'],
                'barcode' => $row['barcode'],
                'product_code' => $row['product_code'],
                'stock' => $warehouseQty,
                'available_qty' => $availableQty,
                'buy_price' => $avgCost > 0 ? $avgCost : (float) ($row['buy_price'] ?? 0),
                'sell_price' => (float) ($row['sell_price'] ?? 0),
                'unit_id' => $row['unit_id'],
                'unit' => $row['unit_name'],
                'unit_name' => $row['unit_name'],
                'unit_short' => $row['unit_name'],
                '_score' => $score,
            ];
        })
            ->sortBy(fn (array $item) => sprintf('%d|%s', $item['_score'], mb_strtolower((string) $item['display_name'])))
            ->take(30)
            ->map(function (array $item) {
                unset($item['_score']);
                return $item;
            })
            ->values();

        return response()->json(['ok' => true, 'items' => $items]);
    }

    private function formView(StockTransfer $stockTransfer)
    {
        $warehouses = $this->warehousesForSelect();
        $stores = $this->storesForSelect();
        $units = ProductUnit::query()
            ->select('id', 'unit')
            ->orderBy('unit')
            ->get()
            ->map(function ($unit) {
                $unit->name = $unit->unit;
                $unit->short_name = $unit->unit;

                return $unit;
            });

        return view($stockTransfer->exists ? 'store-panel::inventory.stock_transfers.edit' : 'store-panel::inventory.stock_transfers.create', compact('stockTransfer', 'warehouses', 'stores', 'units'));
    }

    private function validated(Request $request, int $storeId, ?int $transferId = null): array
    {
        $warehouseRule = Rule::exists('warehouses', 'id')->where(function ($query) use ($storeId) {
            $query->where('store_id', $storeId)->where('vendor_id', storeConfigHelper::vendorId());
        });

        $data = $request->validate([
            'from_warehouse_id' => ['required', 'integer', $warehouseRule],
            'destination_type' => ['required', Rule::in(['warehouse', 'store'])],
            'to_warehouse_id' => ['nullable', 'integer', $warehouseRule],
            'to_store_id' => ['nullable', 'integer', Rule::exists('stores', 'id')->where(function ($query) use ($storeId) {
                $query->where('vendor_id', storeConfigHelper::vendorId())->where('id', $storeId);
            })],
            'transfer_date' => ['required', 'date'],
            'status' => ['nullable', Rule::in(['pending', 'approved'])],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('items', 'id')->where(fn ($query) => $query->where('store_id', $storeId))],
            'items.*.product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.000001'],
            'items.*.cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        if (($data['destination_type'] ?? 'warehouse') === 'warehouse') {
            if (empty($data['to_warehouse_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['to_warehouse_id' => 'Destination warehouse is required.']);
            }
            if ((int) $data['from_warehouse_id'] === (int) $data['to_warehouse_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['to_warehouse_id' => 'From and to warehouse must be different.']);
            }
        }

        return $data;
    }

    private function saveTransfer(StockTransfer $transfer, array $data, int $storeId, bool $isNew): StockTransfer
    {
        $destinationType = (string) ($data['destination_type'] ?? 'warehouse');
        $fromWarehouseId = (int) $data['from_warehouse_id'];
        $toStoreId = $destinationType === 'store' ? (int) ($data['to_store_id'] ?? $storeId) : null;
        $toWarehouseId = $destinationType === 'store'
            ? $this->storeFloorWarehouse($toStoreId ?: $storeId)->id
            : (int) $data['to_warehouse_id'];

        $this->ensureOwnWarehouseId($fromWarehouseId);
        $this->ensureOwnWarehouseId($toWarehouseId);

        if ($fromWarehouseId === $toWarehouseId) {
            throw new InvalidArgumentException('From and to destination must be different.');
        }

        $items = collect($data['items'])->map(function ($row) {
            $qty = (float) $row['qty'];
            $cost = (float) ($row['cost'] ?? 0);

            return [
                'product_id' => (int) $row['product_id'],
                'product_variant_id' => $row['product_variant_id'] ?? null,
                'unit_id' => $row['unit_id'] ?? null,
                'qty' => $qty,
                'cost' => $cost,
                'line_total' => round($qty * $cost, 6),
                'note' => $row['note'] ?? null,
            ];
        })->values();

        $totalQty = (float) $items->sum('qty');
        $totalAmount = (float) $items->sum('line_total');

        $payload = [
            'store_id' => $storeId,
            'vendor_id' => storeConfigHelper::vendorId(),
            'from_warehouse_id' => $fromWarehouseId,
            'to_warehouse_id' => $toWarehouseId,
            'to_store_id' => $toStoreId,
            'transfer_type' => $destinationType === 'store' ? 'warehouse_to_store' : 'warehouse_to_warehouse',
            'from_location_type' => 'warehouse',
            'to_location_type' => $destinationType,
            'transfer_date' => $data['transfer_date'] ?? now()->toDateString(),
            'status' => $isNew ? 'pending' : ($transfer->status ?: 'pending'),
            'total_qty' => $totalQty,
            'total_amount' => $totalAmount,
            'note' => $data['note'] ?? null,
        ];

        if ($isNew) {
            $payload['transfer_no'] = $this->nextNo($storeId);
            $payload['requested_by'] = storeConfigHelper::actorId();
            $payload['requested_by_name'] = (storeConfigHelper::actor()?->name ?: trim((string) storeConfigHelper::actor()?->f_name . ' ' . (string) storeConfigHelper::actor()?->l_name)) ?: (storeConfigHelper::actorId() ? 'Actor #' . storeConfigHelper::actorId() : null);
            $payload['requested_at'] = now();
            $transfer = StockTransfer::create($payload);
        } else {
            $transfer->update($payload);
            $transfer->items()->delete();
        }

        $transfer->items()->createMany($items->all());

        return $transfer;
    }

    private function applyRequestedStatus(StockTransfer $transfer, string $status): void
    {
        if ($status === 'approved') {
            InventoryService::approveTransfer($transfer, storeConfigHelper::actorId());
            return;
        }


    }

    private function nextNo(int $storeId): string
    {
        return StoreDocumentNumberService::next(
            channel: 'TRF', targetTable: 'stock_transfers', targetColumn: 'transfer_no', storeId: $storeId
        );
    }

    private function warehousesForSelect()
    {
        return Warehouse::query()
            ->where('store_id', $this->currentStoreId())
            ->where('vendor_id', storeConfigHelper::vendorId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'code', 'is_default']);
    }

    private function storesForSelect()
    {
        return Store::query()
            ->where('vendor_id', storeConfigHelper::vendorId())
            ->where('id', $this->currentStoreId())
            ->where('status', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);
    }

    private function warehouseIds(): array
    {
        return $this->warehousesForSelect()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function storeFloorWarehouse(int $storeId): Warehouse
    {
        $store = Store::query()
            ->where('vendor_id', storeConfigHelper::vendorId())
            ->whereKey($storeId)
            ->first();

        abort_unless($store, 403, 'Destination store is outside current vendor.');

        $existing = Warehouse::query()
            ->where('store_id', $store->id)
            ->where('vendor_id', storeConfigHelper::vendorId())
            ->where('is_default', true)
            ->first();

        if ($existing) {
            return $existing;
        }

        return Warehouse::firstOrCreate(
            [
                'store_id' => $store->id,
                'vendor_id' => storeConfigHelper::vendorId(),
                'code' => 'STORE-' . $store->id . '-FLOOR',
            ],
            [
                'name' => $store->name . ' Store Floor',
                'type' => 'branch',
                'country_code' => $store->country_code,
                'currency_code' => $store->currency_code,
                'address' => $store->address,
                'phone' => $store->phone,
                'is_default' => true,
                'is_active' => true,
                'notes' => 'Auto-created for warehouse to store stock transfers.',
            ]
        );
    }

    private function ensureOwnWarehouseId(int $warehouseId): void
    {
        abort_unless(in_array($warehouseId, $this->warehouseIds(), true), 403, 'Warehouse is outside current store.');
    }

    private function ensureOwnTransfer(StockTransfer $stockTransfer): void
    {
        abort_unless((int) $stockTransfer->store_id === $this->currentStoreId(), 403, 'Transfer is outside current store.');
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();
        abort_if(!$storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function isEditable(StockTransfer $stockTransfer): bool
    {
        return in_array($stockTransfer->status, ['pending', 'approved'], true);
    }

    private function ok(Request $request, string $message, $data = null)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'data' => $data]);
        }

        return back()->with('success', $message);
    }

    private function fail(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
