<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\EcommerceBanner;
use App\Models\StorePanel\EcommerceCoupon;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceOrderItem;
use App\Models\StorePanel\EcommerceOrderPayment;
use App\Models\StorePanel\EcommerceShipment;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\User;
use App\StorePanel\Services\StoreDocumentNumberService;
use App\StorePanel\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EcommerceAdminController extends Controller
{
    private const POINT_RATE = 100; // 100 points = 1 taka

    public function dashboard()
    {
        $base = EcommerceOrder::ecommerce();
        $active = fn () => EcommerceOrder::ecommerce()->whereNotIn('order_status', ['canceled', 'cancelled', 'returned', 'refunded']);

        $stats = [
            'orders' => (clone $base)->count(),
            'pending' => (clone $base)->where('order_status', 'pending')->count(),
            'processing' => (clone $base)->whereIn('order_status', ['accepted', 'confirmed', 'processing'])->count(),
            'ready' => (clone $base)->whereIn('order_status', ['handover', 'packed'])->count(),
            'out_for_delivery' => (clone $base)->whereIn('order_status', ['picked_up', 'shipped'])->count(),
            'delivered' => (clone $base)->where('order_status', 'delivered')->count(),
            'canceled' => (clone $base)->whereIn('order_status', ['canceled', 'cancelled'])->count(),
            'products' => Product::count(),
            'sales' => (float) $active()->sum('order_amount'),
            'due' => (float) $active()->selectRaw("COALESCE(SUM(CASE WHEN payment_status IN ('paid','refunded') THEN 0 ELSE GREATEST(order_amount - COALESCE(partially_paid_amount, 0) - COALESCE(point_discount_amount,0), 0) END), 0) aggregate")->value('aggregate'),
            'aging_pending' => (clone $base)->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing'])->where('created_at', '<', now()->subHours(24))->count(),
            'avg_fulfillment_hours' => round((float) ((clone $base)->whereNotNull('delivered_at')->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, delivered_at)) avg_minutes')->value('avg_minutes') ?? 0) / 60, 1),
        ];

        $recentOrders = EcommerceOrder::ecommerce()->with(['deliveryMan'])->latest('id')->limit(10)->get();

        $lowStock = Product::query()
            ->when(Schema::hasColumn('items', 'track_stock'), fn($q) => $q->where('track_stock', 1))
            ->when(Schema::hasColumn('items', 'min_stock'), fn($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->orderBy('stock')->limit(8)->get();

        return view('store-panel::ecommerce.dashboard', compact('stats', 'recentOrders', 'lowStock'));
    }

    public function categories()
    {
        return redirect()->route('store-panel.categories.index')->with('info', 'E-commerce uses the shared Store ERP category catalog. Category changes here apply to POS and E-commerce together.');
    }

    public function categoryFetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = Category::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('slug', 'like', "%{$q}%")
                        ->orWhere('status', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return $this->ajaxRows('ecommerce.categories.partials.rows', $items);
    }

    public function products()
    {
        return redirect()->route('store-panel.products.index')->with('info', 'E-commerce uses the shared Store ERP product catalog. Product, variation, stock and batch changes here are shared with POS.');
    }

    public function productFetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = $this->productBaseQuery($q)
            ->latest('items.id')
            ->paginate(10)
            ->appends(['q' => $q]);

        $items->getCollection()->transform(fn($p) => $this->decorateProduct($p));

        return $this->ajaxRows('ecommerce.products.partials.rows', $items);
    }

    public function customers()
    {
        return view('store-panel::ecommerce.customers.index');
    }

    public function customerFetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = User::forCurrentStore()
            ->when($q, fn($qr) => $qr->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('f_name', 'like', "%{$q}%")
                    ->orWhere('l_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            }))
            ->latest('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        $items->getCollection()->transform(fn($u) => (object) $this->userPayload($u));

        return $this->ajaxRows('ecommerce.customers.partials.rows', $items);
    }

    // Order operations are intentionally handled by EcommerceOrderController.

    public function coupons()
    {
        return view('store-panel::ecommerce.coupons.index');
    }

    public function couponFetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');

        $items = EcommerceCoupon::query()
            ->when(method_exists(storeConfigHelper::class, 'storeId') && storeConfigHelper::storeId(), function ($qr) {
                $qr->where(function ($w) {
                    $w->whereNull('store_id')
                        ->orWhere('store_id', storeConfigHelper::storeId());
                });
            })
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('title', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%")
                        ->orWhere('coupon_type', 'like', "%{$q}%")
                        ->orWhere('discount_type', 'like', "%{$q}%");
                });
            })
            ->when($status !== null && $status !== '', fn($qr) => $qr->where('status', (int) $status))
            ->latest('id')
            ->paginate(10)
            ->appends([
                'q' => $q,
                'status' => $status,
            ]);

        return $this->ajaxRows('ecommerce.coupons.partials.rows', $items);
    }

    public function couponStore(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:100', 'unique:coupons,code'],

            'start_date' => ['nullable', 'date'],
            'expire_date' => ['nullable', 'date', 'after_or_equal:start_date'],

            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['required', 'numeric', 'min:0'],

            'discount_type' => ['required', Rule::in(['percent', 'percentage', 'flat', 'amount'])],
            'coupon_type' => ['nullable', 'string', 'max:255'],

            'limit' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'boolean'],

            'data' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable'],
            'slug' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'title' => $data['title'],
            'code' => $data['code'],
            'start_date' => $data['start_date'] ?? null,
            'expire_date' => $data['expire_date'] ?? null,
            'min_purchase' => $data['min_purchase'] ?? 0,
            'max_discount' => $data['max_discount'] ?? 0,
            'discount' => $data['discount'] ?? 0,
            'discount_type' => $data['discount_type'] ?? 'percent',
            'coupon_type' => $data['coupon_type'] ?? 'default',
            'limit' => $data['limit'] ?? null,
            'status' => $request->boolean('status', true),
            'data' => $data['data'] ?? '""',
            'total_uses' => 0,
            'module_id' => method_exists(storeConfigHelper::class, 'moduleId') && storeConfigHelper::moduleId()
                ? storeConfigHelper::moduleId()
                : 1,
            'created_by' => 'vendor',
            'customer_id' => is_array($request->customer_id)
                ? json_encode($request->customer_id)
                : ($request->customer_id ?: '["all"]'),
            'slug' => $data['slug'] ?? \Illuminate\Support\Str::slug($data['title'] . '-' . $data['code']),
            'store_id' => method_exists(storeConfigHelper::class, 'storeId')
                ? storeConfigHelper::storeId()
                : null,
        ];

        EcommerceCoupon::create($this->onlyExistingColumns('coupons', $payload));

        return response()->json([
            'ok' => true,
            'message' => 'Coupon saved successfully.',
        ]);
    }

    public function couponUpdate(Request $request, EcommerceCoupon $coupon)
    {
        $this->ensureOwnCoupon($coupon);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('coupons', 'code')->ignore($coupon->id),
            ],

            'start_date' => ['nullable', 'date'],
            'expire_date' => ['nullable', 'date', 'after_or_equal:start_date'],

            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['required', 'numeric', 'min:0'],

            'discount_type' => ['required', Rule::in(['percent', 'percentage', 'flat', 'amount'])],
            'coupon_type' => ['nullable', 'string', 'max:255'],

            'limit' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'boolean'],

            'data' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable'],
            'slug' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'title' => $data['title'],
            'code' => $data['code'],
            'start_date' => $data['start_date'] ?? null,
            'expire_date' => $data['expire_date'] ?? null,
            'min_purchase' => $data['min_purchase'] ?? 0,
            'max_discount' => $data['max_discount'] ?? 0,
            'discount' => $data['discount'] ?? 0,
            'discount_type' => $data['discount_type'] ?? 'percent',
            'coupon_type' => $data['coupon_type'] ?? 'default',
            'limit' => $data['limit'] ?? null,
            'status' => $request->boolean('status'),
            'data' => $data['data'] ?? $coupon->data,
            'customer_id' => is_array($request->customer_id)
                ? json_encode($request->customer_id)
                : ($request->customer_id ?: ($coupon->customer_id ?: '["all"]')),
            'slug' => $data['slug'] ?? \Illuminate\Support\Str::slug($data['title'] . '-' . $data['code']),
            'store_id' => method_exists(storeConfigHelper::class, 'storeId')
                ? storeConfigHelper::storeId()
                : $coupon->store_id,
            'module_id' => method_exists(storeConfigHelper::class, 'moduleId') && storeConfigHelper::moduleId()
                ? storeConfigHelper::moduleId()
                : $coupon->module_id,
        ];

        $coupon->update($this->onlyExistingColumns('coupons', $payload));

        return response()->json([
            'ok' => true,
            'message' => 'Coupon updated successfully.',
        ]);
    }

    public function couponDestroy(EcommerceCoupon $coupon)
    {
        $this->ensureOwnCoupon($coupon);
        $coupon->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Coupon deleted successfully.',
        ]);
    }

    private function ensureOwnCoupon(EcommerceCoupon $coupon): void
    {
        abort_unless(
            (int) $coupon->store_id === (int) storeConfigHelper::storeId(),
            404
        );
    }

    public function banners()
    {
        return view('store-panel::ecommerce.banners.index');
    }

    public function bannerFetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');

        $items = EcommerceBanner::query()
            ->when($q, function ($query) use ($q) {
                $query->where(function ($where) use ($q) {
                    $where->where('title', 'like', "%{$q}%")
                        ->orWhere('subtitle', 'like', "%{$q}%")
                        ->orWhere('position', 'like', "%{$q}%");
                });
            })
            ->when($status !== null && $status !== '', fn ($query) => $query->where('is_active', (int) $status))
            ->orderBy('position')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q, 'status' => $status]);

        return $this->ajaxRows('ecommerce.banners.partials.rows', $items);
    }

    public function bannerStore(Request $request)
    {
        $data = $this->validateBanner($request, true);
        $data['image_path'] = $request->file('image')->store('ecommerce/banners', 'public');
        unset($data['image']);

        EcommerceBanner::create($data);

        return response()->json([
            'ok' => true,
            'message' => 'Banner created successfully.',
        ], 201);
    }

    public function bannerUpdate(Request $request, EcommerceBanner $banner)
    {
        $data = $this->validateBanner($request, false);

        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('ecommerce/banners', 'public');

            if ($banner->image_path) {
                Storage::disk('public')->delete($banner->image_path);
            }

            $data['image_path'] = $newPath;
        }

        unset($data['image']);
        $banner->update($data);

        return response()->json([
            'ok' => true,
            'message' => 'Banner updated successfully.',
        ]);
    }

    public function bannerDestroy(EcommerceBanner $banner)
    {
        if ($banner->image_path) {
            Storage::disk('public')->delete($banner->image_path);
        }

        $banner->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Banner deleted successfully.',
        ]);
    }

    private function validateBanner(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'link_url' => ['nullable', 'url', 'max:500'],
            'position' => ['required', Rule::in(['homepage_top', 'homepage_middle', 'homepage_bottom', 'category'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $data['sort_order'] = (int) $request->input('sort_order', 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function productBaseQuery(?string $q = null)
    {
        $query = Product::query()
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->when(method_exists(storeConfigHelper::class, 'storeId') && storeConfigHelper::storeId(), fn($qr) => $qr->where('items.store_id', storeConfigHelper::storeId()))
            ->where(function ($qr) {
                $qr->where('items.status', 1)->orWhere('items.status', 'active');
            })
            ->select('items.*', 'categories.name as category_name');

        if (Schema::hasColumn('items', 'is_approved')) {
            $query->where(function ($qr) {
                $qr->whereNull('items.is_approved')->orWhere('items.is_approved', 1);
            });
        }

        if ($q) {
            $query->where(function ($w) use ($q) {
                foreach (['name', 'sku', 'barcode', 'product_code', 'slug', 'brand'] as $col) {
                    if (Schema::hasColumn('items', $col)) {
                        $w->orWhere("items.$col", 'like', "%{$q}%");
                    }
                }
            });
        }

        return $query;
    }

    private function decorateProduct($p): array|object
    {
        $price = Schema::hasColumn('items', 'price') ? (float) ($p->price ?? 0) : (float) ($p->sell_price ?? 0);
        $stock = $this->currentProductStock($p);

        if (request()->expectsJson() || request()->is('*/search-products')) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku ?? null,
                'barcode' => $p->barcode ?? null,
                'product_code' => $p->product_code ?? null,
                'brand' => $p->brand ?? null,
                'category_id' => $p->category_id ?? null,
                'category_name' => $p->category_name ?? null,
                'price' => $price,
                'buy_price' => (float) ($p->buy_price ?? 0),
                'stock' => $stock,
                'unit' => $p->unit ?? 'pcs',
                'track_stock' => (bool) ($p->track_stock ?? true),
                'image_url' => $this->productImageUrl($p),
            ];
        }

        $p->sell_price = $price;
        $p->stock_qty = $stock;
        $p->image_path = $this->productImageUrl($p);
        return $p;
    }

    private function currentProductStock($product): float
    {
        return max(0, (float) ($product->stock ?? 0));
    }

    private function productImageUrl($product): ?string
    {
        $image = $product->image ?? ($product->image_path ?? null);

        if (! $image && !empty($product->images)) {
            $decoded = is_array($product->images) ? $product->images : json_decode($product->images, true);
            if (is_array($decoded) && isset($decoded[0]['img'])) {
                $image = $decoded[0]['img'];
            }
        }

        if (! $image) {
            return null;
        }

        $image = ltrim((string) $image, '/');

        if (Str::startsWith($image, ['http://', 'https://'])) {
            return $image;
        }

        if (Str::contains($image, '/')) {
            return asset($image);
        }

        return asset('products/' . $image);
    }

    private function userPayload(User $user): array
    {
        $name = trim((string) ($user->name ?: trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? ''))));
        $name = $name !== '' ? $name : 'User #' . $user->id;
        $points = $this->userPointBalance((int) $user->id);

        return [
            'id' => $user->id,
            'name' => $name,
            'display_name' => $name,
            'code' => $user->code ?? null,
            'phone' => $user->phone,
            'email' => $user->email,
            'address' => $user->address,
            'city' => $user->city ?? null,
            'area' => $user->area ?? null,
            'point_balance' => $points,
            'point_value' => round($points / self::POINT_RATE, 2),
            'point_rate' => self::POINT_RATE,
        ];
    }

    private function userPointBalance(int $userId): float
    {
        if (Schema::hasTable('loyalty_point_transactions')) {
            $latest = DB::table('loyalty_point_transactions')
                ->where('user_id', $userId)
                ->when(Schema::hasColumn('loyalty_point_transactions', 'status'), fn($q) => $q->where('status', 1))
                ->orderByDesc('id')
                ->value('balance');

            if ($latest !== null) {
                return max(0, (float) $latest);
            }

            $credit = (float) DB::table('loyalty_point_transactions')->where('user_id', $userId)->sum('credit');
            $debit = (float) DB::table('loyalty_point_transactions')->where('user_id', $userId)->sum('debit');
            return max(0, $credit - $debit);
        }

        return Schema::hasColumn('users', 'loyalty_point') ? (float) User::forCurrentStore()->whereKey($userId)->value('loyalty_point') : 0;
    }

    private function ajaxRows(string $view, $items)
    {
        $viewName = str_contains($view, '::') ? $view : 'store-panel::' . ltrim($view, '.');
        $paginationView = 'store-panel::components.pagination';

        return response()->json([
            'ok' => true,
            'rows_html' => view($viewName, compact('items'))->render(),
            'pagination_html' => view()->exists($paginationView)
                ? view($paginationView, compact('items'))->render()
                : $items->links()->toHtml(),
            'total' => method_exists($items, 'total') ? $items->total() : $items->count(),
        ]);
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (! Schema::hasTable($table)) {
            return $data;
        }

        return collect($data)
            ->filter(fn($value, $key) => Schema::hasColumn($table, $key))
            ->all();
    }
}
