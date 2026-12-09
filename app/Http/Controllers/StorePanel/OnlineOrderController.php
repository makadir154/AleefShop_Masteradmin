<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\Order;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\User;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\LoyaltyPointService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class OnlineOrderController extends Controller
{
    public function index()
    {
        return view('store-panel::online_orders.index', $this->pageContext());
    }

    public function fetch(Request $request)
    {
        try {
            $storeId = $this->currentStoreId();
            $moduleId = (int) (storeConfigHelper::moduleId() ?: 0);
            $moduleType = $this->moduleType();
            $q = trim((string) $request->get('q', ''));
            $status = trim((string) $request->get('status', ''));
            $conversion = trim((string) $request->get('conversion', 'pending'));
            $perPage = min(100, max(10, (int) $request->get('per_page', 20)));

            $query = Order::withoutGlobalScopes()
                ->with(['customer'])
                ->withCount('details')
                ->where('orders.store_id', $storeId)
                ->where(function ($type) {
                    $type->whereNull('orders.order_type')->orWhere('orders.order_type', '!=', 'parcel');
                });

            if ($moduleId && Schema::hasColumn('orders', 'module_id')) {
                $query->where('orders.module_id', $moduleId);
            }

            $query->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($where) use ($q) {
                    if (ctype_digit($q)) {
                        $where->where('orders.id', (int) $q)
                            ->orWhere('orders.transaction_reference', 'like', "%{$q}%");
                    } else {
                        $where->where('orders.transaction_reference', 'like', "%{$q}%");
                    }
                    $where->orWhereHas('customer', function ($customer) use ($q) {
                        $customer->where('f_name', 'like', "%{$q}%")
                            ->orWhere('l_name', 'like', "%{$q}%")
                            ->orWhere('name', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    });
                });
            })->when($status !== '', fn ($builder) => $builder->where('orders.order_status', $status));

            $this->applyConversionFilter($query, $conversion, $moduleType, $storeId);

            $orders = $query->orderByDesc('orders.id')->paginate($perPage)->appends($request->query());
            $converted = $this->convertedMap($orders->pluck('id')->all(), $moduleType, $storeId);
            $ctx = $this->pageContext();

            return response()->json([
                'ok' => true,
                'rows_html' => view('store-panel::online_orders.partials.rows', array_merge(compact('orders', 'converted'), $ctx))->render(),
                'pagination_html' => $orders->links()->render(),
                'total' => $orders->total(),
            ]);
        } catch (\Throwable $e) {
            Log::error('StorePanel online order fetch failed', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['ok' => false, 'message' => 'Unable to load online orders: ' . $e->getMessage()], 500);
        }
    }

    public function posData($orderId)
    {
        $storeId = $this->currentStoreId();
        $moduleId = (int) (storeConfigHelper::moduleId() ?: 0);
        $moduleType = $this->moduleType();

        // Do not resolve an order globally and then inspect it. Resolve it only
        // inside the active store (and module) so cross-store IDs are never loaded.
        $orderQuery = Order::withoutGlobalScopes()
            ->where('orders.store_id', $storeId);
        if ($moduleId && Schema::hasColumn('orders', 'module_id')) {
            $orderQuery->where('orders.module_id', $moduleId);
        }
        $order = $orderQuery->whereKey((int) $orderId)->firstOrFail();

        if ($this->isConverted((int) $order->id, $moduleType, $storeId)) {
            return response()->json(['ok' => false, 'message' => 'This online order has already been converted.'], 422);
        }

        if (in_array((string) $order->order_status, ['canceled', 'failed', 'returned', 'refund_requested', 'refunded'], true)) {
            return response()->json(['ok' => false, 'message' => 'Canceled, failed or refunded orders cannot be converted.'], 422);
        }

        $order->load(['details', 'customer']);
        $cart = [];
        $unsupported = [];
        $itemDiscount = 0.0;

        foreach ($order->details as $detail) {
            $productId = (int) ($detail->item_id ?? 0);
            if (!$productId && $detail->item_details) {
                $snapshot = json_decode((string) $detail->item_details, true) ?: [];
                $productId = (int) ($snapshot['id'] ?? 0);
            }

            $product = $productId
                ? Product::query()->with('unit:id,unit')
                    ->where('store_id', $storeId)
                    ->when($moduleId, fn ($q) => $q->where('module_id', $moduleId))
                    ->whereKey($productId)->first()
                : null;

            if (!$product) {
                $unsupported[] = $productId ?: ('detail-' . $detail->id);
                continue;
            }

            $qty = max(0.001, (float) $detail->quantity);
            $addonTotal = (float) ($detail->total_add_on_price ?? 0);
            $unitPrice = (float) $detail->price + ($qty > 0 ? ($addonTotal / $qty) : 0);
            $itemDiscount += (float) ($detail->discount_on_item ?? 0) * $qty;

            $variantId = (int) ($detail->product_variant_id ?? 0);
            if (! $variantId && ! empty($detail->variation)) {
                $variation = is_array($detail->variation) ? $detail->variation : (json_decode((string) $detail->variation, true) ?: []);
                $variantId = (int) ($variation['id'] ?? $variation['variant_id'] ?? 0);
            }
            $variant = $variantId ? ProductVariant::query()->where('product_id', $product->id)->find($variantId) : null;

            $cart[] = [
                'product_id' => (int) $product->id,
                'id' => (int) $product->id,
                'variant_id' => $variant?->id,
                'name' => $variant ? ($product->name . ' — ' . $variant->name) : $product->name,
                'product_name' => $product->name,
                'variant_name' => $variant?->name,
                'sku' => $variant?->sku ?: $product->sku,
                'barcode' => $variant?->barcode ?: $product->barcode,
                'product_code' => $product->product_code,
                'price' => round($unitPrice, 2),
                'unit_price' => round($unitPrice, 2),
                'qty' => $qty,
                'quantity' => $qty,
                'stock' => (float) $product->stock,
                'unit_short' => optional($product->unit)->unit ?: 'pc',
                'product_unit_id' => $product->unit_id,
                'expiry_date' => $product->expiry_date,
                'coin' => (float) ($product->coin ?? 0),
            ];
        }

        if ($unsupported) {
            return response()->json([
                'ok' => false,
                'message' => 'Some online-order items are no longer available in this store/module.',
                'unsupported_items' => $unsupported,
            ], 422);
        }
        if (!$cart) {
            return response()->json(['ok' => false, 'message' => 'This online order has no saleable items.'], 422);
        }

        $customer = null;
        if ($order->customer) {
            $u = $order->customer;
            $allowedStore = $u->store_id === null || (int) $u->store_id === $storeId;
            if ($allowedStore) {
                $name = trim(($u->f_name ?? '') . ' ' . ($u->l_name ?? '')) ?: ($u->name ?: 'Customer');
                $pointBalance = LoyaltyPointService::balance((int) $u->id);
                $customer = [
                    'id' => (int) $u->id,
                    'name' => $name,
                    'display_name' => $name,
                    'phone' => $u->phone,
                    'mobile' => $u->phone,
                    'email' => $u->email,
                    'wallet_balance' => (float) ($u->wallet_balance ?? 0),
                    'loyalty_point' => $pointBalance,
                    'point_balance' => $pointBalance,
                    'total_point' => $pointBalance,
                    'point_value' => LoyaltyPointService::pointsToMoney($pointBalance),
                ];
            }
        }

        $discount = $itemDiscount
            + (float) ($order->coupon_discount_amount ?? 0)
            + (float) ($order->store_discount_amount ?? 0)
            + (float) ($order->flash_store_discount_amount ?? 0)
            + (float) ($order->flash_admin_discount_amount ?? 0);

        $cartSubtotal = collect($cart)->sum(fn ($item) => (float) $item['price'] * (float) $item['qty']);
        $vat = (float) ($order->total_tax_amount ?? 0);
        $baseAfterDiscountTax = max(0, $cartSubtotal - $discount + $vat);
        $conversionCharge = max(0, round((float) $order->order_amount - $baseAfterDiscountTax, 2));
        $deliveryAddress = $this->deliveryAddressText($order->delivery_address ?? null);

        return response()->json([
            'ok' => true,
            'target' => $moduleType,
            'order' => [
                'id' => (int) $order->id,
                'status' => $order->order_status,
                'payment_status' => $order->payment_status,
                'payment_method' => $order->payment_method,
                'prepaid_amount' => $order->payment_status === 'paid' ? (float) $order->order_amount : 0.0,
                'order_type' => $order->order_type,
                'restaurant_order_type' => $this->restaurantOrderType((string) $order->order_type),
                'order_amount' => (float) $order->order_amount,
                'delivery_charge' => (float) ($order->delivery_charge ?? 0),
                // The residual preserves all non-item order charges (delivery,
                // additional charges and any other existing fee components).
                'shipping_charge' => $conversionCharge,
                'discount' => round($discount, 2),
                'vat' => $vat,
                'total_tax_amount' => $vat,
                'tax_status' => ($order->tax_status ?? 'excluded') === 'included' ? 'included' : 'excluded',
                'tax_percentage' => (float) ($order->tax_percentage ?? 0),
                'country_tax_revision_id' => $order->country_tax_revision_id ?? null,
                'country_tax_policy_version' => $order->country_tax_policy_version ?? null,
                'currency_code' => strtoupper((string) ($order->currency_code ?: storeConfigHelper::currencyCode())),
                'delivery_address' => $deliveryAddress,
                'note' => trim('Online order #' . $order->id . ($order->order_note ? ' • ' . $order->order_note : '')),
                'customer' => $customer,
                'cart' => $cart,
                'stock_already_reserved' => true,
            ],
        ]);
    }

    public function recent()
    {
        $storeId = $this->currentStoreId();
        $moduleId = (int) (storeConfigHelper::moduleId() ?: 0);
        $moduleType = $this->moduleType();

        $query = Order::withoutGlobalScopes()->with('customer:id,f_name,l_name,name,phone,store_id')
            ->where('orders.store_id', $storeId)
            ->where(function ($type) {
                $type->whereNull('orders.order_type')->orWhere('orders.order_type', '!=', 'parcel');
            })
            ->whereNotIn('orders.order_status', ['canceled', 'failed', 'returned', 'refund_requested', 'refunded']);
        if ($moduleId && Schema::hasColumn('orders', 'module_id')) {
            $query->where('orders.module_id', $moduleId);
        }
        $this->applyConversionFilter($query, 'pending', $moduleType, $storeId);

        $orders = $query->latest('id')->limit(12)->get()->map(function (Order $order) {
            $name = trim(($order->customer?->f_name ?? '') . ' ' . ($order->customer?->l_name ?? '')) ?: ($order->customer?->name ?? 'Guest');
            return [
                'id' => (int) $order->id,
                'customer' => $name,
                'phone' => $order->customer?->phone,
                'amount' => (float) $order->order_amount,
                'status' => $order->order_status,
                'payment_status' => $order->payment_status,
                'created_at' => optional($order->created_at)->format('Y-m-d H:i'),
            ];
        });

        return response()->json(['ok' => true, 'items' => $orders, 'target' => $moduleType]);
    }

    private function pageContext(): array
    {
        $type = $this->moduleType();
        $route = match ($type) {
            'restaurant' => 'store-panel.restaurant.pos.order',
            'pharmacy' => 'store-panel.pharmacy.pos',
            default => 'store-panel.pos.index',
        };
        $label = match ($type) {
            'restaurant' => 'Restaurant POS',
            'pharmacy' => 'Pharmacy POS',
            default => 'POS',
        };
        return ['moduleType' => $type, 'targetPosRoute' => $route, 'targetPosLabel' => $label];
    }

    private function moduleType(): string
    {
        return strtolower((string) (storeConfigHelper::moduleType() ?: 'grocery'));
    }

    private function applyConversionFilter($query, string $conversion, string $moduleType, int $storeId): void
    {
        // Conversion checks must be tenant-scoped too. A conversion row from
        // another store must never hide or mark this store's online order.
        if ($moduleType === 'restaurant' && Schema::hasTable('restaurant_orders') && Schema::hasColumn('restaurant_orders', 'online_order_id')) {
            if ($conversion === 'pending') {
                $query->whereNotExists(fn ($sub) => $sub->selectRaw('1')->from('restaurant_orders')
                    ->whereColumn('restaurant_orders.online_order_id', 'orders.id')
                    ->where('restaurant_orders.store_id', $storeId));
            } elseif ($conversion === 'converted') {
                $query->whereExists(fn ($sub) => $sub->selectRaw('1')->from('restaurant_orders')
                    ->whereColumn('restaurant_orders.online_order_id', 'orders.id')
                    ->where('restaurant_orders.store_id', $storeId));
            }
            return;
        }

        $canTrack = Schema::hasTable('sales') && Schema::hasColumn('sales', 'online_order_id');
        if ($canTrack && $conversion === 'pending') {
            $query->whereNotExists(fn ($sub) => $sub->selectRaw('1')->from('sales')
                ->whereColumn('sales.online_order_id', 'orders.id')
                ->where('sales.store_id', $storeId));
        } elseif ($canTrack && $conversion === 'converted') {
            $query->whereExists(fn ($sub) => $sub->selectRaw('1')->from('sales')
                ->whereColumn('sales.online_order_id', 'orders.id')
                ->where('sales.store_id', $storeId));
        } elseif (!$canTrack && $conversion === 'converted') {
            $query->whereRaw('1=0');
        }
    }

    private function convertedMap(array $ids, string $moduleType, int $storeId)
    {
        if (!$ids) return collect();

        if ($moduleType === 'restaurant' && Schema::hasTable('restaurant_orders') && Schema::hasColumn('restaurant_orders', 'online_order_id')) {
            return RestaurantOrder::withoutGlobalScopes()->where('store_id', $storeId)
                ->whereIn('online_order_id', $ids)
                ->get(['id', 'order_no', 'online_order_id', 'status'])
                ->mapWithKeys(fn ($row) => [(int) $row->online_order_id => [
                    'id' => $row->id,
                    'label' => $row->order_no ?: ('Restaurant #' . $row->id),
                    'url' => route('store-panel.restaurant.pos.order', ['edit' => $row->id]),
                ]]);
        }

        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'online_order_id')) {
            return Sale::withoutGlobalScopes()->where('store_id', $storeId)->whereIn('online_order_id', $ids)
                ->get(['id', 'invoice_no', 'online_order_id'])
                ->mapWithKeys(fn ($row) => [(int) $row->online_order_id => [
                    'id' => $row->id,
                    'label' => $row->invoice_no ?: ('Sale #' . $row->id),
                    'url' => $moduleType === 'pharmacy'
                        ? route('store-panel.pharmacy.print', $row->id)
                        : route('store-panel.pos.sale.receipt', $row->id),
                ]]);
        }
        return collect();
    }

    private function isConverted(int $orderId, string $moduleType, int $storeId): bool
    {
        if ($moduleType === 'restaurant' && Schema::hasTable('restaurant_orders') && Schema::hasColumn('restaurant_orders', 'online_order_id')) {
            return RestaurantOrder::withoutGlobalScopes()->where('store_id', $storeId)->where('online_order_id', $orderId)->exists();
        }
        return Schema::hasTable('sales') && Schema::hasColumn('sales', 'online_order_id')
            ? Sale::withoutGlobalScopes()->where('store_id', $storeId)->where('online_order_id', $orderId)->exists()
            : false;
    }

    private function restaurantOrderType(string $orderType): string
    {
        $type = strtolower($orderType);
        if (in_array($type, ['take_away', 'takeaway', 'pickup', 'pick_up'], true)) return 'takeaway';
        return 'online_order';
    }

    private function deliveryAddressText($value): string
    {
        if (is_array($value)) $data = $value;
        else {
            $decoded = json_decode((string) $value, true);
            $data = is_array($decoded) ? $decoded : null;
        }
        if (!$data) return trim((string) $value);
        return trim(implode(', ', array_filter([
            $data['contact_person_name'] ?? null,
            $data['address'] ?? null,
            $data['road'] ?? null,
            $data['house'] ?? null,
            $data['floor'] ?? null,
            $data['city'] ?? null,
        ])));
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();
        abort_if(!$storeId, 403, 'No store assigned to this vendor.');
        return (int) $storeId;
    }
}
