<?php

namespace App\StorePanel\Services;

use App\Models\StorePanel\Product;
use App\Models\StorePanel\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    public static function currentStock(int $productId): int
    {
        $product = Product::select('id', 'stock')->findOrFail($productId);

        $in = StockMovement::where('product_id', $productId)
            ->where('type', 'in')
            ->sum('quantity');

        $out = StockMovement::where('product_id', $productId)
            ->where('type', 'out')
            ->sum('quantity');

        return (int)$product->stock + (int)$in - (int)$out;
    }

    public static function addOut(int $productId, int $qty, string $source = null, int $sourceId = null, $date = null, string $note = null): void
    {
        StockMovement::create([
            'product_id' => $productId,
            'date'       => $date ?? now()->toDateString(),
            'type'       => 'out',
            'quantity'   => $qty,
            'source'     => $source,
            'source_id'  => $sourceId,
            'note'       => $note,
        ]);
    }

    public static function addIn(int $productId, int $qty, string $source = null, int $sourceId = null, $date = null, string $note = null): void
    {
        StockMovement::create([
            'product_id' => $productId,
            'date'       => $date ?? now()->toDateString(),
            'type'       => 'in',
            'quantity'   => $qty,
            'source'     => $source,
            'source_id'  => $sourceId,
            'note'       => $note,
        ]);
    }

    public static function rollback(string $source, int $sourceId): void
    {
        StockMovement::where('source', $source)
            ->where('source_id', $sourceId)
            ->delete();
    }
}
