<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\PharmacyHold;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\User;
use App\StorePanel\Services\LoyaltyPointService;
use App\StorePanel\Services\SaleInvoiceService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PharmacyPosController extends Controller
{
    public function index()
    {
        $accounts = Account::query()
            ->orderBy('name')
            ->get();

        $customers = User::forCurrentStore()
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'name', 'f_name', 'l_name', 'phone', 'email'])
            ->map(fn($user) => (object) $this->customerPayload($user));

        $pos = [
            'sales' => [
                'currency_symbol' => storeConfigHelper::currencySymbol(),
                'tax_rate' => 0,
                'round_to' => 1,
                'round_mode' => 'nearest',
                'after_save' => 'stay',
                'point_rate' => (float) LoyaltyPointService::config()['exchange_rate'],
            ],
        ];


        $storeId = storeConfigHelper::storeId();
        $zoneId = storeConfigHelper::zoneId();

        $deliveryMen = DeliveryMan::query()
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->when(!$storeId && $zoneId, fn($q) => $q->where('zone_id', $zoneId))
            ->where('status', 1)
            ->where('active', 1)
            ->where('application_status', 'approved')
            ->orderBy('f_name')
            ->get(['id', 'f_name', 'l_name', 'phone']);


        return view('store-panel::pharmacy.pos', compact('accounts', 'customers', 'pos', 'deliveryMen'));
    }

    public function suggest(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $storeId = storeConfigHelper::storeId();

        $rows = Product::query()
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->when($storeId, fn($qr) => $qr->where('items.store_id', $storeId))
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
            ->selectSub(function ($sub) {
                $sub->from('stock_movements')
                    ->whereColumn('stock_movements.product_id', 'items.id')
                    ->where('stock_movements.type', 'in')
                    ->where(function ($q) {
                        $q->whereNull('stock_movements.source')
                            ->orWhere('stock_movements.source', '!=', 'opening');
                    })
                    ->selectRaw('COALESCE(SUM(stock_movements.quantity), 0)');
            }, 'in_qty')
            ->selectSub(function ($sub) {
                $sub->from('stock_movements')
                    ->whereColumn('stock_movements.product_id', 'items.id')
                    ->where('stock_movements.type', 'out')
                    ->where(function ($q) {
                        $q->whereNull('stock_movements.source')
                            ->orWhere('stock_movements.source', '!=', 'opening');
                    })
                    ->selectRaw('COALESCE(SUM(stock_movements.quantity), 0)');
            }, 'out_qty')
            ->orderBy('items.name')
            ->limit(25)
            ->get();

        return response()->json($rows->map(function ($p) {
            $stock = (float) ($p->stock ?? 0) + (float) ($p->in_qty ?? 0) - (float) ($p->out_qty ?? 0);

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
            'customer_id' => ['nullable', User::existsRuleForCurrentStore()],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'payment_method' => ['required', 'string', 'max:50'],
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
            $customer = !empty($data['customer_id'])
                ? User::query()->whereKey($data['customer_id'])->lockForUpdate()->firstOrFail()
                : null;

            $subtotal = 0;
            $earnedPoints = 0.0;
            $rows = [];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['id']);
                $qty = (float) $item['quantity'];
                $stockNow = $this->currentProductStock($product);

                if ((int) ($product->track_stock ?? 1) === 1 && $stockNow < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name}. Available: {$stockNow}",
                    ]);
                }

                $unitPrice = (float) ($product->price ?? 0);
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
            $tax = round((float) ($data['tax'] ?? 0), 2);
            $total = max(0, round($subtotal - $discount + $tax, 2));

            $cashPaid = min(round((float) ($data['paid_amount'] ?? 0), 2), $total);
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

                if (!$pointConfig['enabled']) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Point payment is disabled.',
                    ]);
                }

                $pointBalanceBefore = LoyaltyPointService::balance($customer);
                $maxPointsByTotal = floor(max(0, $total - $cashPaid) * $pointRate);
                $usedPoints = min($requestedPoints, $pointBalanceBefore, $maxPointsByTotal);

                if ($usedPoints <= 0) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Customer does not have enough usable points.',
                    ]);
                }

                $minimumPoint = max(0, (float) ($pointConfig['minimum_point'] ?? 0));
                if ($minimumPoint > 0 && $usedPoints < $minimumPoint) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Minimum redeem point is ' . number_format($minimumPoint, 0) . '.',
                    ]);
                }

                $requestedPoints = $usedPoints;
                $pointDiscount = round($requestedPoints / $pointRate, 2);
                $pointBalanceAfter = round($pointBalanceBefore - $requestedPoints, 3);
            }

            $totalPaid = min($cashPaid + $pointDiscount, $total);
            $due = max(0, round($total - $totalPaid, 2));

            if ($cashPaid > 0 && empty($data['account_id'])) {
                throw ValidationException::withMessages([
                    'account_id' => 'Select payment account for cash/bank/card amount.',
                ]);
            }

            if ($due > 0 && empty($data['customer_id'])) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Select customer for due/credit sale.',
                ]);
            }

            $invoiceNo = SaleInvoiceService::next('PH', storeConfigHelper::storeId());

            $salePayload = [
                'invoice_no' => $invoiceNo,
                'sale_date' => now()->toDateString(),
                'sale_time' => now()->format('H:i:s'),
                'sold_at' => now(),
                'is_pos' => 1,
                'customer_id' => $data['customer_id'] ?? null,
                'delivery_man_id' => $data['delivery_man_id'] ?? null,
                'payment_type' => $due > 0 ? 'credit' : 'cash',
                'payment_method' => $cashPaid > 0 ? $data['payment_method'] : ($pointDiscount > 0 ? 'point_wallet' : $data['payment_method']),
                'subtotal' => $subtotal,
                'sub_total' => $subtotal,
                'discount' => $discount,
                'vat' => $tax,
                'tax' => $tax,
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

                if ((int) ($product->track_stock ?? 1) === 1) {
                    $movementPayload = [
                        'product_id' => $product->id,
                        'type' => 'out',
                        'quantity' => $row['qty'],
                        'date' => now()->toDateString(),
                        'source' => 'pharmacy_sale',
                        'reference_id' => $sale->id,
                        'reference_no' => $sale->invoice_no,
                        'note' => 'Pharmacy POS sale',
                        'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    ];

                    StockMovement::create($this->onlyExistingColumns('stock_movements', $movementPayload));
                }
            }

            if ($cashPaid > 0) {
                $paymentPayload = [
                    'sale_id' => $sale->id,
                    'account_id' => $data['account_id'],
                    'payment_method_id' => null,
                    'method' => $data['payment_method'],
                    'amount' => $cashPaid,
                    'paid_at' => now(),
                    'received_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'reference' => $data['reference'] ?? null,
                ];

                $payment = SalePayment::create($this->onlyExistingColumns('sale_payments', $paymentPayload));

                $transactionPayload = [
                    'account_id' => $data['account_id'],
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

    public function accounts()
    {
        $items = Account::query()
            ->with('paymentMethod:id,type')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'payment_method_id'])
            ->map(fn ($account) => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->paymentMethod?->type ?? 'other',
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

        return [
            'id' => $user->id,
            'name' => $name,
            'display_name' => $name,
            'phone' => $user->phone,
            'email' => $user->email,
            'point_balance' => $points,
            'point_value' => LoyaltyPointService::pointsToMoney($points),
            'point_rate' => (float) LoyaltyPointService::config()['exchange_rate'],
        ];
    }

    private function userPointBalance(int $userId): float
    {
        return LoyaltyPointService::balance($userId);
    }

    private function currentProductStock(Product $product): float
    {
        $opening = (float) ($product->stock ?? 0);

        if (! Schema::hasTable('stock_movements')) {
            return $opening;
        }

        $in = (float) DB::table('stock_movements')
            ->where('product_id', $product->id)
            ->where('type', 'in')
            ->where(function ($q) {
                $q->whereNull('source')->orWhere('source', '!=', 'opening');
            })
            ->sum('quantity');

        $out = (float) DB::table('stock_movements')
            ->where('product_id', $product->id)
            ->where('type', 'out')
            ->where(function ($q) {
                $q->whereNull('source')->orWhere('source', '!=', 'opening');
            })
            ->sum('quantity');

        return $opening + $in - $out;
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
