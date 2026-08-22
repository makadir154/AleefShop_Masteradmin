<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\AddOn;
use App\Models\StorePanel\Brand;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\Generic;
use App\Models\StorePanel\MedicinForm;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductAttribute;
use App\Models\StorePanel\ProductUnit;
use App\Models\StorePanel\StockMovement;
use App\StorePanel\Services\Restaurant\RestaurantMenuService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $storeId = $this->currentStoreId();
        $categories = Category::query()
            ->whereIn('id', function ($q) use ($storeId) {
                $q->select('category_id')
                    ->from('items')
                    ->where('store_id', $storeId)
                    ->whereNotNull('category_id');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return view('store-panel::products.index', compact('categories'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');

        $perPage = (int) ($request->get('per_page', 10));
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10;

        $page = (int) $request->get('page', 1);
        $page = $page > 0 ? $page : 1;

        $from = $request->get('from_date');
        $to = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->toDateString() : null;
        $toDate = $to ? Carbon::parse($to)->toDateString() : null;

        $base = Product::query()
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->where('items.store_id', $storeId)
            ->when($categoryId, function ($qr) use ($categoryId) {
                $qr->where(function ($w) use ($categoryId) {
                    $w->where('items.category_id', $categoryId)
                        ->orWhere('items.category_ids', 'like', '%"id":"' . $categoryId . '"%')
                        ->orWhere('items.category_ids', 'like', '%"id":' . $categoryId . '%');
                });
            })
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('items.name', 'like', "%{$q}%")
                        ->orWhere('items.slug', 'like', "%{$q}%")
                        ->orWhere('items.sku', 'like', "%{$q}%")
                        ->orWhere('items.product_code', 'like', "%{$q}%")
                        ->orWhere('items.barcode', 'like', "%{$q}%")
                        ->orWhere('items.currency_code', 'like', "%{$q}%");
                });
            })
            ->select('items.*')
            ->addSelect(DB::raw('COALESCE(categories.name, "-") as category_name'))
            ->addSelect(DB::raw('COALESCE(item_units.unit, "-") as unit_short'))
            ->selectRaw('COALESCE(items.stock,0) as opening_stock')
            ->selectSub(function ($sub) use ($fromDate, $toDate) {
                $sub->from('stock_movements')
                    ->whereColumn('stock_movements.product_id', 'items.id')
                    ->where('stock_movements.type', 'in')
                    ->where(function ($q) {
                        $q->whereNull('stock_movements.source')
                            ->orWhere('stock_movements.source', '!=', 'opening');
                    })
                    ->when($fromDate && $toDate, fn ($q) => $q->whereBetween('stock_movements.date', [$fromDate, $toDate]))
                    ->when($fromDate && ! $toDate, fn ($q) => $q->whereDate('stock_movements.date', '>=', $fromDate))
                    ->when(! $fromDate && $toDate, fn ($q) => $q->whereDate('stock_movements.date', '<=', $toDate))
                    ->selectRaw('COALESCE(SUM(stock_movements.quantity),0)');
            }, 'purchased_qty')
            ->selectSub(function ($sub) use ($fromDate, $toDate) {
                $sub->from('stock_movements')
                    ->whereColumn('stock_movements.product_id', 'items.id')
                    ->where('stock_movements.type', 'out')
                    ->where(function ($q) {
                        $q->whereNull('stock_movements.source')
                            ->orWhere('stock_movements.source', '!=', 'opening');
                    })
                    ->when($fromDate && $toDate, fn ($q) => $q->whereBetween('stock_movements.date', [$fromDate, $toDate]))
                    ->when($fromDate && ! $toDate, fn ($q) => $q->whereDate('stock_movements.date', '>=', $fromDate))
                    ->when(! $fromDate && $toDate, fn ($q) => $q->whereDate('stock_movements.date', '<=', $toDate))
                    ->selectRaw('COALESCE(SUM(stock_movements.quantity),0)');
            }, 'sold_qty');

        $wrapped = DB::query()
            ->fromSub($base, 't')
            ->selectRaw('
                t.*,
                COALESCE(t.opening_stock,0) as calc_stock
            ')
            ->orderByDesc('t.id');

        $total = (clone $wrapped)->count();

        $rows = (clone $wrapped)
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
                    'from_date' => $from,
                    'to_date' => $to,
                    'per_page' => $perPage,
                ],
            ]
        );

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::products.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::products.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function create()
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();
        $isB2b = storeConfigHelper::isB2b();

        $categories = Category::query()
            ->where('module_id', $moduleId)
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        $units = ProductUnit::query()
            ->orderBy('unit')
            ->get(['id', 'unit'])
            ->map(function ($unit) {
                $unit->name = $unit->unit;
                $unit->short_name = $unit->unit;

                return $unit;
            });

        $attributes = ProductAttribute::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $brands = Brand::query()
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        $addOns = AddOn::query()
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'price']);

        $medicinForms = collect();
        $generics = collect();

        if (storeConfigHelper::supports('medicine_fields')) {
            $medicinForms = MedicinForm::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'short_name']);

            $generics = Generic::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        return view('store-panel::products.create', compact(
            'categories',
            'units',
            'attributes',
            'brands',
            'addOns',
            'medicinForms',
            'generics',
            'isB2b'
        ));
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        $validated = $this->validatedData($request, null, $moduleId);

        $productCode = ($validated['product_code'] ?? null) ?: $this->generateProductCode();
        $sku = ($validated['sku'] ?? null) ?: $this->generateSku();

        $imageName = null;

        try {
            if ($request->hasFile('image')) {
                $imageName = $this->uploadToPublicProducts($request->file('image'));
            }

            $payload = $this->makePayload($request, $validated, null, $storeId, $moduleId);

            $payload['product_code'] = $productCode;
            $payload['sku'] = $sku;
            $payload['image'] = $imageName;
            $payload['images'] = $imageName
                ? [
                    [
                        'img' => $imageName,
                        'storage' => 'public',
                    ],
                ]
                : [];

            DB::transaction(function () use ($payload, $validated) {
                $product = Product::create($payload);
                $this->syncEcommerceBrand($product->id, $validated['brand_id'] ?? null);
                RestaurantMenuService::syncDirectProduct($product->fresh());
            });
        } catch (\Throwable $exception) {
            if ($imageName) {
                $this->deletePublicFile($imageName);
            }

            throw $exception;
        }

        return response()->json([
            'ok' => true,
            'message' => 'Product created successfully.',
            'redirect' => route('store-panel.products.index'),
        ]);
    }


    public function show(Product $product)
    {
        $this->ensureOwnProduct($product);

        $product->load(['category', 'unit', 'productUnit', 'medicinForm', 'generic']);

        $history = StockMovement::query()
            ->where('product_id', $product->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20);

        $totalIn = StockMovement::query()
            ->where('product_id', $product->id)
            ->where('type', 'in')
            ->where(function ($q) {
                $q->whereNull('source')->orWhere('source', '!=', 'opening');
            })
            ->sum('quantity');

        $totalOut = StockMovement::query()
            ->where('product_id', $product->id)
            ->where('type', 'out')
            ->where(function ($q) {
                $q->whereNull('source')->orWhere('source', '!=', 'opening');
            })
            ->sum('quantity');

        $openingStock = (float) ($product->stock ?? 0);
        $netMove = (float) $totalIn - (float) $totalOut;
        $currentStock = $openingStock + $netMove;

        $extractIds = static function ($value) {
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                $value = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
            }

            return collect(is_array($value) ? $value : [])
                ->map(fn ($row) => is_array($row) ? ($row['id'] ?? null) : $row)
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
        };

        $categoryIds = $extractIds($product->category_ids);
        if ($product->category_id) {
            $categoryIds->push((int) $product->category_id);
            $categoryIds = $categoryIds->unique()->values();
        }
        $addOnIds = $extractIds($product->add_ons);
        $attributeIds = $extractIds($product->attributes);

        $categoryNames = $categoryIds->isNotEmpty()
            ? Category::query()->whereIn('id', $categoryIds)->pluck('name', 'id')
            : collect();

        $addOnModels = $addOnIds->isNotEmpty()
            ? AddOn::query()->whereIn('id', $addOnIds)->get()->keyBy('id')
            : collect();

        $attributeNames = $attributeIds->isNotEmpty()
            ? ProductAttribute::query()->whereIn('id', $attributeIds)->pluck('name', 'id')
            : collect();

        return view('store-panel::products.show', compact(
            'product',
            'history',
            'totalIn',
            'totalOut',
            'netMove',
            'currentStock',
            'openingStock',
            'categoryNames',
            'addOnModels',
            'attributeNames'
        ));
    }

    public function edit(Product $product)
    {
        $this->ensureOwnProduct($product);
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();
        $isB2b = storeConfigHelper::isB2b();

        $categories = Category::query()
            ->where('module_id', $moduleId)
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        $units = ProductUnit::query()
            ->orderBy('unit')
            ->get(['id', 'unit'])
            ->map(function ($unit) {
                $unit->name = $unit->unit;
                $unit->short_name = $unit->unit;

                return $unit;
            });

        $attributes = ProductAttribute::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $brands = Brand::query()
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        $addOns = AddOn::query()
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'price']);

        $medicinForms = collect();
        $generics = collect();

        if (storeConfigHelper::supports('medicine_fields')) {
            $medicinForms = MedicinForm::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'short_name']);

            $generics = Generic::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        // Prepare category selections in the controller so the edit view always
        // receives a defined, normalized array. Legacy rows may contain either
        // scalar category IDs or objects such as [{"id": 1}].
        $existingCategoryIdsRaw = is_array($product->category_ids)
            ? $product->category_ids
            : [];

        $selectedCategoryIds = collect($existingCategoryIdsRaw)
            ->map(function ($row) {
                if (is_array($row)) {
                    return $row['id'] ?? null;
                }

                return is_scalar($row) ? $row : null;
            })
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values()
            ->all();

        if ($selectedCategoryIds === [] && $product->category_id) {
            $selectedCategoryIds[] = (string) $product->category_id;
            $existingCategoryIdsRaw = [['id' => (string) $product->category_id, 'position' => 1]];
        }

        // Build every scalar edit-state value in the controller. Keeping these
        // values out of section-local Blade @php blocks avoids compiled-view
        // scope regressions and makes the edit form deterministic.
        $statusValue = (string) ($product->status_text
            ?? ((bool) $product->status ? 'active' : 'inactive'));

        if (! in_array($statusValue, ['active', 'inactive'], true)) {
            $statusValue = (bool) $product->status ? 'active' : 'inactive';
        }

        $formatDate = static function ($value): string {
            if (! $value) {
                return '';
            }

            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $exception) {
                return '';
            }
        };

        $formatTime = static function ($value, string $fallback): string {
            if (! $value) {
                return $fallback;
            }

            $formatted = substr((string) $value, 0, 5);

            return preg_match('/^\d{2}:\d{2}$/', $formatted) ? $formatted : $fallback;
        };

        $manufacturedAtValue = $formatDate($product->manufactured_at);
        $expiryDateValue = $formatDate($product->expiry_date);
        $affiliateExpiresAtValue = $formatDate($product->affiliate_expires_at);
        $availableTimeStartsValue = $formatTime($product->available_time_starts, '00:00');
        $availableTimeEndsValue = $formatTime($product->available_time_ends, '23:59');

        $currentImage = (string) ($product->image_path ?: $product->image ?: '');
        $currentImageUrl = $currentImage !== ''
            ? (str_contains($currentImage, '/') ? asset($currentImage) : asset('products/' . $currentImage))
            : null;

        // Prepare every edit-form JSON field in the controller.  Older rows can
        // contain null, JSON strings, arrays, or object-shaped entries.  Passing
        // normalized values prevents undefined variables in the Blade view and
        // keeps legacy products editable.
        $existingAddOns = $this->normalizeIdList($product->add_ons, ['id', 'addon_id', 'add_on_id']);
        $existingAttributes = $this->normalizeIdList($product->attributes, ['id', 'attribute_id']);
        $existingChoiceOptions = $this->normalizeArrayValue($product->choice_options);
        $existingVariations = $this->normalizeArrayValue($product->variations);
        $existingFoodVariations = $this->normalizeArrayValue($product->food_variations);
        $selectedBrandId = Schema::hasTable('ecommerce_item_details')
            ? DB::table('ecommerce_item_details')->where('item_id', $product->id)->value('brand_id')
            : null;

        $choiceMap = [];

        foreach ($existingChoiceOptions as $choice) {
            if (! is_array($choice)) {
                continue;
            }

            $name = (string) ($choice['name'] ?? '');
            $attributeId = str_replace('choice_', '', $name);

            if ($attributeId !== '') {
                $choiceMap[(string) $attributeId] = is_array($choice['options'] ?? null)
                    ? array_values($choice['options'])
                    : [];
            }
        }

        return view('store-panel::products.edit', compact(
            'product',
            'categories',
            'units',
            'attributes',
            'brands',
            'addOns',
            'medicinForms',
            'generics',
            'existingCategoryIdsRaw',
            'selectedCategoryIds',
            'existingAddOns',
            'existingAttributes',
            'existingChoiceOptions',
            'existingVariations',
            'existingFoodVariations',
            'choiceMap',
            'isB2b',
            'statusValue',
            'manufacturedAtValue',
            'expiryDateValue',
            'affiliateExpiresAtValue',
            'availableTimeStartsValue',
            'availableTimeEndsValue',
            'currentImageUrl',
            'selectedBrandId'
        ));
    }

    public function update(Request $request, Product $product)
    {
        $this->ensureOwnProduct($product);

        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        $validated = $this->validatedData($request, $product, $moduleId);

        $oldImage = $product->image;
        $newImageName = null;
        $removeImage = $request->boolean('remove_image');

        try {
            if ($request->hasFile('image')) {
                $newImageName = $this->uploadToPublicProducts($request->file('image'));
            }

            $payload = $this->makePayload($request, $validated, $product, $storeId, $moduleId);

            $payload['product_code'] = ($validated['product_code'] ?? null) ?: $product->product_code;
            $payload['sku'] = ($validated['sku'] ?? null) ?: $product->sku;

            if ($newImageName) {
                $payload['image'] = $newImageName;
                $payload['images'] = [
                    [
                        'img' => $newImageName,
                        'storage' => 'public',
                    ],
                ];
            } elseif ($removeImage) {
                $payload['image'] = null;
                $payload['images'] = [];
            } else {
                $payload['image'] = $product->image;
                $payload['images'] = $product->images ?: [];
            }

            DB::transaction(function () use ($product, $payload, $validated) {
                $product->update($payload);
                $this->syncEcommerceBrand($product->id, $validated['brand_id'] ?? null);
                RestaurantMenuService::syncDirectProduct($product->fresh());
            });
        } catch (\Throwable $exception) {
            if ($newImageName) {
                $this->deletePublicFile($newImageName);
            }

            throw $exception;
        }

        if (($newImageName || $removeImage) && $oldImage && $oldImage !== $newImageName) {
            $this->deletePublicFile($oldImage);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Product updated successfully.',
            'redirect' => route('store-panel.products.index'),
        ]);
    }


    public function destroy(Product $product)
    {
        $this->ensureOwnProduct($product);

        $this->deletePublicFile($product->image);

        if (Schema::hasTable('ecommerce_item_details')) {
            DB::table('ecommerce_item_details')->where('item_id', $product->id)->delete();
        }
        if (Schema::hasColumn('items', 'restaurant_direct_menu')) {
            $product->restaurant_direct_menu = false;
            RestaurantMenuService::syncDirectProduct($product);
        }
        $product->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Product deleted successfully.',
        ]);
    }

    public function pricePreview(Request $request, Product $product)
    {
        $this->ensureOwnProduct($product);

        $validated = $request->validate([
            'qty' => ['nullable', 'numeric', 'min:0.000001'],
            'price_type' => ['nullable', Rule::in(['retail', 'b2b'])],
            'variation_type' => ['nullable', 'string', 'max:160'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ]);

        $qty = (float) ($validated['qty'] ?? 1);
        $priceType = $validated['price_type'] ?? 'retail';
        $variationType = $validated['variation_type'] ?? null;
        $warehouseId = $validated['warehouse_id'] ?? null;

        return response()->json([
            'ok' => true,
            'price_type' => $priceType,
            'qty' => $qty,
            'variation_type' => $variationType,
            'warehouse_id' => $warehouseId,
            'price' => $product->priceFor($qty, $priceType, $variationType, $warehouseId),
        ]);
    }

    public function updatePriceTiers(Request $request, Product $product)
    {
        $this->ensureOwnProduct($product);

        return response()->json([
            'ok' => true,
            'message' => 'Quantity / tier pricing is disabled for this clean product form.',
        ]);
    }

    private function syncEcommerceBrand(int $productId, ?int $brandId): void
    {
        if (! Schema::hasTable('ecommerce_item_details')) {
            return;
        }

        DB::table('ecommerce_item_details')->updateOrInsert(
            ['item_id' => $productId],
            [
                'brand_id' => $brandId ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    private function validatedData(Request $request, ?Product $product = null, ?int $moduleId = null): array
    {
        $productId = $product?->id;

        $rules = [
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(function ($query) use ($moduleId) {
                    $query->where('module_id', $moduleId);
                }),
            ],

            'product_unit_id' => ['nullable', 'exists:units,id'],
            'unit_id' => ['nullable', 'exists:units,id'],

            'medicin_form_id' => ['nullable', MedicinForm::existsRuleForCurrentOrGlobalStore()],
            'generic_id' => ['nullable', Generic::existsRuleForCurrentOrGlobalStore()],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],

            'name' => ['required', 'string', 'max:255'],

            'product_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('items', 'product_code')->ignore($productId),
            ],
            'sku' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('items', 'sku')->ignore($productId),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('items', 'barcode')->ignore($productId),
            ],

            'description' => ['nullable', 'string'],

            'category_ids' => ['nullable', 'json'],
            'variations' => ['nullable', 'json'],
            'add_ons' => ['nullable', 'json'],
            'attributes' => ['nullable', 'json'],
            'choice_options' => ['nullable', 'json'],
            'food_variations' => ['nullable', 'json'],

            'buy_price' => ['nullable', 'numeric', 'min:0'],
            'sell_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'retail_price' => ['nullable', 'numeric', 'min:0'],
            'b2b_price' => ['nullable', 'numeric', 'min:0'],
            'vat_percent' => ['nullable', 'numeric', 'min:0'],
            'is_taxable' => ['nullable', 'boolean'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'tax_type' => ['nullable', Rule::in(['percent', 'amount'])],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['percent', 'amount'])],

            'stock' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'track_stock' => ['nullable', 'boolean'],
            'restaurant_direct_menu' => ['nullable', 'boolean'],
            'maximum_cart_quantity' => ['nullable', 'integer', 'min:1'],

            'batch_no' => ['nullable', 'string', 'max:50'],
            'manufactured_at' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:manufactured_at'],

            'available_time_starts' => ['nullable', 'date_format:H:i'],
            'available_time_ends' => ['nullable', 'date_format:H:i'],

            'veg' => ['nullable', 'boolean'],
            'recommended' => ['nullable', 'boolean'],
            'organic' => ['nullable', 'boolean'],
            'is_approved' => ['nullable', 'boolean'],
            'is_halal' => ['nullable', 'boolean'],

            'coin' => ['nullable', 'integer', 'min:0'],
            'is_affiliate' => ['nullable', 'boolean'],
            'affiliate_commission_rate' => ['nullable', 'numeric', 'min:0'],
            'affiliate_expires_at' => ['nullable', 'date'],
            'affiliate_type' => ['nullable', Rule::in(['flat', 'discount'])],
            'affiliate_commission' => ['nullable', 'numeric', 'min:0'],
            'affiliate_commission_type' => ['nullable', Rule::in(['percent', 'fixed'])],

            'status' => ['required', Rule::in(['active', 'inactive', '1', '0', 1, 0])],

            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ];

        if (storeConfigHelper::isB2b()) {
            $rules['b2b_price'] = ['required', 'numeric', 'min:0'];
        }

        return $request->validate($rules);
    }

    private function makePayload(
        Request $request,
        array $validated,
        ?Product $product = null,
        int $storeId,
        int $moduleId
    ): array {
        $b2bMode = storeConfigHelper::isB2b();
        $b2bPrice = (float) ($validated['b2b_price'] ?? 0);
        $retailPrice = $b2bMode
            ? $b2bPrice
            : (float) ($validated['retail_price'] ?? $validated['sell_price'] ?? $validated['price'] ?? 0);
        $costPrice = (float) ($validated['cost_price'] ?? $validated['buy_price'] ?? 0);
        $tax = (float) ($validated['tax'] ?? $validated['vat_percent'] ?? 0);
        $currencyCode = $this->currentCurrencyCode() ?: $product?->currency_code;

        $unitId = $validated['unit_id'] ?? $validated['product_unit_id'] ?? null;

        $categoryIds = $this->decodeJsonField($request->input('category_ids'), []);

        if (! $categoryIds) {
            $categoryIds = [
                [
                    'id' => (string) $validated['category_id'],
                    'position' => 1,
                ],
            ];
        }

        return [
            'store_id' => $storeId,
            'module_id' => $moduleId,

            'category_id' => $validated['category_id'],
            'category_ids' => $categoryIds,

            'unit_id' => $unitId,
            'medicin_form_id' => storeConfigHelper::supports('medicine_fields')
                ? ($validated['medicin_form_id'] ?? null)
                : null,
            'generic_id' => storeConfigHelper::supports('medicine_fields')
                ? ($validated['generic_id'] ?? null)
                : null,

            'name' => $validated['name'],

            // Slug is always generated from product name, not from request input
            'slug' => $this->uniqueSlugFromName($validated['name'], $product?->id, $storeId, $moduleId),

            'barcode' => $validated['barcode'] ?? null,
            'description' => $validated['description'] ?? null,

            'variations' => $this->decodeJsonField($request->input('variations'), []),
            'add_ons' => $this->decodeJsonField($request->input('add_ons'), []),
            'attributes' => $this->decodeJsonField($request->input('attributes'), []),
            'choice_options' => $this->decodeJsonField($request->input('choice_options'), []),
            'food_variations' => $this->decodeJsonField($request->input('food_variations'), []),

            'buy_price' => $validated['buy_price'] ?? $costPrice,
            'cost_price' => $costPrice,
            'price' => $retailPrice,
            'retail_price' => $retailPrice,
            'b2b_price' => $b2bMode ? $b2bPrice : 0,
            // Product currency is controlled by the selected store/allcurrency setting.
            'currency_code' => $currencyCode ? strtoupper((string) $currencyCode) : null,

            'is_taxable' => $request->boolean('is_taxable', true),
            'tax' => $tax,
            'tax_type' => $validated['tax_type'] ?? 'percent',
            'discount' => $validated['discount'] ?? 0,
            'discount_type' => $validated['discount_type'] ?? 'percent',

            'stock' => $validated['stock'] ?? 0,
            'min_stock' => $validated['min_stock'] ?? 0,
            'track_stock' => $request->boolean('track_stock', true),
            'restaurant_direct_menu' => storeConfigHelper::moduleType() === 'restaurant' ? $request->boolean('restaurant_direct_menu', false) : false,
            'maximum_cart_quantity' => $validated['maximum_cart_quantity'] ?? null,

            'batch_no' => $validated['batch_no'] ?? null,
            'manufactured_at' => $validated['manufactured_at'] ?? null,
            'expiry_date' => $validated['expiry_date'] ?? null,

            'available_time_starts' => $validated['available_time_starts'] ?? '00:00',
            'available_time_ends' => $validated['available_time_ends'] ?? '23:59',

            'veg' => $request->boolean('veg', false),
            'recommended' => $request->boolean('recommended', false),
            'organic' => $request->boolean('organic', false),
            'is_approved' => $request->boolean('is_approved'),
            'is_halal' => $request->boolean('is_halal', false),

            'order_count' => $product?->order_count ?? 0,
            'avg_rating' => $product?->avg_rating ?? 0,
            'rating_count' => $product?->rating_count ?? 0,
            'rating' => $product?->rating,

            'coin' => $validated['coin'] ?? 0,
            'is_affiliate' => $request->boolean('is_affiliate', false),
            'affiliate_commission_rate' => $validated['affiliate_commission_rate'] ?? 0,
            'affiliate_expires_at' => $validated['affiliate_expires_at'] ?? null,
            'affiliate_type' => $validated['affiliate_type'] ?? 'discount',
            'affiliate_commission' => $validated['affiliate_commission'] ?? 0,
            'affiliate_commission_type' => $validated['affiliate_commission_type'] ?? 'percent',

            'status' => $validated['status'],
        ];
    }

    private function uniqueSlugFromName(string $name, ?int $ignoreId = null, ?int $storeId = null, ?int $moduleId = null): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'product';
        }

        $slug = $baseSlug;
        $i = 1;

        while (
            Product::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->when($moduleId, fn ($q) => $q->where('module_id', $moduleId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function normalizeArrayValue($value): array
    {
        if ($value instanceof \Illuminate\Support\Collection) {
            $value = $value->all();
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_object($value)) {
            return (array) $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        // Some legacy records were JSON encoded twice.
        if (is_string($decoded)) {
            $decodedAgain = json_decode($decoded, true);
            $decoded = json_last_error() === JSON_ERROR_NONE ? $decodedAgain : $decoded;
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function normalizeIdList($value, array $possibleKeys = ['id']): array
    {
        $ids = [];

        foreach ($this->normalizeArrayValue($value) as $row) {
            $id = null;

            if (is_array($row)) {
                foreach ($possibleKeys as $key) {
                    if (array_key_exists($key, $row)) {
                        $id = $row[$key];
                        break;
                    }
                }
            } elseif (is_object($row)) {
                foreach ($possibleKeys as $key) {
                    if (isset($row->{$key})) {
                        $id = $row->{$key};
                        break;
                    }
                }
            } elseif (is_scalar($row)) {
                $id = $row;
            }

            if ($id !== null && $id !== '') {
                $ids[] = (string) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    private function decodeJsonField(?string $value, array $default = []): array
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded)
            ? $decoded
            : $default;
    }

    private function uploadToPublicProducts($file): string
    {
        $dir = public_path('products');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0777, true);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $name = date('Y-m-d') . '-' . Str::random(8) . '.' . $ext;

        $file->move($dir, $name);

        return $name;
    }

    private function deletePublicFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        $path = ltrim($path, '/');

        $fullPath = str_contains($path, '/')
            ? public_path($path)
            : public_path('products/' . $path);

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function generateSku(): string
    {
        do {
            $next = ((int) (Product::max('id') ?? 0)) + random_int(1, 9);
            $sku = 'PRD-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }

    private function generateProductCode(): string
    {
        do {
            $next = ((int) (Product::max('id') ?? 0)) + random_int(1, 9);
            $code = 'ITM-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        } while (Product::where('product_code', $code)->exists());

        return $code;
    }

    private function syncProductPriceTiers(Product $product, Request $request): void
    {
        // Quantity / tier pricing has been removed from the clean product form.
    }

    private function itemPriceMap(Product $product): array
    {
        return [
            'cost_price' => (float) ($product->cost_price ?? $product->buy_price ?? 0),
            'retail' => (float) ($product->retail_price ?? $product->price ?? 0),
            'b2b' => (float) ($product->b2b_price ?? 0),
        ];
    }

    private function logItemPriceChanges(Product $product, array $oldPrices = [], ?string $reason = null): void
    {
        // Price change reason / audit logging has been removed from the clean product form.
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

    private function currentCurrencyCode(): ?string
    {
        return storeConfigHelper::currencyCode();
    }

    private function ensureOwnProduct(Product $product): void
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        abort_if(
            (int) $product->store_id !== (int) $storeId ||
                (int) $product->module_id !== (int) $moduleId,
            403,
            'This product does not belong to your store.'
        );
    }
}
