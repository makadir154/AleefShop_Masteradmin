<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\EcommerceCoupon;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceOrderItem;
use App\Models\StorePanel\EcommerceOrderStatusHistory;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\User;
use App\Models\StorePanel\Warehouse;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\EcommerceOrderWorkflowService;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\LoyaltyPointService;
use App\Services\CountryTaxPolicyResolver;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EcommerceOrderController extends Controller
{
    public function __construct(private readonly EcommerceOrderWorkflowService $workflow)
    {
    }

    public function index(Request $request)
    {
        return view('store-panel::ecommerce.orders.index', [
            'deliveryMen' => $this->deliveryMen(),
            'statuses' => EcommerceOrderWorkflowService::ORDER_STATUSES,
            'deliveryStatuses' => EcommerceOrderWorkflowService::DELIVERY_STATUSES,
            'channels' => EcommerceOrder::ecommerce()->select('order_source')->whereNotNull('order_source')->distinct()->orderBy('order_source')->pluck('order_source'),
        ]);
    }

    public function fetch(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'status' => ['nullable', 'string', 'max:60'],
            'payment_status' => ['nullable', 'string', 'max:60'],
            'delivery_status' => ['nullable', 'string', 'max:60'],
            'channel' => ['nullable', 'string', 'max:60'],
            'delivery_man_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        $query = $this->filteredOrders($filters)->with(['deliveryMan', 'assignedDeliveryMan']);
        $perPage = min(100, max(10, (int) ($filters['per_page'] ?? 20)));
        $items = $query->latest('id')->paginate($perPage)->appends($request->query());

        $statsBase = $this->filteredOrders(array_merge($filters, [
            'status' => null,
            'payment_status' => null,
            'delivery_status' => null,
        ]));
        $stats = [
            'total' => (clone $statsBase)->count(),
            'pending' => (clone $statsBase)->where('order_status', 'pending')->count(),
            'processing' => (clone $statsBase)->whereIn('order_status', ['accepted', 'confirmed', 'processing'])->count(),
            'ready' => (clone $statsBase)->whereIn('order_status', ['handover', 'packed'])->count(),
            'out' => (clone $statsBase)->whereIn('order_status', ['picked_up', 'shipped'])->count(),
            'delivered' => (clone $statsBase)->where('order_status', 'delivered')->count(),
            // partially_paid_amount is the reconciled total paid value (cash + point
            // wallet for Store ERP orders). Subtracting point_discount_amount again
            // would understate due balances on point-redemption orders.
            'due' => round((float) (clone $statsBase)->whereNotIn('order_status', ['canceled', 'returned', 'refunded'])
                ->selectRaw("COALESCE(SUM(CASE WHEN payment_status IN ('paid','refunded') THEN 0 ELSE GREATEST(order_amount - COALESCE(partially_paid_amount,0),0) END),0) aggregate")
                ->value('aggregate'), 2),
        ];

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::ecommerce.orders.partials.rows', compact('items'))->render(),
            'pagination_html' => view()->exists('store-panel::components.pagination')
                ? view('store-panel::components.pagination', compact('items'))->render()
                : $items->links()->toHtml(),
            'total' => $items->total(),
            'stats' => $stats,
        ]);
    }

    public function create()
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
            ->select('items.category_id')->distinct();

        return view('store-panel::ecommerce.orders.create', [
            'categories' => Category::query()->where('status', 1)->whereIn('id', $storeProductCategories)->orderBy('name')->get(['id', 'name']),
            'pointRate' => (float) LoyaltyPointService::config()['exchange_rate'],
            'vatProfile' => app(CountryTaxPolicyResolver::class)->effectiveForStore((int) storeConfigHelper::storeId()),
            'paymentAccounts' => $this->paymentAccounts(),
            'activeCoupons' => EcommerceCoupon::query()->forStore((int) storeConfigHelper::storeId())->when(storeConfigHelper::moduleId(), fn ($q) => $q->forModule((int) storeConfigHelper::moduleId()))->validToday()->where('status', 1)->orderBy('title')->get(),
            'canPriceOverride' => $this->canPriceOverride(),
        ]);
    }

    public function productSearch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->integer('category_id') ?: null;
        $storeId = (int) storeConfigHelper::storeId();
        $warehouseId = InventoryService::defaultWarehouseIdForStore($storeId, storeConfigHelper::vendorId());

        $products = Product::query()
            ->with(['variants', 'batches' => function ($query) use ($warehouseId) {
                $query->where('warehouse_id', $warehouseId)
                    ->where('qty', '>', 0)
                    ->where(function ($w) {
                        $w->whereNull('status')->orWhereNotIn('status', ['blocked', 'inactive']);
                    })
                    ->where(function ($w) {
                        $w->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', now()->toDateString());
                    })
                    ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('expiry_date')
                    ->orderBy('id');
            }])
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->where(function ($query) {
                $query->where('status', 1)->orWhere('status', 'active');
            })
            ->when(Schema::hasColumn('items', 'is_approved'), fn ($query) => $query->where(function ($w) {
                $w->whereNull('is_approved')->orWhere('is_approved', 1);
            }))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%")
                        ->orWhere('barcode', 'like', "%{$q}%")
                        ->orWhere('product_code', 'like', "%{$q}%")
                        ->orWhereHas('variants', fn ($variant) => $variant->where('name', 'like', "%{$q}%")
                            ->orWhere('sku', 'like', "%{$q}%")
                            ->orWhere('barcode', 'like', "%{$q}%"));
                });
            })
            ->orderBy('name')->limit(40)->get();

        $items = collect();
        foreach ($products as $product) {
            $variants = $product->variants;
            if ($variants->isNotEmpty()) {
                foreach ($variants as $variant) {
                    if ($q !== '' && ! $this->variantMatches($product, $variant, $q)) {
                        continue;
                    }
                    $items->push($this->productPayload($product, $variant, $warehouseId));
                }
            } else {
                $items->push($this->productPayload($product, null, $warehouseId));
            }
        }

        return response()->json(['ok' => true, 'items' => $items->take(60)->values()]);
    }

    public function customerSearch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $items = User::forCurrentStore()
            ->when($q, fn ($qr) => $qr->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('f_name', 'like', "%{$q}%")
                    ->orWhere('l_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            }))
            ->orderBy('name')->limit(20)->get()
            ->map(fn ($user) => $this->userPayload($user))->values();

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', User::existsRuleForCurrentStore()],
            'customer_name' => ['required', 'string', 'max:180'],
            'customer_phone' => ['required', 'string', 'max:60'],
            'customer_email' => ['nullable', 'email', 'max:180'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'shipping_city' => ['nullable', 'string', 'max:120'],
            'shipping_area' => ['nullable', 'string', 'max:120'],
            'manual_discount' => ['nullable', 'numeric', 'min:0'],
            'manual_discount_reason' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:100'],
            'vat' => ['nullable', 'numeric', 'min:0'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'payment_account_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'point_redeemed' => ['nullable', 'numeric', 'min:0'],
            'transaction_no' => ['nullable', 'string', 'max:120'],
            'payment_idempotency_key' => ['nullable', 'string', 'max:80'],
            'admin_note' => ['nullable', 'string'],
            'order_channel' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('items', 'id')->where(fn ($q) => $q->where('store_id', (int) storeConfigHelper::storeId()))],
            'items.*.product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.product_batch_id' => ['nullable', 'integer', 'exists:product_batches,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.price_override_reason' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($data) {
            $storeId = (int) storeConfigHelper::storeId();
            $warehouseId = InventoryService::defaultWarehouseIdForStore($storeId, storeConfigHelper::vendorId());
            $rows = [];
            $subtotal = 0.0;

            foreach ($data['items'] as $index => $item) {
                $product = Product::query()->with('variants')->whereKey($item['product_id'])->lockForUpdate()->firstOrFail();
                $variantId = ! empty($item['product_variant_id']) ? (int) $item['product_variant_id'] : null;
                $variant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;
                if ($variantId && ! $variant) {
                    throw ValidationException::withMessages(["items.{$index}.product_variant_id" => 'Selected variation does not belong to this product.']);
                }

                $qty = round((float) $item['qty'], 3);
                $defaultPrice = (float) ($variant?->sell_price ?? $product->price ?? $product->sell_price ?? 0);
                $unitPrice = round((float) $item['unit_price'], 2);
                $itemDiscount = round((float) ($item['discount'] ?? 0), 2);
                $override = abs($unitPrice - $defaultPrice) > 0.009 || $itemDiscount > 0.009;
                $overrideReason = trim((string) ($item['price_override_reason'] ?? ''));
                if ($override && ! $this->canPriceOverride()) {
                    throw ValidationException::withMessages(["items.{$index}.unit_price" => 'Your role is not allowed to override product price or item discount.']);
                }
                if ($override && $overrideReason === '') {
                    throw ValidationException::withMessages(["items.{$index}.price_override_reason" => 'Reason is required for price/discount override.']);
                }

                $trackStock = (int) ($product->track_stock ?? 1) === 1;
                $available = $trackStock ? InventoryService::availableQty($warehouseId, $product->id, $variantId) : PHP_FLOAT_MAX;
                if ($trackStock && $available + 0.000001 < $qty) {
                    throw ValidationException::withMessages(["items.{$index}.qty" => "Insufficient stock for {$product->name}. Available: {$available}"]);
                }

                $batch = null;
                if ($trackStock && Schema::hasTable('product_batches')) {
                    $hasBatches = ProductBatch::query()->where('warehouse_id', $warehouseId)->where('product_id', $product->id)
                        ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId))
                        ->when(! $variantId, fn ($q) => $q->whereNull('product_variant_id'))->exists();
                    if ($hasBatches) {
                        if (empty($item['product_batch_id'])) {
                            throw ValidationException::withMessages(["items.{$index}.product_batch_id" => "Select a valid batch for {$product->name}."]);
                        }
                        $batch = ProductBatch::query()->whereKey($item['product_batch_id'])->where('warehouse_id', $warehouseId)
                            ->where('product_id', $product->id)
                            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId))
                            ->when(! $variantId, fn ($q) => $q->whereNull('product_variant_id'))
                            ->lockForUpdate()->first();
                        if (! $batch || in_array((string) $batch->status, ['blocked', 'inactive'], true)
                            || ($batch->expiry_date && $batch->expiry_date->isBefore(now()->startOfDay()))) {
                            throw ValidationException::withMessages(["items.{$index}.product_batch_id" => "Selected batch for {$product->name} is expired, blocked or invalid."]);
                        }
                        if ((float) $batch->qty + 0.000001 < $qty) {
                            throw ValidationException::withMessages(["items.{$index}.qty" => "Batch {$batch->batch_no} has only {$batch->qty} available."]);
                        }
                    }
                }

                $lineTotal = round(max(0, ($qty * $unitPrice) - $itemDiscount), 2);
                $subtotal += $lineTotal;
                $rows[] = compact('product', 'variant', 'variantId', 'batch', 'qty', 'unitPrice', 'itemDiscount', 'lineTotal', 'overrideReason', 'trackStock');
            }

            $subtotal = round($subtotal, 2);
            $manualDiscount = round((float) ($data['manual_discount'] ?? 0), 2);
            $manualReason = trim((string) ($data['manual_discount_reason'] ?? ''));
            if ($manualDiscount > 0) {
                if (! $this->canPriceOverride()) {
                    throw ValidationException::withMessages(['manual_discount' => 'Your role is not allowed to apply manual order discounts.']);
                }
                if ($manualReason === '') {
                    throw ValidationException::withMessages(['manual_discount_reason' => 'Reason is required for a manual order discount.']);
                }
            }

            [$coupon, $couponDiscount] = $this->couponDiscount($data['coupon_code'] ?? null, $subtotal, $data['customer_id'] ?? null);
            // Ignore any VAT amount sent by the browser. The published Country
            // policy and effective Store configuration determine the tax rate,
            // inclusive/exclusive mode, rounding, and final payable amount.
            $shipping = round((float) ($data['shipping_charge'] ?? 0), 2);
            $vatCalculation = app(CountryTaxPolicyResolver::class)->calculateForStore(
                $storeId,
                $subtotal,
                $manualDiscount + $couponDiscount
            );
            $vat = (float) $vatCalculation['vat_amount'];
            $vatType = $vatCalculation['vat_price_mode'] === 'inclusive' ? 'included' : 'excluded';
            $vatPercent = (float) $vatCalculation['vat_rate'];
            $vatRevisionId = $vatCalculation['country_tax_revision_id'] ?? null;
            $vatPolicyVersion = $vatCalculation['country_tax_policy_version'] ?? null;
            $total = max(0, round(
                (float) $vatCalculation['taxable_base']
                + (float) $vatCalculation['vat_addition']
                + $shipping,
                2
            ));

            $requestedPoints = floor((float) ($data['point_redeemed'] ?? 0));
            $pointDiscount = 0.0;
            if ($requestedPoints > 0) {
                if (empty($data['customer_id'])) {
                    throw ValidationException::withMessages(['customer_id' => 'Select a customer before using point wallet.']);
                }
                $balance = LoyaltyPointService::balance((int) $data['customer_id']);
                $requestedPoints = min($requestedPoints, floor($balance), floor(LoyaltyPointService::maxRedeemablePointsForAmount($total)));
                if ($requestedPoints <= 0) {
                    throw ValidationException::withMessages(['point_redeemed' => 'Customer does not have enough usable points.']);
                }
                $pointDiscount = LoyaltyPointService::pointsToMoney($requestedPoints);
            }

            $orderNo = StoreDocumentNumberService::next(channel: 'EC', targetTable: 'orders', targetColumn: 'order_no', storeId: $storeId);
            $order = EcommerceOrder::create($this->onlyExistingColumns('orders', [
                'order_no' => $orderNo,
                'order_date' => now()->toDateString(),
                'order_time' => now()->format('H:i:s'),
                'order_source' => $data['order_channel'] ?? 'admin',
                'user_id' => $data['customer_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'shipping_city' => $data['shipping_city'] ?? null,
                'shipping_area' => $data['shipping_area'] ?? null,
                'delivery_address' => json_encode([
                    'contact_person_name' => $data['customer_name'],
                    'contact_person_number' => $data['customer_phone'],
                    'contact_person_email' => $data['customer_email'] ?? null,
                    'address' => $data['shipping_address'],
                    'city' => $data['shipping_city'] ?? null,
                    'area' => $data['shipping_area'] ?? null,
                ]),
                'is_guest' => empty($data['customer_id']) ? 1 : 0,
                'subtotal' => $subtotal,
                'store_discount_amount' => $manualDiscount,
                'coupon_discount_amount' => $couponDiscount,
                'coupon_code' => $coupon?->code,
                'coupon_created_by' => $coupon ? 'vendor' : null,
                'total_tax_amount' => $vat,
                'tax_status' => $vatType,
                'tax_percentage' => $vatPercent,
                'country_tax_revision_id' => $vatRevisionId,
                'country_tax_policy_version' => $vatPolicyVersion,
                'delivery_charge' => $shipping,
                'point_redeemed' => $requestedPoints,
                'point_discount_amount' => $pointDiscount,
                'point_exchange_rate' => (float) LoyaltyPointService::config()['exchange_rate'],
                'order_amount' => $total,
                'partially_paid_amount' => $pointDiscount,
                'payment_method' => $requestedPoints > 0 ? 'point_wallet' : ($data['payment_method'] ?? 'cod'),
                'transaction_reference' => $data['transaction_no'] ?? null,
                'payment_status' => $pointDiscount >= $total - 0.009 ? 'paid' : ($pointDiscount > 0 ? 'partial' : 'unpaid'),
                'order_status' => 'pending',
                'delivery_status' => 'pending',
                'admin_note' => $data['admin_note'] ?? null,
                'order_note' => $data['admin_note'] ?? null,
                'status_reason' => $manualReason ?: null,
                'order_type' => 'delivery',
                'currency_code' => storeConfigHelper::currencyCode(),
                'exchange_rate' => 1,
                'module_id' => storeConfigHelper::moduleId(),
                'zone_id' => storeConfigHelper::zoneId(),
                'schedule_at' => now(),
                'created_by' => storeConfigHelper::actorId(),
                'store_id' => $storeId,
            ]));

            foreach ($rows as $row) {
                $product = $row['product'];
                $variant = $row['variant'];
                $batch = $row['batch'];
                EcommerceOrderItem::create($this->onlyExistingColumns('order_details', [
                    'order_id' => $order->id,
                    'item_id' => $product->id,
                    'product_variant_id' => $row['variantId'],
                    'product_batch_id' => $batch?->id,
                    'warehouse_id' => $warehouseId,
                    'batch_no' => $batch?->batch_no,
                    'lot_no' => $batch?->lot_no,
                    'mfg_date' => $batch?->mfg_date,
                    'expiry_date' => $batch?->expiry_date,
                    'item_details' => json_encode([
                        'id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'barcode' => $product->barcode,
                        'product_code' => $product->product_code,
                        'variant_id' => $variant?->id,
                        'variant_name' => $variant?->name,
                        'variant_sku' => $variant?->sku,
                        'variant_barcode' => $variant?->barcode,
                        'batch_no' => $batch?->batch_no,
                        'lot_no' => $batch?->lot_no,
                    ]),
                    'quantity' => $row['qty'],
                    'price' => $row['unitPrice'],
                    'discount_on_item' => $row['itemDiscount'],
                    'discount_type' => 'amount',
                    'tax_amount' => 0,
                    'variation' => json_encode($variant ? ['id' => $variant->id, 'name' => $variant->name, 'sku' => $variant->sku, 'barcode' => $variant->barcode] : []),
                    'add_ons' => json_encode([]),
                    'total_add_on_price' => 0,
                    'buy_price' => (float) ($variant?->buy_price ?? $product->buy_price ?? $product->cost_price ?? 0),
                    'buy_total' => round((float) ($variant?->buy_price ?? $product->buy_price ?? $product->cost_price ?? 0) * $row['qty'], 6),
                    'price_override_reason' => $row['overrideReason'] ?: null,
                ]));

                if ($row['trackStock']) {
                    InventoryService::move([
                        'store_id' => $storeId,
                        'warehouse_id' => $warehouseId,
                        'product_id' => (int) $product->id,
                        'product_variant_id' => $row['variantId'],
                        'product_unit_id' => $product->unit_id,
                        'movement_type' => 'sale',
                        'qty' => $row['qty'],
                        'source' => 'ecommerce_order',
                        'source_id' => (int) $order->id,
                        'reference_type' => 'orders',
                        'reference_id' => (int) $order->id,
                        'note' => 'E-commerce order stock out ' . $order->order_no,
                    ]);
                    if ($batch) {
                        $batch->decrement('qty', $row['qty']);
                    }
                }
            }

            if ($coupon) {
                $coupon->increment('total_uses');
            }

            if ($requestedPoints > 0) {
                LoyaltyPointService::debit((int) $data['customer_id'], $requestedPoints, $order->order_no, 'ecommerce_order', [
                    'order_id' => $order->id, 'point_discount_amount' => $pointDiscount,
                ], 'point_to_wallet');
            }

            EcommerceOrderStatusHistory::create([
                'store_id' => $storeId,
                'order_id' => $order->id,
                'event' => 'created',
                'new_order_status' => 'pending',
                'new_delivery_status' => 'pending',
                'new_payment_status' => $order->payment_status,
                'note' => $data['admin_note'] ?? null,
                'actor_id' => storeConfigHelper::actorId(),
                'metadata' => ['manual_discount_reason' => $manualReason ?: null, 'coupon_code' => $coupon?->code],
            ]);

            $paidAmount = round((float) ($data['paid_amount'] ?? 0), 2);
            if ($paidAmount > 0) {
                $this->workflow->recordPayment($order, [
                    'amount' => $paidAmount,
                    'account_id' => (int) ($data['payment_account_id'] ?? 0),
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'transaction_no' => $data['transaction_no'] ?? null,
                    'idempotency_key' => $data['payment_idempotency_key'] ?? ('create-' . Str::uuid()),
                    'note' => 'Initial e-commerce order payment',
                ]);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Order saved successfully.',
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'print_url' => route('store-panel.ecommerce.orders.print', $order),
                'show_url' => route('store-panel.ecommerce.orders.show', $order),
            ]);
        });
    }

    public function show(EcommerceOrder $order)
    {
        $this->assertOrder($order);
        $order->load(['items.variant', 'items.batch', 'payments.account', 'shipment', 'deliveryMan', 'assignedDeliveryMan', 'statusHistories', 'refunds.account']);
        return view('store-panel::ecommerce.orders.show', [
            'order' => $order,
            'customer' => $order->customer_id ? User::forCurrentStore()->find($order->customer_id) : null,
            'deliveryMen' => $this->deliveryMen(),
            'paymentAccounts' => $this->paymentAccounts(),
            'allowedNextStatuses' => $this->workflow->allowedNextStatuses($order),
        ]);
    }

    public function print(EcommerceOrder $order)
    {
        $this->assertOrder($order);
        $order->load(['items.variant', 'items.batch', 'payments.account', 'shipment', 'deliveryMan', 'statusHistories', 'refunds.account']);
        $store = method_exists(storeConfigHelper::class, 'store') ? storeConfigHelper::store() : null;
        return view('store-panel::ecommerce.orders.print', compact('order', 'store'));
    }

    public function status(Request $request, EcommerceOrder $order)
    {
        $this->assertOrder($order);
        $data = $request->validate([
            'order_status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'delivery_man_id' => ['nullable', 'integer'],
            'tracking_no' => ['nullable', 'string', 'max:160'],
            'refund_account_id' => ['nullable', 'integer'],
            'refund_method' => ['nullable', 'string', 'max:80'],
            'refund_reference' => ['nullable', 'string', 'max:160'],
            'cod_account_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'transaction_no' => ['nullable', 'string', 'max:160'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        $updated = $this->workflow->transition($order, $data['order_status'], $data);
        return response()->json([
            'ok' => true,
            'message' => 'Order status updated to ' . $updated->display_order_status . '.',
            'reload' => true,
        ]);
    }

    public function note(Request $request, EcommerceOrder $order)
    {
        $this->assertOrder($order);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        $this->workflow->addNote($order, $data['note']);
        return response()->json(['ok' => true, 'message' => 'Order note added to the timeline.', 'reload' => true]);
    }

    public function payment(Request $request, EcommerceOrder $order)
    {
        $this->assertOrder($order);
        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'gt:0'],
            'account_id' => ['required', 'integer'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'transaction_no' => ['nullable', 'string', 'max:160'],
            'idempotency_key' => ['required', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->workflow->recordPayment($order, [
            'amount' => $data['paid_amount'],
            'account_id' => $data['account_id'],
            'payment_method' => $data['payment_method'] ?? 'cash',
            'transaction_no' => $data['transaction_no'] ?? null,
            'idempotency_key' => $data['idempotency_key'],
            'note' => $data['note'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Payment recorded successfully.',
            'paid_amount' => $updated->paid_amount,
            'due_amount' => $updated->due_amount,
            'payment_status' => $updated->payment_status,
            'reload' => true,
        ]);
    }

    public function assignDeliveryMan(Request $request, EcommerceOrder $order)
    {
        $this->assertOrder($order);
        $data = $request->validate([
            'delivery_man_id' => ['nullable', 'integer'],
            'delivery_status' => ['nullable', 'string', 'max:60'],
            'tracking_no' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $deliveryStatus = EcommerceOrderWorkflowService::normalizeDeliveryStatus($data['delivery_status'] ?? 'assigned');
        $updated = $this->workflow->syncShipmentStatus($order, $deliveryStatus, $data);
        return response()->json(['ok' => true, 'message' => 'Delivery assignment saved.', 'order' => $updated]);
    }

    private function filteredOrders(array $filters)
    {
        $q = trim((string) ($filters['q'] ?? ''));
        return EcommerceOrder::query()->ecommerce()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%")
                        ->orWhere('customer_email', 'like', "%{$q}%")
                        ->orWhere('tracking_no', 'like', "%{$q}%")
                        ->orWhere('transaction_reference', 'like', "%{$q}%")
                        ->orWhereHas('payments', fn ($payment) => $payment->where('transaction_ref', 'like', "%{$q}%"));
                });
            })
            ->when(! empty($filters['status']), function ($q) use ($filters) {
                $status = EcommerceOrderWorkflowService::normalizeOrderStatus($filters['status']);
                $aliases = match ($status) {
                    'confirmed' => ['confirmed', 'accepted'],
                    'handover' => ['handover', 'packed'],
                    'picked_up' => ['picked_up', 'shipped'],
                    'canceled' => ['canceled', 'cancelled'],
                    default => [$status],
                };
                $q->whereIn('order_status', $aliases);
            })
            ->when(! empty($filters['payment_status']), fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when(! empty($filters['delivery_status']), function ($q) use ($filters) {
                $status = EcommerceOrderWorkflowService::normalizeDeliveryStatus($filters['delivery_status']);
                if ($status === 'out_for_delivery') {
                    $q->whereIn('delivery_status', ['out_for_delivery', 'shipped', 'picked_up']);
                } else {
                    $q->where('delivery_status', $status);
                }
            })
            ->when(! empty($filters['channel']), fn ($q) => $q->where('order_source', $filters['channel']))
            ->when(! empty($filters['delivery_man_id']), fn ($q) => $q->where(function ($w) use ($filters) {
                $w->where('delivery_man_id', $filters['delivery_man_id'])->orWhere('assigned_delivery_man_id', $filters['delivery_man_id']);
            }))
            ->when(! empty($filters['payment_method']), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('payment_method', $filters['payment_method'])))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('order_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('order_date', '<=', $filters['date_to']));
    }

    private function productPayload(Product $product, $variant, int $warehouseId): array
    {
        $variantId = $variant?->id;
        $stock = (int) ($product->track_stock ?? 1) === 1
            ? InventoryService::availableQty($warehouseId, (int) $product->id, $variantId ? (int) $variantId : null)
            : 999999;
        $batches = $product->batches
            ->filter(fn ($batch) => (int) ($batch->product_variant_id ?? 0) === (int) ($variantId ?? 0))
            ->map(fn ($batch) => [
                'id' => $batch->id,
                'batch_no' => $batch->batch_no,
                'lot_no' => $batch->lot_no,
                'mfg_date' => optional($batch->mfg_date)->format('Y-m-d'),
                'expiry_date' => optional($batch->expiry_date)->format('Y-m-d'),
                'qty' => (float) $batch->qty,
            ])->values();

        return [
            'id' => $product->id,
            'product_id' => $product->id,
            'product_variant_id' => $variantId,
            'name' => $variant ? ($product->name . ' — ' . $variant->name) : $product->name,
            'base_name' => $product->name,
            'variant_name' => $variant?->name,
            'sku' => $variant?->sku ?: $product->sku,
            'barcode' => $variant?->barcode ?: $product->barcode,
            'product_code' => $product->product_code,
            'price' => (float) ($variant?->sell_price ?? $product->price ?? 0),
            'buy_price' => (float) ($variant?->buy_price ?? $product->buy_price ?? $product->cost_price ?? 0),
            'stock' => $stock,
            'track_stock' => (bool) ($product->track_stock ?? true),
            'batches' => $batches,
            'image_url' => $this->productImageUrl($product),
        ];
    }

    private function variantMatches(Product $product, $variant, string $q): bool
    {
        $needle = mb_strtolower($q);
        $haystack = mb_strtolower(implode(' ', array_filter([
            $product->name, $product->sku, $product->barcode, $product->product_code,
            $variant->name, $variant->sku, $variant->barcode,
        ])));
        return str_contains($haystack, $needle);
    }

    private function couponDiscount(?string $code, float $subtotal, ?int $customerId): array
    {
        $code = trim((string) $code);
        if ($code === '') {
            return [null, 0.0];
        }

        $coupon = EcommerceCoupon::query()
            ->forStore((int) storeConfigHelper::storeId())
            ->when(storeConfigHelper::moduleId(), fn ($q) => $q->where('module_id', (int) storeConfigHelper::moduleId()))
            ->whereRaw('LOWER(code) = ?', [strtolower($code)])
            ->where('status', 1)->lockForUpdate()->first();
        if (! $coupon) {
            throw ValidationException::withMessages(['coupon_code' => 'Coupon is invalid or inactive.']);
        }
        if ($coupon->start_date && now()->startOfDay()->lt($coupon->start_date)) {
            throw ValidationException::withMessages(['coupon_code' => 'Coupon is not active yet.']);
        }
        if ($coupon->expire_date && now()->startOfDay()->gt($coupon->expire_date)) {
            throw ValidationException::withMessages(['coupon_code' => 'Coupon has expired.']);
        }
        if ((float) ($coupon->min_purchase ?? 0) > $subtotal) {
            throw ValidationException::withMessages(['coupon_code' => 'Minimum purchase for this coupon is ' . number_format((float) $coupon->min_purchase, 2) . '.']);
        }
        if ($coupon->limit && (int) $coupon->total_uses >= (int) $coupon->limit) {
            throw ValidationException::withMessages(['coupon_code' => 'Coupon usage limit has been reached.']);
        }
        $allowedCustomers = json_decode((string) ($coupon->customer_id ?? ''), true);
        if (is_array($allowedCustomers) && ! in_array('all', array_map('strval', $allowedCustomers), true)) {
            if (! $customerId || ! in_array((string) $customerId, array_map('strval', $allowedCustomers), true)) {
                throw ValidationException::withMessages(['coupon_code' => 'This coupon is not available for the selected customer.']);
            }
        }

        $discount = in_array((string) $coupon->discount_type, ['percent', 'percentage'], true)
            ? $subtotal * ((float) $coupon->discount / 100)
            : (float) $coupon->discount;
        if ((float) ($coupon->max_discount ?? 0) > 0) {
            $discount = min($discount, (float) $coupon->max_discount);
        }

        return [$coupon, round(min($subtotal, max(0, $discount)), 2)];
    }

    private function canPriceOverride(): bool
    {
        if (storeConfigHelper::isAdmin() || storeConfigHelper::vendor()) {
            return true;
        }
        $employee = storeConfigHelper::employee();
        $modules = json_decode((string) ($employee?->role?->modules ?? '[]'), true);
        return is_array($modules) && (in_array('ecommerce.orders.price_override', $modules, true) || in_array('ecommerce.manage', $modules, true));
    }

    private function paymentAccounts()
    {
        return Account::query()->paymentTransaction()->with('method')->orderBy('name')->get();
    }

    private function deliveryMen()
    {
        if (! Schema::hasTable('delivery_men')) {
            return collect();
        }
        $storeId = (int) storeConfigHelper::storeId();
        return DeliveryMan::query()
            ->when(Schema::hasColumn('delivery_men', 'store_id'), fn ($q) => $q->where(function ($w) use ($storeId) {
                $w->where('store_id', $storeId)->orWhereNull('store_id');
            }))
            ->when(Schema::hasColumn('delivery_men', 'status'), fn ($q) => $q->where('status', 1))
            ->orderBy('f_name')->get();
    }

    private function userPayload(User $user): array
    {
        $name = trim((string) ($user->name ?: trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? '')))) ?: ('User #' . $user->id);
        $points = LoyaltyPointService::balance($user->id);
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
            'point_value' => LoyaltyPointService::pointsToMoney($points),
        ];
    }

    private function productImageUrl(Product $product): ?string
    {
        $image = $product->image;
        if (! $image && ! empty($product->images)) {
            $images = is_array($product->images) ? $product->images : json_decode((string) $product->images, true);
            $image = $images[0]['img'] ?? $images[0] ?? null;
        }
        if (! $image) return null;
        $image = ltrim((string) $image, '/');
        if (Str::startsWith($image, ['http://', 'https://'])) return $image;
        return Str::contains($image, '/') ? asset($image) : asset('products/' . $image);
    }

    private function assertOrder(EcommerceOrder $order): void
    {
        abort_unless((int) $order->store_id === (int) storeConfigHelper::storeId(), 404);
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (! Schema::hasTable($table)) return $data;
        return array_intersect_key($data, array_flip(Schema::getColumnListing($table)));
    }
}
