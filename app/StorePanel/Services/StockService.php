<?php

namespace App\StorePanel\Services;

use App\Models\StorePanel\Product;
use App\StorePanel\Helpers\storeConfigHelper;

class StockService
{
    public static function currentStock(int $productId): float
    {
        return (float) Product::query()->whereKey($productId)->value('stock');
    }

    public static function addOut(int $productId, float $qty, string $source = null, int $sourceId = null, $date = null, string $note = null): void
    {
        InventoryService::move([
            'warehouse_id' => InventoryService::defaultWarehouseId(),
            'product_id' => $productId,
            'movement_type' => 'sale',
            'qty' => $qty,
            'date' => $date ?? now()->toDateString(),
            'source' => $source ?: 'sale',
            'source_id' => $sourceId,
            'user_id' => storeConfigHelper::actorId(),
            'note' => $note,
        ]);
    }

    public static function addIn(int $productId, float $qty, string $source = null, int $sourceId = null, $date = null, string $note = null): void
    {
        InventoryService::move([
            'warehouse_id' => InventoryService::defaultWarehouseId(),
            'product_id' => $productId,
            'movement_type' => 'return',
            'qty' => $qty,
            'date' => $date ?? now()->toDateString(),
            'source' => $source ?: 'return',
            'source_id' => $sourceId,
            'user_id' => storeConfigHelper::actorId(),
            'note' => $note,
        ]);
    }

    public static function rollback(string $source, int $sourceId): void
    {
        InventoryService::reverseSource($source, $sourceId, storeConfigHelper::storeId());
    }
}
