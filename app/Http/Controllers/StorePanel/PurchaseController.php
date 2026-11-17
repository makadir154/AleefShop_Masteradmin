<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\GoodsReceivedNote;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseItem;
use App\Models\StorePanel\Warehouse;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index()
    {
        $storeId = $this->currentStoreId();

        $suppliers = Supplier::query()
            ->where('store_id', $storeId)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        return view('store-panel::purchases.index', compact('suppliers'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->query('q', ''));
        $status = $this->normalizeStatus(trim((string) $request->query('status', '')));
        $allowedStatuses = ['draft', 'ordered', 'received', 'cancelled'];
        if ($status !== null && ! in_array($status, $allowedStatuses, true)) {
            $status = null;
        }

        $supplier = max(0, (int) $request->query('supplier_id', 0));
        $from = trim((string) $request->query('from_date', ''));
        $to = trim((string) $request->query('to_date', ''));

        // Ignore malformed date values rather than allowing a bad filter to break
        // the AJAX request. Valid YYYY-MM-DD values are still applied normally.
        $isValidDate = static function (string $value): bool {
            if ($value === '') {
                return false;
            }

            $date = \DateTime::createFromFormat('!Y-m-d', $value);

            return $date !== false && $date->format('Y-m-d') === $value;
        };
        if (! $isValidDate($from)) {
            $from = '';
        }
        if (! $isValidDate($to)) {
            $to = '';
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10;
        $page = max(1, (int) $request->query('page', 1));

        // Keep the paginated purchase query lean. Eloquent withCount/withSum
        // generated correlated subqueries against the store-scoped item model;
        // on some existing database versions this can fail the whole list query.
        // Fetch item counts and line totals in one grouped query after pagination.
        $items = Purchase::query()
            ->with(['supplier:id,name,phone'])
            ->where('store_purchases.store_id', $storeId)
            ->when($q !== '', fn ($query) => $query->where('store_purchases.po_number', 'like', '%' . addcslashes($q, '%_\\') . '%'))
            ->when($status, fn ($query) => $query->where('store_purchases.status', $status))
            ->when($supplier > 0, fn ($query) => $query->where('store_purchases.supplier_id', $supplier))
            ->when($from !== '', fn ($query) => $query->whereDate('store_purchases.purchase_date', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('store_purchases.purchase_date', '<=', $to))
            ->orderByDesc('store_purchases.id')
            ->paginate($perPage, ['store_purchases.*'], 'page', $page)
            ->appends([
                'q' => $q,
                'status' => $status,
                'supplier_id' => $supplier,
                'from_date' => $from,
                'to_date' => $to,
                'per_page' => $perPage,
            ]);

        $purchaseIds = $items->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $itemAggregates = collect();

        if (! empty($purchaseIds)) {
            $itemAggregates = DB::table('purchase_items')
                ->select('purchase_id')
                ->selectRaw('COUNT(*) as items_count')
                ->selectRaw('COALESCE(SUM(line_total), 0) as items_sum_line_total')
                ->where('store_id', $storeId)
                ->whereIn('purchase_id', $purchaseIds)
                ->groupBy('purchase_id')
                ->get()
                ->keyBy('purchase_id');
        }

        foreach ($items->getCollection() as $purchase) {
            $aggregate = $itemAggregates->get($purchase->id);
            $purchase->setAttribute('items_count', (int) ($aggregate->items_count ?? 0));
            $purchase->setAttribute('items_sum_line_total', (float) ($aggregate->items_sum_line_total ?? 0));
        }

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::purchases.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::purchases.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
            'per_page' => $items->perPage(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]);
    }

    public function create()
    {
        $storeId = $this->currentStoreId();

        $suppliers = Supplier::query()
            ->where('store_id', $storeId)
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = Product::query()
            ->with(['unit:id,unit'])
            ->where('store_id', $storeId)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'buy_price',
                'price',
                'sku',
                'product_code',
                'barcode',
                'stock',
                'unit_id',
                'store_id',
            ]);

        $units = $this->unitOptions();
        $warehouses = Warehouse::query()->where('store_id', $storeId)->where('vendor_id', storeConfigHelper::vendorId())->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $grnEnabled = storeConfigHelper::grnEnabled();

        return view('store-panel::purchases.create', compact('suppliers', 'products', 'units', 'warehouses', 'grnEnabled'));
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();

        $validated = $this->holdReceiptForGrn($this->validatePurchase($request, $storeId));

        return DB::transaction(function () use ($validated, $storeId) {
            $po = $this->generatePoNumber($storeId);

            [$subtotal, $discount, $vat, $total, $itemsPrepared] = $this->prepareItemsAndTotals($validated);

            $purchase = Purchase::create([
                'store_id' => $storeId,
                'po_number' => $po,
                'purchase_date' => $validated['purchase_date'],
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'status' => $validated['status'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_type' => $validated['discount_type'] ?? 'fixed',
                'discount_percent' => $validated['discount_percent'] ?? 0,
                'vat' => $vat,
                'vat_type' => $validated['vat_type'] ?? 'fixed',
                'vat_percent' => $validated['vat_percent'] ?? 0,
                'shipping_cost' => $validated['shipping_cost'] ?? 0,
                'other_cost' => $validated['other_cost'] ?? 0,
                'total' => $total,
                'notes' => $validated['notes'] ?? null,
                'received_at' => $validated['status'] === 'received' ? now() : null,
                'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            foreach ($itemsPrepared as $item) {
                $purchase->items()->create($item);
            }

            if ($purchase->status === 'received' && ! storeConfigHelper::grnEnabled()) {
                $this->applyStockForPurchase($purchase->id, +1, $storeId);
            }

            // Product buy price follows the newest non-cancelled purchase cost,
            // even while the purchase is still draft/ordered.
            $productIds = collect($itemsPrepared)->pluck('product_id')->unique()->values()->all();
            $this->syncLatestBuyPriceForProducts($productIds, $storeId);

            return response()->json([
                'ok' => true,
                'message' => storeConfigHelper::grnEnabled()
                    ? 'Purchase saved. Complete the GRN before stock is added.'
                    : 'Purchase order created successfully.',
                'print_url' => route('store-panel.purchases.print', $purchase),
                'redirect' => route('store-panel.purchases.index'),
                'grn_url' => $this->grnUrl($purchase),
            ]);
        });
    }

    public function edit(Purchase $purchase)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnPurchase($purchase, $storeId);

        // Purchase editing is intentionally unified with the Purchase POS.
        // This keeps product search, totals, warehouse stock and validation in one flow.
        return redirect()->route('store-panel.purchase.pos', [
            'po_number' => $purchase->po_number,
        ]);
    }

    /**
     * Display a purchase detail page. Printing remains available as a separate action.
     */
    public function show(Purchase $purchase)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnPurchase($purchase, $storeId);

        $purchase->load([
            'supplier',
            'warehouse',
            'user',
            'items.product',
            'items.product.unit',
            'items.variant',
            'items.unit',
        ]);

        return view('store-panel::purchases.show', compact('purchase'));
    }

    public function update(Request $request, Purchase $purchase)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnPurchase($purchase, $storeId);

        $validated = $this->validatePurchase($request, $storeId);
        if ($purchase->status !== 'received') {
            $validated = $this->holdReceiptForGrn($validated);
        }

        return DB::transaction(function () use ($purchase, $validated, $storeId) {
            $this->guardCompletedGrn($purchase);
            $oldProductIds = $purchase->items()->pluck('product_id')->unique()->values()->all();

            if ($purchase->status === 'received') {
                $this->applyStockForPurchase($purchase->id, -1, $storeId);
            }

            $purchase->items()->delete();

            [$subtotal, $discount, $vat, $total, $itemsPrepared] = $this->prepareItemsAndTotals($validated);

            $purchase->update([
                'purchase_date' => $validated['purchase_date'],
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'status' => $validated['status'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_type' => $validated['discount_type'] ?? 'fixed',
                'discount_percent' => $validated['discount_percent'] ?? 0,
                'vat' => $vat,
                'vat_type' => $validated['vat_type'] ?? 'fixed',
                'vat_percent' => $validated['vat_percent'] ?? 0,
                'shipping_cost' => $validated['shipping_cost'] ?? 0,
                'other_cost' => $validated['other_cost'] ?? 0,
                'total' => $total,
                'notes' => $validated['notes'] ?? null,
                'received_at' => $validated['status'] === 'received' ? now() : null,
                'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            foreach ($itemsPrepared as $item) {
                $purchase->items()->create($item);
            }

            if ($purchase->status === 'received') {
                $this->applyStockForPurchase($purchase->id, +1, $storeId);
            }

            $newProductIds = collect($itemsPrepared)->pluck('product_id')->unique()->values()->all();
            $affectedProductIds = collect($oldProductIds)->merge($newProductIds)->unique()->values()->all();

            $this->syncLatestBuyPriceForProducts($affectedProductIds, $storeId);

            return response()->json([
                'ok' => true,
                'message' => storeConfigHelper::grnEnabled()
                    ? 'Purchase saved. Complete the GRN before stock is added.'
                    : 'Purchase order updated successfully.',
                'print_url' => route('store-panel.purchases.print', $purchase),
                'redirect' => route('store-panel.purchases.index'),
                'grn_url' => $this->grnUrl($purchase),
            ]);
        });
    }

    public function destroy(Purchase $purchase)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnPurchase($purchase, $storeId);

        return DB::transaction(function () use ($purchase, $storeId) {
            $this->guardCompletedGrn($purchase);
            $oldProductIds = $purchase->items()->pluck('product_id')->unique()->values()->all();

            if ($purchase->status === 'received') {
                $this->applyStockForPurchase($purchase->id, -1, $storeId);
            }

            $purchase->delete();

            $this->syncLatestBuyPriceForProducts($oldProductIds, $storeId);

            return response()->json([
                'ok' => true,
                'message' => 'Purchase deleted successfully.',
            ]);
        });
    }

    public function print(Purchase $purchase)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnPurchase($purchase, $storeId);

        $purchase->load([
            'supplier',
            'warehouse',
            'user',
            'items.product',
            'items.product.unit',
            'items.variant',
            'items.unit',
        ]);

        return view('store-panel::purchases.print', compact('purchase'));
    }

    private function validatePurchase(Request $request, int $storeId): array
    {
        $validated = $request->validate([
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
                Rule::exists('warehouses', 'id')->where(fn ($query) => $query
                    ->where('store_id', $storeId)
                    ->where('vendor_id', storeConfigHelper::vendorId())
                    ->where('is_active', true)),
            ],

            // "pending" is accepted only for backward compatibility and converted to "draft".
            'status' => ['required', Rule::in(['draft', 'pending', 'ordered', 'received', 'cancelled'])],

            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['fixed', 'percent'])],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],

            'vat' => ['nullable', 'numeric', 'min:0'],
            'vat_type' => ['nullable', Rule::in(['fixed', 'percent'])],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],

            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'other_cost' => ['nullable', 'numeric', 'min:0'],

            'notes' => ['nullable', 'string', 'max:5000'],

            'items' => ['required', 'array', 'min:1'],

            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'items.*.unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
        ]);

        $validated['status'] = $this->normalizeStatus($validated['status']);

        $validated['discount_type'] = $validated['discount_type'] ?? 'fixed';
        $validated['discount'] = (float) ($validated['discount'] ?? 0);
        $validated['discount_percent'] = (float) ($validated['discount_percent'] ?? 0);

        $validated['vat_type'] = $validated['vat_type'] ?? 'fixed';
        $validated['vat'] = (float) ($validated['vat'] ?? 0);
        $validated['vat_percent'] = (float) ($validated['vat_percent'] ?? 0);

        $validated['shipping_cost'] = (float) ($validated['shipping_cost'] ?? 0);
        $validated['other_cost'] = (float) ($validated['other_cost'] ?? 0);

        return $validated;
    }

    private function prepareItemsAndTotals(array $validated): array
    {
        $subtotal = 0;
        $prepared = [];

        $items = $validated['items'];

        $productIds = collect($items)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Product model uses items.unit_id as the default unit.
        $productDefaults = Product::query()
            ->whereIn('id', $productIds)
            ->pluck('unit_id', 'id');

        foreach ($items as $index => $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $unitId = $row['unit_id'] ?? null;

            if (! $unitId && $productId) {
                $unitId = $productDefaults[$productId] ?? null;
            }

            if (! $unitId) {
                throw ValidationException::withMessages([
                    "items.$index.unit_id" => 'Unit is required. No default unit found for selected product.',
                ]);
            }

            $unitCost = (float) ($row['unit_cost'] ?? 0);
            $qty = (float) ($row['qty'] ?? 0);

            $lineTotal = round($unitCost * $qty, 2);
            $subtotal += $lineTotal;

            $prepared[] = [
                'product_id' => $productId,
                'unit_id' => (int) $unitId,
                'qty' => $qty,
                'qty_base' => $qty,
                'unit_cost' => $unitCost,
                'unit_cost_base' => $unitCost,
                'line_total' => $lineTotal,
                'line_total_base' => $lineTotal,
                'is_received' => $validated['status'] === 'received',
                'received_at' => $validated['status'] === 'received' ? now() : null,
            ];
        }

        $subtotal = round($subtotal, 2);

        $discount = $validated['discount_type'] === 'percent'
            ? round($subtotal * ((float) $validated['discount_percent'] / 100), 2)
            : round((float) $validated['discount'], 2);

        $discount = min($discount, $subtotal);

        $afterDiscount = max($subtotal - $discount, 0);

        $vat = $validated['vat_type'] === 'percent'
            ? round($afterDiscount * ((float) $validated['vat_percent'] / 100), 2)
            : round((float) $validated['vat'], 2);

        $shippingCost = round((float) ($validated['shipping_cost'] ?? 0), 2);
        $otherCost = round((float) ($validated['other_cost'] ?? 0), 2);

        $total = round($afterDiscount + $vat + $shippingCost + $otherCost, 2);

        return [$subtotal, $discount, $vat, $total, $prepared];
    }

    private function applyStockForPurchase(int $purchaseId, int $direction, int $storeId): void
    {
        if ($direction === -1) {
            InventoryService::reverseSource('purchase', $purchaseId, $storeId);
            return;
        }

        $purchase = Purchase::query()
            ->where('store_id', $storeId)
            ->with('items')
            ->findOrFail($purchaseId);

        abort_if(empty($purchase->warehouse_id), 422, 'Warehouse is required for purchase receipt.');

        foreach ($purchase->items as $item) {
            InventoryService::move([
                'store_id' => $storeId,
                'warehouse_id' => (int) $purchase->warehouse_id,
                'product_id' => (int) $item->product_id,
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
                'note' => 'Purchase received: ' . $purchase->po_number,
            ]);
        }
    }

    private function syncLatestBuyPriceForProducts(array $productIds, int $storeId): void
    {
        $productIds = array_values(array_unique(array_filter($productIds)));

        foreach ($productIds as $productId) {
            $latestCost = DB::table('purchase_items as pi')
                ->join('store_purchases as p', 'p.id', '=', 'pi.purchase_id')
                ->where('p.store_id', $storeId)
                ->where('p.status', '!=', 'cancelled')
                ->where('pi.product_id', $productId)
                ->orderByDesc('p.purchase_date')
                ->orderByDesc('p.id')
                ->orderByDesc('pi.id')
                ->value('pi.unit_cost');

            if ($latestCost !== null) {
                Product::query()
                    ->where('store_id', $storeId)
                    ->whereKey($productId)
                    ->update([
                        'buy_price' => round((float) $latestCost, 2),
                    ]);
            }
        }
    }

    private function generatePoNumber(int $storeId): string
    {
        return StoreDocumentNumberService::next(
            channel: 'PO', targetTable: 'store_purchases', targetColumn: 'po_number', storeId: $storeId
        );
    }

    private function unitOptions()
    {
        return ProductUnit::query()
            ->orderBy('unit')
            ->get(['id', 'unit'])
            ->map(function ($unit) {
                // Compatibility for old Blade files using name / short_name.
                $unit->name = $unit->unit;
                $unit->short_name = $unit->unit;

                return $unit;
            });
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(! $storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function ensureOwnPurchase(Purchase $purchase, int $storeId): void
    {
        abort_if(
            (int) $purchase->store_id !== (int) $storeId,
            403,
            'This purchase does not belong to your store.'
        );
    }

    private function holdReceiptForGrn(array $validated): array
    {
        if (storeConfigHelper::grnEnabled() && ($validated['status'] ?? null) === 'received') {
            $validated['status'] = 'ordered';
        }

        return $validated;
    }

    private function grnUrl(Purchase $purchase): ?string
    {
        if (! storeConfigHelper::grnEnabled() || $purchase->status === 'cancelled' || $purchase->status === 'received') {
            return null;
        }

        return route('store-panel.grn.create', ['purchase_id' => $purchase->id]);
    }

    private function guardCompletedGrn(Purchase $purchase): void
    {
        if (GoodsReceivedNote::blocksPurchaseChange((int) $purchase->id)) {
            abort(422, 'This purchase already has a completed GRN and cannot be changed.');
        }
    }

    private function normalizeStatus(?string $status): ?string
    {
        if (! $status) {
            return null;
        }

        return $status === 'pending' ? 'draft' : $status;
    }
}
