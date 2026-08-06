<?php

namespace App\StorePanel\Services;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\InventoryAlert;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\PurchaseOrder;
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\StockTransfer;
use App\Models\StorePanel\Warehouse;
use App\Models\StorePanel\WarehouseStock;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public const IN_TYPES = ['purchase', 'transfer_in', 'return', 'adjustment_in'];
    public const OUT_TYPES = ['sale', 'transfer_out', 'damage', 'scrap', 'expiry', 'adjustment_out'];

    public static function stockRow(int $warehouseId, int $productId, ?int $variantId = null): WarehouseStock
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

        return WarehouseStock::create($keys + [
            'qty' => 0,
            'reserved_qty' => 0,
            'available_qty' => 0,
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

        if (!$warehouseId || !$productId || $qty <= 0) {
            throw new InvalidArgumentException('Warehouse, product and positive quantity are required.');
        }

        $sign = self::movementSign($movementType);
        $signedQty = $sign * $qty;

        return DB::transaction(function () use ($data, $warehouseId, $productId, $variantId, $movementType, $qty, $cost, $signedQty) {
            // Lock the warehouse first. This serializes creation of the nullable-variant
            // WarehouseStock row and prevents duplicate base-product stock rows under
            // concurrent purchase/transfer requests on databases where UNIQUE + NULL
            // permits more than one row.
            $warehouse = Warehouse::query()->whereKey($warehouseId)->lockForUpdate()->first();
            if (!$warehouse) {
                throw new InvalidArgumentException('Selected warehouse is invalid or outside the current store.');
            }

            $stock = self::stockRow($warehouseId, $productId, $variantId);

            if ($signedQty < 0 && ((float) $stock->qty + $signedQty) < 0) {
                throw new InvalidArgumentException('Insufficient stock for this warehouse.');
            }

            $oldQty = (float) $stock->qty;
            $newQty = $oldQty + $signedQty;
            $oldAvg = (float) $stock->avg_cost;
            $newAvg = $oldAvg;

            if ($signedQty > 0 && $cost !== null) {
                $oldValue = $oldQty * $oldAvg;
                $newValue = $qty * $cost;
                $newAvg = $newQty > 0 ? (($oldValue + $newValue) / $newQty) : $cost;
            }

            $stock->update([
                'qty' => $newQty,
                'available_qty' => $newQty - (float) $stock->reserved_qty,
                'avg_cost' => $newAvg,
                'last_movement_at' => now(),
            ]);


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

                if ($newQty < -0.000001) {
                    throw new InvalidArgumentException('Cannot reverse inventory movement because warehouse stock has already been consumed.');
                }

                $newQty = max(0, $newQty);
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
        if ($transfer->status !== 'pending') {
            return $transfer;
        }

        $transfer->update([
            'status' => 'approved',
            'approved_by' => $userId ?? storeConfigHelper::actorId(),
            'approved_at' => now(),
        ]);

        return $transfer->refresh();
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

    public static function receiveTransfer(StockTransfer $transfer, ?int $userId = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $transfer = StockTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $transfer->load('items');

            if ($transfer->status === 'received') {
                return $transfer;
            }

            if (in_array($transfer->status, ['pending', 'approved'], true)) {
                // Ship inside the same locked transaction. Calling shipTransfer() here
                // would recursively lock the same transfer and makes the flow harder to
                // reason about on different database engines.
                self::shipTransferLocked($transfer, $userId);
                $transfer->refresh()->load('items');
            }

            if ($transfer->status !== 'shipped') {
                throw new InvalidArgumentException('Only a pending, approved or shipped transfer can be received.');
            }

            foreach ($transfer->items as $item) {
                $alreadyMoved = StockMovement::query()
                    ->where('source', 'stock_transfer')
                    ->where('source_id', $transfer->id)
                    ->where('movement_type', 'transfer_in')
                    ->where('reference_id', $item->id)
                    ->exists();

                if ($alreadyMoved) {
                    continue;
                }

                self::move([
                    'warehouse_id' => $transfer->to_warehouse_id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'movement_type' => 'transfer_in',
                    'qty' => $item->qty,
                    'cost' => $item->cost,
                    'product_unit_id' => $item->unit_id ?? null,
                    'source' => 'stock_transfer',
                    'source_id' => $transfer->id,
                    'reference_type' => get_class($item),
                    'reference_id' => $item->id,
                    'user_id' => $userId ?? storeConfigHelper::actorId(),
                    'note' => 'Transfer in: ' . $transfer->transfer_no,
                ]);
            }

            $transfer->update([
                'status' => 'received',
                'received_by' => $userId ?? storeConfigHelper::actorId(),
                'received_at' => now(),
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
            'shipped_at' => now(),
        ]);
    }

    public static function upsertBatch(array $data): ProductBatch
    {
        $batch = ProductBatch::firstOrCreate(
            [
                'warehouse_id' => $data['warehouse_id'],
                'product_id' => $data['product_id'],
                'product_variant_id' => $data['product_variant_id'] ?? null,
                'batch_no' => $data['batch_no'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
            ],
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
        return Warehouse::whereKey($warehouseId)->value('store_id');
    }
}
