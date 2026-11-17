<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\GoodsReceivedNote;
use App\Models\StorePanel\GoodsReceivedNoteItem;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseItem;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\WarehouseStock;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\GrnSchema;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class GrnController extends Controller
{
    public function index(Request $request)
    {
        GrnSchema::ensure();
        $storeId = $this->currentStoreId();
        $grnEnabled = storeConfigHelper::grnEnabled();
        $search = trim((string) $request->get('q', ''));

        $notes = GoodsReceivedNote::query()
            ->with([
                'purchase:id,po_number',
                'supplier:id,name',
                'items.product:id,name,sku',
                'items.variant:id,product_id,name,sku,barcode',
            ])
            ->where('store_id', $storeId)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('grn_no', 'like', $like)
                        ->orWhereHas('purchase', fn ($purchase) => $purchase->where('po_number', 'like', $like))
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', $like))
                        ->orWhereHas('items', function ($itemQuery) use ($like) {
                            $itemQuery->where('batch_no', 'like', $like)
                                ->orWhere('lot_no', 'like', $like)
                                ->orWhereHas('product', function ($product) use ($like) {
                                    $product->where('name', 'like', $like)
                                        ->orWhere('sku', 'like', $like);
                                })
                                ->orWhereHas('variant', function ($variant) use ($like) {
                                    $variant->where('name', 'like', $like)
                                        ->orWhere('sku', 'like', $like)
                                        ->orWhere('barcode', 'like', $like);
                                });
                        });
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $openPurchases = $this->openPurchases($storeId);
        $expirySummary = $this->expirySummary($storeId, 30);

        return view('store-panel::grn.index', compact('notes', 'grnEnabled', 'openPurchases', 'expirySummary', 'search'));
    }

    public function expiryProducts(Request $request)
    {
        GrnSchema::ensure();

        // Keep the old GRN URL working, but batch/expiry management now lives
        // under the Product group in the sidebar.
        if ($request->routeIs('store-panel.grn.expiry-products')) {
            return redirect()->route('store-panel.batch-expiry-products.index', $request->query());
        }

        $storeId = $this->currentStoreId();
        $warehouseIds = $this->warehouseIds($storeId);
        $days = max(1, min(3650, (int) $request->get('days', 30)));
        $status = (string) $request->get('status', 'all');
        $allowedStatuses = ['all', 'expired', 'expiring', 'valid', 'no_expiry'];
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $today = now()->startOfDay();
        $soon = $today->copy()->addDays($days);
        $search = trim((string) $request->get('q', ''));

        $liveBatch = function ($query) use ($warehouseIds) {
            $query->whereIn('warehouse_id', $warehouseIds)
                ->where('status', 'active')
                ->where('qty', '>', 0)
                ->whereExists(function ($stock) {
                    $stock->selectRaw('1')
                        ->from('warehouse_stocks as ws')
                        ->whereColumn('ws.warehouse_id', 'product_batches.warehouse_id')
                        ->whereColumn('ws.product_id', 'product_batches.product_id')
                        ->whereRaw('COALESCE(ws.product_variant_id, 0) = COALESCE(product_batches.product_variant_id, 0)')
                        ->where('ws.qty', '>', 0);
                });
        };

        $products = Product::query()
            ->where('store_id', $storeId)
            ->whereHas('batches', function ($batch) use ($liveBatch, $status, $today, $soon) {
                $liveBatch($batch);

                if ($status === 'expired') {
                    $batch->whereNotNull('expiry_date')->whereDate('expiry_date', '<', $today->toDateString());
                } elseif ($status === 'expiring') {
                    $batch->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '>=', $today->toDateString())
                        ->whereDate('expiry_date', '<=', $soon->toDateString());
                } elseif ($status === 'valid') {
                    $batch->whereNotNull('expiry_date')->whereDate('expiry_date', '>', $soon->toDateString());
                } elseif ($status === 'no_expiry') {
                    $batch->whereNull('expiry_date');
                }
            })
            ->when($search !== '', function ($query) use ($search, $liveBatch) {
                $like = '%'.$search.'%';
                $query->where(function ($q) use ($like, $liveBatch) {
                    $q->where('name', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('barcode', 'like', $like)
                        ->orWhere('product_code', 'like', $like)
                        ->orWhereHas('batches', function ($batch) use ($like, $liveBatch) {
                            $liveBatch($batch);
                            $batch->where(function ($b) use ($like) {
                                $b->where('batch_no', 'like', $like)
                                    ->orWhere('lot_no', 'like', $like);
                            });
                        });
                });
            })
            ->with([
                'batches' => function ($batch) use ($liveBatch) {
                    $liveBatch($batch);
                    $batch->orderByRaw('expiry_date IS NULL, expiry_date ASC')->orderBy('id');
                },
                'batches.warehouse:id,name',
                'batches.variant:id,product_id,name,sku,barcode',
                'warehouseStocks' => fn ($stock) => $stock
                    ->whereIn('warehouse_id', $warehouseIds)
                    ->where('qty', '>', 0),
            ])
            ->orderBy('name')
            ->paginate(max(10, min(100, (int) $request->get('per_page', 25))))
            ->withQueryString();

        $products->getCollection()->transform(function ($product) use ($today, $soon) {
            $batches = $product->batches;
            $dated = $batches->filter(fn ($batch) => $batch->expiry_date !== null);
            $product->setAttribute('batch_count', $batches->count());
            $product->setAttribute('expired_batch_count', $dated->filter(fn ($batch) => $batch->expiry_date->lt($today))->count());
            $product->setAttribute('expiring_batch_count', $dated->filter(fn ($batch) => ! $batch->expiry_date->lt($today) && $batch->expiry_date->lte($soon))->count());
            $product->setAttribute('valid_batch_count', $dated->filter(fn ($batch) => $batch->expiry_date->gt($soon))->count());
            $product->setAttribute('no_expiry_batch_count', $batches->filter(fn ($batch) => $batch->expiry_date === null)->count());
            $product->setAttribute('nearest_expiry_date', optional($dated->sortBy('expiry_date')->first())->expiry_date);
            $product->setAttribute('warehouse_stock_qty', (float) $product->warehouseStocks->sum('qty'));

            return $product;
        });

        $expirySummary = $this->expirySummary($storeId, $days);
        $totalBatchProducts = Product::query()
            ->where('store_id', $storeId)
            ->whereHas('batches', fn ($batch) => $liveBatch($batch))
            ->count();
        $totalLiveBatches = ProductBatch::query()
            ->whereIn('warehouse_id', $warehouseIds)
            ->where('status', 'active')
            ->where('qty', '>', 0)
            ->whereExists(function ($stock) {
                $stock->selectRaw('1')
                    ->from('warehouse_stocks as ws')
                    ->whereColumn('ws.warehouse_id', 'product_batches.warehouse_id')
                    ->whereColumn('ws.product_id', 'product_batches.product_id')
                    ->whereRaw('COALESCE(ws.product_variant_id, 0) = COALESCE(product_batches.product_variant_id, 0)')
                    ->where('ws.qty', '>', 0);
            })
            ->count();

        return view('store-panel::grn.expiry-products', compact(
            'products',
            'expirySummary',
            'totalBatchProducts',
            'totalLiveBatches',
            'days',
            'status',
            'search'
        ));
    }

    public function expiryProductDetails(Request $request, Product $product)
    {
        GrnSchema::ensure();
        $storeId = $this->currentStoreId();
        abort_unless((int) $product->store_id === $storeId, 404);

        $warehouseIds = $this->warehouseIds($storeId);
        $days = max(1, min(3650, (int) $request->get('days', 30)));
        $today = now()->startOfDay();
        $soon = $today->copy()->addDays($days);

        $batches = ProductBatch::query()
            ->with(['warehouse:id,name', 'variant:id,product_id,name,sku,barcode'])
            ->where('product_id', $product->id)
            ->whereIn('warehouse_id', $warehouseIds)
            ->where('status', 'active')
            ->where('qty', '>', 0)
            ->orderByRaw('expiry_date IS NULL, expiry_date ASC')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $stockMap = WarehouseStock::query()
            ->where('product_id', $product->id)
            ->whereIn('warehouse_id', $warehouseIds)
            ->get(['warehouse_id', 'product_id', 'product_variant_id', 'qty', 'reserved_qty', 'available_qty'])
            ->keyBy(fn ($stock) => $stock->warehouse_id.'|'.($stock->product_variant_id ?: 0));

        $batches->getCollection()->transform(function ($batch) use ($stockMap, $today, $soon) {
            $key = $batch->warehouse_id.'|'.($batch->product_variant_id ?: 0);
            $stock = $stockMap->get($key);
            $batch->setAttribute('warehouse_stock_qty', (float) optional($stock)->qty);
            $batch->setAttribute('warehouse_available_qty', (float) (optional($stock)->available_qty ?? optional($stock)->qty ?? 0));

            if (! $batch->expiry_date) {
                $expiryStatus = 'No Expiry';
            } elseif ($batch->expiry_date->lt($today)) {
                $expiryStatus = 'Expired';
            } elseif ($batch->expiry_date->lte($soon)) {
                $expiryStatus = 'Expiring Soon';
            } else {
                $expiryStatus = 'Valid';
            }
            $batch->setAttribute('expiry_status_label', $expiryStatus);

            return $batch;
        });

        $allBatches = ProductBatch::query()
            ->where('product_id', $product->id)
            ->whereIn('warehouse_id', $warehouseIds)
            ->where('status', 'active')
            ->where('qty', '>', 0)
            ->get(['id', 'expiry_date', 'qty']);

        $summary = [
            'total' => $allBatches->count(),
            'expired' => $allBatches->filter(fn ($batch) => $batch->expiry_date && $batch->expiry_date->lt($today))->count(),
            'expiring' => $allBatches->filter(fn ($batch) => $batch->expiry_date && ! $batch->expiry_date->lt($today) && $batch->expiry_date->lte($soon))->count(),
            'valid' => $allBatches->filter(fn ($batch) => $batch->expiry_date && $batch->expiry_date->gt($soon))->count(),
        ];

        $warehouseStock = (float) WarehouseStock::query()
            ->where('product_id', $product->id)
            ->whereIn('warehouse_id', $warehouseIds)
            ->sum('qty');

        return view('store-panel::grn.expiry-product-show', compact(
            'product',
            'batches',
            'summary',
            'warehouseStock',
            'days'
        ));
    }

    public function create(Request $request)
    {
        GrnSchema::ensure();
        abort_unless(storeConfigHelper::grnEnabled(), 403, 'Turn on GRN in Store Configuration before receiving goods.');

        $storeId = $this->currentStoreId();
        $openPurchases = $this->openPurchases($storeId);
        $purchase = null;
        $lines = collect();

        $purchaseId = (int) $request->query('purchase_id', 0);
        if ($purchaseId > 0) {
            $purchase = Purchase::query()
                ->with([
                    'supplier:id,name,phone',
                    'items.product:id,name,sku',
                    'items.variant:id,product_id,name,sku,barcode',
                    'items.unit:id,unit',
                ])
                ->where('store_id', $storeId)
                ->findOrFail($purchaseId);

            abort_if($purchase->status === 'cancelled', 422, 'A cancelled purchase cannot be received.');
            abort_if($purchase->status === 'received', 422, 'This purchase is already fully received.');
            abort_if(empty($purchase->warehouse_id), 422, 'Set a warehouse on the purchase before creating a GRN.');

            $received = $this->receivedQtyMap($purchase->items->pluck('id')->all());
            $lines = $purchase->items->map(function ($item) use ($received) {
                $done = (float) ($received[$item->id] ?? 0);
                $ordered = (float) $item->qty;
                $item->received_qty = $done;
                $item->remaining_qty = max(0, round($ordered - $done, 3));

                return $item;
            })->filter(fn ($item) => $item->remaining_qty > 0)->values();
        }

        return view('store-panel::grn.create', compact('openPurchases', 'purchase', 'lines'));
    }

    public function store(Request $request)
    {
        GrnSchema::ensure();
        abort_unless(storeConfigHelper::grnEnabled(), 403, 'GRN is inactive for this store.');

        $storeId = $this->currentStoreId();
        $data = $request->validate([
            'purchase_id' => ['required', 'integer'],
            'grn_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_item_id' => ['required', 'integer'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.batch_no' => ['nullable', 'string', 'max:100'],
            'items.*.lot_no' => ['nullable', 'string', 'max:100'],
            'items.*.mfg_date' => ['nullable', 'date'],
            'items.*.expiry_date' => ['nullable', 'date'],
        ]);

        $grn = DB::transaction(function () use ($data, $storeId) {
            $purchase = Purchase::query()
                ->where('store_id', $storeId)
                ->lockForUpdate()
                ->findOrFail($data['purchase_id']);

            abort_if(in_array($purchase->status, ['cancelled', 'received'], true), 422, 'This purchase cannot be received.');
            abort_if(empty($purchase->warehouse_id), 422, 'Warehouse is required before GRN.');

            $purchaseItems = PurchaseItem::query()
                ->where('purchase_id', $purchase->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $received = $this->receivedQtyMap($purchaseItems->keys()->all());
            $accepted = [];

            foreach ($data['items'] as $index => $row) {
                $qty = round((float) ($row['qty'] ?? 0), 3);
                if ($qty <= 0) {
                    continue;
                }

                $item = $purchaseItems->get((int) $row['purchase_item_id']);
                if (! $item) {
                    throw ValidationException::withMessages([
                        "items.$index.purchase_item_id" => 'This line is not on the purchase.',
                    ]);
                }

                $remaining = round((float) $item->qty - (float) ($received[$item->id] ?? 0), 3);
                if ($qty - $remaining > 0.0001) {
                    throw ValidationException::withMessages([
                        "items.$index.qty" => "Receive qty cannot exceed remaining {$remaining}.",
                    ]);
                }

                $batch = trim((string) ($row['batch_no'] ?? ''));
                $lot = trim((string) ($row['lot_no'] ?? ''));
                $mfg = $row['mfg_date'] ?? null;
                $expiry = $row['expiry_date'] ?? null;

                $errors = [];
                if (! $mfg) {
                    $errors["items.$index.mfg_date"] = 'Production date is required.';
                }
                if (! $expiry) {
                    $errors["items.$index.expiry_date"] = 'Expiry date is required.';
                }
                if ($mfg && $expiry && $expiry < $mfg) {
                    $errors["items.$index.expiry_date"] = 'Expiry date must be on or after the production date.';
                }
                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }

                $accepted[] = [
                    'item' => $item,
                    'qty' => $qty,
                    'batch_no' => $batch,
                    'lot_no' => $lot,
                    'mfg_date' => $mfg,
                    'expiry_date' => $expiry,
                ];
            }

            if ($accepted === []) {
                throw ValidationException::withMessages([
                    'items' => 'Enter a receive quantity for at least one product.',
                ]);
            }

            $grn = GoodsReceivedNote::create([
                'store_id' => $storeId,
                'grn_no' => StoreDocumentNumberService::next('GRN', 'goods_received_notes', 'grn_no', $storeId),
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'warehouse_id' => $purchase->warehouse_id,
                'grn_date' => $data['grn_date'],
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'user_id' => storeConfigHelper::actorId(),
                'completed_at' => now(),
            ]);

            foreach ($accepted as $row) {
                /** @var PurchaseItem $item */
                $item = $row['item'];
                $line = GoodsReceivedNoteItem::create([
                    'store_id' => $storeId,
                    'grn_id' => $grn->id,
                    'purchase_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'unit_id' => $item->unit_id,
                    'qty' => $row['qty'],
                    'unit_cost' => $item->unit_cost,
                    'batch_no' => $row['batch_no'],
                    'lot_no' => $row['lot_no'],
                    'mfg_date' => $row['mfg_date'],
                    'expiry_date' => $row['expiry_date'],
                ]);

                InventoryService::move([
                    'store_id' => $storeId,
                    'warehouse_id' => (int) $purchase->warehouse_id,
                    'product_id' => (int) $item->product_id,
                    'product_variant_id' => $item->product_variant_id ? (int) $item->product_variant_id : null,
                    'movement_type' => 'purchase',
                    'qty' => (float) $row['qty'],
                    'cost' => (float) $item->unit_cost,
                    'date' => $data['grn_date'],
                    'product_unit_id' => $item->unit_id,
                    'source' => 'grn',
                    'source_id' => $grn->id,
                    'reference_type' => GoodsReceivedNoteItem::class,
                    'reference_id' => $line->id,
                    'user_id' => storeConfigHelper::actorId(),
                    'note' => 'GRN '.$grn->grn_no.' for '.$purchase->po_number,
                ]);

                InventoryService::upsertBatch([
                    'warehouse_id' => (int) $purchase->warehouse_id,
                    'product_id' => (int) $item->product_id,
                    'product_variant_id' => $item->product_variant_id ? (int) $item->product_variant_id : null,
                    'batch_no' => $row['batch_no'],
                    'lot_no' => $row['lot_no'],
                    'mfg_date' => $row['mfg_date'],
                    'expiry_date' => $row['expiry_date'],
                    'qty' => (float) $row['qty'],
                    'cost' => (float) $item->unit_cost,
                ]);

                $this->rememberProductBatch((int) $item->product_id, $storeId, $row);

                $done = round((float) ($received[$item->id] ?? 0) + $row['qty'], 3);
                $received[$item->id] = $done;
                if ($done + 0.0001 >= (float) $item->qty) {
                    $item->update(['is_received' => true, 'received_at' => now()]);
                }
            }

            $stillOpen = $purchaseItems->contains(function ($item) use ($received) {
                return ((float) ($received[$item->id] ?? 0)) + 0.0001 < (float) $item->qty;
            });

            if (! $stillOpen) {
                $purchase->update([
                    'status' => 'received',
                    'received_at' => $purchase->received_at ?: now(),
                ]);
                $this->syncBuyPrices($purchaseItems->values(), $storeId);
            }

            return $grn;
        });

        return redirect()
            ->route('store-panel.grn.show', $grn)
            ->with('success', 'GRN completed. Stock has been updated.');
    }

    public function show(GoodsReceivedNote $grn)
    {
        GrnSchema::ensure();
        $storeId = $this->currentStoreId();
        abort_unless((int) $grn->store_id === $storeId, 404);

        $grn->load([
            'purchase:id,po_number',
            'supplier:id,name,phone',
            'items.product:id,name,sku',
            'items.variant:id,product_id,name,sku,barcode',
        ]);

        return view('store-panel::grn.show', compact('grn'));
    }

    public function print(GoodsReceivedNote $grn)
    {
        GrnSchema::ensure();
        $storeId = $this->currentStoreId();
        abort_unless((int) $grn->store_id === $storeId, 404);

        $grn->load([
            'purchase:id,po_number,purchase_date,status',
            'supplier:id,name,code,phone,email,address',
            'items.product:id,name,sku,barcode,product_code',
            'items.variant:id,product_id,name,sku,barcode',
            'items.unit:id,unit',
        ]);

        $warehouse = Warehouse::query()
            ->where('store_id', $storeId)
            ->find($grn->warehouse_id);

        return view('store-panel::grn.print', compact('grn', 'warehouse'));
    }

    private function openPurchases(int $storeId)
    {
        return Purchase::query()
            ->with('supplier:id,name')
            ->where('store_id', $storeId)
            ->whereIn('status', ['draft', 'ordered'])
            ->latest('id')
            ->limit(100)
            ->get(['id', 'po_number', 'purchase_date', 'supplier_id', 'status', 'warehouse_id']);
    }

    private function receivedQtyMap(array $purchaseItemIds): array
    {
        if ($purchaseItemIds === [] || ! Schema::hasTable('goods_received_note_items')) {
            return [];
        }

        return GoodsReceivedNoteItem::query()
            ->select('purchase_item_id', DB::raw('SUM(qty) as qty'))
            ->whereIn('purchase_item_id', $purchaseItemIds)
            ->whereHas('grn', fn ($query) => $query->where('status', 'completed'))
            ->groupBy('purchase_item_id')
            ->pluck('qty', 'purchase_item_id')
            ->all();
    }

    private function rememberProductBatch(int $productId, int $storeId, array $row): void
    {
        $updates = [];
        if (Schema::hasColumn('items', 'batch_no')) {
            $updates['batch_no'] = $row['batch_no'];
        }
        if (Schema::hasColumn('items', 'expiry_date')) {
            $updates['expiry_date'] = $row['expiry_date'];
        }
        if (Schema::hasColumn('items', 'manufactured_at')) {
            $updates['manufactured_at'] = $row['mfg_date'];
        }
        if ($updates === []) {
            return;
        }

        Product::query()->where('store_id', $storeId)->whereKey($productId)->update($updates);
    }

    private function syncBuyPrices($purchaseItems, int $storeId): void
    {
        $pairs = collect($purchaseItems)->map(fn ($item) => [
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
                ->orderByDesc('p.id')
                ->orderByDesc('pi.id')
                ->value('pi.unit_cost');

            if ($latestCost === null) {
                continue;
            }

            if ($pair['product_variant_id']) {
                \App\Models\StorePanel\ProductVariant::query()
                    ->whereKey($pair['product_variant_id'])
                    ->where('product_id', $pair['product_id'])
                    ->update(['buy_price' => round((float) $latestCost, 2)]);
            } else {
                Product::query()->where('store_id', $storeId)->whereKey($pair['product_id'])->update([
                    'buy_price' => round((float) $latestCost, 2),
                ]);
            }
        }
    }



    private function expirySummary(int $storeId, int $days = 30): array
    {
        $warehouseIds = $this->warehouseIds($storeId);
        if ($warehouseIds === [] || ! Schema::hasTable('product_batches')) {
            return ['total' => 0, 'expired' => 0, 'expiring' => 0, 'valid' => 0];
        }

        $today = now()->startOfDay()->toDateString();
        $soonDate = now()->startOfDay()->addDays($days)->toDateString();
        $base = $this->expiryBatchQuery($storeId);

        return [
            'total' => (clone $base)->count(),
            'expired' => (clone $base)->whereDate('expiry_date', '<', $today)->count(),
            'expiring' => (clone $base)->whereDate('expiry_date', '>=', $today)->whereDate('expiry_date', '<=', $soonDate)->count(),
            'valid' => (clone $base)->whereDate('expiry_date', '>', $soonDate)->count(),
        ];
    }

    private function expiryBatchQuery(int $storeId)
    {
        $warehouseIds = $this->warehouseIds($storeId);

        return ProductBatch::query()
            ->whereIn('warehouse_id', $warehouseIds)
            ->where('status', 'active')
            ->where('qty', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereExists(function ($stock) {
                $stock->selectRaw('1')
                    ->from('warehouse_stocks as ws')
                    ->whereColumn('ws.warehouse_id', 'product_batches.warehouse_id')
                    ->whereColumn('ws.product_id', 'product_batches.product_id')
                    ->whereRaw('COALESCE(ws.product_variant_id, 0) = COALESCE(product_batches.product_variant_id, 0)')
                    ->where('ws.qty', '>', 0);
            });
    }

    private function warehouseIds(int $storeId): array
    {
        $vendorId = (int) storeConfigHelper::vendorId();

        return Warehouse::query()
            ->where('store_id', $storeId)
            ->when($vendorId > 0, fn ($query) => $query->where('vendor_id', $vendorId))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();
        abort_if(! $storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }
}
