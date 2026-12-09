<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseItem;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\StockMovement;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\PurchaseReturnTaxCalculator;
use App\Models\StorePanel\PurchaseReturn;
use App\Models\StorePanel\PurchaseReturnItem;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PurchaseReturnController extends Controller
{
    public function index()
    {
        $storeId = $this->currentStoreId();

        $suppliers = Supplier::query()
            ->where('store_id', $storeId)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        return view('store-panel::purchase_returns.index', compact('suppliers'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));
        $type = trim((string) $request->get('return_type', ''));
        $supplier = (int) $request->get('supplier_id', 0);
        $from = trim((string) $request->get('from_date', ''));
        $to = trim((string) $request->get('to_date', ''));

        $perPage = (int) $request->get('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10;

        $items = PurchaseReturn::query()
            ->with(['supplier:id,name,phone'])
            ->withCount('items')
            ->where('store_id', $storeId)
            ->when($q, function ($qr) use ($q, $storeId) {
                $qr->where(function ($w) use ($q, $storeId) {
                    $w->where('return_no', 'like', "%{$q}%")
                        ->orWhereHas('purchase', function ($p) use ($q, $storeId) {
                            $p->where('store_id', $storeId)
                                ->where('po_number', 'like', "%{$q}%");
                        });
                });
            })
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->when($type, fn ($qr) => $qr->where('return_type', $type))
            ->when($supplier, fn ($qr) => $qr->where('supplier_id', $supplier))
            ->when($from, fn ($qr) => $qr->whereDate('return_date', '>=', $from))
            ->when($to, fn ($qr) => $qr->whereDate('return_date', '<=', $to))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends([
                'q' => $q,
                'status' => $status,
                'return_type' => $type,
                'supplier_id' => $supplier,
                'from_date' => $from,
                'to_date' => $to,
                'per_page' => $perPage,
            ]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::purchase_returns.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::purchase_returns.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
            'per_page' => $items->perPage(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]);
    }

    public function destroy(PurchaseReturn $purchaseReturn)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnReturn($purchaseReturn, $storeId);

        return DB::transaction(function () use ($purchaseReturn, $storeId) {
            /*
            |--------------------------------------------------------------------------
            | Current stock system
            |--------------------------------------------------------------------------
            | Stock is controlled by stock_movements. Do not increment/decrement
            | items.stock here, otherwise stock may double count.
            */
            StockMovement::query()
                ->where('store_id', $storeId)
                ->where('source', 'purchase_return')
                ->where('source_id', $purchaseReturn->id)
                ->delete();

            $purchaseReturn->items()->delete();
            $purchaseReturn->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Return deleted successfully.',
            ]);
        });
    }

    public function screen()
    {
        $units = ProductUnit::query()
            ->select('id', 'unit')
            ->orderBy('unit')
            ->get()
            ->map(function ($unit) {
                // Compatibility for old Blade/JS using name / short_name.
                $unit->name = $unit->unit;
                $unit->short_name = $unit->unit;

                return $unit;
            });

        return view('store-panel::purchase_returns.pos_fullscreen', compact('units'));
    }

    public function searchProducts(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));

        if ($q === '') {
            return response()->json([
                'ok' => true,
                'items' => [],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Current database
        |--------------------------------------------------------------------------
        | Product model uses items table.
        | Sell price is items.price.
        | Default product unit is items.unit_id.
        */
        $products = Product::query()
            ->with(['unit:id,unit'])
            ->where('items.store_id', $storeId)
            ->where(function ($qr) use ($q) {
                $qr->where('items.name', 'like', "%{$q}%")
                    ->orWhere('items.sku', 'like', "%{$q}%")
                    ->orWhere('items.barcode', $q)
                    ->orWhere('items.product_code', $q);
            })
            ->orderBy('items.name')
            ->limit(20)
            ->get([
                'items.id',
                'items.name',
                'items.sku',
                'items.barcode',
                'items.product_code',
                'items.stock',
                'items.buy_price',
                'items.price',
                'items.unit_id',
                'items.store_id',
            ]);

        $productIds = $products->pluck('id')->all();
        $movementMap = $this->movementStockMap($productIds, $storeId);

        $items = $products->map(function ($product) use ($movementMap) {
            $openingStock = (float) ($product->stock ?? 0);
            $movementStock = (float) ($movementMap[$product->id] ?? 0);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'product_code' => $product->product_code,

                'stock' => $openingStock + $movementStock,

                'buy_price' => (float) ($product->buy_price ?? 0),
                'sell_price' => (float) ($product->price ?? 0),

                'unit_id' => $product->unit_id,
                'product_unit_id' => $product->unit_id,
                'unit' => optional($product->unit)->unit,
                'unit_name' => optional($product->unit)->unit,
                'unit_short' => optional($product->unit)->unit,
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'items' => $items,
        ]);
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

    public function findPurchase(Request $request)
    {
        $storeId = $this->currentStoreId();

        $request->validate([
            'po_number' => ['required', 'string', 'max:80'],
        ]);

        $purchase = Purchase::query()
            ->with([
                'supplier:id,name,phone,code,store_id',
                'items.product:id,name,sku,barcode,product_code,unit_id,store_id,stock',
                'items.product.unit:id,unit',
                'items.unit:id,unit',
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

        $itemIds = $purchase->items->pluck('id')->values();

        $returnedMap = PurchaseReturnItem::query()
            ->whereIn('purchase_item_id', $itemIds)
            ->join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
            ->where('purchase_returns.store_id', $storeId)
            ->where('purchase_returns.status', 'returned')
            ->groupBy('purchase_item_id')
            ->selectRaw('purchase_item_id, SUM(qty) as returned_qty')
            ->pluck('returned_qty', 'purchase_item_id');

        $productIds = $purchase->items
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $movementMap = $this->movementStockMap($productIds, $storeId);

        $items = $purchase->items->map(function ($item) use ($returnedMap, $movementMap) {
            $purchased = (float) $item->qty;
            $returned = (float) ($returnedMap[$item->id] ?? 0);
            $available = max(0, $purchased - $returned);

            $product = $item->product;
            $openingStock = (float) ($product?->stock ?? 0);
            $movementStock = (float) ($movementMap[$item->product_id] ?? 0);

            return [
                'purchase_item_id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $product?->name,
                'sku' => $product?->sku,
                'barcode' => $product?->barcode,
                'product_code' => $product?->product_code,
                'unit_id' => $item->unit_id,
                'unit' => optional($item->unit)->unit ?? optional($product?->unit)->unit,
                'purchased_qty' => $purchased,
                'already_returned' => $returned,
                'available_qty' => $available,
                'current_stock' => $openingStock + $movementStock,
                'unit_cost' => (float) $item->unit_cost,
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'purchase' => [
                'id' => $purchase->id,
                'po_number' => $purchase->po_number,
                'subtotal' => (float) $purchase->subtotal,
                'discount' => (float) $purchase->discount,
                'vat' => (float) $purchase->vat,
                'vat_type' => (string) ($purchase->vat_type ?? 'fixed'),
                'vat_percent' => (float) ($purchase->vat_percent ?? 0),
                'total' => (float) $purchase->total,
                'supplier' => [
                    'id' => $purchase->supplier?->id,
                    'name' => $purchase->supplier?->name,
                    'phone' => $purchase->supplier?->phone,
                    'code' => $purchase->supplier?->code,
                ],
                'items' => $items,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();

        $data = $this->validateData($request, $storeId);

        $return = null;

        DB::transaction(function () use ($data, $storeId, &$return) {
            $purchase = null;

            if ($data['return_type'] === 'by_purchase') {
                if (empty($data['purchase_id'])) {
                    abort(422, 'Purchase is required for by purchase return.');
                }

                // Lock the source Purchase first. This serializes supplier
                // returns so VAT/discount allocation cannot exceed the bill.
                $purchase = Purchase::query()
                    ->where('store_id', $storeId)
                    ->lockForUpdate()
                    ->find((int) $data['purchase_id']);

                if (! $purchase) {
                    abort(422, 'Invalid purchase for this store.');
                }

                abort_if(
                    (int) $purchase->supplier_id !== (int) $data['supplier_id'],
                    422,
                    'Selected supplier does not match the linked Purchase.'
                );

                $data['items'] = $this->canonicalisePurchaseReturnItems(
                    $data['items'],
                    $purchase
                );

                $previousReturns = PurchaseReturn::query()
                    ->where('store_id', $storeId)
                    ->where('purchase_id', $purchase->id)
                    ->where('status', 'returned')
                    ->selectRaw('
                        COALESCE(SUM(subtotal), 0) as returned_subtotal,
                        COALESCE(SUM(discount), 0) as returned_discount,
                        COALESCE(SUM(vat), 0) as returned_vat
                    ')
                    ->first();

                $financials = app(PurchaseReturnTaxCalculator::class)->calculateLinkedPurchaseReturn(
                    $purchase->toArray(),
                    $data['items'],
                    (float) ($previousReturns->returned_subtotal ?? 0),
                    (float) ($previousReturns->returned_discount ?? 0),
                    (float) ($previousReturns->returned_vat ?? 0)
                );
            } else {
                // A direct/manual return is not linked to a supplier invoice.
                // Never invent an input-VAT reversal from the browser payload.
                $data['purchase_id'] = null;
                $data['items'] = array_map(function (array $item) {
                    $item['purchase_item_id'] = null;
                    return $item;
                }, $data['items']);

                $financials = app(PurchaseReturnTaxCalculator::class)
                    ->calculateDirectReturn($data['items']);
            }

            // Posted financial values are always derived server-side. The
            // submitted subtotal/total are retained only for form compatibility.
            $data = array_merge($data, $financials);

            if (! empty($data['purchase_return_id'])) {
                $return = PurchaseReturn::query()
                    ->where('store_id', $storeId)
                    ->lockForUpdate()
                    ->find($data['purchase_return_id']);

                if (! $return) {
                    abort(404, 'Return not found');
                }

                if ($return->status !== 'draft') {
                    abort(400, 'This return is not editable.');
                }

                InventoryService::reverseSource('purchase_return', (int) $return->id, $storeId);

                $return->update([
                    'supplier_id' => $data['supplier_id'],
                    'purchase_id' => $data['return_type'] === 'by_purchase' ? $data['purchase_id'] : null,
                    'return_type' => $data['return_type'],
                    'return_date' => $data['return_date'],
                    'status' => $data['status'],
                    'subtotal' => $data['subtotal'],
                    'discount' => $data['discount'],
                    'vat' => $data['vat'],
                    'vat_type' => $data['vat_type'],
                    'vat_percent' => $data['vat_percent'],
                    'total' => $data['total'],
                    'notes' => $data['notes'] ?? null,
                    'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'returned_at' => $data['status'] === 'returned' ? now() : null,
                ]);

                $return->items()->delete();
            } else {
                $return = PurchaseReturn::create([
                    'store_id' => $storeId,
                    'return_no' => $this->nextReturnNumber($storeId),
                    'supplier_id' => $data['supplier_id'],
                    'purchase_id' => $data['return_type'] === 'by_purchase' ? $data['purchase_id'] : null,
                    'return_type' => $data['return_type'],
                    'return_date' => $data['return_date'],
                    'status' => $data['status'],
                    'subtotal' => $data['subtotal'],
                    'discount' => $data['discount'],
                    'vat' => $data['vat'],
                    'vat_type' => $data['vat_type'],
                    'vat_percent' => $data['vat_percent'],
                    'total' => $data['total'],
                    'notes' => $data['notes'] ?? null,
                    'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'returned_at' => $data['status'] === 'returned' ? now() : null,
                ]);
            }

            if ($data['return_type'] === 'by_purchase') {
                $this->validateByPurchaseReturnQty($data, $storeId);
            }

            if ($data['status'] === 'returned') {
                $this->validateCurrentStockForReturn($data['items'], $storeId);
            }

            foreach ($data['items'] as $row) {
                $qty = (float) $row['qty'];
                $cost = (float) $row['unit_cost'];

                PurchaseReturnItem::create([
                    'purchase_return_id' => $return->id,
                    'product_id' => (int) $row['product_id'],
                    'unit_id' => (int) $row['unit_id'],
                    'purchase_item_id' => $row['purchase_item_id'] ?? null,
                    'qty' => $qty,
                    'unit_cost' => $cost,
                    'line_total' => round($qty * $cost, 2),
                ]);
            }

            if ($data['status'] === 'returned') {
                // Idempotent stock posting.
                InventoryService::reverseSource('purchase_return', (int) $return->id, $storeId);

                $items = PurchaseReturnItem::query()
                    ->where('purchase_return_id', $return->id)
                    ->get();

                $warehouseId = (int) ($return->purchase?->warehouse_id ?: InventoryService::defaultWarehouseId($storeId));
                foreach ($items as $item) {
                    InventoryService::move([
                        'warehouse_id' => $warehouseId,
                        'store_id' => $storeId,
                        'product_id' => (int) $item->product_id,
                        'movement_type' => 'sale',
                        'qty' => (float) $item->qty,
                        'date' => $data['return_date'],
                        'product_unit_id' => (int) $item->unit_id,
                        'source' => 'purchase_return',
                        'source_id' => (int) $return->id,
                        'user_id' => storeConfigHelper::actorId(),
                        'note' => 'Returned to supplier: ' . $return->return_no,
                    ]);
                }

                $return->update([
                    'returned_at' => $return->returned_at ?: now(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | Important
                |--------------------------------------------------------------------------
                | Do not decrement items.stock here. Current system calculates stock
                | from opening stock + stock_movements.
                */
            }
        });

        return response()->json([
            'ok' => true,
            'message' => 'Saved',
            'purchase_return_id' => $return->id,
            'return_no' => $return->return_no,
            'status' => $return->status,
            'editable' => $return->status === 'draft',
        ]);
    }

    public function print(PurchaseReturn $purchaseReturn)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnReturn($purchaseReturn, $storeId);

        $purchaseReturn->load([
            'supplier',
            'user',
            'items.product',
            'items.product.unit',
            'items.unit',
            'purchase',
        ]);

        return view('store-panel::purchase_returns.print', ['ret' => $purchaseReturn]);
    }

    private function validateData(Request $request, int $storeId): array
    {
        return $request->validate([
            'purchase_return_id' => [
                'nullable',
                'integer',
                Rule::exists('purchase_returns', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'return_type' => ['required', Rule::in(['by_purchase', 'direct'])],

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

            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],

            'status' => ['required', Rule::in(['draft', 'returned', 'cancelled'])],

            'subtotal' => ['required', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],

            'items' => ['required', 'array', 'min:1'],

            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'items.*.unit_id' => ['required', 'integer', Rule::exists('units', 'id')],

            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],

            'items.*.purchase_item_id' => ['nullable', 'integer', Rule::exists('purchase_items', 'id')],
        ]);
    }

    /**
     * Replace client-provided unit costs/units with values from the linked
     * supplier Purchase. This ensures returned inventory and tax allocation
     * use the original supplier invoice cost basis.
     */
    private function canonicalisePurchaseReturnItems(array $items, Purchase $purchase): array
    {
        $canonical = [];

        foreach ($items as $row) {
            $purchaseItemId = (int) ($row['purchase_item_id'] ?? 0);
            abort_if($purchaseItemId <= 0, 422, 'purchase_item_id is required for by-purchase return items.');

            $purchaseItem = PurchaseItem::query()
                ->where('purchase_id', $purchase->id)
                ->lockForUpdate()
                ->find($purchaseItemId);

            abort_unless($purchaseItem, 422, 'Return item does not belong to the selected Purchase.');
            abort_if(
                (int) $purchaseItem->product_id !== (int) $row['product_id'],
                422,
                'Return item product does not match the original Purchase item.'
            );

            $row['unit_id'] = (int) $purchaseItem->unit_id;
            $row['unit_cost'] = (float) $purchaseItem->unit_cost;
            $row['purchase_item_id'] = (int) $purchaseItem->id;
            $canonical[] = $row;
        }

        return $canonical;
    }

    private function validateByPurchaseReturnQty(array $data, int $storeId): void
    {
        $purchaseId = (int) $data['purchase_id'];

        foreach ($data['items'] as $row) {
            $purchaseItemId = (int) ($row['purchase_item_id'] ?? 0);

            if ($purchaseItemId <= 0) {
                abort(422, 'purchase_item_id is required for by-purchase return items.');
            }

            $purchaseItem = PurchaseItem::query()
                ->where('id', $purchaseItemId)
                ->where('purchase_id', $purchaseId)
                ->first();

            if (! $purchaseItem) {
                abort(422, 'Invalid purchase item for this purchase.');
            }

            if ((int) $purchaseItem->product_id !== (int) $row['product_id']) {
                abort(422, 'Return item product does not match purchase item product.');
            }

            $purchased = (float) $purchaseItem->qty;

            $alreadyReturned = (float) PurchaseReturnItem::query()
                ->where('purchase_item_id', $purchaseItemId)
                ->join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
                ->where('purchase_returns.store_id', $storeId)
                ->where('purchase_returns.status', 'returned')
                ->sum('purchase_return_items.qty');

            $available = max(0, $purchased - $alreadyReturned);
            $requestQty = (float) $row['qty'];

            if ($requestQty > $available + 0.000001) {
                abort(422, "Return qty exceeds available for an item. Available: {$available}");
            }
        }
    }

    private function validateCurrentStockForReturn(array $items, int $storeId): void
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $products = Product::query()
            ->where('store_id', $storeId)
            ->whereIn('id', $productIds)
            ->get(['id', 'name', 'stock'])
            ->keyBy('id');

        $movementMap = $this->movementStockMap($productIds, $storeId);

        $requested = collect($items)
            ->groupBy('product_id')
            ->map(fn ($rows) => $rows->sum(fn ($row) => (float) $row['qty']));

        foreach ($requested as $productId => $qty) {
            $product = $products[$productId] ?? null;

            if (! $product) {
                abort(422, 'Invalid product selected.');
            }

            $availableStock = (float) ($product->stock ?? 0) + (float) ($movementMap[$productId] ?? 0);

            if ((float) $qty > $availableStock + 0.000001) {
                abort(422, "Return qty exceeds current stock for {$product->name}. Available: {$availableStock}");
            }
        }
    }

    private function movementStockMap(array $productIds, int $storeId)
    {
        $productIds = array_values(array_unique(array_filter($productIds)));

        if (empty($productIds)) {
            return collect();
        }

        return StockMovement::query()
            ->where('store_id', $storeId)
            ->whereIn('product_id', $productIds)
            ->select(
                'product_id',
                DB::raw("
                    COALESCE(SUM(
                        CASE
                            WHEN type = 'in' THEN quantity
                            WHEN type = 'out' THEN -quantity
                            ELSE 0
                        END
                    ), 0) as movement_stock
                ")
            )
            ->groupBy('product_id')
            ->pluck('movement_stock', 'product_id');
    }

    private function nextReturnNumber(int $storeId): string
    {
        return StoreDocumentNumberService::next(
            channel: 'PR', targetTable: 'purchase_returns', targetColumn: 'return_no', storeId: $storeId
        );
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(! $storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function ensureOwnReturn(PurchaseReturn $purchaseReturn, int $storeId): void
    {
        abort_if(
            (int) $purchaseReturn->store_id !== (int) $storeId,
            403,
            'This return does not belong to your store.'
        );
    }
}
