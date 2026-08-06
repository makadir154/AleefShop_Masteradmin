<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductQuickPriceController extends Controller
{
    public function index()
    {
        $storeId = $this->currentStoreId();
        $moduleId = storeConfigHelper::moduleId();

        $categories = Category::query()
            ->when($moduleId, fn ($q) => $q->where('module_id', $moduleId))
            ->whereIn('id', function ($q) use ($storeId) {
                $q->select('category_id')
                    ->from('items')
                    ->where('store_id', $storeId)
                    ->whereNotNull('category_id');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::products.quick_price.index', compact('categories'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');

        $perPage = (int) ($request->get('per_page', 20));
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 20;

        $page = (int) ($request->get('page', 1));
        $page = $page > 0 ? $page : 1;

        $base = Product::query()
            ->where('items.store_id', $storeId)
            ->when($categoryId, function ($qr) use ($categoryId) {
                $categoryId = (string) $categoryId;

                $qr->where(function ($w) use ($categoryId) {
                    $w->where('items.category_id', $categoryId)
                        ->orWhere('items.category_ids', 'like', '%"id":"' . $categoryId . '"%')
                        ->orWhere('items.category_ids', 'like', '%"id":' . $categoryId . '%');
                });
            })
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('items.name', 'like', "%{$q}%")
                        ->orWhere('items.sku', 'like', "%{$q}%")
                        ->orWhere('items.product_code', 'like', "%{$q}%")
                        ->orWhere('items.barcode', 'like', "%{$q}%");
                });
            })
            ->select('items.*')
            ->selectSub(function ($sub) {
                $sub->from('categories')
                    ->whereColumn('categories.id', 'items.category_id')
                    ->select('categories.name')
                    ->limit(1);
            }, 'category_name')
            ->orderByDesc('items.id');

        $total = (clone $base)->count();

        $rows = (clone $base)
            ->forPage($page, $perPage)
            ->get();

        $items = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => [
                    'q' => $q,
                    'category_id' => $categoryId,
                    'per_page' => $perPage,
                ],
            ]
        );

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::products.quick_price.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::products.quick_price.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $this->ensureOwnProduct($product);

        $data = $request->validate([
            'sell_price' => ['required', 'numeric', 'min:0'],
        ]);

        // sell_price is stored in items.price
        $product->update([
            'price' => $data['sell_price'],
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Sell price updated.',
            'sell_price' => number_format((float) $product->price, 2),
            'raw' => (float) $product->price,
        ]);
    }

    public function bulkUpdate(Request $request)
    {
        $storeId = $this->currentStoreId();

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],

            'items.*.id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],

            'items.*.sell_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $storeId) {
            foreach ($data['items'] as $row) {
                Product::query()
                    ->where('store_id', $storeId)
                    ->where('id', $row['id'])
                    ->update([
                        'price' => $row['sell_price'],
                    ]);
            }
        });

        return response()->json([
            'ok' => true,
            'message' => 'Bulk prices updated successfully.',
            'updated' => count(($data['items']) ?? []),
        ]);
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function ensureOwnProduct(Product $product): void
    {
        $storeId = $this->currentStoreId();

        abort_if(
            (int) $product->store_id !== (int) $storeId,
            403,
            'This product does not belong to your store.'
        );
    }
}