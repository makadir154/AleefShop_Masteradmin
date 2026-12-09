<?php

namespace App\StorePanel\Services;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\InventoryAlert;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\PurchaseOrder;
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\StockTransfer;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\WarehouseStock;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public const IN_TYPES = ['purchase', 'transfer_in', 'return', 'adjustment_in', 'opening'];
    public const OUT_TYPES = ['sale', 'transfer_out', 'damage', 'scrap', 'expiry', 'adjustment_out', 'production'];

    public static function stockRow(int $warehouseId, int $productId, ?int $variantId = null, ?float $bootstrapQty = null): WarehouseStock
    {
        $keys = [
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'product_variant_id' => $variantId,
        ];

        $stock = WarehouseStock::where($keys)->lockForUpdate()->first();

        if ($stock) {
            return $stock;
        }

        // Legacy/core orders historically updated items.stock without a warehouse row.
        // Bootstrap the first warehouse row from that aggregate exactly once so StorePanel
        // inventory can take over without making existing stock disappear.
        $hasAnyWarehouseStock = WarehouseStock::query()
            ->where('product_id', $productId)
            ->when($variantId !== null, fn ($q) => $q->where('product_variant_id', $variantId))
            ->when($variantId === null, fn ($q) => $q->whereNull('product_variant_id'))
            ->exists();

        $openingQty = 0.0;
        if (! $hasAnyWarehouseStock) {
            $openingQty = $bootstrapQty !== null
                ? max(0, $bootstrapQty)
                : ($variantId
                    ? (float) (ProductVariant::withoutGlobalScopes()->whereKey($variantId)->value('stock') ?? 0)
                    : (float) (Product::withoutGlobalScopes()->whereKey($productId)->value('stock') ?? 0));
        }

        return WarehouseStock::create($keys + [
            'qty' => $openingQty,
            'reserved_qty' => 0,
            'available_qty' => $openingQty,
            'avg_cost' => 0,
            'reorder_point' => 0,
            'reorder_qty' => 0,
        ]);
    }

    public static function availableQty(int $warehouseId, int $productId, ?int $variantId = null): float
    {
        $row = self::stockRow($warehouseId, $productId, $variantId);

        return (float) ($row->available_qty ?? ((float) $row->qty - (float) $row->reserved_qty));
    }

    public static function move(array $data): StockMovement
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $productId = (int) ($data['product_id'] ?? 0);
        $variantId = isset($data['product_variant_id']) && $data['product_variant_id'] !== ''
            ? (int) $data['product_variant_id']
            : null;
        $movementType = (string) ($data['movement_type'] ?? $data['type'] ?? '');
        if (!in_array($movementType, array_merge(self::IN_TYPES, self::OUT_TYPES), true)) {
            throw new InvalidArgumentException('Invalid stock movement type.');
        }
        $qty = abs((float) ($data['qty'] ?? $data['quantity'] ?? 0));
        $cost = isset($data['cost']) ? (float) $data['cost'] : null;
        $allowNegative = (bool) ($data['allow_negative'] ?? false);

        if (!$warehouseId || !$productId || $qty <= 0) {
            throw new InvalidArgumentException('Warehouse, product and positive quantity are required.');
        }

        $sign = self::movementSign($movementType);
        $signedQty = $sign * $qty;

        return DB::transaction(function () use ($data, $warehouseId, $productId, $variantId, $movementType, $qty, $cost, $signedQty, $allowNegative) {
            // Lock the warehouse first. This serializes creation of the nullable-variant
            // WarehouseStock row and prevents duplicate base-product stock rows under
            // concurrent purchase/transfer requests on databases where UNIQUE + NULL
            // permits more than one row.
            $warehouseQuery = Warehouse::withoutGlobalScope('current_store')->whereKey($warehouseId);
            if (! empty($data['store_id'])) {
                $warehouseQuery->where('store_id', (int) $data['store_id']);
            } else {
                $warehouseQuery->where('store_id', (int) storeConfigHelper::storeId());
            }
            $warehouse = $warehouseQuery->lockForUpdate()->first();
            if (!$warehouse) {
                throw new InvalidArgumentException('Selected warehouse is invalid or outside the current store.');
            }

            // A POS line uses its SaleItem id as the reference. Locking the warehouse
            // serializes competing retries; this check prevents a duplicate request
            // from decrementing the same sale line twice.
            if (! empty($data['source']) && ! empty($data['source_id'])
                && ! empty($data['reference_type']) && ! empty($data['reference_id'])) {
                $existingMovement = StockMovement::query()
                    ->where('store_id', (int) ($data['store_id'] ?? $warehouse->store_id))
                    ->where('warehouse_id', $warehouseId)
                    ->where('product_id', $productId)
                    ->where('source', (string) $data['source'])
                    ->where('source_id', (int) $data['source_id'])
                    ->where('reference_type', (string) $data['reference_type'])
                    ->where('reference_id', (int) $data['reference_id'])
                    ->where('movement_type', $movementType)
                    ->lockForUpdate()
                    ->first();

                if ($existingMovement) {
                    return $existingMovement;
                }
            }

            $stock = self::stockRow(
                $warehouseId,
                $productId,
                $variantId,
                array_key_exists('bootstrap_qty', $data) ? (float) $data['bootstrap_qty'] : null
            );

            if (! $allowNegative && $signedQty < 0 && ((float) $stock->qty + $signedQty) < 0) {
                throw new InvalidArgumentException('Insufficient stock for this warehouse.');
            }

            $oldQty = (float) $stock->qty;
            $newQty = $oldQty + $signedQty;
            $oldAvg = (float) $stock->avg_cost;
            $newAvg = $oldAvg;

            if ($signedQty > 0 && $cost !== null) {
                // A negative on-hand quantity represents previously sold units
                // awaiting receipt. Those units must not create negative inventory
                // value in the moving-average calculation. Any positive balance
                // remaining after this receipt comes from the current receipt lot.
                if ($oldQty <= 0.0000001) {
                    $newAvg = $cost;
                } elseif ($newQty > 0) {
                    $oldValue = $oldQty * $oldAvg;
                    $newValue = $qty * $cost;
                    $newAvg = ($oldValue + $newValue) / $newQty;
                } else {
                    $newAvg = $cost;
                }
            }

            $stock->update([
                'qty' => $newQty,
                'available_qty' => $newQty - (float) $stock->reserved_qty,
                'avg_cost' => $newAvg,
                'last_movement_at' => now(),
            ]);

            if (($data['sync_aggregate'] ?? true) !== false) {
                self::syncAggregateStock($productId, $variantId);
            }

            $movement = StockMovement::create([
                'store_id' => $data['store_id'] ?? self::warehouseStoreId($warehouseId) ?? 0,
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'product_variant_id' => $variantId,
                'date' => $data['date'] ?? now()->toDateString(),
                'product_unit_id' => $data['product_unit_id'] ?? null,
                'type' => $signedQty >= 0 ? 'in' : 'out',
                'movement_type' => $movementType,
                'quantity' => $qty,
                'signed_qty' => $signedQty,
                'cost' => $cost,
                'source' => $data['source'] ?? $movementType,
                'source_id' => $data['source_id'] ?? null,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'user_id' => $data['user_id'] ?? storeConfigHelper::actorId(),
                'note' => $data['note'] ?? null,
            ]);

            self::syncStockAlert($stock);

            return $movement;
        });
    }

    public static function reverseSource(string $source, int $sourceId, ?int $storeId = null): int
    {
        return DB::transaction(function () use ($source, $sourceId, $storeId) {
            $movements = StockMovement::query()
                ->where('source', $source)
                ->where('source_id', $sourceId)
                ->when($storeId, fn ($query) => $query->where('store_id', $storeId))
                ->lockForUpdate()
                ->get();

            foreach ($movements as $movement) {
                if (!$movement->warehouse_id) {
                    $movement->delete();
                    continue;
                }

                $variantId = $movement->product_variant_id ?? $movement->variant_id;
                $stock = self::stockRow((int) $movement->warehouse_id, (int) $movement->product_id, $variantId ? (int) $variantId : null);
                $signedQty = $movement->signed_qty !== null
                    ? (float) $movement->signed_qty
                    : ((string) $movement->type === 'out' ? -(float) $movement->quantity : (float) $movement->quantity);
                $oldQty = (float) $stock->qty;
                $newQty = $oldQty - $signedQty;
                $allowNegative = str_contains((string) $movement->note, '[allow-negative]');

                if (! $allowNegative && $newQty < -0.000001) {
                    throw new InvalidArgumentException('Cannot reverse inventory movement because warehouse stock has already been consumed.');
                }

                if (! $allowNegative) {
                    $newQty = max(0, $newQty);
                }
                $newAvg = (float) $stock->avg_cost;

                if ($signedQty > 0 && $newQty > 0 && $movement->cost !== null) {
                    $remainingValue = ($oldQty * $newAvg) - ($signedQty * (float) $movement->cost);
                    $newAvg = max(0, $remainingValue / $newQty);
                } elseif ($newQty <= 0) {
                    $newAvg = 0;
                }

                $stock->update([
                    'qty' => $newQty,
                    'available_qty' => $newQty - (float) $stock->reserved_qty,
                    'avg_cost' => $newAvg,
                    'last_movement_at' => now(),
                ]);

                // Movements created by InventoryService normally mirror into items.stock.
                // Online-order conversion movements are explicitly marked as already applied.
                $alreadyApplied = str_contains((string) $movement->note, '[aggregate-already-applied]');
                if (! $alreadyApplied) {
                    self::syncAggregateStock(
                        (int) $movement->product_id,
                        $variantId ? (int) $variantId : null
                    );
                }

                $movement->delete();
                self::syncStockAlert($stock);
            }

            return $movements->count();
        });
    }

    public static function receivePurchaseOrder(PurchaseOrder $purchaseOrder, ?int $userId = null): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $userId) {
            $purchaseOrder->load('items');

            if (in_array($purchaseOrder->status, ['received', 'cancelled'], true)) {
                return $purchaseOrder;
            }

            foreach ($purchaseOrder->items as $item) {
                $remaining = max(0, (float) $item->qty - (float) $item->received_qty);

                if ($remaining <= 0) {
                    continue;
                }

                self::move([
                    'warehouse_id' => $purchaseOrder->warehouse_id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'movement_type' => 'purchase',
                    'qty' => $remaining,
                    'cost' => $item->unit_cost,
                    'source' => 'purchase_order',
                    'source_id' => $purchaseOrder->id,
                    'reference_type' => get_class($item),
                    'reference_id' => $item->id,
                    'user_id' => $userId ?? storeConfigHelper::actorId(),
                    'note' => 'Purchase order receive: ' . $purchaseOrder->po_no,
                ]);

                if ($item->batch_no || $item->expiry_date || $item->mfg_date) {
                    self::upsertBatch([
                        'warehouse_id' => $purchaseOrder->warehouse_id,
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'batch_no' => $item->batch_no,
                        'mfg_date' => $item->mfg_date,
                        'expiry_date' => $item->expiry_date,
                        'qty' => $remaining,
                        'cost' => $item->unit_cost,
                    ]);
                }

                $item->update(['received_qty' => (float) $item->qty]);
            }

            $purchaseOrder->update([
                'status' => 'received',
                'received_by' => $userId ?? storeConfigHelper::actorId(),
                'received_at' => now(),
            ]);

            return $purchaseOrder->refresh();
        });
    }

    public static function approveTransfer(StockTransfer $transfer, ?int $userId = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $transfer = StockTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status === 'pending') {
                $transfer->update(['status' => 'approved', 'approved_by' => $userId ?? storeConfigHelper::actorId(), 'approved_at' => now()]);
            }
            return $transfer->refresh();
        });
    }

    public static function shipTransfer(StockTransfer $transfer, ?int $userId = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $transfer = StockTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $transfer->load('items');

            if (!in_array($transfer->status, ['pending', 'approved'], true)) {
                return $transfer;
            }

            self::shipTransferLocked($transfer, $userId);

            return $transfer->refresh();
        });
    }

    public static function receiveTransfer(StockTransfer $transfer, ?int $userId, array $quantities, ?string $note = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId, $quantities, $note) {
            $transfer = StockTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $transfer->load('items');
            if ($transfer->status !== 'shipped') {
                throw new InvalidArgumentException('Only an unreceived shipment can be confirmed.');
            }
            if ($transfer->items->isEmpty() || count($quantities) !== $transfer->items->count()) {
                throw new InvalidArgumentException('Verify every shipment line before receiving.');
            }
            foreach ($transfer->items as $item) {
                $raw = $quantities[$item->id] ?? null;
                if (!is_numeric($raw) || !is_finite((float) $raw) || (float) $raw < 0 || (float) $raw > (float) $item->qty) {
                    throw new InvalidArgumentException('Received quantity must be between zero and the shipped quantity for every item.');
                }
                if (round((float) $raw, 6) < (float) $item->qty && trim((string) $note) === '') {
                    throw new InvalidArgumentException('A receipt note is required for any shortage.');
                }
            }
            foreach ($transfer->items as $item) {
                $qty = round((float) $quantities[$item->id], 6);
                if (StockMovement::query()->where('source', 'stock_transfer')->where('source_id', $transfer->id)
                    ->where('movement_type', 'transfer_in')->where('reference_id', $item->id)->exists()) {
                    throw new InvalidArgumentException('Existing receipt movement found. Please review the stock ledger.');
                }
                if ($qty > 0) {
                    self::move([
                        'warehouse_id' => $transfer->to_warehouse_id,
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'movement_type' => 'transfer_in',
                        'qty' => $qty,
                        'cost' => $item->cost,
                        'product_unit_id' => $item->unit_id,
                        'source' => 'stock_transfer',
                        'source_id' => $transfer->id,
                        'reference_type' => get_class($item),
                        'reference_id' => $item->id,
                        'user_id' => $userId ?? storeConfigHelper::actorId(),
                        'note' => 'Transfer in: ' . $transfer->transfer_no,
                    ]);
                }
                $item->update(['received_qty' => $qty]);
            }
            $transfer->update([
                'status' => 'received',
                'received_by' => $userId ?? storeConfigHelper::actorId(),
                'received_by_name' => (storeConfigHelper::actor()?->name ?: trim((string) storeConfigHelper::actor()?->f_name . ' ' . (string) storeConfigHelper::actor()?->l_name)) ?: (storeConfigHelper::actorId() ? 'Actor #' . storeConfigHelper::actorId() : null),
                'received_by_guard' => storeConfigHelper::authType(),
                'received_at' => now(),
                'receipt_note' => $note,
            ]);
            return $transfer->refresh();
        });
    }

    private static function shipTransferLocked(StockTransfer $transfer, ?int $userId = null): void
    {
        $transfer->loadMissing('items');

        foreach ($transfer->items as $item) {
            $alreadyMoved = StockMovement::query()
                ->where('source', 'stock_transfer')
                ->where('source_id', $transfer->id)
                ->where('movement_type', 'transfer_out')
                ->where('reference_id', $item->id)
                ->exists();

            if ($alreadyMoved) {
                continue;
            }

            self::move([
                'warehouse_id' => $transfer->from_warehouse_id,
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'movement_type' => 'transfer_out',
                'qty' => $item->qty,
                'cost' => $item->cost,
                'product_unit_id' => $item->unit_id ?? null,
                'source' => 'stock_transfer',
                'source_id' => $transfer->id,
                'reference_type' => get_class($item),
                'reference_id' => $item->id,
                'user_id' => $userId ?? storeConfigHelper::actorId(),
                'note' => 'Transfer out: ' . $transfer->transfer_no,
            ]);
        }

        $transfer->update([
            'status' => 'shipped',
            'shipped_by' => $userId ?? storeConfigHelper::actorId(),
            'shipped_by_name' => (storeConfigHelper::actor()?->name ?: trim((string) storeConfigHelper::actor()?->f_name . ' ' . (string) storeConfigHelper::actor()?->l_name)) ?: (storeConfigHelper::actorId() ? 'Actor #' . storeConfigHelper::actorId() : null),
            'shipped_at' => now(),
        ]);
    }

    public static function upsertBatch(array $data): ProductBatch
    {
        $match = [
            'warehouse_id' => $data['warehouse_id'],
            'product_id' => $data['product_id'],
            'product_variant_id' => $data['product_variant_id'] ?? null,
            'batch_no' => $data['batch_no'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('product_batches', 'lot_no')) {
            $match['lot_no'] = $data['lot_no'] ?? null;
        }

        $batch = ProductBatch::firstOrCreate(
            $match,
            [
                'mfg_date' => $data['mfg_date'] ?? null,
                'qty' => 0,
                'reserved_qty' => 0,
                'cost' => $data['cost'] ?? 0,
                'status' => 'active',
            ]
        );

        $batch->increment('qty', (float) ($data['qty'] ?? 0));

        if (isset($data['cost'])) {
            $batch->update(['cost' => $data['cost']]);
        }

        return $batch->refresh();
    }

    public static function syncStockAlert(WarehouseStock $stock): void
    {
        $qty = (float) $stock->qty;
        $threshold = (float) $stock->reorder_point;

        if ($threshold <= 0) {
            $productMin = Product::withoutStore()->whereKey($stock->product_id)->value('min_stock');
            $threshold = (float) ($productMin ?? 0);
        }

        if ($qty <= 0) {
            self::openAlert($stock, 'out_of_stock', $threshold, $qty);
            return;
        }

        if ($threshold > 0 && $qty <= $threshold) {
            self::openAlert($stock, 'low_stock', $threshold, $qty);
            return;
        }

        InventoryAlert::where('warehouse_id', $stock->warehouse_id)
            ->where('product_id', $stock->product_id)
            ->where('product_variant_id', $stock->product_variant_id)
            ->whereIn('type', ['low_stock', 'out_of_stock'])
            ->where('is_resolved', false)
            ->update([
                'is_resolved' => true,
                'resolved_at' => now(),
            ]);
    }

    public static function scanExpiryAlerts(int $days = 30, ?array $warehouseIds = null): int
    {
        $count = 0;
        $batches = ProductBatch::query()
            ->when($warehouseIds !== null, fn ($query) => $query->whereIn('warehouse_id', $warehouseIds))
            ->where('status', 'active')
            ->where('qty', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString())
            ->get();

        foreach ($batches as $batch) {
            InventoryAlert::updateOrCreate(
                [
                    'warehouse_id' => $batch->warehouse_id,
                    'product_id' => $batch->product_id,
                    'product_variant_id' => $batch->product_variant_id,
                    'type' => 'expiry',
                    'batch_no' => $batch->batch_no,
                    'expiry_date' => $batch->expiry_date,
                    'is_resolved' => false,
                ],
                [
                    'threshold_qty' => 0,
                    'current_qty' => $batch->qty,
                    'message' => 'Batch is expired or near expiry.',
                ]
            );
            $count++;
        }

        return $count;
    }


    public static function defaultWarehouseIdForStore(int $storeId, ?int $vendorId = null): int
    {
        $warehouse = Warehouse::withoutGlobalScope('current_store')
            ->where('store_id', $storeId)
            ->when($vendorId, fn ($q) => $q->where(function ($w) use ($vendorId) {
                $w->where('vendor_id', $vendorId)->orWhereNull('vendor_id');
            }))
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (! $warehouse) {
            $warehouse = Warehouse::withoutGlobalScope('current_store')->create([
                'store_id' => $storeId,
                'vendor_id' => $vendorId,
                'name' => 'Main Warehouse',
                'code' => 'MAIN-' . $storeId,
                'type' => 'main',
                'is_default' => true,
                'is_active' => true,
            ]);
        }

        return (int) $warehouse->id;
    }

    /**
     * Mirror a stock change that another subsystem has already applied to items.stock.
     * Used by the public storefront order engine so the ERP warehouse ledger stays in sync
     * without decrementing/incrementing the aggregate twice.
     */
    public static function mirrorAlreadyApplied(
        int $storeId,
        int $productId,
        float $qty,
        string $direction,
        string $source,
        int $sourceId,
        ?int $vendorId = null,
        ?string $note = null
    ): ?StockMovement {
        if ($qty <= 0 || !in_array($direction, ['in', 'out'], true)) {
            return null;
        }

        $warehouseId = self::defaultWarehouseIdForStore($storeId, $vendorId);

        // The aggregate stock has already been changed by the external subsystem.
        // If this is the first warehouse movement, bootstrap the warehouse at the
        // PRE-change quantity so applying the ledger movement lands exactly on the
        // already-updated aggregate value (no first-order double decrement/increment).
        $aggregateNow = (float) (Product::withoutGlobalScopes()->whereKey($productId)->value('stock') ?? 0);
        $signedQty = $direction === 'out' ? -$qty : $qty;
        $preChangeQty = max(0, $aggregateNow - $signedQty);

        return self::move([
            'store_id' => $storeId,
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'movement_type' => $direction === 'out' ? 'sale' : 'return',
            'qty' => $qty,
            'source' => $source,
            'source_id' => $sourceId,
            'sync_aggregate' => false,
            'bootstrap_qty' => $preChangeQty,
            'user_id' => null,
            'note' => trim(($note ?: 'External stock mirror') . ' [aggregate-already-applied]'),
        ]);
    }

    public static function defaultWarehouseId(?int $storeId = null): int
    {
        $storeId = $storeId ?: (int) storeConfigHelper::storeId();
        $vendorId = (int) storeConfigHelper::vendorId();

        $warehouse = Warehouse::query()
            ->where('store_id', $storeId)
            ->when($vendorId, fn ($q) => $q->where(function ($w) use ($vendorId) {
                $w->where('vendor_id', $vendorId)->orWhereNull('vendor_id');
            }))
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (! $warehouse) {
            $warehouse = Warehouse::create([
                'store_id' => $storeId,
                'vendor_id' => $vendorId ?: null,
                'name' => 'Main Warehouse',
                'code' => 'MAIN-' . $storeId,
                'type' => 'main',
                'is_default' => true,
                'is_active' => true,
            ]);
        }

        return (int) $warehouse->id;
    }

    /**
     * Mirror the warehouse ledger into the legacy/core aggregate stock columns.
     * This keeps storefront order logic and StorePanel ERP stock on the same number.
     */
    /**
     * Rebuild the legacy aggregate quantity from the warehouse ledger.
     *
     * Some supported MariaDB snapshots have AFTER INSERT/UPDATE/DELETE triggers
     * that already project warehouse_stocks into items.stock. Applying a second
     * signed delta here double-decrements the storefront aggregate. Recomputing
     * from the ledger is idempotent and works both with and without those triggers.
     */
    private static function syncAggregateStock(int $productId, ?int $variantId): void
    {
        $warehouseRows = WarehouseStock::query()->where('product_id', $productId);
        $productTotal = (float) (clone $warehouseRows)->sum('qty');

        $product = Product::withoutGlobalScopes()->whereKey($productId)->lockForUpdate()->first();
        if ($product) {
            $product->forceFill(['stock' => $productTotal])->save();
        }

        if ($variantId) {
            $variantTotal = (float) (clone $warehouseRows)
                ->where('product_variant_id', $variantId)
                ->sum('qty');

            $variant = ProductVariant::withoutGlobalScopes()->whereKey($variantId)->lockForUpdate()->first();
            if ($variant) {
                $variant->forceFill(['stock' => $variantTotal])->save();
            }
        }
    }

    private static function movementSign(string $movementType): int
    {
        if (in_array($movementType, self::IN_TYPES, true)) {
            return 1;
        }

        if (in_array($movementType, self::OUT_TYPES, true)) {
            return -1;
        }

        if ($movementType === 'adjustment') {
            return 1;
        }

        throw new InvalidArgumentException('Invalid stock movement type: ' . $movementType);
    }

    private static function openAlert(WarehouseStock $stock, string $type, float $threshold, float $qty): void
    {
        InventoryAlert::updateOrCreate(
            [
                'warehouse_id' => $stock->warehouse_id,
                'product_id' => $stock->product_id,
                'product_variant_id' => $stock->product_variant_id,
                'type' => $type,
                'is_resolved' => false,
            ],
            [
                'threshold_qty' => $threshold,
                'current_qty' => $qty,
                'message' => $type === 'out_of_stock'
                    ? 'Product is out of stock in this warehouse.'
                    : 'Product quantity reached reorder point.',
            ]
        );
    }

    private static function warehouseStoreId(int $warehouseId): ?int
    {
        return Warehouse::withoutGlobalScope('current_store')->whereKey($warehouseId)->value('store_id');
    }
}
