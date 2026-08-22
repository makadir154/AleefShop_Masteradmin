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
        $stats = [
            'orders' => EcommerceOrder::count(),
            'pending' => EcommerceOrder::where('order_status', 'pending')->count(),
            'products' => Product::count(),
            'sales' => EcommerceOrder::whereNotIn('order_status', ['canceled', 'cancelled', 'returned'])->sum('order_amount'),
            'due' => EcommerceOrder::whereNotIn('order_status', ['canceled', 'cancelled', 'returned'])
                ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN 0 ELSE GREATEST(order_amount - COALESCE(partially_paid_amount, 0), 0) END), 0) as aggregate")
                ->value('aggregate'),
        ];

        $recentOrders = EcommerceOrder::latest('id')->limit(8)->get();

        $lowStock = Product::query()
            ->when(Schema::hasColumn('items', 'track_stock'), fn($q) => $q->where('track_stock', 1))
            ->when(Schema::hasColumn('items', 'min_stock'), fn($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->orderBy('stock')
            ->limit(8)
            ->get();

        return view('store-panel::ecommerce.dashboard', compact('stats', 'recentOrders', 'lowStock'));
    }

    public function categories()
    {
        return redirect()->route('store-panel.categories.index');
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
        return redirect()->route('store-panel.products.index');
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

    public function orders()
    {
        return view('store-panel::ecommerce.orders.index');
    }

    public function orderFetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');

        $items = EcommerceOrder::query()
            ->when($status, fn($qr) => $qr->where('order_status', $status))
            ->when($q, fn($qr) => $qr->where(function ($w) use ($q) {
                $w->where('order_no', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%");
            }))
            ->latest('id')
            ->paginate(10)
            ->appends(['q' => $q, 'status' => $status]);

        return $this->ajaxRows('ecommerce.orders.partials.rows', $items);
    }

    public function orderCreate()
    {
        $storeProductCategories = Product::query()
            ->whereNotNull('items.category_id')
            ->where(function ($query) {
                $query->where('items.status', 1)->orWhere('items.status', 'active');
            })
            ->when(Schema::hasColumn('items', 'is_approved'), function ($query) {
                $query->where(function ($approved) {
                    $approved->whereNull('items.is_approved')->orWhere('items.is_approved', 1);
                });
            })
            ->select('items.category_id')
            ->distinct();

        return view('store-panel::ecommerce.orders.create', [
            'categories' => Category::query()
                ->where('status', 1)
                ->whereIn('id', $storeProductCategories)
                ->orderBy('name')
                ->get(['id', 'name']),
            'pointRate' => self::POINT_RATE,
        ]);
    }

    public function productSearch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');

        $items = $this->productBaseQuery($q)
            ->when($categoryId, fn($qr) => $qr->where('items.category_id', $categoryId))
            ->orderByRaw('CASE WHEN COALESCE(items.stock, 0) > 0 THEN 0 ELSE 1 END')
            ->orderBy('items.name')
            ->limit(36)
            ->get()
            ->map(fn($p) => $this->decorateProduct($p))
            ->values();

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function customerSearch(Request $request)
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
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'f_name', 'l_name', 'phone', 'email', 'code', 'address', 'city', 'area'])
            ->map(fn($u) => $this->userPayload($u))
            ->values();

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function orderStore(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', User::existsRuleForCurrentStore()],
            'customer_name' => ['required', 'string', 'max:180'],
            'customer_phone' => ['required', 'string', 'max:60'],
            'customer_email' => ['nullable', 'email', 'max:180'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'shipping_city' => ['nullable', 'string', 'max:120'],
            'shipping_area' => ['nullable', 'string', 'max:120'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'vat' => ['nullable', 'numeric', 'min:0'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'point_redeemed' => ['nullable', 'numeric', 'min:0'],
            'point_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'transaction_no' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['nullable', 'string'],
            'order_channel' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('items', 'id')->where(fn ($q) => $q->where('store_id', (int) storeConfigHelper::storeId()))],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($data) {
            $rows = [];
            $subtotal = 0;

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $qty = (float) $item['qty'];
                $unitPrice = (float) $item['unit_price'];
                $itemDiscount = round((float) ($item['discount'] ?? 0), 2);
                $lineTotal = round(max(0, ($qty * $unitPrice) - $itemDiscount), 2);

                if ((int) ($product->track_stock ?? 1) === 1 && $this->currentProductStock($product) < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name}. Available: " . $this->currentProductStock($product),
                    ]);
                }

                $subtotal += $lineTotal;
                $rows[] = compact('product', 'qty', 'unitPrice', 'itemDiscount', 'lineTotal');
            }

            $subtotal = round($subtotal, 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $vat = round((float) ($data['vat'] ?? 0), 2);
            $shipping = round((float) ($data['shipping_charge'] ?? 0), 2);
            $totalBeforePoints = max(0, round($subtotal - $discount + $vat + $shipping, 2));

            $requestedPoints = floor((float) ($data['point_redeemed'] ?? 0));
            $pointDiscount = 0;
            $pointBalanceAfter = null;

            if ($requestedPoints > 0) {
                if (empty($data['customer_id'])) {
                    throw ValidationException::withMessages(['customer_id' => 'Select user/customer before using point wallet.']);
                }

                $pointBalanceBefore = $this->userPointBalance((int) $data['customer_id']);
                $maxPointsByTotal = floor($totalBeforePoints * self::POINT_RATE);
                $usedPoints = min($requestedPoints, $pointBalanceBefore, $maxPointsByTotal);

                if ($usedPoints <= 0) {
                    throw ValidationException::withMessages(['point_redeemed' => 'User does not have enough points.']);
                }

                $requestedPoints = $usedPoints;
                $pointDiscount = round($requestedPoints / self::POINT_RATE, 2);
                $pointBalanceAfter = round($pointBalanceBefore - $requestedPoints, 3);
            }

            // Points are a payment tender, not a price reduction. Keeping the
            // invoice total intact makes POS/accounting revenue and tender balancing stable.
            $total = max(0, round($totalBeforePoints, 2));
            $cashPaid = min(round((float) ($data['paid_amount'] ?? 0), 2), $total);
            $paid = min($total, round($cashPaid + $pointDiscount, 2));
            $due = max(0, round($total - $paid, 2));

            $orderNo = $this->nextOrderNo();
            $orderDate = now()->toDateString();
            $orderTime = now()->format('H:i:s');

            $orderPayload = [
                'order_no' => $orderNo,
                'order_date' => $orderDate,
                'order_time' => $orderTime,
                'order_source' => $data['order_channel'] ?? 'admin',
                'user_id' => $data['customer_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'shipping_city' => $data['shipping_city'] ?? null,
                'shipping_area' => $data['shipping_area'] ?? null,
                'subtotal' => $subtotal,
                'store_discount_amount' => $discount,
                'total_tax_amount' => $vat,
                'delivery_charge' => $shipping,
                'point_redeemed' => $requestedPoints,
                'point_discount_amount' => $pointDiscount,
                'point_exchange_rate' => self::POINT_RATE,
                'order_amount' => $total,
                'partially_paid_amount' => $paid,
                'payment_method' => $cashPaid > 0 ? ($data['payment_method'] ?? 'cash') : ($requestedPoints > 0 ? 'point_wallet' : ($data['payment_method'] ?? 'cod')),
                'transaction_reference' => $data['transaction_no'] ?? null,
                'payment_status' => $due <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                'order_status' => 'pending',
                'delivery_status' => 'pending',
                'admin_note' => $data['admin_note'] ?? null,
                'order_note' => $data['admin_note'] ?? null,
                'order_type' => 'delivery',
                'currency_code' => storeConfigHelper::currencyCode(),
                'exchange_rate' => 1,
                'module_id' => storeConfigHelper::moduleId(),
                'zone_id' => storeConfigHelper::zoneId(),
                'schedule_at' => now(),
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'store_id' => method_exists(storeConfigHelper::class, 'storeId') ? storeConfigHelper::storeId() : null,
            ];

            $order = EcommerceOrder::create($this->onlyExistingColumns('orders', $orderPayload));

            foreach ($rows as $row) {
                $product = $row['product'];
                $itemPayload = [
                    'order_id' => $order->id,
                    'item_id' => $product->id,
                    'item_details' => json_encode([
                        'id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku ?? null,
                        'barcode' => $product->barcode ?? null,
                        'product_code' => $product->product_code ?? null,
                    ]),
                    'quantity' => $row['qty'],
                    'price' => $row['unitPrice'],
                    'discount_on_item' => $row['itemDiscount'],
                    'discount_type' => 'amount',
                    'tax_amount' => 0,
                    'variation' => json_encode([]),
                    'add_ons' => json_encode([]),
                    'total_add_on_price' => 0,
                ];

                EcommerceOrderItem::create($this->onlyExistingColumns('order_details', $itemPayload));

                if ((int) ($product->track_stock ?? 1) === 1) {
                    $storeId = (int) storeConfigHelper::storeId();
                    $warehouseId = InventoryService::defaultWarehouseIdForStore($storeId, storeConfigHelper::vendorId());
                    InventoryService::move([
                        'store_id' => $storeId,
                        'warehouse_id' => $warehouseId,
                        'product_id' => (int) $product->id,
                        'product_unit_id' => $product->unit_id,
                        'movement_type' => 'sale',
                        'qty' => (float) $row['qty'],
                        'source' => 'order',
                        'source_id' => (int) $order->id,
                        'reference_type' => 'orders',
                        'reference_id' => (int) $order->id,
                        'note' => 'E-commerce order stock out ' . $order->order_no,
                    ]);
                }
            }

            if ($cashPaid > 0) {
                EcommerceOrderPayment::create($this->onlyExistingColumns('order_payments', [
                    'order_id' => $order->id,
                    'payment_method' => $orderPayload['payment_method'],
                    'amount' => $cashPaid,
                    'transaction_ref' => $data['transaction_no'] ?? null,
                    'currency_code' => storeConfigHelper::currencyCode(),
                    'exchange_rate' => 1,
                    'original_amount' => $cashPaid,
                    'payment_status' => 'paid',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            if ($requestedPoints > 0) {
                $this->debitUserPoints((int) $data['customer_id'], $requestedPoints, $pointBalanceAfter, $order, $pointDiscount);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Order saved successfully.',
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'print_url' => route('store-panel.ecommerce.orders.print', $order),
            ]);
        });
    }

    public function orderShow(EcommerceOrder $order)
    {
        $order->load(['items', 'payments']);
        $customer = $this->findOrderUser($order);
        $deliveryMen = $this->deliveryMen();

        return view('store-panel::ecommerce.orders.show', compact('order', 'customer', 'deliveryMen'));
    }

    public function orderPrint(EcommerceOrder $order)
    {
        $order->load(['items', 'payments']);
        $customer = $this->findOrderUser($order);
        $store = method_exists(storeConfigHelper::class, 'store') ? storeConfigHelper::store() : null;

        return view('store-panel::ecommerce.orders.print', compact('order', 'customer', 'store'));
    }

    public function orderStatus(Request $request, EcommerceOrder $order)
    {
        $data = $request->validate([
            'order_status' => ['nullable', Rule::in(['pending', 'confirmed', 'processing', 'packed', 'shipped', 'delivered', 'canceled', 'cancelled', 'returned'])],
            'delivery_status' => ['nullable', Rule::in(['pending', 'ready', 'shipped', 'delivered', 'failed', 'returned'])],
            'admin_note' => ['nullable', 'string'],
        ]);

        $payload = array_filter([
            'order_status' => $data['order_status'] ?? null,
            'delivery_status' => $data['delivery_status'] ?? null,
            'admin_note' => $data['admin_note'] ?? null,
            'order_note' => $data['admin_note'] ?? null,
        ], fn($v) => $v !== null);

        if (($payload['order_status'] ?? null) === 'cancelled') {
            $payload['order_status'] = 'canceled';
        }
        $order->update($this->onlyExistingColumns('orders', $payload));

        return response()->json(['ok' => true, 'message' => 'Order status updated.']);
    }

    public function orderPayment(Request $request, EcommerceOrder $order)
    {
        $data = $request->validate([
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'transaction_no' => ['nullable', 'string', 'max:120'],
            'point_redeemed' => ['nullable', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($data, $order) {
            $remainingBefore = max(0, (float) $order->due_amount);
            $cashPaid = min(round((float) ($data['paid_amount'] ?? 0), 2), $remainingBefore);
            $requestedPoints = floor((float) ($data['point_redeemed'] ?? 0));
            $pointDiscount = 0;
            $pointBalanceAfter = null;
            $customerId = (int) ($order->customer_id ?? $order->user_id ?? 0);

            if ($requestedPoints > 0) {
                if (! $customerId) {
                    throw ValidationException::withMessages(['customer_id' => 'This order has no user/customer for point payment.']);
                }

                $pointBalanceBefore = $this->userPointBalance($customerId);
                $maxPointsByDue = floor(max(0, $remainingBefore - $cashPaid) * self::POINT_RATE);
                $usedPoints = min($requestedPoints, $pointBalanceBefore, $maxPointsByDue);

                if ($usedPoints <= 0) {
                    throw ValidationException::withMessages(['point_redeemed' => 'User does not have enough usable points.']);
                }

                $requestedPoints = $usedPoints;
                $pointDiscount = round($requestedPoints / self::POINT_RATE, 2);
                $pointBalanceAfter = round($pointBalanceBefore - $requestedPoints, 3);
            }

            $newPaid = min((float) $order->total, (float) $order->paid_amount + $cashPaid + $pointDiscount);
            $newDue = max(0, (float) $order->total - $newPaid);

            $order->update($this->onlyExistingColumns('orders', [
                'partially_paid_amount' => $newPaid,
                'payment_method' => $cashPaid > 0 ? ($data['payment_method'] ?? $order->payment_method) : ($pointDiscount > 0 ? 'point_wallet' : $order->payment_method),
                'transaction_reference' => $data['transaction_no'] ?? $order->transaction_no,
                'payment_status' => $newDue <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid'),
                'point_redeemed' => (float) ($order->point_redeemed ?? 0) + $requestedPoints,
                'point_discount_amount' => (float) ($order->point_discount_amount ?? 0) + $pointDiscount,
            ]));

            if ($cashPaid > 0) {
                EcommerceOrderPayment::create($this->onlyExistingColumns('order_payments', [
                    'order_id' => $order->id,
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'amount' => $cashPaid,
                    'transaction_ref' => $data['transaction_no'] ?? null,
                    'currency_code' => storeConfigHelper::currencyCode(),
                    'exchange_rate' => 1,
                    'original_amount' => $cashPaid,
                    'payment_status' => 'paid',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            if ($requestedPoints > 0) {
                $this->debitUserPoints($customerId, $requestedPoints, $pointBalanceAfter, $order, $pointDiscount);
            }

            return response()->json(['ok' => true, 'message' => 'Payment updated successfully.']);
        });
    }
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

    public function assignDeliveryMan(Request $request, EcommerceOrder $order)
    {
        $data = $request->validate([
            'delivery_man_id' => ['nullable', 'exists:delivery_men,id'],
            'delivery_status' => ['nullable', Rule::in(['pending', 'ready', 'shipped', 'delivered', 'failed', 'returned'])],
            'tracking_no' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->assignDelivery($order, $data);

        return response()->json(['ok' => true, 'message' => 'Delivery man assigned successfully.']);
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

    private function debitUserPoints(int $userId, float $points, ?float $balanceAfter, EcommerceOrder $order, float $pointDiscount): void
    {
        if (Schema::hasTable('loyalty_point_transactions')) {
            DB::table('loyalty_point_transactions')->insert($this->onlyExistingColumns('loyalty_point_transactions', [
                'user_id' => $userId,
                'transaction_id' => (string) Str::uuid(),
                'credit' => 0,
                'debit' => $points,
                'balance' => $balanceAfter ?? max(0, $this->userPointBalance($userId) - $points),
                'reference' => $order->order_no,
                'transaction_type' => 'point_to_wallet',
                'currency_code' => storeConfigHelper::currencyCode(),
                'exchange_rate' => 1,
                'payload' => json_encode([
                    'order_id' => $order->id,
                    'order_no' => $order->order_no,
                    'point_discount_amount' => $pointDiscount,
                    'rate' => self::POINT_RATE,
                ]),
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        if (Schema::hasColumn('users', 'loyalty_point')) {
            User::forCurrentStore()->whereKey($userId)->update(['loyalty_point' => $balanceAfter ?? max(0, $this->userPointBalance($userId) - $points)]);
        }
    }

    private function findOrderUser(EcommerceOrder $order): ?User
    {
        $id = $order->customer_id ?? $order->user_id ?? null;
        return $id ? User::forCurrentStore()->find($id) : null;
    }

    private function deliveryMen()
    {
        if (! class_exists(DeliveryMan::class) || ! Schema::hasTable('delivery_men')) {
            return collect();
        }

        $storeId = method_exists(storeConfigHelper::class, 'storeId') ? storeConfigHelper::storeId() : null;
        $zoneId = method_exists(storeConfigHelper::class, 'zoneId') ? storeConfigHelper::zoneId() : null;

        return DeliveryMan::query()
            ->when($storeId, fn($q) => $q->where(function ($w) use ($storeId) {
                $w->where('store_id', $storeId)->orWhereNull('store_id');
            }))
            ->when(!$storeId && $zoneId, fn($q) => $q->where(function ($w) use ($zoneId) {
                $w->where('zone_id', $zoneId)->orWhereNull('zone_id');
            }))
            ->where('status', 1)
            ->orderBy('f_name')
            ->get();
    }

    private function assignDelivery(EcommerceOrder $order, array $data): void
    {
        $payload = [
            'delivery_man_id' => $data['delivery_man_id'] ?? null,
            'delivery_status' => $data['delivery_status'] ?? 'shipped',
            'tracking_no' => $data['tracking_no'] ?? null,
            'delivery_note' => $data['note'] ?? null,
            'assigned_delivery_man_id' => $data['delivery_man_id'] ?? null,
            'delivery_assigned_at' => now(),
        ];

        $order->update($this->onlyExistingColumns('orders', $payload));

        if (Schema::hasTable('ecommerce_shipments') && Schema::hasColumn('ecommerce_shipments', 'order_id')) {
            $shipment = EcommerceShipment::firstOrNew(['order_id' => $order->id]);
            $shipmentData = $this->onlyExistingColumns('ecommerce_shipments', [
                'store_id' => $order->store_id,
                'ecommerce_order_id' => $order->id,
                'order_id' => $order->id,
                'shipment_no' => $shipment->shipment_no ?: StoreDocumentNumberService::next(
                    channel: 'SHP',
                    targetTable: 'ecommerce_shipments',
                    targetColumn: 'shipment_no',
                    storeId: (int) $order->store_id
                ),
                'delivery_man_id' => $data['delivery_man_id'] ?? null,
                'tracking_no' => $data['tracking_no'] ?? null,
                'status' => $data['delivery_status'] ?? 'shipped',
                'delivery_status' => $data['delivery_status'] ?? 'shipped',
                'note' => $data['note'] ?? null,
                'assigned_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'assigned_at' => now(),
            ]);

            $shipment->fill($shipmentData)->save();
        }
    }

    private function nextOrderNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'EC', targetTable: 'orders', targetColumn: 'order_no', storeId: storeConfigHelper::storeId()
        );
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
