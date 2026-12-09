<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\StockAdjustment;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        return view('store-panel::stock_adjustments.form', [
            'adj' => null,
            'units' => $this->unitOptions(),
            'warehouses' => $this->warehouseOptions(),
            'existingItems' => [],
            'saveUrl' => route('store-panel.stock_adjustments.store'),
            'saveMethod' => 'POST',
        ]);
    }

    public function edit(StockAdjustment $stock_adjustment)
    {
        if (! $stock_adjustment->warehouse_id) {
            // Legacy adjustments historically posted to the default warehouse.
            // Prefer the original ledger movement's warehouse when it exists.
            $stock_adjustment->warehouse_id = DB::table('stock_movements')
                ->where('source', 'adjustment')
                ->where('source_id', $stock_adjustment->id)
                ->value('warehouse_id')
                ?: InventoryService::defaultWarehouseId(storeConfigHelper::storeId());
        }

        $stock_adjustment->load([
            'items.product:id,name,sku,barcode,product_code,unit_id,buy_price',
            'items.variant:id,product_id,name,sku,barcode,buy_price,sell_price,stock',
        ]);

        $existingItems = $stock_adjustment->items->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'variant_name' => $item->variant?->name,
                'name' => $item->product?->name ?? ('Product #' . $item->product_id),
                'sku' => $item->variant?->sku ?: ($item->product?->sku ?? ''),
                'barcode' => $item->variant?->barcode ?: ($item->product?->barcode ?? ''),
                'product_code' => $item->product?->product_code ?? '',
                'unit_id' => $item->product_unit_id ?: ($item->product?->unit_id ?? null),
                'product_unit_id' => $item->product_unit_id,
                'direction' => $item->direction,
                'qty' => $item->qty,
                'amount' => $item->amount,
                'buy_price' => $item->variant?->buy_price ?? $item->product?->buy_price ?? $item->amount,
            ];
        })->values();

        return view('store-panel::stock_adjustments.form', [
            'adj' => $stock_adjustment,
            'units' => $this->unitOptions(),
            'warehouses' => $this->warehouseOptions(),
            'existingItems' => $existingItems,
            'saveUrl' => route('store-panel.stock_adjustments.update', $stock_adjustment),
            'saveMethod' => 'PUT',
        ]);
    }

    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json(['ok' => true, 'items' => []]);
        }

        $storeId = $this->currentStoreId();
        $moduleId = (int) storeConfigHelper::moduleId();
        abort_if(!$moduleId, 403, 'No module assigned to this vendor store.');
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';

        $products = Product::query()
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->where('items.store_id', $storeId)
            ->where('items.module_id', $moduleId)
            ->where('items.status', 1)
            ->where('items.is_approved', 1)
            ->where(function ($query) use ($like) {
                $query->where('items.name', 'like', $like)
                    ->orWhere('items.sku', 'like', $like)
                    ->orWhere('items.barcode', 'like', $like)
                    ->orWhere('items.product_code', 'like', $like)
                    ->orWhere('items.variations', 'like', $like)
                    ->orWhereHas('variants', function ($variants) use ($like) {
                        $variants->where('name', 'like', $like)
                            ->orWhere('sku', 'like', $like)
                            ->orWhere('barcode', 'like', $like);
                    });
            })
            ->with('variants')
            ->select([
                'items.*',
                'item_units.unit as unit_short',
                'item_units.unit as unit_name',
            ])
            ->orderBy('items.name')
            ->limit(30)
            ->get();

        // Match POS behaviour for older products whose variants exist only in
        // items.variations. The inventory ledger needs a real product_variants ID.
        foreach ($products as $product) {
            $this->ensurePosProductVariants($product);
        }
        $products->load('variants');

        $items = collect();
        $isB2b = storeConfigHelper::isB2b();

        foreach ($products as $product) {
            $variationRows = collect(is_array($product->variations) ? $product->variations : [])
                ->filter(fn ($row) => is_array($row) && trim((string) ($row['type'] ?? '')) !== '')
                ->values();

            $parentMatches = $this->searchMatches([
                $product->name,
                $product->sku,
                $product->barcode,
                $product->product_code,
            ], $q);

            if ($variationRows->isNotEmpty()) {
                foreach ($variationRows as $variationRow) {
                    $variantName = trim((string) ($variationRow['type'] ?? ''));
                    $variant = $product->variants->first(function ($candidate) use ($variantName) {
                        return strcasecmp(trim((string) $candidate->name), $variantName) === 0;
                    });

                    if (!$variant) {
                        continue;
                    }

                    if (!$parentMatches && !$this->searchMatches([
                        $variantName,
                        $variant->sku,
                        $variant->barcode,
                    ], $q)) {
                        continue;
                    }

                    $sellPrice = $isB2b
                        ? (float) ($variant->b2b_price ?? $product->b2b_price ?? $product->price ?? 0)
                        : (float) ($variant->sell_price ?? $product->price ?? 0);

                    $items->push($this->productSuggestionPayload(
                        $product,
                        $variant,
                        $variantName,
                        (float) ($variant->buy_price ?? $product->buy_price ?? 0),
                        $sellPrice,
                        (float) ($variant->stock ?? 0)
                    ));

                    if ($items->count() >= 100) {
                        break 2;
                    }
                }
                continue;
            }

            // Also support normalized variants if the JSON variation column is
            // empty, and keep each variant as an independent selectable item.
            if ($product->variants->isNotEmpty()) {
                foreach ($product->variants as $variant) {
                    if (!$parentMatches && !$this->searchMatches([
                        $variant->name,
                        $variant->sku,
                        $variant->barcode,
                    ], $q)) {
                        continue;
                    }

                    $sellPrice = $isB2b
                        ? (float) ($variant->b2b_price ?? $product->b2b_price ?? $product->price ?? 0)
                        : (float) ($variant->sell_price ?? $product->price ?? 0);

                    $items->push($this->productSuggestionPayload(
                        $product,
                        $variant,
                        (string) $variant->name,
                        (float) ($variant->buy_price ?? $product->buy_price ?? 0),
                        $sellPrice,
                        (float) ($variant->stock ?? 0)
                    ));

                    if ($items->count() >= 100) {
                        break 2;
                    }
                }
                continue;
            }

            if ($parentMatches) {
                $sellPrice = $isB2b
                    ? (float) ($product->b2b_price ?? $product->price ?? 0)
                    : (float) ($product->price ?? 0);

                $items->push($this->productSuggestionPayload(
                    $product,
                    null,
                    null,
                    (float) ($product->buy_price ?? 0),
                    $sellPrice,
                    (float) ($product->stock ?? 0)
                ));
            }

            if ($items->count() >= 100) {
                break;
            }
        }

        return response()->json([
            'ok' => true,
            'items' => $items->values(),
        ]);
    }

    private function productSuggestionPayload(
        Product $product,
        ?ProductVariant $variant,
        ?string $variantName,
        float $buyPrice,
        float $sellPrice,
        float $stock
    ): array {
        return [
            'id' => (int) $product->id,
            'product_id' => (int) $product->id,
            'variant_id' => $variant ? (int) $variant->id : null,
            'variant_name' => $variantName,
            'name' => (string) ($product->name ?? ''),
            'sku' => (string) (($variant?->sku ?: $product->sku) ?? ''),
            'barcode' => (string) (($variant?->barcode ?: $product->barcode) ?? ''),
            'product_code' => (string) ($product->product_code ?? ''),
            'price' => $sellPrice,
            'sell_price' => $sellPrice,
            'buy_price' => $buyPrice,
            'stock' => $stock,
            'unit_id' => $product->unit_id ? (int) $product->unit_id : null,
            'product_unit_id' => $product->unit_id ? (int) $product->unit_id : null,
            'unit_short' => (string) ($product->unit_short ?: 'pc'),
            'unit_name' => (string) ($product->unit_name ?: 'pc'),
        ];
    }

    /** Create normalized variant rows for legacy products whose variations are JSON-only. */
    private function ensurePosProductVariants(Product $product): void
    {
        $variations = is_array($product->variations) ? $product->variations : [];
        if (!$variations) {
            return;
        }

        $existing = ProductVariant::query()->where('product_id', $product->id)->get();
        $activeNames = [];

        foreach ($variations as $variation) {
            if (!is_array($variation)) {
                continue;
            }

            $name = trim((string) ($variation['type'] ?? ''));
            if ($name === '' || mb_strlen($name) > 120) {
                continue;
            }

            $activeNames[] = $name;
            $variantExists = $existing->contains(fn ($variant) =>
                strcasecmp(trim((string) $variant->name), $name) === 0
            );

            if ($variantExists) {
                continue;
            }

            $created = ProductVariant::create([
                'product_id' => $product->id,
                'name' => $name,
                'sku' => !empty($variation['sku']) ? trim((string) $variation['sku']) : null,
                'barcode' => !empty($variation['barcode']) ? trim((string) $variation['barcode']) : null,
                'sell_price' => (float) ($variation['retail_price'] ?? $variation['price'] ?? $product->price ?? 0),
                'buy_price' => (float) ($variation['buy_price'] ?? $variation['cost_price'] ?? $product->buy_price ?? 0),
                'stock' => max(0, (float) ($variation['stock'] ?? 0)),
                'b2b_price' => (float) ($variation['b2b_price'] ?? $product->b2b_price ?? 0),
            ]);
            $existing->push($created);
        }

        if ($activeNames) {
            $activeNameKeys = array_map('mb_strtolower', $activeNames);
            $aggregateStock = (float) $existing
                ->filter(fn ($variant) => in_array(mb_strtolower(trim((string) $variant->name)), $activeNameKeys, true))
                ->sum(fn ($variant) => (float) $variant->stock);

            if (abs((float) $product->stock - $aggregateStock) > 0.000001) {
                $product->forceFill(['stock' => $aggregateStock])->save();
            }
        }
    }

    private function searchMatches(array $values, string $query): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '' && stripos((string) $value, $query) !== false) {
                return true;
            }
        }

        return false;
    }

    public function store(Request $request)
    {
        $data = $this->validateAdjustment($request);

        try {
            return DB::transaction(function () use ($data) {
                [$prepared, $totIn, $totOut, $totAmount] = $this->prepareItems($data['items']);

                $adjustment = StockAdjustment::create([
                    'adjustment_no' => $this->generateNo(),
                    'adjustment_date' => $data['adjustment_date'],
                    'warehouse_id' => (int) $data['warehouse_id'],
                    'type' => $data['type'],
                    'note' => $data['note'] ?? null,
                    'user_id' => storeConfigHelper::actorId(),
                    'total_in_qty' => $totIn,
                    'total_out_qty' => $totOut,
                    'total_amount' => $totAmount,
                ]);

                foreach ($prepared as $item) {
                    $adjustment->items()->create($item);
                }

                $this->applyStock((int) $adjustment->id);

                return response()->json([
                    'ok' => true,
                    'message' => 'Stock adjustment created.',
                    'redirect' => route('store-panel.stock_adjustments.index'),
                ]);
            });
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['items' => $exception->getMessage()]);
        }
    }

    public function update(Request $request, StockAdjustment $stock_adjustment)
    {
        $data = $this->validateAdjustment($request);

        try {
            return DB::transaction(function () use ($data, $stock_adjustment) {
                [$prepared, $totIn, $totOut, $totAmount] = $this->prepareItems($data['items']);

                $stock_adjustment->update([
                    'adjustment_date' => $data['adjustment_date'],
                    'warehouse_id' => (int) $data['warehouse_id'],
                    'type' => $data['type'],
                    'note' => $data['note'] ?? null,
                    'total_in_qty' => $totIn,
                    'total_out_qty' => $totOut,
                    'total_amount' => $totAmount,
                ]);

                $stock_adjustment->items()->delete();
                foreach ($prepared as $item) {
                    $stock_adjustment->items()->create($item);
                }

                $this->applyStock((int) $stock_adjustment->id);

                return response()->json([
                    'ok' => true,
                    'message' => 'Stock adjustment updated.',
                    'redirect' => route('store-panel.stock_adjustments.index'),
                ]);
            });
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['items' => $exception->getMessage()]);
        }
    }

    public function show(StockAdjustment $stock_adjustment)
    {
        $stock_adjustment->load([
            'items.product:id,name,sku,product_code',
            'items.variant:id,product_id,name,sku,barcode',
            'items.unit:id,unit',
            'user:id,name',
        ]);
        return view('store-panel::stock_adjustments.show', ['adj' => $stock_adjustment]);
    }

    public function destroy(StockAdjustment $stock_adjustment)
    {
        try {
            return DB::transaction(function () use ($stock_adjustment) {
                // Reverse the warehouse ledger and aggregate stock before deleting the
                // adjustment. Deleting movement rows alone leaves stock permanently changed.
                InventoryService::reverseSource('adjustment', (int) $stock_adjustment->id, storeConfigHelper::storeId());

                $stock_adjustment->delete();

                return response()->json([
                    'ok'      => true,
                    'message' => 'Adjustment deleted.',
                ]);
            });
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    // ---------------- helpers ----------------

    private function validateAdjustment(Request $request): array
    {
        return $request->validate([
            'adjustment_date' => ['required','date'],
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(fn ($query) => $query
                    ->where('store_id', $this->currentStoreId())
                    ->where('is_active', 1)),
            ],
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
            'items.*.product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.direction'     => ['required', Rule::in(['in','out'])],
            'items.*.qty'           => ['required','numeric','min:0.000001'],
            'items.*.amount'        => ['nullable','numeric','min:0'],
        ]);
    }

    private function prepareItems(array $items): array
    {
        $prepared = [];
        $totIn = 0;
        $totOut = 0;
        $totAmount = 0;

        foreach ($items as $index => $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $variantId = !empty($row['product_variant_id']) ? (int) $row['product_variant_id'] : null;
            $uid = !empty($row['product_unit_id']) ? (int) $row['product_unit_id'] : null;

            if ($variantId && !ProductVariant::query()
                ->where('product_id', $pid)
                ->whereKey($variantId)
                ->exists()) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_variant_id" => 'The selected variant does not belong to the selected product.',
                ]);
            }

            $qty = (float) ($row['qty'] ?? 0);
            $dir = (string) ($row['direction'] ?? 'out');

            // The current units table stores labels only and has no conversion
            // multiplier. Keep the established 1:1 base-unit behaviour.
            $qtyBase = $qty;
            $amount = (float) ($row['amount'] ?? 0);
            $lineTotal = round($amount * $qty, 2);

            if ($dir === 'in') {
                $totIn += $qtyBase;
            } else {
                $totOut += $qtyBase;
            }

            $totAmount += $lineTotal;

            $prepared[] = [
                'product_id' => $pid,
                'product_variant_id' => $variantId,
                'product_unit_id' => $uid,
                'direction' => $dir,
                'qty' => $qty,
                'qty_base' => $qtyBase,
                'amount' => round($amount, 2),
                'line_total' => $lineTotal,
            ];
        }

        return [$prepared, round($totIn, 6), round($totOut, 6), round($totAmount, 2)];
    }

    private function applyStock(int $adjId): void
    {
        InventoryService::reverseSource('adjustment', $adjId, storeConfigHelper::storeId());

        $adj = StockAdjustment::select('id','adjustment_date','type','warehouse_id')->findOrFail($adjId);

        $items = DB::table('stock_adjustment_items')
            ->where('stock_adjustment_id', $adjId)
            ->get(['product_id', 'product_variant_id', 'product_unit_id', 'qty_base', 'direction', 'amount']);

        $legacyMovementWarehouseId = $adj->warehouse_id ? null : DB::table('stock_movements')
            ->where('source', 'adjustment')
            ->where('source_id', $adjId)
            ->value('warehouse_id');

        $warehouseId = (int) ($adj->warehouse_id
            ?: $legacyMovementWarehouseId
            ?: InventoryService::defaultWarehouseId(storeConfigHelper::storeId()));
        foreach ($items as $it) {
            $isIn = $it->direction === 'in';
            InventoryService::move([
                'warehouse_id' => $warehouseId,
                'product_id' => (int) $it->product_id,
                'product_variant_id' => $it->product_variant_id ? (int) $it->product_variant_id : null,
                'product_unit_id' => $it->product_unit_id ? (int) $it->product_unit_id : null,
                'date' => $adj->adjustment_date,
                'movement_type' => $isIn ? 'adjustment_in' : 'adjustment_out',
                'qty' => (float) $it->qty_base,
                'cost' => (float) $it->amount > 0 ? (float) $it->amount : null,
                'source' => 'adjustment',
                'source_id' => (int) $adjId,
                'user_id' => storeConfigHelper::actorId(),
                'note' => 'Stock adjustment: ' . $adj->type,
            ]);
        }
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();
        abort_if(!$storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function warehouseOptions()
    {
        return DB::table('warehouses')
            ->where('store_id', $this->currentStoreId())
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    private function unitOptions()
    {
        return ProductUnit::orderBy('unit')->get(['id', 'unit'])->map(fn ($unit) => [
            'id' => (int) $unit->id,
            'name' => (string) $unit->unit,
        ])->values();
    }

    private function generateNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'ADJ', targetTable: 'stock_adjustments', targetColumn: 'adjustment_no', storeId: storeConfigHelper::storeId()
        );
    }
}
