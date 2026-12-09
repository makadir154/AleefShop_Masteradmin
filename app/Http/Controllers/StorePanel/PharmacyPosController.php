<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\Order;
use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\PharmacyHold;
use App\Models\StorePanel\PosRegister;
use App\Models\StorePanel\PosRegisterSession;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\StoreConfig;
use App\Models\StorePanel\User;
use App\StorePanel\Services\LoyaltyPointService;
use App\StorePanel\Services\SaleInvoiceService;
use App\StorePanel\Services\StoreDocumentNumberService;
use App\StorePanel\Services\InventoryService;
use App\Services\CountryTaxPolicyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PharmacyPosController extends Controller
{
    public function index(Request $request)
    {
        $storeId = (int) storeConfigHelper::storeId();
        $zoneId = storeConfigHelper::zoneId();
        $storeSettings = storeConfigHelper::store();
        $storeConfig = StoreConfig::query()->where('store_id', $storeId)->first();
        $vatProfile = app(CountryTaxPolicyResolver::class)->effectiveForStore($storeId, $storeConfig, $storeSettings);
        $deliveryOptions = $this->deliveryOptionsForStore($storeSettings, $storeConfig);

        $registers = PosRegister::query()
            ->where('store_id', $storeId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $requestedSessionId = max(0, (int) $request->query('register_session_id', 0));
        if ($requestedSessionId <= 0 && $registers->count() > 1) {
            return redirect()->route('store-panel.pos-register-flow.start', array_filter([
                'online_order_id' => (int) $request->query('online_order_id', 0) ?: null,
            ]));
        }

        $openSession = $this->currentOpenRegisterSession($requestedSessionId ?: null);
        if (! $openSession) {
            return redirect()->route('store-panel.pos-register-flow.start', array_filter([
                'online_order_id' => (int) $request->query('online_order_id', 0) ?: null,
            ]));
        }

        $accounts = Account::query()
            ->paymentTransaction()
            ->with('method:id,name,code,type')
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'is_primary', 'type', 'code']);
        $primaryAccount = $accounts->firstWhere('is_primary', true) ?: $accounts->first();

        $pointConfig = LoyaltyPointService::config($storeId);
        $deliveryMen = collect();
        if (($storeSettings?->self_delivery_system ?? false)
            && (($deliveryOptions['home_delivery'] ?? false) || ($deliveryOptions['online_delivery'] ?? false))) {
            $deliveryMen = DeliveryMan::query()
                ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->when(! $storeId && $zoneId, fn ($q) => $q->where('zone_id', $zoneId))
                ->where('status', 1)
                ->where('active', 1)
                ->where('application_status', 'approved')
                ->orderBy('f_name')
                ->get(['id', 'f_name', 'l_name', 'phone']);
        }

        $initialOnlineOrderId = max(0, (int) $request->query('online_order_id', 0));
        $defaultRegisterId = $openSession?->pos_register_id ?: optional($registers->first())->id;
        $user = storeConfigHelper::actor();
        $isPharmacyPos = true;

        return view('store-panel::pharmacy.pos', compact(
            'registers',
            'accounts',
            'primaryAccount',
            'pointConfig',
            'user',
            'deliveryMen',
            'openSession',
            'defaultRegisterId',
            'initialOnlineOrderId',
            'storeSettings',
            'storeConfig',
            'vatProfile',
            'deliveryOptions',
            'isPharmacyPos'
        ));
    }

    public function suggest(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $storeId = storeConfigHelper::storeId();

        $rows = Product::query()
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->when($storeId, fn($qr) => $qr->where('items.store_id', $storeId))
            ->when(storeConfigHelper::moduleId(), fn($qr) => $qr->where('items.module_id', (int) storeConfigHelper::moduleId()))
            ->where(function ($qr) {
                $qr->where('items.status', 1)
                    ->orWhere('items.status', 'active');
            })
            ->where(function ($qr) {
                $qr->whereNull('items.is_approved')
                    ->orWhere('items.is_approved', 1);
            })
            ->when(
                $q,
                fn($qr) =>
                $qr->where(
                    fn($w) =>
                    $w->where('items.name', 'like', "%{$q}%")
                        ->orWhere('items.product_code', 'like', "%{$q}%")
                        ->orWhere('items.sku', 'like', "%{$q}%")
                        ->orWhere('items.barcode', 'like', "%{$q}%")
                        ->orWhere('items.batch_no', 'like', "%{$q}%")
                        ->orWhere('items.slug', 'like', "%{$q}%")
                )
            )
            ->select([
                'items.id',
                'items.name',
                'items.product_code',
                'items.sku',
                'items.barcode',
                'items.batch_no',
                'items.price',
                'items.buy_price',
                'items.expiry_date',
                'items.category_id',
                'items.unit_id',
                'items.image',
                'items.images',
                'items.stock',
                'items.track_stock',
                'items.currency_code',
                'items.tax',
                'items.tax_type',
                'items.discount',
                'items.discount_type',
                'items.coin',
                'categories.name as category_name',
                'item_units.unit as unit_short',
            ])
            ->orderBy('items.name')
            ->limit(25)
            ->get();

        return response()->json($rows->map(function ($p) {
            $stock = (float) ($p->stock ?? 0);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'display_name' => $p->name,
                'product_code' => $p->product_code,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'batch_no' => $p->batch_no,
                'stock' => $stock,
                'sell_price' => (float) ($p->price ?? 0),
                'price' => (float) ($p->price ?? 0),
                'buy_price' => (float) ($p->buy_price ?? 0),
                'expiry_date' => $p->expiry_date ? (string) $p->expiry_date : null,
                'category' => $p->category_name,
                'unit' => $p->unit_short ?: 'pc',
                'image_url' => $this->productImageUrl($p->image, $p->images),
                'track_stock' => (bool) ($p->track_stock ?? true),
                'currency_code' => $p->currency_code ?: storeConfigHelper::currencyCode(),
                'coin' => LoyaltyPointService::productUnitPoints($p, (float) ($p->price ?? 0)),
            ];
        }));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'session_id' => ['required', 'integer'],
            'customer_id' => ['nullable', User::existsRuleForCurrentStore()],
            'online_order_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', Rule::exists('items', 'id')->where(fn ($q) => $q->where('store_id', (int) storeConfigHelper::storeId())->where('module_id', (int) storeConfigHelper::moduleId()))],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'account_id' => ['nullable', Account::existsRuleForCurrentStore()],
            'point_redeemed' => ['nullable', 'numeric', 'min:0'],
            'point_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
            'delivery_man_id' => [
                'nullable',
                Rule::exists('delivery_men', 'id')->where(function ($query) {
                    $storeId = storeConfigHelper::storeId();
                    $zoneId = storeConfigHelper::zoneId();

                    $query->where('status', 1)
                        ->where('active', 1)
                        ->where('application_status', 'approved');

                    if ($storeId) {
                        $query->where('store_id', $storeId);
                    } elseif ($zoneId) {
                        $query->where('zone_id', $zoneId);
                    }
                }),
            ],
        ]);

        return DB::transaction(function () use ($data) {
            $storeId = (int) storeConfigHelper::storeId();
            $sessionQuery = PosRegisterSession::query()
                ->where('store_id', $storeId)
                ->where('opened_by', (int) storeConfigHelper::actorId())
                ->whereKey((int) $data['session_id'])
                ->where('status', 'open');
            if (Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
                $sessionQuery->where('opened_by_type', (string) storeConfigHelper::authType());
            }
            $session = $sessionQuery->lockForUpdate()->first();
            if (! $session) {
                throw ValidationException::withMessages([
                    'session_id' => 'Open a Pharmacy POS register before completing the sale.',
                ]);
            }

            $onlineOrder = null;
            if (!empty($data['online_order_id'])) {
                $onlineOrder = Order::withoutGlobalScopes()
                    ->where('store_id', (int) storeConfigHelper::storeId())
                    ->when(storeConfigHelper::moduleId(), fn ($q) => $q->where('module_id', (int) storeConfigHelper::moduleId()))
                    ->whereKey((int) $data['online_order_id'])
                    ->lockForUpdate()
                    ->first();
                if (!$onlineOrder || in_array((string) $onlineOrder->order_status, ['canceled','failed','refunded'], true)) {
                    throw ValidationException::withMessages(['online_order_id' => 'This online order cannot be converted to Pharmacy POS.']);
                }
                if (Schema::hasColumn('sales', 'online_order_id') && Sale::query()->where('online_order_id', (int) $onlineOrder->id)->exists()) {
                    throw ValidationException::withMessages(['online_order_id' => 'This online order has already been converted.']);
                }
                $orderCurrency = strtoupper((string) ($onlineOrder->currency_code ?: storeConfigHelper::currencyCode()));
                $storeCurrency = strtoupper((string) storeConfigHelper::currencyCode());
                if ($orderCurrency !== $storeCurrency) {
                    throw ValidationException::withMessages(['online_order_id' => "Online order currency {$orderCurrency} does not match store currency {$storeCurrency}."]);
                }
            }

            $customer = !empty($data['customer_id'])
                ? User::query()->whereKey($data['customer_id'])->lockForUpdate()->firstOrFail()
                : null;

            $subtotal = 0;
            $earnedPoints = 0.0;
            $rows = [];
            $allowNegativeStockSale = storeConfigHelper::allowNegativeStockSale();

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->where('store_id', (int) storeConfigHelper::storeId())->where('module_id', (int) storeConfigHelper::moduleId())->findOrFail($item['id']);
                $qty = (float) $item['quantity'];
                $stockNow = $this->currentProductStock($product);

                if (! $onlineOrder
                    && ! $allowNegativeStockSale
                    && (int) ($product->track_stock ?? 1) === 1
                    && $stockNow < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name}. Available: {$stockNow}",
                    ]);
                }

                $unitPrice = $onlineOrder && array_key_exists('price', $item) ? (float) $item['price'] : (float) ($product->price ?? 0);
                $lineTotal = round($unitPrice * $qty, 2);
                $unitPoint = LoyaltyPointService::productUnitPoints($product, $unitPrice);
                $linePoint = round($unitPoint * $qty, 3);
                $subtotal += $lineTotal;
                $earnedPoints += $linePoint;

                $rows[] = compact('product', 'qty', 'unitPrice', 'lineTotal', 'unitPoint', 'linePoint');
            }

            $earnedPoints = !empty($data['customer_id'])
                ? LoyaltyPointService::capEarned($earnedPoints)
                : 0.0;
            $pointConfig = LoyaltyPointService::config();
            $pointRate = max(0.000001, (float) $pointConfig['exchange_rate']);

            $discount = round((float) ($data['discount'] ?? 0), 2);
            $shippingCharge = 0.0;
            if ($onlineOrder) {
                // Retain the original Storefront tax and payable amount. A
                // Pharmacy POS conversion must not tax the order a second time.
                $discount = round(
                    (float) ($onlineOrder->coupon_discount_amount ?? 0)
                    + (float) ($onlineOrder->store_discount_amount ?? 0)
                    + (float) ($onlineOrder->flash_admin_discount_amount ?? 0)
                    + (float) ($onlineOrder->flash_store_discount_amount ?? 0),
                    2
                );
                $tax = round((float) ($onlineOrder->total_tax_amount ?? 0), 2);
                $vatType = ($onlineOrder->tax_status ?? 'excluded') === 'included' ? 'included' : 'excluded';
                $vatPercent = max(0, (float) ($onlineOrder->tax_percentage ?? 0));
                $vatRevisionId = $onlineOrder->country_tax_revision_id ?? null;
                $vatPolicyVersion = $onlineOrder->country_tax_policy_version ?? null;
                $shippingCharge = round((float) ($onlineOrder->shipping_charge ?? $onlineOrder->delivery_charge ?? 0), 2);
                $total = round((float) $onlineOrder->order_amount, 2);
            } else {
                $vatCalculation = app(CountryTaxPolicyResolver::class)->calculateForStore(
                    $storeId,
                    (float) $subtotal,
                    $discount,
                    StoreConfig::query()->where('store_id', $storeId)->first()
                );
                $tax = (float) $vatCalculation['vat_amount'];
                $vatType = $vatCalculation['vat_price_mode'] === 'inclusive' ? 'included' : 'excluded';
                $vatPercent = (float) $vatCalculation['vat_rate'];
                $vatRevisionId = $vatCalculation['country_tax_revision_id'] ?? null;
                $vatPolicyVersion = $vatCalculation['country_tax_policy_version'] ?? null;
                $total = round(
                    (float) $vatCalculation['taxable_base']
                    + (float) $vatCalculation['vat_addition']
                    + $shippingCharge,
                    2
                );
            }

            $tenderedPaid = min(round((float) ($data['paid_amount'] ?? 0), 2), $total);
            $requestedPoints = (float) ($data['point_redeemed'] ?? 0);
            $pointDiscount = 0;
            $pointBalanceBefore = 0;
            $pointBalanceAfter = 0;

            if ($requestedPoints > 0) {
                if (empty($data['customer_id'])) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Select customer before using points.',
                    ]);
                }

                if (!($pointConfig['redeem_enabled'] ?? $pointConfig['enabled'])) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Point payment is disabled.',
                    ]);
                }

                $pointBalanceBefore = LoyaltyPointService::balance($customer);
                $requestedPoints = round(max(0, $requestedPoints), 3);
                $maxPointsByTotal = LoyaltyPointService::maxRedeemablePointsForAmount($total);

                if ($requestedPoints <= 0) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Enter a valid point amount.',
                    ]);
                }

                $minimumRedeemPoint = max(0, (float) ($pointConfig['minimum_point'] ?? 0));
                if ($requestedPoints + 0.0001 < $minimumRedeemPoint) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Minimum ' . number_format($minimumRedeemPoint, 3, '.', '') . ' points must be redeemed per sale.',
                    ]);
                }

                if ($requestedPoints > $pointBalanceBefore + 0.0005) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Customer does not have enough points.',
                    ]);
                }

                if ($requestedPoints > $maxPointsByTotal + 0.0005) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Point payment cannot be greater than the sale total.',
                    ]);
                }

                $pointDiscount = LoyaltyPointService::pointsToMoney($requestedPoints);
                if ($pointDiscount <= 0) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'The selected points have no payable currency value.',
                    ]);
                }
                $pointBalanceAfter = round($pointBalanceBefore - $requestedPoints, 3);
            }

            // Points reduce the payable first. Cap tendered cash to the remaining
            // amount so older clients that submit the original full amount still work.
            $cashPaid = min($tenderedPaid, max(0, round($total - $pointDiscount, 2)));
            $paymentAccount = null;
            if ($cashPaid > 0) {
                $paymentAccount = Account::query()
                    ->paymentTransaction()
                    ->with('method:id,name,code,type')
                    ->whereKey((int) ($data['account_id'] ?? 0))
                    ->first();
                if (! $paymentAccount) {
                    throw ValidationException::withMessages([
                        'account_id' => 'Select a valid cash, bank or mobile bank account.',
                    ]);
                }
            }
            $paymentLabel = $paymentAccount?->method?->name ?: $paymentAccount?->provider ?: $paymentAccount?->name;

            $totalPaid = min($cashPaid + $pointDiscount, $total);
            $due = max(0, round($total - $totalPaid, 2));

            if ($due > 0 && empty($data['customer_id'])) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Select customer for due/credit sale.',
                ]);
            }

            $invoiceNo = SaleInvoiceService::next('PH', storeConfigHelper::storeId());

            $salePayload = [
                'invoice_no' => $invoiceNo,
                'online_order_id' => $onlineOrder?->id,
                'sale_date' => now()->toDateString(),
                'sale_time' => now()->format('H:i:s'),
                'sold_at' => now(),
                'is_pos' => 1,
                'customer_id' => $data['customer_id'] ?? null,
                'delivery_man_id' => $data['delivery_man_id'] ?? null,
                'pos_register_id' => $session->pos_register_id,
                'pos_register_session_id' => $session->id,
                'payment_type' => $due > 0 ? 'credit' : 'cash',
                'payment_method' => $cashPaid > 0 ? $paymentLabel : ($pointDiscount > 0 ? 'point_wallet' : null),
                'subtotal' => $subtotal,
                'sub_total' => $subtotal,
                'discount' => $discount,
                'vat' => $tax,
                'tax' => $tax,
                'vat_type' => $vatType,
                'vat_percent' => $vatPercent,
                'shipping_charge' => $shippingCharge,
                'country_tax_revision_id' => $vatRevisionId,
                'country_tax_policy_version' => $vatPolicyVersion,
                'total' => $total,
                'paid_amount' => $totalPaid,
                'paid_total' => $totalPaid,
                'due_amount' => $due,
                'change_amount' => 0,
                'status' => $due <= 0 ? 'confirmed' : 'due',
                'cashier_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'user_id' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'point_earned' => $earnedPoints,
                'point_redeemed' => $requestedPoints,
                'point_discount_amount' => $pointDiscount,
                'point_exchange_rate' => $pointRate,
                'points_awarded_at' => $earnedPoints > 0 ? now() : null,
                'note' => $data['note'] ?? null,

            ];

            $sale = Sale::create($this->onlyExistingColumns('sales', $salePayload));

            foreach ($rows as $row) {
                $product = $row['product'];

                $saleItemPayload = [
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_unit_id' => $product->unit_id,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'product_code' => $product->product_code,
                    'qty' => $row['qty'],
                    'quantity' => $row['qty'],
                    'unit_price' => $row['unitPrice'],
                    'price' => $row['unitPrice'],
                    'total' => $row['lineTotal'],
                    'total_price' => $row['lineTotal'],
                    'buy_price' => $product->buy_price,
                    'profit' => (($row['unitPrice'] - (float) ($product->buy_price ?? 0)) * $row['qty']),
                    'coin_per_unit' => $row['unitPoint'],
                    'earned_point' => $row['linePoint'],
                ];

                SaleItem::create($this->onlyExistingColumns('sale_items', $saleItemPayload));

                if (!$onlineOrder && (int) ($product->track_stock ?? 1) === 1) {
                    $storeId = (int) storeConfigHelper::storeId();
                    $warehouseId = InventoryService::defaultWarehouseIdForStore($storeId, storeConfigHelper::vendorId());
                    InventoryService::move([
                        'store_id' => $storeId,
                        'warehouse_id' => $warehouseId,
                        'product_id' => (int) $product->id,
                        'product_unit_id' => $product->unit_id,
                        'movement_type' => 'sale',
                        'qty' => (float) $row['qty'],
                        'allow_negative' => $allowNegativeStockSale,
                        'source' => 'pharmacy_sale',
                        'source_id' => (int) $sale->id,
                        'reference_type' => 'sales',
                        'reference_id' => (int) $sale->id,
                        'note' => 'Pharmacy POS sale ' . $sale->invoice_no
                            . ($allowNegativeStockSale ? ' [allow-negative]' : ''),
                    ]);
                }
            }

            if ($cashPaid > 0) {
                $paymentPayload = [
                    'sale_id' => $sale->id,
                    'account_id' => $paymentAccount?->id,
                    'payment_method_id' => $paymentAccount?->payment_method_id,
                    'method' => $paymentLabel,
                    'amount' => $cashPaid,
                    'paid_at' => now(),
                    'received_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'reference' => $data['reference'] ?? null,
                ];

                $payment = SalePayment::create($this->onlyExistingColumns('sale_payments', $paymentPayload));

                $transactionPayload = [
                    'account_id' => $paymentAccount?->id,
                    'pos_register_session_id' => $session->id,
                    'dc' => 'credit',
                    'direction' => 'credit',
                    'type' => 'sale_payment',
                    'amount' => $cashPaid,
                    'tx_date' => now()->toDateString(),
                    'occurred_at' => now(),
                    'reference_no' => $sale->invoice_no,
                    'reference_id' => $sale->id,
                    'reference_table' => 'sales',
                    'source_type' => 'sale',
                    'source_id' => $sale->id,
                    'remark' => 'Pharmacy POS sale',
                    'notes' => 'Pharmacy POS sale',
                    'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                ];

                $transaction = AccountTransaction::create($this->onlyExistingColumns('store_account_transactions', $transactionPayload));

                if (Schema::hasColumn('sale_payments', 'account_transaction_id')) {
                    $payment->update(['account_transaction_id' => $transaction->id]);
                }
            }

            $pointBalanceAfter = $customer
                ? LoyaltyPointService::balance($customer)
                : 0.0;

            if (!empty($data['customer_id']) && $requestedPoints > 0) {
                $pointBalanceAfter = LoyaltyPointService::debit(
                    $customer,
                    $requestedPoints,
                    $sale->invoice_no,
                    'pharmacy_pos_redeem',
                    [
                        'sale_id' => $sale->id,
                        'point_discount_amount' => $pointDiscount,
                        'rate' => $pointRate,
                    ],
                    'pharmacy_point_redeem'
                );
            }

            if (!empty($data['customer_id']) && $earnedPoints > 0) {
                $walletResult = LoyaltyPointService::creditFromStore(
                    $customer,
                    $earnedPoints,
                    $sale->invoice_no,
                    'pharmacy_pos_earn',
                    [
                        'sale_id' => $sale->id,
                        'invoice_no' => $sale->invoice_no,
                        'sale_total' => $total,
                        'customer_name' => $customer->name,
                        'customer_phone' => $customer->phone,
                    ],
                    'order_place'
                );

                $earnedPoints = (float) $walletResult['granted'];
                $pointBalanceAfter = (float) $walletResult['customer_balance'];

                if (Schema::hasColumn('sales', 'point_earned')) {
                    $sale->update($this->onlyExistingColumns('sales', [
                        'point_earned' => $earnedPoints,
                        'points_awarded_at' => $earnedPoints > 0 ? now() : null,
                    ]));
                }
            }

            $this->updateUserPurchaseStats($data['customer_id'] ?? null, $total, $totalPaid, $due);

            return response()->json([
                'ok' => true,
                'message' => 'Sale completed successfully.',
                'sale_id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'total' => $total,
                'paid' => $totalPaid,
                'cash_paid' => $cashPaid,
                'point_earned' => $earnedPoints,
                'point_redeemed' => $requestedPoints,
                'point_discount_amount' => $pointDiscount,
                'point_balance' => $pointBalanceAfter,
                'due' => $due,
                'print_url' => route('store-panel.pharmacy.print', $sale),
            ]);
        });
    }

    private function deliveryOptionsForStore($store = null, $config = null): array
    {
        $store = $store ?: storeConfigHelper::store();
        $config = $config ?: ($store?->id ? StoreConfig::query()->where('store_id', $store->id)->first() : null);

        $home = Schema::hasColumn('store_configs', 'allow_home_delivery')
            ? (bool) ($config?->allow_home_delivery ?? $store?->delivery ?? false)
            : (bool) ($store?->delivery ?? false);
        $online = Schema::hasColumn('store_configs', 'allow_online_delivery')
            ? (bool) ($config?->allow_online_delivery ?? false)
            : false;
        $takeaway = (bool) ($store?->take_away ?? true);
        if (! $takeaway && ! $home && ! $online) {
            $takeaway = true;
        }

        return ['takeaway' => $takeaway, 'home_delivery' => $home, 'online_delivery' => $online];
    }

    private function currentOpenRegisterSession(?int $sessionId = null): ?PosRegisterSession
    {
        $query = PosRegisterSession::query()
            ->where('store_id', (int) storeConfigHelper::storeId())
            ->where('opened_by', (int) storeConfigHelper::actorId())
            ->where('status', 'open');

        if ($sessionId) {
            $query->whereKey($sessionId);
        }

        if (Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
            $query->where('opened_by_type', (string) storeConfigHelper::authType());
        }

        return $query->latest('id')->first();
    }

    public function customers(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $users = User::forCurrentStore()
            ->when(
                $q,
                fn($qr) =>
                $qr->where(
                    fn($w) =>
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('f_name', 'like', "%{$q}%")
                        ->orWhere('l_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%")
                )
            )
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'f_name', 'l_name', 'phone', 'email']);

        return response()->json([
            'ok' => true,
            'items' => $users->map(fn($user) => $this->customerPayload($user))->values(),
        ]);
    }

    public function storeCustomer(Request $request)
    {
        $storeId = storeConfigHelper::storeId();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:255', Rule::unique('users', 'phone')],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $nameParts = preg_split('/\s+/', trim($data['name']), 2);

        $user = User::create([
            'name' => trim($data['name']),
            'f_name' => $nameParts[0] ?? trim($data['name']),
            'l_name' => $nameParts[1] ?? null,
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'store_id' => $storeId ?: null,
            'type' => 'both',
            'status' => 1,
            'is_from_pos' => 1,
            'code' => $this->nextCustomerCode(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Customer created successfully.',
            'item' => $this->customerPayload($user),
            'customer' => $this->customerPayload($user),
        ], 201);
    }

    public function accounts(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $items = Account::query()
            ->paymentTransaction()
            ->with('paymentMethod:id,name,type')
            ->when($q !== '', fn ($query) => $query->where(function ($where) use ($q) {
                $where->where('name', 'like', "%{$q}%")
                    ->orWhere('account_no', 'like', "%{$q}%")
                    ->orWhere('provider', 'like', "%{$q}%");
            }))
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'type'])
            ->map(fn ($account) => [
                'id' => $account->id,
                'name' => $account->name,
                'account_no' => $account->account_no,
                'provider' => $account->provider,
                'type' => $account->paymentMethod?->type ?? $account->type ?? 'other',
            ])
            ->values();

        return response()->json($items);
    }

    public function hold(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', User::existsRuleForCurrentStore()],
            'cart' => ['required', 'array', 'min:1'],
            'grand_total' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $holdPayload = [
            'hold_no' => StoreDocumentNumberService::next(
                channel: 'PHOLD', targetTable: 'pharmacy_holds', targetColumn: 'hold_no', storeId: storeConfigHelper::storeId()
            ),
            'customer_id' => $data['customer_id'] ?? null,
            'held_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            'cart' => $data['cart'],
            'grand_total' => $data['grand_total'],
            'note' => $data['note'] ?? null,
            'status' => 'held',
        ];

        $hold = PharmacyHold::create($this->onlyExistingColumns('pharmacy_holds', $holdPayload));

        return response()->json([
            'ok' => true,
            'message' => 'Sale held successfully.',
            'hold' => $hold,
        ]);
    }

    public function holds()
    {
        return response()->json([
            'ok' => true,
            'items' => PharmacyHold::where('status', 'held')
                ->latest('id')
                ->limit(30)
                ->get(),
        ]);
    }

    public function resumeHold($id)
    {
        $hold = PharmacyHold::findOrFail($id);

        if ($hold->status !== 'held') {
            return response()->json(['ok' => false, 'message' => 'Hold not available.'], 422);
        }

        $hold->update(['status' => 'resumed']);

        return response()->json([
            'ok' => true,
            'cart' => is_string($hold->cart) ? json_decode($hold->cart, true) : $hold->cart,
            'hold_no' => $hold->hold_no,
        ]);
    }

    public function deleteHold($id)
    {
        $hold = PharmacyHold::findOrFail($id);
        $hold->update(['status' => 'cancelled']);

        return response()->json([
            'ok' => true,
            'message' => 'Hold cancelled.',
        ]);
    }

    public function print(Sale $sale)
    {
        $sale->load(['items.product', 'payments']);

        if ($sale->customer_id) {
            $sale->setRelation('customer', User::forCurrentStore()->find($sale->customer_id));
        }

        return view('store-panel::pharmacy.print', compact('sale'));
    }

    private function customerPayload(User $user): array
    {
        $name = trim((string) ($user->name ?: trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? ''))));
        $name = $name !== '' ? $name : 'Customer #' . $user->id;
        $points = LoyaltyPointService::balance((int) $user->id);
        $pointConfig = LoyaltyPointService::config((int) storeConfigHelper::storeId());

        return [
            'id' => $user->id,
            'name' => $name,
            'display_name' => $name,
            'phone' => $user->phone,
            'email' => $user->email,
            'point_balance' => $points,
            'point_value' => LoyaltyPointService::pointsToMoney($points),
            'point_rate' => (float) $pointConfig['exchange_rate'],
            'point_enabled' => (bool) ($pointConfig['redeem_enabled'] ?? $pointConfig['enabled']),
            'point_minimum_redeem' => (float) ($pointConfig['minimum_point'] ?? 0),
        ];
    }

    private function userPointBalance(int $userId): float
    {
        return LoyaltyPointService::balance($userId);
    }

    private function currentProductStock(Product $product): float
    {
        return max(0, (float) ($product->stock ?? 0));
    }

    private function productImageUrl(?string $image, $images = null): ?string
    {
        $imageName = $image;

        if (! $imageName && $images) {
            $decoded = is_array($images) ? $images : json_decode((string) $images, true);
            if (is_array($decoded) && isset($decoded[0]['img'])) {
                $imageName = $decoded[0]['img'];
            }
        }

        if (! $imageName) {
            return null;
        }

        $imageName = ltrim($imageName, '/');

        if (str_starts_with($imageName, 'http://') || str_starts_with($imageName, 'https://')) {
            return $imageName;
        }

        if (str_contains($imageName, '/')) {
            return asset($imageName);
        }

        return asset('products/' . $imageName);
    }

    private function nextCustomerCode(): string
    {
        $prefix = 'CUS-' . now()->format('Y') . '-';
        $last = User::forCurrentStore()
            ->where('code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('code');

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    private function onlyExistingColumns(string $table, array $payload): array
    {
        if (! Schema::hasTable($table)) {
            return $payload;
        }

        return collect($payload)
            ->filter(fn($value, $column) => Schema::hasColumn($table, $column))
            ->all();
    }

    private function updateUserPurchaseStats(?int $userId, float $total, float $paid, float $due): void
    {
        if (! $userId) {
            return;
        }

        $payload = [];

        if (Schema::hasColumn('users', 'total_purchases')) {
            $payload['total_purchases'] = DB::raw('COALESCE(total_purchases,0) + ' . $total);
        }
        if (Schema::hasColumn('users', 'total_paid')) {
            $payload['total_paid'] = DB::raw('COALESCE(total_paid,0) + ' . $paid);
        }
        if (Schema::hasColumn('users', 'total_due')) {
            $payload['total_due'] = DB::raw('GREATEST(0, COALESCE(total_due,0) + ' . $due . ')');
        }
        if (Schema::hasColumn('users', 'last_visit_at')) {
            $payload['last_visit_at'] = now();
        }
        if (Schema::hasColumn('users', 'last_purchase_at')) {
            $payload['last_purchase_at'] = now();
        }

        if ($payload) {
            User::forCurrentStore()->whereKey($userId)->update($payload);
        }
    }
}
