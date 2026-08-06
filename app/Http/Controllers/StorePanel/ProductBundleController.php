<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBundle;
use App\Models\StorePanel\ProductBundleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductBundleController extends Controller
{
    public function index()
    {
        $moduleId = $this->currentModuleId();

        $categories = Category::query()
            ->where('module_id', $moduleId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::product_bundles.index', compact('categories'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');
        $status = $request->get('status');

        $perPage = (int) $request->get('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 20;

        $items = ProductBundle::query()
            ->with([
                'category:id,name',
                'items.product:id,name,sku,barcode,product_code,stock,buy_price,price,coin,unit_id',
                'items.product.unit:id,unit',
                'items.productUnit:id,unit',
            ])
            ->withCount('items')
            ->where('store_id', $storeId)
            ->when($categoryId, fn ($qr) => $qr->where('category_id', $categoryId))
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('slug', 'like', "%{$q}%")
                        ->orWhere('bundle_code', 'like', "%{$q}%")
                        ->orWhere('barcode', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->appends([
                'q' => $q,
                'category_id' => $categoryId,
                'status' => $status,
                'per_page' => $perPage,
            ]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::product_bundles.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::product_bundles.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function create()
    {
        $moduleId = $this->currentModuleId();

        $categories = Category::query()
            ->where('module_id', $moduleId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::product_bundles.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        $validated = $this->validatedData($request, null, $storeId, $moduleId);

        return DB::transaction(function () use ($request, $validated, $storeId, $moduleId) {
            $imagePath = null;

            if ($request->hasFile('image')) {
                $imagePath = $this->uploadToPublicBundles($request->file('image'));
            }

            $bundle = new ProductBundle();
            $bundle->forceFill([
                'store_id' => $storeId,
                'category_id' => $validated['category_id'] ?? null,
                'name' => $validated['name'],
                'slug' => $this->uniqueSlugFromName($validated['name'], null, $storeId),
                'bundle_code' => $validated['bundle_code'] ?: $this->generateBundleCode($storeId),
                'barcode' => $validated['barcode'] ?? null,
                'sale_price' => $validated['sale_price'] ?? 0,
                'status' => $validated['status'],
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'description' => $validated['description'] ?? null,
                'image_path' => $imagePath,
            ])->save();

            $this->syncBundleItems($bundle, $validated['items'], $storeId, $moduleId);
            $bundle->recalculateTotals();

            return response()->json([
                'ok' => true,
                'message' => 'Product bundle created successfully.',
                'redirect' => route('store-panel.product-bundles.index'),
            ]);
        });
    }

    public function show(ProductBundle $productBundle)
    {
        $this->ensureOwnBundle($productBundle);

        $productBundle->load(['category', 'items.product.unit', 'items.productUnit']);

        return view('store-panel::product_bundles.show', ['bundle' => $productBundle]);
    }

    public function edit(ProductBundle $productBundle)
    {
        $this->ensureOwnBundle($productBundle);

        $moduleId = $this->currentModuleId();

        $productBundle->load(['items.product.unit', 'items.productUnit']);

        $categories = Category::query()
            ->where('module_id', $moduleId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::product_bundles.edit', [
            'bundle' => $productBundle,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, ProductBundle $productBundle)
    {
        $this->ensureOwnBundle($productBundle);

        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        $validated = $this->validatedData($request, $productBundle, $storeId, $moduleId);

        return DB::transaction(function () use ($request, $validated, $productBundle, $storeId, $moduleId) {
            if ($request->boolean('remove_image')) {
                $this->deletePublicFile($productBundle->image_path);
                $productBundle->image_path = null;
            }

            if ($request->hasFile('image')) {
                $this->deletePublicFile($productBundle->image_path);
                $productBundle->image_path = $this->uploadToPublicBundles($request->file('image'));
            }

            $productBundle->forceFill([
                'store_id' => $storeId,
                'category_id' => $validated['category_id'] ?? null,
                'name' => $validated['name'],
                'slug' => $this->uniqueSlugFromName($validated['name'], $productBundle->id, $storeId),
                'bundle_code' => $validated['bundle_code'] ?: $productBundle->bundle_code,
                'barcode' => $validated['barcode'] ?? null,
                'sale_price' => $validated['sale_price'] ?? 0,
                'status' => $validated['status'],
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'description' => $validated['description'] ?? null,
                'image_path' => $productBundle->image_path,
            ])->save();

            $productBundle->items()->delete();
            $this->syncBundleItems($productBundle, $validated['items'], $storeId, $moduleId);
            $productBundle->recalculateTotals();

            return response()->json([
                'ok' => true,
                'message' => 'Product bundle updated successfully.',
                'redirect' => route('store-panel.product-bundles.index'),
            ]);
        });
    }

    public function destroy(ProductBundle $productBundle)
    {
        $this->ensureOwnBundle($productBundle);

        $this->deletePublicFile($productBundle->image_path);
        $productBundle->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Product bundle deleted successfully.',
        ]);
    }

    public function searchProducts(Request $request)
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        $q = trim((string) $request->get('q', ''));

        $rows = Product::query()
            ->from('items')
            ->leftJoin('units', 'items.unit_id', '=', 'units.id')
            ->where('items.store_id', $storeId)
            ->where('items.module_id', $moduleId)
            ->where('items.status', 1)
            ->where('items.is_approved', 1)
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('items.name', 'like', "%{$q}%")
                        ->orWhere('items.sku', 'like', "%{$q}%")
                        ->orWhere('items.barcode', 'like', "%{$q}%")
                        ->orWhere('items.product_code', 'like', "%{$q}%")
                        ->orWhere('items.slug', 'like', "%{$q}%");
                });
            })
            ->select([
                'items.id',
                'items.name',
                'items.sku',
                'items.barcode',
                'items.product_code',
                'items.buy_price',
                'items.price',
                'items.stock',
                'items.coin',
                'items.unit_id',
                'items.image',
                'units.unit as unit_name',
            ])
            ->orderBy('items.name')
            ->limit(30)
            ->get();

        $items = $rows->map(function ($p) {
            $image = $p->image ? ltrim((string) $p->image, '/') : null;
            $imageUrl = null;

            if ($image) {
                $imageUrl = str_contains($image, '/')
                    ? asset($image)
                    : asset('products/' . $image);
            }

            return [
                'id' => (int) $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'product_code' => $p->product_code,
                'buy_price' => (float) ($p->buy_price ?? 0),
                'sell_price' => (float) ($p->price ?? 0),
                'stock' => (float) ($p->stock ?? 0),
                'coin' => (int) ($p->coin ?? 0),
                'product_unit_id' => $p->unit_id,
                'unit' => $p->unit_name,
                'image_url' => $imageUrl,
            ];
        });

        return response()->json([
            'ok' => true,
            'items' => $items,
        ]);
    }

    private function validatedData(Request $request, ?ProductBundle $bundle = null, ?int $storeId = null, ?int $moduleId = null): array
    {
        $bundleId = $bundle?->id;

        return $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(function ($query) use ($moduleId) {
                    if ($moduleId) {
                        $query->where('module_id', $moduleId);
                    }
                }),
            ],
            'name' => ['required', 'string', 'max:200'],
            'bundle_code' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('product_bundles', 'bundle_code')->ignore($bundleId),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('product_bundles', 'barcode')->ignore($bundleId),
            ],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive', 'draft'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId, $moduleId) {
                    if ($storeId) {
                        $query->where('store_id', $storeId);
                    }

                    if ($moduleId) {
                        $query->where('module_id', $moduleId);
                    }
                }),
            ],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
        ]);
    }

    private function syncBundleItems(ProductBundle $bundle, array $items, int $storeId, int $moduleId): void
    {
        foreach (array_values($items) as $index => $row) {
            $product = Product::query()
                ->where('store_id', $storeId)
                ->where('module_id', $moduleId)
                ->findOrFail($row['product_id']);

            $qty = (float) $row['qty'];
            $unitBuy = (float) ($product->buy_price ?? 0);
            $unitSell = (float) ($product->price ?? 0);
            $coin = (int) round(((int) ($product->coin ?? 0)) * $qty);

            $item = new ProductBundleItem();
            $item->forceFill([
                'product_bundle_id' => $bundle->id,
                'product_id' => $product->id,
                'product_unit_id' => $product->unit_id ?? null,
                'qty' => $qty,
                'unit_buy_price' => $unitBuy,
                'unit_sell_price' => $unitSell,
                'line_buy_total' => round($qty * $unitBuy, 2),
                'line_sell_total' => round($qty * $unitSell, 2),
                'coin' => $coin,
                'sort_order' => $index + 1,
            ])->save();
        }
    }

    private function uploadToPublicBundles($file): string
    {
        $dir = public_path('product-bundles');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0777, true);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $name = 'bundle_' . date('Ymd_His') . '_' . Str::random(10) . '.' . $ext;

        $file->move($dir, $name);

        return 'product-bundles/' . $name;
    }

    private function deletePublicFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        $full = public_path($path);

        if (File::exists($full)) {
            File::delete($full);
        }
    }

    private function generateBundleCode(?int $storeId = null): string
    {
        do {
            $next = ((int) (ProductBundle::max('id') ?? 0)) + random_int(1, 9);
            $code = 'BND-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        } while (
            ProductBundle::query()
                ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->where('bundle_code', $code)
                ->exists()
        );

        return $code;
    }

    private function uniqueSlugFromName(string $name, ?int $ignoreId = null, ?int $storeId = null): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'product-bundle';
        }

        $slug = $baseSlug;
        $i = 1;

        while (
            ProductBundle::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function currentModuleId(): int
    {
        $moduleId = storeConfigHelper::moduleId();

        abort_if(!$moduleId, 403, 'No module assigned to this vendor store.');

        return (int) $moduleId;
    }

    private function ensureOwnBundle(ProductBundle $bundle): void
    {
        $storeId = $this->currentStoreId();

        abort_if(
            (int) $bundle->store_id !== (int) $storeId,
            403,
            'This bundle does not belong to your store.'
        );
    }
}
