<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\PaymentMethod;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\PosRegister;
use App\Models\StorePanel\PosRegisterSession;
use App\Models\StorePanel\PosHold;
use App\Models\StorePanel\RegisterCashTransaction;
use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\User;
use App\StorePanel\Services\StoreDocumentNumberService;
use App\StorePanel\Services\InventoryService;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\StorePanel\DeliveryMan;
use App\StorePanel\Services\LoyaltyPointService;
use App\StorePanel\Services\SaleInvoiceService;


class POSController extends Controller
{
    public function index(Request $request)
    {
        $storeId = storeConfigHelper::storeId();
        $zoneId = storeConfigHelper::zoneId();
        $storeSettings = storeConfigHelper::store();

        // Register sessions are explicitly opened/submitted by the cashier.
        // Never auto-open a new session after a cashier has submitted one.
        $registers = PosRegister::query()->where('store_id', $storeId)->where('status', 'active')->orderBy('name')->get();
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

        $defaultCustomer = User::forCurrentStore()
            ->orderByDesc('id')
            ->first();

        $pointConfig = $this->pointConfig();


        $deliveryMen = collect();
        if ($storeSettings?->delivery && $storeSettings?->self_delivery_system) {
            $deliveryMen = DeliveryMan::query()
                ->when($storeId, fn($q) => $q->where('store_id', $storeId))
                ->when(!$storeId && $zoneId, fn($q) => $q->where('zone_id', $zoneId))
                ->where('status', 1)
                ->where('active', 1)
                ->where('application_status', 'approved')
                ->orderBy('f_name')
                ->get(['id', 'f_name', 'l_name', 'phone']);
        }


        return view('store-panel::pos.index', [
            'registers'       => $registers,
            'accounts'        => $accounts,
            'primaryAccount'  => $primaryAccount,
            'defaultCustomer' => $defaultCustomer ? $this->customerPayload($defaultCustomer) : null,
            'pointConfig'     => $pointConfig,
            'user'            => \App\StorePanel\Helpers\storeConfigHelper::actor(),
            'deliveryMen'       => $deliveryMen,
            'openSession'      => $openSession,
            'defaultRegisterId'=> $openSession?->pos_register_id ?: optional($registers->first())->id,
            'initialOnlineOrderId' => (int) $request->query('online_order_id', 0),
            'storeSettings'    => $storeSettings,
        ]);
    }

    public function registerStatus(Request $request)
    {
        return response()->json([
            'ok' => true,
            'session' => $this->currentOpenRegisterSession((int) $request->query('session_id', 0) ?: null),
        ]);
    }

    public function openRegister(Request $request)
    {
        $storeId = $this->currentStoreId();
        $actorId = (int) storeConfigHelper::actorId();
        $actorType = (string) storeConfigHelper::authType();
        $v = $request->validate([
            'pos_register_id' => [
                'required',
                Rule::exists('pos_registers', 'id')->where(fn ($q) => $q->where('store_id', $storeId)->where('status', 'active')),
            ],
            'opening_cash' => ['required', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($v, $storeId, $actorId, $actorType) {
            // Serialize register opening on the register row so two cashiers cannot
            // race through an empty-session check and open the same till.
            PosRegister::query()
                ->where('store_id', $storeId)
                ->whereKey((int) $v['pos_register_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $occupied = PosRegisterSession::query()
                ->where('store_id', $storeId)
                ->where('pos_register_id', (int) $v['pos_register_id'])
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($occupied) {
                $sameActor = (int) $occupied->opened_by === $actorId
                    && (! Schema::hasColumn('pos_register_sessions', 'opened_by_type')
                        || (string) $occupied->opened_by_type === $actorType);
                if ($sameActor) {
                    return response()->json([
                        'ok' => true,
                        'message' => 'This register is already open. Continuing its current session.',
                        'session' => $occupied,
                    ]);
                }
                return response()->json([
                    'ok' => false,
                    'message' => 'This register is already open by another cashier.',
                ], 422);
            }

            $sessionPayload = [
                'store_id' => $storeId,
                'pos_register_id' => (int) $v['pos_register_id'],
                'opened_by' => $actorId,
                'opened_at' => now(),
                'opening_cash' => (float) $v['opening_cash'],
                'status' => 'open',
            ];
            if (Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
                $sessionPayload['opened_by_type'] = $actorType;
            }
            $session = PosRegisterSession::create($sessionPayload);

            return response()->json([
                'ok' => true,
                'message' => 'POS register opened. Cash sales will now be tracked in this session.',
                'session' => $session,
            ]);
        });
    }

    private function currentOpenRegisterSession(?int $sessionId = null): ?PosRegisterSession
    {
        $query = PosRegisterSession::query()
            ->where('store_id', $this->currentStoreId())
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

    public function registerPreview(Request $request)
    {
        $session = $this->currentOpenRegisterSession((int) $request->query('session_id', 0) ?: null);
        if (! $session) {
            return response()->json(['ok' => false, 'message' => 'Open register session not found.'], 404);
        }

        return response()->json([
            'ok' => true,
            'session' => $session->load('register:id,name,location'),
            'summary' => $this->registerSummary($session, $this->currentStoreId()),
        ]);
    }

    public function closeRegister(Request $request)
    {
        $storeId = $this->currentStoreId();
        $actorId = (int) storeConfigHelper::actorId();
        $actorType = (string) storeConfigHelper::authType();
        $v = $request->validate([
            'session_id' => ['required', 'integer'],
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'closing_note' => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($v, $storeId, $actorId, $actorType) {
            $sessionQuery = PosRegisterSession::query()
                ->where('store_id', $storeId)
                ->where('opened_by', $actorId);
            if (Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
                $sessionQuery->where('opened_by_type', $actorType);
            }
            $session = $sessionQuery
                ->whereKey((int) $v['session_id'])
                ->where('status', 'open')
                ->lockForUpdate()
                ->firstOrFail();

            $summary = $this->registerSummary($session, $storeId);
            $closingCash = round((float) $v['closing_cash'], 2);

            $session->update([
                'closed_by' => $actorId,
                ...(Schema::hasColumn('pos_register_sessions', 'closed_by_type') ? ['closed_by_type' => $actorType] : []),
                'closed_at' => now(),
                'closing_cash' => $closingCash,
                'sales_total' => $summary['sales_total'],
                'cash_sales_total' => $summary['cash_sales_total'],
                'refund_total' => $summary['refund_total'],
                'cash_in' => $summary['cash_in'],
                'cash_out' => $summary['cash_out'],
                'expected_cash' => $summary['expected_cash'],
                'cash_difference' => round($closingCash - $summary['expected_cash'], 2),
                'closing_note' => $v['closing_note'] ?? null,
                'submitted_at' => now(),
                'status' => 'closed',
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Register submitted and closed. Open a new register session before the next sale.',
                'summary' => array_merge($summary, [
                    'closing_cash' => $closingCash,
                    'cash_difference' => round($closingCash - $summary['expected_cash'], 2),
                ]),
                'report_url' => route('store-panel.pos-register-flow.report', $session->id),
                'print_url' => route('store-panel.pos-register-flow.report.print', $session->id),
            ]);
        });
    }

    private function registerSummary(PosRegisterSession $session, int $storeId): array
    {
        $salesQuery = Sale::query()
            ->where('store_id', $storeId)
            ->where('pos_register_session_id', $session->id)
            ->where('status', '!=', 'cancelled');
        $salesTotal = (float) (clone $salesQuery)->sum('total');
        $transactionCount = (int) (clone $salesQuery)->count();

        $regularCollection = (float) DB::table('sale_payments as sp')
            ->join('sales as s', 's.id', '=', 'sp.sale_id')
            ->where('s.store_id', $storeId)
            ->where('s.pos_register_session_id', $session->id)
            ->where('s.status', '!=', 'cancelled')
            ->sum('sp.amount');

        $cashSalesTotal = (float) DB::table('sale_payments as sp')
            ->join('sales as s', 's.id', '=', 'sp.sale_id')
            ->leftJoin('payment_methods as pm', 'pm.id', '=', 'sp.payment_method_id')
            ->leftJoin('accounts as a', 'a.id', '=', 'sp.account_id')
            ->where('s.store_id', $storeId)
            ->where('s.pos_register_session_id', $session->id)
            ->where('s.status', '!=', 'cancelled')
            ->where(function ($q) {
                $q->where('pm.type', 'cash')
                    ->orWhere('pm.code', 'cash')
                    ->orWhere('a.type', 'cash');
            })
            ->sum('sp.amount');

        $restaurantCollection = 0.0;
        $restaurantCashTotal = 0.0;
        if (Schema::hasTable('restaurant_orders')
            && Schema::hasColumn('restaurant_orders', 'pos_register_session_id')) {
            $restaurantQuery = RestaurantOrder::query()
                ->where('store_id', $storeId)
                ->where('pos_register_session_id', $session->id)
                ->where('status', '!=', 'cancelled');
            $salesTotal += (float) (clone $restaurantQuery)->sum('total');
            $transactionCount += (int) (clone $restaurantQuery)->count();

            if (Schema::hasTable('store_account_transactions')
                && Schema::hasColumn('store_account_transactions', 'pos_register_session_id')) {
                $restaurantTransactions = DB::table('store_account_transactions as sat')
                    ->leftJoin('accounts as a', 'a.id', '=', 'sat.account_id')
                    ->leftJoin('payment_methods as pm', 'pm.id', '=', 'a.payment_method_id')
                    ->where('sat.store_id', $storeId)
                    ->where('sat.pos_register_session_id', $session->id)
                    ->where('sat.reference_table', 'restaurant_orders')
                    ->where('sat.dc', 'credit');
                $restaurantCollection = (float) (clone $restaurantTransactions)->sum('sat.amount');
                $restaurantCashTotal = (float) (clone $restaurantTransactions)
                    ->where(function ($q) {
                        $q->where('pm.type', 'cash')
                            ->orWhere('pm.code', 'cash')
                            ->orWhere('a.type', 'cash');
                    })->sum('sat.amount');
            }
        }

        $cashSalesTotal += $restaurantCashTotal;
        $refundTotal = Schema::hasTable('sale_returns')
            ? (float) DB::table('sale_returns')->where('store_id', $storeId)
                ->where('pos_register_session_id', $session->id)
                ->where('status', 'confirmed')->sum('refund_amount')
            : 0.0;
        $cashIn = (float) RegisterCashTransaction::query()
            ->where('pos_register_session_id', $session->id)->where('type', 'in')->sum('amount');
        $cashOut = (float) RegisterCashTransaction::query()
            ->where('pos_register_session_id', $session->id)->where('type', 'out')->sum('amount');
        $expectedCash = (float) $session->opening_cash + $cashSalesTotal + $cashIn - $cashOut - $refundTotal;

        return [
            'opening_cash' => round((float) $session->opening_cash, 2),
            'sales_total' => round($salesTotal, 2),
            'collection_total' => round($regularCollection + $restaurantCollection, 2),
            'cash_sales_total' => round($cashSalesTotal, 2),
            'refund_total' => round($refundTotal, 2),
            'cash_in' => round($cashIn, 2),
            'cash_out' => round($cashOut, 2),
            'expected_cash' => round($expectedCash, 2),
            'transaction_count' => $transactionCount,
        ];
    }

    public function cashTransaction(Request $request)
    {
        $storeId = $this->currentStoreId();
        $actorId = (int) storeConfigHelper::actorId();
        $actorType = (string) storeConfigHelper::authType();
        $v = $request->validate([
            'session_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(['in', 'out'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:120'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $sessionQuery = PosRegisterSession::query()
            ->where('store_id', $storeId)
            ->where('opened_by', $actorId);
        if (Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
            $sessionQuery->where('opened_by_type', $actorType);
        }
        $session = $sessionQuery
            ->whereKey((int) $v['session_id'])
            ->where('status', 'open')
            ->firstOrFail();

        RegisterCashTransaction::create([
            'pos_register_session_id' => $session->id,
            'type' => $v['type'],
            'amount' => $v['amount'],
            'reason' => $v['reason'] ?? null,
            'reference' => $v['reference'] ?? null,
            'note' => $v['note'] ?? null,
            'created_by' => $actorId,
            'at' => now(),
        ]);

        return response()->json(['ok' => true, 'message' => 'Register cash transaction saved.']);
    }

    public function accountsByMethod(PaymentMethod $method)
    {
        $items = Account::query()
            ->paymentTransaction()
            ->where('payment_method_id', $method->id)
            ->orderBy('name')
            ->get(['id', 'name', 'account_no', 'provider']);

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $storeId = $this->currentStoreId();
        $defaultCurrency = storeConfigHelper::currencyCode() ?: 'BDT';

        $rows = Product::query()
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->where('items.store_id', $storeId)
            ->where('items.status', 1)
            ->where('items.is_approved', 1)
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('items.name', 'like', "%{$q}%")
                        ->orWhere('items.sku', 'like', "%{$q}%")
                        ->orWhere('items.barcode', 'like', "%{$q}%")
                        ->orWhere('items.product_code', 'like', "%{$q}%")
                        ->orWhere('items.currency_code', 'like', "%{$q}%");
                });
            })
            ->select([
                'items.id',
                'items.name',
                'items.sku',
                'items.price',
                'items.b2b_price',
                'items.buy_price',
                'items.barcode',
                'items.product_code',
                'items.image',
                'items.unit_id',
                'items.currency_code',
                'items.tax',
                'items.tax_type',
                'items.discount',
                'items.discount_type',
                'items.coin',
                'items.maximum_cart_quantity',
                'items.stock',
                'item_units.unit as unit_short',
                'item_units.unit as unit_name',
            ])
            ->selectRaw('COALESCE(items.stock, 0) as opening_stock')
            ->orderBy('items.name')
            ->limit(30)
            ->get();

        $pointConfig = $this->pointConfig();

        $items = $rows->map(function ($p) use ($pointConfig, $defaultCurrency) {
            $sellPrice = storeConfigHelper::isB2b()
                ? (float) ($p->b2b_price ?? $p->price ?? 0)
                : (float) ($p->price ?? 0);
            $buyPrice = (float) ($p->buy_price ?? 0);

            $profit = $sellPrice - $buyPrice;
            $margin = $sellPrice > 0 ? ($profit / $sellPrice) * 100 : 0;

            $stock = (float) ($p->stock ?? 0);
            $coin = LoyaltyPointService::productUnitPoints($p, $sellPrice);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'product_code' => $p->product_code,

                'sell_price' => $sellPrice,
                'price' => $sellPrice,
                'buy_price' => $buyPrice,

                'stock' => $stock,
                'profit' => $profit,
                'margin' => round($margin, 2),

                'unit_short' => $p->unit_short ?: 'pc',
                'unit_name' => $p->unit_name ?: 'pc',
                'product_unit_id' => $p->unit_id,
                'unit_id' => $p->unit_id,

                'image_url' => $this->productImageUrl($p->image),
                'currency_code' => $p->currency_code ?: $defaultCurrency,

                'tax' => (float) ($p->tax ?? 0),
                'tax_type' => $p->tax_type ?: 'percent',

                'discount' => (float) ($p->discount ?? 0),
                'discount_type' => $p->discount_type ?: 'percent',

                'coin' => $coin,
                'point_value' => $this->pointsToMoney($coin, $pointConfig),

                'maximum_cart_quantity' => $p->maximum_cart_quantity,
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'items' => $items,
            'point_config' => $pointConfig,
        ]);
    }

    public function searchCustomers(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = User::forCurrentStore()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('f_name', 'like', "%{$q}%")
                        ->orWhere('l_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when(Schema::hasColumn('users', 'status'), fn($qr) => $qr->where(function ($w) {
                $w->where('status', 1)->orWhere('status', 'active');
            }))
            ->orderByRaw("COALESCE(NULLIF(name, ''), CONCAT(COALESCE(f_name, ''), ' ', COALESCE(l_name, ''))) ASC")
            ->limit(25)
            ->get();

        $items = $items->map(fn($c) => $this->customerPayload($c))->values();

        return response()->json([
            'ok' => true,
            'items' => $items,
            'point_config' => $this->pointConfig(),
        ]);
    }

    public function holdOrder(Request $request)
    {
        $v = $request->validate([
            'session_id'   => ['required', 'integer'],
            'customer_id'  => ['nullable', User::existsRuleForCurrentStore()],
            'note'         => ['nullable', 'string', 'max:255'],
            'cart'         => ['required', 'array', 'min:1'],
            'grand_total'  => ['required', 'numeric', 'min:0'],
        ]);

        $session = $this->currentOpenRegisterSession((int) $v['session_id']);
        if (! $session) {
            return response()->json(['ok' => false, 'message' => 'Open your POS register before holding an order.'], 422);
        }

        $holdNo = StoreDocumentNumberService::next(
            channel: 'HOLD', targetTable: 'pos_holds', targetColumn: 'hold_no', storeId: storeConfigHelper::storeId()
        );

        $h = PosHold::create([
            'hold_no'                 => $holdNo,
            'pos_register_session_id' => $v['session_id'],
            'held_by'                 => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            'customer_id'             => $v['customer_id'] ?? null,
            'note'                    => $v['note'] ?? null,
            'cart'                    => json_encode($v['cart']),
            'grand_total'             => $v['grand_total'],
            'status'                  => 'held',
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Order held ({$holdNo}).",
            'hold' => $h
        ]);
    }

    public function holdsList(Request $request)
    {
        $sessionId = $request->get('session_id');

        $items = PosHold::where('status', 'held')
            ->when($sessionId, fn($q) => $q->where('pos_register_session_id', $sessionId))
            ->latest('id')
            ->limit(30)
            ->get(['id', 'hold_no', 'grand_total', 'created_at', 'note']);

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function resumeHold(PosHold $hold)
    {
        if ($hold->status !== 'held') {
            return response()->json(['ok' => false, 'message' => 'Hold not available'], 422);
        }

        $hold->update(['status' => 'resumed']);

        return response()->json([
            'ok' => true,
            'cart' => json_decode($hold->cart, true),
            'hold_no' => $hold->hold_no
        ]);
    }

    public function deleteHold(PosHold $hold)
    {
        $hold->delete();
        return response()->json(['ok' => true, 'message' => 'Hold removed.']);
    }

    public function findSales(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = Sale::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where('invoice_no', 'like', "%{$q}%");
            })
            ->latest('id')
            ->limit(20)
            ->get([
                'id',
                'invoice_no',
                'sale_date',
                'sale_time',
                'total',
                'paid_amount',
                'due_amount',
                'status',
                'customer_id',
                'note',
                'created_at',
            ]);

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function findSale(Request $request)
    {
        return $this->findSales($request);
    }

    public function getSaleForEdit(Sale $sale)
    {
        $sale->load([
            'items.product',
            'items.productUnit',
            'customer',
            'payments',
        ]);

        if ($sale->status === 'cancelled') {
            return response()->json([
                'ok' => false,
                'message' => 'Cancelled sale cannot be edited.'
            ], 422);
        }

        $pointConfig = $this->pointConfig();

        $cart = $sale->items->map(function ($it) use ($pointConfig) {
            $product = $it->product;
            $coin = Schema::hasColumn('sale_items', 'coin_per_unit')
                ? (float) ($it->coin_per_unit ?? 0)
                : (float) ($product->coin ?? 0);

            return [
                'product_id'      => $it->product_id,
                'variant_id'      => $it->variant_id ?? null,
                'name'            => $it->product_name ?: ($product->name ?? 'Item'),
                'price'           => (float) $it->unit_price,
                'qty'             => (float) $it->qty,
                'stock'           => (float) ($it->stock_after ?? 0),
                'profit'          => (float) ($it->profit ?? 0),
                'margin'          => (float) ($it->profit_percent ?? 0),
                'sku'             => $it->sku ?: ($product->sku ?? null),
                'barcode'         => $it->barcode ?: ($product->barcode ?? null),
                'product_code'    => $it->product_code ?: ($product->product_code ?? null),
                'image_url'       => $product ? $this->productImageUrl($product->image) : null,
                'unit_short'      => optional($it->productUnit)->unit ?: optional($product?->unit)->unit,
                'product_unit_id' => $it->product_unit_id ?: ($product->unit_id ?? null),
                'coin'            => $coin,
                'earned_point'    => Schema::hasColumn('sale_items', 'earned_point')
                    ? (float) ($it->earned_point ?? 0)
                    : round($coin * (float) $it->qty, 3),
                'point_value'     => $this->pointsToMoney($coin, $pointConfig),
            ];
        })->values();

        $payments = $sale->payments->map(function ($p) {
            return [
                'payment_method_id' => $p->payment_method_id,
                'account_id'        => $p->account_id,
                'amount'            => (float) $p->amount,
                'reference'         => $p->reference,
            ];
        })->values();

        $pointEarned = Schema::hasColumn('sales', 'point_earned') ? (float) ($sale->point_earned ?? 0) : 0;
        $pointRedeemed = Schema::hasColumn('sales', 'point_redeemed') ? (float) ($sale->point_redeemed ?? 0) : 0;
        $pointDiscount = Schema::hasColumn('sales', 'point_discount_amount') ? (float) ($sale->point_discount_amount ?? 0) : 0;

        return response()->json([
            'ok' => true,
            'sale' => [
                'id'          => $sale->id,
                'invoice_no'  => $sale->invoice_no,
                'sale_date'   => $sale->sale_date,
                'total'       => (float) $sale->total,
                'subtotal'    => (float) $sale->subtotal,
                'discount'    => (float) $sale->discount,
                'vat'         => (float) $sale->vat,
                'paid_amount' => (float) $sale->paid_amount,
                'due_amount'  => (float) $sale->due_amount,
                'note'        => $sale->note,
                'customer'    => ($sale->customer_id && User::forCurrentStore()->find($sale->customer_id)) ? $this->customerPayload(User::forCurrentStore()->find($sale->customer_id)) : null,
                'cart'        => $cart,
                'payments'    => $payments,
                'sale_type'   => ((float) $sale->due_amount > 0) ? 'credit' : 'cash',
                'point_earned' => $pointEarned,
                'point_redeemed' => $pointRedeemed,
                'point_discount_amount' => $pointDiscount,
                'point_exchange_rate' => Schema::hasColumn('sales', 'point_exchange_rate')
                    ? (float) ($sale->point_exchange_rate ?? $pointConfig['exchange_rate'])
                    : (float) $pointConfig['exchange_rate'],
            ],
            'point_config' => $pointConfig,
        ]);
    }

    public function storeSale(Request $request)
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        $v = $request->validate([
            'session_id'   => ['required', 'integer'],
            'online_order_id' => ['nullable', 'integer'],
            'sale_type'    => ['required', Rule::in(['cash', 'credit'])],
            'customer_id'  => ['nullable', User::existsRuleForCurrentStore()],
            'affects_stock'      => ['nullable', 'boolean'],
            'allow_out_of_stock' => ['nullable', 'boolean'],

            'cart'         => ['required', 'array', 'min:1'],
            'cart.*.product_id'      => [
                'required',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],
            'cart.*.variant_id'      => ['nullable', 'exists:product_variants,id'],
            'cart.*.qty'             => ['required', 'numeric', 'min:0.001'],
            'cart.*.price'           => ['required', 'numeric', 'min:0'],
            'cart.*.product_unit_id' => ['nullable'], // controller resolves/cleans unit id // ignored if invalid; resolved from selected product unit_id

            'discount' => ['nullable', 'numeric', 'min:0'],
            'vat'      => ['nullable', 'numeric', 'min:0'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'notes'    => ['nullable', 'string', 'max:255'],

            'point_redeem_points' => ['nullable', 'numeric', 'min:0'],
            'point_redeem_amount' => ['nullable', 'numeric', 'min:0'],

            'payments' => ['nullable', 'array'],
            'payments.*.account_id'        => ['required', Account::existsRuleForCurrentStore()],
            'payments.*.amount'            => ['required', 'numeric', 'min:0.01'],
            'payments.*.reference'         => ['nullable', 'string', 'max:120'],

            'auto_print' => ['nullable', 'boolean'],
            'delivery_man_id' => [
                'nullable',
                Rule::exists('delivery_men', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId)
                        ->where('status', 1)
                        ->where('active', 1);
                }),
            ],
        ]);

        if ($v['sale_type'] === 'credit' && empty($v['customer_id'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Credit sale requires customer.'
            ], 422);
        }

        return DB::transaction(function () use ($v, $storeId, $moduleId) {
            $sessionQuery = PosRegisterSession::query()
                ->where('store_id', $storeId)
                ->where('opened_by', (int) storeConfigHelper::actorId());
            if (Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
                $sessionQuery->where('opened_by_type', (string) storeConfigHelper::authType());
            }
            $session = $sessionQuery
                ->where('id', $v['session_id'])
                ->where('status', 'open')
                ->lockForUpdate()
                ->firstOrFail();

            $onlineOrder = null;
            if (! empty($v['online_order_id'])) {
                $onlineOrder = Order::query()
                    ->where('store_id', $storeId)
                    ->whereKey((int) $v['online_order_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array($onlineOrder->order_status, ['canceled', 'failed', 'refunded'], true)) {
                    throw ValidationException::withMessages(['online_order_id' => 'This online order cannot be converted.']);
                }

                $storeCurrency = strtoupper((string) storeConfigHelper::currencyCode());
                $orderCurrency = strtoupper((string) ($onlineOrder->currency_code ?: $storeCurrency));
                if ($orderCurrency !== $storeCurrency) {
                    throw ValidationException::withMessages([
                        'online_order_id' => "Online order currency {$orderCurrency} does not match store currency {$storeCurrency}. Please correct the order/store currency before conversion.",
                    ]);
                }

                if (Sale::query()->where('online_order_id', $onlineOrder->id)->exists()) {
                    throw ValidationException::withMessages(['online_order_id' => 'This online order has already been converted to a sale.']);
                }

                // Storefront order placement already decreased items.stock.
                $v['affects_stock'] = 0;
                if (empty($v['customer_id']) && $onlineOrder->user_id && User::forCurrentStore()->whereKey($onlineOrder->user_id)->exists()) {
                    $v['customer_id'] = (int) $onlineOrder->user_id;
                }
            }

            $customer = !empty($v['customer_id'])
                ? User::forCurrentStore()->whereKey($v['customer_id'])->lockForUpdate()->first()
                : null;

            $invoiceNo = SaleInvoiceService::next('POS', $storeId);

            $sub = 0;
            foreach ($v['cart'] as $it) {
                $sub += round((float) $it['qty'] * (float) $it['price'], 2);
            }
            $sub = round($sub, 2);

            $discount = (float) ($v['discount'] ?? 0);
            $vat      = (float) ($v['vat'] ?? 0);
            $shippingCharge = (float) ($v['shipping_charge'] ?? 0);
            $total    = round(max(0, $sub - $discount + $vat + $shippingCharge), 2);

            $minimumOrder = max(0, (float) (storeConfigHelper::store()?->minimum_order ?? 0));
            if ($minimumOrder > 0 && $total + 0.0001 < $minimumOrder) {
                throw ValidationException::withMessages([
                    'cart' => 'Minimum order amount is ' . storeConfigHelper::formatAmount($minimumOrder) . '.',
                ]);
            }

            $payments = $v['payments'] ?? [];
            $prepaidOnline = ($onlineOrder && $onlineOrder->payment_status === 'paid')
                ? min($total, (float) $onlineOrder->order_amount)
                : 0.0;

            // Apply requested points before tendered cash. Older POS clients may still
            // submit the pre-point full cash amount; cap account payments to the true
            // remaining payable so point redemption works consistently.
            $point = $this->preparePointPayment($v, $customer, max(0, $total - $prepaidOnline));
            $cashCapacity = round(max(0, $total - $prepaidOnline - $point['amount']), 2);
            $adjustedPayments = [];
            $remainingCash = $cashCapacity;
            foreach ($payments as $pm) {
                if ($remainingCash <= 0) break;
                $amount = min(max(0, (float) $pm['amount']), $remainingCash);
                if ($amount <= 0) continue;
                $pm['amount'] = round($amount, 2);
                $adjustedPayments[] = $pm;
                $remainingCash = round(max(0, $remainingCash - $amount), 2);
            }
            $payments = $adjustedPayments;
            $cashPaid = round(collect($payments)->sum(fn ($pm) => (float) $pm['amount']), 2);

            $paid = round($cashPaid + $prepaidOnline + $point['amount'], 2);
            $due = round(max(0, $total - $paid), 2);

            $paymentType = 'cash';
            if ($v['sale_type'] === 'credit') {
                $paymentType = $paid > 0 ? 'mixed' : 'credit';
            } else {
                $paymentType = $due > 0.0001 ? 'mixed' : (($prepaidOnline > 0 && $cashPaid <= 0) ? 'mixed' : 'cash');
            }

            $affectsStock = (int) ($v['affects_stock'] ?? 1);
            $allowOOS     = storeConfigHelper::allowNegativeStockSale() ? 1 : 0;

            $sale = Sale::create($this->onlyExistingColumns('sales', [
                'invoice_no'              => $invoiceNo,
                'sale_date'               => now()->toDateString(),
                'sale_time'               => now()->format('H:i:s'),
                'sold_at'                 => now(),
                'is_pos'                  => 1,

                'customer_id'             => $v['customer_id'] ?? null,
                'payment_type'            => $paymentType,
                'delivery_man_id' => $v['delivery_man_id'] ?? null,

                'pos_register_id'         => $session->pos_register_id ?? null,
                'pos_register_session_id' => $session->id,
                'user_id'                 => \App\StorePanel\Helpers\storeConfigHelper::actorId(),

                'subtotal'                => $sub,
                'discount'                => $discount,
                'vat'                     => $vat,
                'shipping_charge'         => $shippingCharge,
                'total'                   => $total,

                'paid_amount'             => $paid,
                'due_amount'              => $due,
                'change_amount'           => round(max(0, $paid - $total), 2),

                'point_earned'            => 0,
                'point_redeemed'          => $point['points'],
                'point_discount_amount'   => $point['amount'],
                'point_exchange_rate'     => $point['exchange_rate'],
                'point_minimum_redeem'    => $point['minimum_point'],

                'status'                  => 'confirmed',
                'note'                    => $v['notes'] ?? null,
                'source'                  => $onlineOrder ? 'online_order' : 'pos',
                'reference_no'            => $onlineOrder ? ('ONLINE-' . $onlineOrder->id) : null,
                'online_order_id'         => $onlineOrder?->id,

            ]));

            $earnedPoints = 0;

            foreach ($v['cart'] as $it) {
                $product = Product::query()
                    ->where('store_id', $storeId)
                    ->lockForUpdate()
                    ->findOrFail($it['product_id']);
                $variant = !empty($it['variant_id'])
                    ? ProductVariant::lockForUpdate()->find($it['variant_id'])
                    : null;

                if ($variant && (int) $variant->product_id !== (int) $product->id) {
                    throw ValidationException::withMessages([
                        'cart' => 'Selected product variant does not belong to ' . $product->name . '.',
                    ]);
                }

                $qty   = (float) $it['qty'];
                $price = storeConfigHelper::isB2b()
                    ? (float) ($variant?->b2b_price ?? $product->b2b_price ?? $product->price ?? 0)
                    : (float) $it['price'];
                $lineTotal = round($qty * $price, 2);
                $buy = $variant
                    ? (float) ($variant->buy_price ?? 0)
                    : (float) ($product->buy_price ?? 0);

                $curStock = $this->currentStock($product->id, $variant?->id, $variant ? (float) ($variant->stock ?? 0) : (float) ($product->stock ?? 0));

                if ($affectsStock) {
                    if (!$allowOOS && $curStock <= 0) {
                        throw new \Exception("Stock not available for: {$product->name}");
                    }

                    if (!$allowOOS && $curStock < ($qty - 0.0000001)) {
                        throw new \Exception("Stock not enough for: {$product->name}");
                    }
                }

                $stockBefore = $curStock;
                $stockAfter  = $affectsStock ? ($stockBefore - $qty) : $stockBefore;
                $coinPerUnit = $this->productCoin($product, $price);
                $linePoint = round($coinPerUnit * $qty, 3);
                $earnedPoints += $linePoint;

                /*
                |--------------------------------------------------------------------------
                | Unit fix
                |--------------------------------------------------------------------------
                | Do not trust cart.product_unit_id from request.
                | If frontend sends product id / old id / invalid id, use product.unit_id.
                */
                $unitId = $this->resolveCartProductUnitId($it, $product);

                $item = SaleItem::create($this->onlyExistingColumns('sale_items', [
                    'sale_id'         => $sale->id,
                    'product_id'      => $product->id,
                    'variant_id'      => $variant?->id,
                    'product_unit_id' => $unitId,

                    'product_name'    => $product->name,
                    'sku'             => $product->sku,
                    'barcode'         => $product->barcode,
                    'product_code'    => $product->product_code,

                    'qty'             => $qty,
                    'qty_base'        => $qty,

                    'unit_price'      => $price,
                    'unit_price_base' => $price,

                    'line_subtotal'   => $lineTotal,
                    'line_total'      => $lineTotal,

                    'buy_price'       => $buy,
                    'buy_price_base'  => $buy,
                    'buy_total'       => round($qty * $buy, 2),

                    'profit'          => round(($qty * $price) - ($qty * $buy), 2),
                    'profit_percent'  => ($price > 0) ? round((($price - $buy) / $price) * 100, 2) : 0,

                    'stock_before'    => $stockBefore,
                    'stock_after'     => $stockAfter,

                    'coin_per_unit'   => $coinPerUnit,
                    'earned_point'    => $linePoint,
                ]));

                $this->forceFillIfColumns($item, [
                    'coin_per_unit' => $coinPerUnit,
                    'earned_point'  => $linePoint,
                ]);

                if ($affectsStock) {
                    InventoryService::move([
                        'warehouse_id' => InventoryService::defaultWarehouseId($storeId),
                        'store_id' => $storeId,
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'product_unit_id' => $item->product_unit_id ?: $this->resolveCartProductUnitId($it, $product),
                        'movement_type' => 'sale',
                        'qty' => $qty,
                        'allow_negative' => (bool) $allowOOS,
                        'cost' => $buy,
                        'date' => now()->toDateString(),
                        'source' => 'sale',
                        'source_id' => $sale->id,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'user_id' => storeConfigHelper::actorId(),
                        'note' => $invoiceNo . ($allowOOS ? ' [allow-negative]' : ''),
                    ]);
                }
            }

            $earnedPoints = $this->capEarnedPoints($earnedPoints);

            $this->forceFillIfColumns($sale, [
                'point_earned'          => $earnedPoints,
                'point_redeemed'        => $point['points'],
                'point_discount_amount' => $point['amount'],
                'point_exchange_rate'   => $point['exchange_rate'],
                'point_minimum_redeem'  => $point['minimum_point'],
                'points_awarded_at'      => $earnedPoints > 0 ? now() : null,
            ]);

            foreach ($payments as $pm) {
                $this->saveSalePaymentAndAccountTransaction($sale, $pm, 'sale', 'POS Sale Payment');
            }

            if ($customer) {
                $this->applyCustomerPoints($customer, $sale, $earnedPoints, $point['points'], 'sale');
            }

            return response()->json([
                'ok' => true,
                'message' => "Sale saved ({$invoiceNo})",
                'sale_id' => $sale->id,
                'invoice_no' => $invoiceNo,
                'receipt_url' => route('store-panel.pos.sale.receipt', $sale->id),
                'online_order_id' => $onlineOrder?->id,
                'point' => [
                    'earned' => round($earnedPoints, 3),
                    'redeemed' => round($point['points'], 3),
                    'redeem_amount' => round($point['amount'], 2),
                    'customer_balance' => $customer ? $this->getUserPointBalance($customer->fresh()) : null,
                ],
            ]);
        });
    }

    public function updateSale(Request $request, Sale $sale)
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        if ($sale->online_order_id) {
            return response()->json([
                'ok' => false,
                'message' => 'A converted online order cannot be edited as a normal POS sale. Void/reconcile the online order workflow instead.'
            ], 422);
        }

        if ($sale->status === 'cancelled') {
            return response()->json([
                'ok' => false,
                'message' => 'Cancelled sale cannot be updated.'
            ], 422);
        }

        $v = $request->validate([
            'session_id'   => ['required', 'integer'],
            'sale_type'    => ['required', Rule::in(['cash', 'credit'])],
            'customer_id'  => ['nullable', User::existsRuleForCurrentStore()],

            'affects_stock'      => ['nullable', 'boolean'],
            'allow_out_of_stock' => ['nullable', 'boolean'],

            'cart'         => ['required', 'array', 'min:1'],
            'cart.*.product_id'      => [
                'required',
                Rule::exists('items', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId);
                }),
            ],
            'cart.*.variant_id'      => ['nullable', 'exists:product_variants,id'],
            'cart.*.qty'             => ['required', 'numeric', 'min:0.001'],
            'cart.*.price'           => ['required', 'numeric', 'min:0'],
            'cart.*.product_unit_id' => ['nullable'], // controller resolves/cleans unit id // ignored if invalid; resolved from selected product unit_id

            'discount' => ['nullable', 'numeric', 'min:0'],
            'vat'      => ['nullable', 'numeric', 'min:0'],
            'shipping_charge' => ['nullable', 'numeric', 'min:0'],
            'notes'    => ['nullable', 'string', 'max:255'],

            'point_redeem_points' => ['nullable', 'numeric', 'min:0'],
            'point_redeem_amount' => ['nullable', 'numeric', 'min:0'],

            'payments' => ['nullable', 'array'],
            'payments.*.account_id'        => ['required', Account::existsRuleForCurrentStore()],
            'payments.*.amount'            => ['required', 'numeric', 'min:0.01'],
            'payments.*.reference'         => ['nullable', 'string', 'max:120'],

            'refund' => ['nullable', 'array'],
            'refund.account_id'        => ['required_with:refund', Account::existsRuleForCurrentStore()],
            'refund.amount'            => ['required_with:refund', 'numeric', 'min:0.01'],
            'refund.reference'         => ['nullable', 'string', 'max:120'],

            'auto_print' => ['nullable', 'boolean'],
        ]);

        if ($v['sale_type'] === 'credit' && empty($v['customer_id'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Credit sale requires customer.'
            ], 422);
        }

        return DB::transaction(function () use ($v, $sale, $storeId, $moduleId) {
            $sessionQuery = PosRegisterSession::query()
                ->where('store_id', $storeId)
                ->where('opened_by', (int) storeConfigHelper::actorId());
            if (Schema::hasColumn('pos_register_sessions', 'opened_by_type')) {
                $sessionQuery->where('opened_by_type', (string) storeConfigHelper::authType());
            }
            $session = $sessionQuery
                ->where('id', $v['session_id'])
                ->where('status', 'open')
                ->lockForUpdate()
                ->firstOrFail();

            $sale->load(['items', 'payments']);

            $oldPaid = (float) $sale->paid_amount;
            $oldTotal = (float) $sale->total;
            $oldPointEarned = Schema::hasColumn('sales', 'point_earned') ? (float) ($sale->point_earned ?? 0) : 0;
            $oldPointRedeemed = Schema::hasColumn('sales', 'point_redeemed') ? (float) ($sale->point_redeemed ?? 0) : 0;
            $oldPointAmount = Schema::hasColumn('sales', 'point_discount_amount') ? (float) ($sale->point_discount_amount ?? 0) : 0;
            $oldCashPaid = max(0, $oldPaid - $oldPointAmount);

            $oldCustomer = $sale->customer_id
                ? User::forCurrentStore()->whereKey($sale->customer_id)->lockForUpdate()->first()
                : null;

            if ($oldCustomer && ($oldPointEarned > 0 || $oldPointRedeemed > 0)) {
                $this->reverseCustomerPoints($oldCustomer, $sale, $oldPointEarned, $oldPointRedeemed, 'sale_edit_reverse');
            }

            $customer = !empty($v['customer_id'])
                ? User::forCurrentStore()->whereKey($v['customer_id'])->lockForUpdate()->first()
                : null;

            $sub = 0;
            foreach ($v['cart'] as $it) {
                $sub += round((float) $it['qty'] * (float) $it['price'], 2);
            }
            $sub = round($sub, 2);

            $discount = (float) ($v['discount'] ?? 0);
            $vat      = (float) ($v['vat'] ?? 0);
            $shippingCharge = (float) ($v['shipping_charge'] ?? 0);
            $total    = round(max(0, $sub - $discount + $vat + $shippingCharge), 2);

            $payments = $v['payments'] ?? [];
            $refund   = $v['refund'] ?? null;

            $extraReceive = 0;
            foreach ($payments as $pm) {
                $extraReceive += (float) $pm['amount'];
            }
            $extraReceive = round($extraReceive, 2);

            // Existing point payment is reversed above. Recalculate the new point
            // payment only against the balance remaining after cash receipts.
            $point = $this->preparePointPayment(
                $v,
                $customer,
                max(0, $total - $oldCashPaid - $extraReceive)
            );

            $refundAmount = !empty($refund) ? round((float) $refund['amount'], 2) : 0.00;

            $projectedPaidBeforeRefund = round($oldCashPaid + $extraReceive + $point['amount'], 2);
            $needRefund = round(max(0, $projectedPaidBeforeRefund - $total), 2);

            if ($needRefund > 0) {
                if ($refundAmount <= 0) {
                    throw ValidationException::withMessages([
                        'refund.amount' => 'Refund required: ' . number_format($needRefund, 2),
                    ]);
                }

                if (abs($refundAmount - $needRefund) > 0.009) {
                    throw ValidationException::withMessages([
                        'refund.amount' => 'Refund amount must be exactly ' . number_format($needRefund, 2),
                    ]);
                }
            } elseif ($refundAmount > 0) {
                throw ValidationException::withMessages([
                    'refund.amount' => 'No refund is required for this update.',
                ]);
            }

            $finalPaid = round($projectedPaidBeforeRefund - $refundAmount, 2);
            if ($finalPaid < 0) {
                $finalPaid = 0;
            }
            if ($finalPaid > $total) {
                $finalPaid = $total;
            }

            $due = round(max(0, $total - $finalPaid), 2);

            $paymentType = 'cash';
            if ($v['sale_type'] === 'credit') {
                $paymentType = $finalPaid > 0 ? 'mixed' : 'credit';
            } else {
                $paymentType = $due > 0.0001 ? 'mixed' : 'cash';
            }

            $affectsStock = (int) ($v['affects_stock'] ?? 1);
            $allowOOS     = storeConfigHelper::allowNegativeStockSale() ? 1 : 0;

            InventoryService::reverseSource('sale', (int) $sale->id, $storeId);

            foreach ($sale->payments as $p) {
                if ($p->account_id) {
                    AccountTransaction::create([
                        'account_id'      => $p->account_id,
                        'pos_register_session_id' => $sale->pos_register_session_id,
                        'dc'              => 'debit',
                        'amount'          => (float) $p->amount,
                        'type'            => 'sale_edit_reverse',
                        'reference_no'    => $sale->invoice_no,
                        'reference_id'    => $sale->id,
                        'reference_table' => 'sales',
                        'tx_date'         => now()->toDateString(),
                        'remark'          => 'POS Sale Edit Reverse',
                        'group_uuid'      => null,
                        'created_by'      => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    ]);
                }
            }

            SalePayment::where('sale_id', $sale->id)->delete();
            SaleItem::where('sale_id', $sale->id)->delete();

            $sale->update($this->onlyExistingColumns('sales', [
                'sale_date'               => now()->toDateString(),
                'sale_time'               => now()->format('H:i:s'),
                'sold_at'                 => now(),
                'customer_id'             => $v['customer_id'] ?? null,
                'payment_type'            => $paymentType,
                'pos_register_id'         => $session->pos_register_id ?? null,
                'pos_register_session_id' => $session->id,
                'user_id'                 => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'subtotal'                => $sub,
                'discount'                => $discount,
                'vat'                     => $vat,
                'shipping_charge'         => $shippingCharge,
                'total'                   => $total,
                'paid_amount'             => $finalPaid,
                'due_amount'              => $due,
                'change_amount'           => 0,
                'point_earned'            => 0,
                'point_redeemed'          => $point['points'],
                'point_discount_amount'   => $point['amount'],
                'point_exchange_rate'     => $point['exchange_rate'],
                'point_minimum_redeem'    => $point['minimum_point'],
                'note'                    => $v['notes'] ?? null,
                'status'                  => 'confirmed',
            ]));

            $earnedPoints = 0;

            foreach ($v['cart'] as $it) {
                $product = Product::query()
                    ->where('store_id', $storeId)
                    ->lockForUpdate()
                    ->findOrFail($it['product_id']);
                $variant = !empty($it['variant_id'])
                    ? ProductVariant::lockForUpdate()->find($it['variant_id'])
                    : null;

                if ($variant && (int) $variant->product_id !== (int) $product->id) {
                    throw ValidationException::withMessages([
                        'cart' => 'Selected product variant does not belong to ' . $product->name . '.',
                    ]);
                }

                $qty   = (float) $it['qty'];
                $price = storeConfigHelper::isB2b()
                    ? (float) ($variant?->b2b_price ?? $product->b2b_price ?? $product->price ?? 0)
                    : (float) $it['price'];
                $lineTotal = round($qty * $price, 2);

                $buy = $variant
                    ? (float) ($variant->buy_price ?? 0)
                    : (float) ($product->buy_price ?? 0);

                $curStock = $this->currentStock($product->id, $variant?->id, $variant ? (float) ($variant->stock ?? 0) : (float) ($product->stock ?? 0));

                if ($affectsStock) {
                    if (!$allowOOS && $curStock <= 0) {
                        throw new \Exception("Stock not available for: {$product->name}");
                    }

                    if (!$allowOOS && $curStock < ($qty - 0.0000001)) {
                        throw new \Exception("Stock not enough for: {$product->name}");
                    }
                }

                $stockBefore = $curStock;
                $stockAfter  = $affectsStock ? ($stockBefore - $qty) : $stockBefore;
                $coinPerUnit = $this->productCoin($product, $price);
                $linePoint = round($coinPerUnit * $qty, 3);
                $earnedPoints += $linePoint;

                /*
                |--------------------------------------------------------------------------
                | Unit fix
                |--------------------------------------------------------------------------
                | Do not trust cart.product_unit_id from request.
                | If frontend sends product id / old id / invalid id, use product.unit_id.
                */
                $unitId = $this->resolveCartProductUnitId($it, $product);

                $item = SaleItem::create($this->onlyExistingColumns('sale_items', [
                    'sale_id'         => $sale->id,
                    'product_id'      => $product->id,
                    'variant_id'      => $variant?->id,
                    'product_unit_id' => $unitId,

                    'product_name'    => $product->name,
                    'sku'             => $product->sku,
                    'barcode'         => $product->barcode,
                    'product_code'    => $product->product_code,

                    'qty'             => $qty,
                    'qty_base'        => $qty,

                    'unit_price'      => $price,
                    'unit_price_base' => $price,

                    'line_subtotal'   => $lineTotal,
                    'line_total'      => $lineTotal,

                    'buy_price'       => $buy,
                    'buy_price_base'  => $buy,
                    'buy_total'       => round($qty * $buy, 2),

                    'profit'          => round(($qty * $price) - ($qty * $buy), 2),
                    'profit_percent'  => ($price > 0) ? round((($price - $buy) / $price) * 100, 2) : 0,

                    'stock_before'    => $stockBefore,
                    'stock_after'     => $stockAfter,

                    'coin_per_unit'   => $coinPerUnit,
                    'earned_point'    => $linePoint,
                ]));

                $this->forceFillIfColumns($item, [
                    'coin_per_unit' => $coinPerUnit,
                    'earned_point'  => $linePoint,
                ]);

                if ($affectsStock) {
                    InventoryService::move([
                        'warehouse_id' => InventoryService::defaultWarehouseId($storeId),
                        'store_id' => $storeId,
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'product_unit_id' => $item->product_unit_id ?: $this->resolveCartProductUnitId($it, $product),
                        'movement_type' => 'sale',
                        'qty' => $qty,
                        'allow_negative' => (bool) $allowOOS,
                        'cost' => $buy,
                        'date' => now()->toDateString(),
                        'source' => 'sale',
                        'source_id' => $sale->id,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'user_id' => storeConfigHelper::actorId(),
                        'note' => $sale->invoice_no . ' (updated)' . ($allowOOS ? ' [allow-negative]' : ''),
                    ]);
                }
            }

            $earnedPoints = $this->capEarnedPoints($earnedPoints);

            $this->forceFillIfColumns($sale, [
                'point_earned'          => $earnedPoints,
                'point_redeemed'        => $point['points'],
                'point_discount_amount' => $point['amount'],
                'point_exchange_rate'   => $point['exchange_rate'],
                'point_minimum_redeem'  => $point['minimum_point'],
                'points_awarded_at'      => $earnedPoints > 0 ? now() : null,
            ]);

            foreach ($payments as $pm) {
                $this->saveSalePaymentAndAccountTransaction($sale, $pm, 'sale', 'POS Sale Additional Payment Update');
            }

            if (!empty($refund)) {
                $refundAccountId = (int) $refund['account_id'];
                $refundAmt       = (float) $refund['amount'];

                $refundAccount = Account::query()
                    ->paymentTransaction()
                    ->whereKey($refundAccountId)
                    ->first();

                if (! $refundAccount) {
                    throw new \Exception('Invalid refund payment account selection.');
                }

                AccountTransaction::create([
                    'account_id'       => $refundAccountId,
                    'pos_register_session_id' => $sale->pos_register_session_id,
                    'dc'               => 'debit',
                    'amount'           => $refundAmt,
                    'type'             => 'sale_refund',
                    'reference_no'     => $sale->invoice_no,
                    'reference_id'     => $sale->id,
                    'reference_table'  => 'sales',
                    'tx_date'          => now()->toDateString(),
                    'remark'           => 'POS Sale Edit Refund',
                    'group_uuid'       => null,
                    'created_by'       => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                ]);
            }

            if ($customer) {
                $this->applyCustomerPoints($customer, $sale, $earnedPoints, $point['points'], 'sale_update');
            }

            return response()->json([
                'ok' => true,
                'message' => "Sale updated ({$sale->invoice_no})",
                'sale_id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'receipt_url' => route('store-panel.pos.sale.receipt', $sale->id),
                'financials' => [
                    'old_total'      => round($oldTotal, 2),
                    'old_paid'       => round($oldPaid, 2),
                    'old_point_amount' => round($oldPointAmount, 2),
                    'new_total'      => round($total, 2),
                    'extra_receive'  => round($extraReceive, 2),
                    'refund_amount'  => round($refundAmount, 2),
                    'point_amount'   => round($point['amount'], 2),
                    'point_redeemed' => round($point['points'], 3),
                    'point_earned'   => round($earnedPoints, 3),
                    'final_paid'     => round($finalPaid, 2),
                    'final_due'      => round($due, 2),
                ],
            ]);
        });
    }

    public function voidSale(Sale $sale)
    {
        if ($sale->status === 'cancelled') {
            return response()->json(['ok' => false, 'message' => 'Already cancelled'], 422);
        }

        return DB::transaction(function () use ($sale) {
            $sale->load('items');

            if (! $sale->online_order_id) {
                InventoryService::reverseSource('sale', (int) $sale->id, $this->currentStoreId());
            }

            $pays = SalePayment::where('sale_id', $sale->id)->get();

            foreach ($pays as $p) {
                if ($p->account_id) {
                    AccountTransaction::create([
                        'account_id'      => $p->account_id,
                        'pos_register_session_id' => $sale->pos_register_session_id,
                        'dc'              => 'debit',
                        'amount'          => (float) $p->amount,
                        'type'            => 'sale_return',
                        'reference_no'    => $sale->invoice_no,
                        'reference_id'    => $sale->id,
                        'reference_table' => 'sales',
                        'tx_date'         => now()->toDateString(),
                        'remark'          => 'POS Sale Void',
                        'group_uuid'      => null,
                        'created_by'      => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    ]);
                }
            }

            $customer = $sale->customer_id
                ? User::forCurrentStore()->whereKey($sale->customer_id)->lockForUpdate()->first()
                : null;

            if ($customer) {
                $earned = Schema::hasColumn('sales', 'point_earned') ? (float) ($sale->point_earned ?? 0) : 0;
                $redeemed = Schema::hasColumn('sales', 'point_redeemed') ? (float) ($sale->point_redeemed ?? 0) : 0;

                if ($earned > 0 || $redeemed > 0) {
                    $this->reverseCustomerPoints($customer, $sale, $earned, $redeemed, 'sale_void');
                }
            }

            $sale->update($this->onlyExistingColumns('sales', [
                'status' => 'cancelled',
                'point_earned' => 0,
                'point_redeemed' => 0,
                'point_discount_amount' => 0,
                'points_awarded_at' => null,
            ]));

            return response()->json([
                'ok' => true,
                'message' => 'Sale voided successfully.'
            ]);
        });
    }

    private function pointConfig(): array
    {
        return LoyaltyPointService::config($this->currentStoreId());
    }

    private function pointsToMoney(float $points, ?array $config = null): float
    {
        $config = $config ?: $this->pointConfig();
        $rate = max(0.000001, (float) ($config['exchange_rate'] ?? 100));

        return round($points / $rate, 2);
    }

    private function moneyToPoints(float $amount, ?array $config = null): float
    {
        $config = $config ?: $this->pointConfig();
        $rate = max(0.000001, (float) ($config['exchange_rate'] ?? 100));
        return ceil($amount * $rate);
    }

    private function productCoin(Product $product, ?float $unitPrice = null): float
    {
        return LoyaltyPointService::productUnitPoints(
            $product,
            $unitPrice ?? (float) ($product->price ?? 0),
            $this->currentStoreId()
        );
    }

    private function capEarnedPoints(float $points): float
    {
        return LoyaltyPointService::capEarned($points, $this->currentStoreId());
    }

    private function preparePointPayment(array $payload, ?User $customer, float $maximumAmount): array
    {
        $config = $this->pointConfig();
        $rate = max(0.000001, (float) ($config['exchange_rate'] ?? 100));
        $minimum = (float) ($config['minimum_point'] ?? 0);

        $amount = round((float) ($payload['point_redeem_amount'] ?? 0), 2);
        $points = round((float) ($payload['point_redeem_points'] ?? 0), 3);

        if ($amount <= 0 && $points <= 0) {
            return [
                'points' => 0.0,
                'amount' => 0.0,
                'exchange_rate' => $rate,
                'minimum_point' => $minimum,
            ];
        }

        if (!$config['enabled']) {
            throw new \Exception('Point payment is disabled.');
        }

        if (!$customer) {
            throw new \Exception('Please select a customer to use points.');
        }

        if ($points <= 0 && $amount > 0) {
            $points = $this->moneyToPoints($amount, $config);
        }

        // Never trust a client-supplied money amount independently from points.
        // Points are canonical and the discount is always derived server-side.
        $points = round(max(0, $points), 3);
        $amount = $this->pointsToMoney($points, $config);

        if ($minimum > 0 && $points < $minimum) {
            throw new \Exception('Minimum redeem point is ' . number_format($minimum, 0) . '.');
        }

        $available = $this->getUserPointBalance($customer);

        if ($points > $available + 0.0001) {
            throw new \Exception('Customer does not have enough points.');
        }

        if ($amount > $maximumAmount + 0.0001) {
            throw new \Exception('Point payment cannot be greater than the remaining payable amount.');
        }

        return [
            'points' => $points,
            'amount' => $amount,
            'exchange_rate' => $rate,
            'minimum_point' => $minimum,
        ];
    }

    private function customerPayload(User $customer): array
    {
        $config = $this->pointConfig();
        $points = $this->getUserPointBalance($customer);

        $name = trim(($customer->f_name ?? '') . ' ' . ($customer->l_name ?? ''));
        if ($name === '') {
            $name = (string) $customer->name;
        }

        return [
            'id' => $customer->id,
            'name' => $name,
            'mobile' => $customer->phone,
            'phone' => $customer->phone,
            'code' => $customer->code,
            'email' => $customer->email,
            'wallet_balance' => (float) ($customer->wallet_balance ?? 0),
            'loyalty_point' => $points,
            'point_money' => $this->pointsToMoney($points, $config),
            'minimum_point' => (float) $config['minimum_point'],
            'exchange_rate' => (float) $config['exchange_rate'],
        ];
    }

    private function currentStock(int $productId, ?int $variantId, float $openingStock): float
    {
        if ($variantId) {
            return (float) (ProductVariant::query()->whereKey($variantId)->value('stock') ?? 0);
        }

        return (float) (Product::query()->whereKey($productId)->value('stock') ?? 0);
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        return collect($data)
            ->filter(fn($value, $key) => Schema::hasColumn($table, $key))
            ->all();
    }

    private function forceFillIfColumns($model, array $data): void
    {
        $table = $model->getTable();
        $data = $this->onlyExistingColumns($table, $data);

        if (!$data) {
            return;
        }

        $model->forceFill($data)->save();
    }

    private function saveSalePaymentAndAccountTransaction(Sale $sale, array $payment, string $type, string $remark): void
    {
        $accountId = ! empty($payment['account_id']) ? (int) $payment['account_id'] : 0;
        $amount = (float) $payment['amount'];

        $account = Account::query()
            ->paymentTransaction()
            ->with('method:id,name,code,type')
            ->whereKey($accountId)
            ->first();

        if (! $account) {
            throw new \Exception('Select a valid cash, bank or mobile bank account.');
        }

        SalePayment::create($this->onlyExistingColumns('sale_payments', [
            'sale_id'           => $sale->id,
            'payment_method_id' => $account->payment_method_id,
            'account_id'        => $account->id,
            'method'            => $account->method?->name ?: $account->provider ?: $account->name,
            'amount'            => $amount,
            'reference'         => $payment['reference'] ?? null,
        ]));

        AccountTransaction::create($this->onlyExistingColumns('store_account_transactions', [
            'account_id'       => $account->id,
            'pos_register_session_id' => $sale->pos_register_session_id,
            'dc'               => 'credit',
            'amount'           => $amount,
            'type'             => $type,
            'reference_no'     => $sale->invoice_no,
            'reference_id'     => $sale->id,
            'reference_table'  => 'sales',
            'tx_date'          => now()->toDateString(),
            'remark'           => $remark,
            'group_uuid'       => null,
            'created_by'       => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
        ]));
    }

    private function applyCustomerPoints(User $customer, Sale $sale, float $earned, float $redeemed, string $source): void
    {
        if ($redeemed > 0) {
            LoyaltyPointService::debit(
                $customer,
                $redeemed,
                $sale->invoice_no,
                $source . '_redeem',
                ['sale_id' => $sale->id, 'point_discount_amount' => $this->pointsToMoney($redeemed)],
                'pos_point_redeem'
            );
        }

        if ($earned > 0) {
            $result = LoyaltyPointService::creditFromStore(
                $customer,
                $earned,
                $sale->invoice_no,
                $source . '_earn',
                [
                    'sale_id' => $sale->id,
                    'invoice_no' => $sale->invoice_no,
                    'sale_total' => (float) $sale->total,
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                ],
                'order_place'
            );

            if (abs((float) $result['granted'] - $earned) > 0.0005) {
                $this->forceFillIfColumns($sale, [
                    'point_earned' => (float) $result['granted'],
                    'points_awarded_at' => (float) $result['granted'] > 0 ? now() : null,
                ]);
            }
        }
    }

    private function reverseCustomerPoints(User $customer, Sale $sale, float $oldEarned, float $oldRedeemed, string $source): void
    {
        $availableAfterRedeemRefund = LoyaltyPointService::balance($customer) + max(0, $oldRedeemed);

        if ($oldEarned > $availableAfterRedeemRefund + 0.0005) {
            throw ValidationException::withMessages([
                'customer_id' => 'This sale cannot be changed because the customer has already spent some of its earned points.',
            ]);
        }

        // Refund redeemed points first. This restores the pre-sale balance before
        // removing points earned by the old sale and prevents capped partial reversal.
        if ($oldRedeemed > 0) {
            LoyaltyPointService::credit(
                $customer,
                $oldRedeemed,
                $sale->invoice_no,
                $source . '_redeem_refund',
                ['sale_id' => $sale->id, 'reason' => $source],
                'admin_adjustment'
            );
        }

        if ($oldEarned > 0) {
            LoyaltyPointService::debit(
                $customer,
                $oldEarned,
                $sale->invoice_no,
                $source . '_earned_reverse',
                ['sale_id' => $sale->id, 'reason' => $source],
                'admin_adjustment'
            );

            LoyaltyPointService::refundToStore(
                $oldEarned,
                $sale->invoice_no,
                $source . '_store_refund',
                [
                    'sale_id' => $sale->id,
                    'invoice_no' => $sale->invoice_no,
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                ],
                null,
                (int) $customer->id
            );
        }
    }

    private function getUserPointBalance(User $customer): float
    {
        return LoyaltyPointService::balance($customer);
    }

    public function repairInvalidProductUnits()
    {
        /*
        |--------------------------------------------------------------------------
        | Optional one-time repair
        |--------------------------------------------------------------------------
        | Route this temporarily if your items.unit_id contains values missing from
        | units.id. It sets invalid items.unit_id to first available units.id.
        */
        $storeId = $this->currentStoreId();
        $firstUnitId = DB::table('units')->orderBy('id')->value('id');

        if (! $firstUnitId) {
            return response()->json([
                'ok' => false,
                'message' => 'No unit found in units table. Please create at least one unit first.',
            ], 422);
        }

        $fixed = Product::query()
            ->where('store_id', $storeId)
            ->where(function ($query) {
                $query->whereNull('unit_id')
                    ->orWhereNotIn('unit_id', DB::table('units')->select('id'));
            })
            ->update(['unit_id' => $firstUnitId]);

        return response()->json([
            'ok' => true,
            'message' => 'Invalid product unit IDs repaired.',
            'fixed' => $fixed,
            'unit_id' => $firstUnitId,
        ]);
    }


    private function resolveCartProductUnitId(array $cartRow, Product $product): ?int
    {
        /*
        |--------------------------------------------------------------------------
        | Product Unit FK Safe Resolver
        |--------------------------------------------------------------------------
        | sale_items.product_unit_id has FK to units.id.
        | Some old products may have items.unit_id = 1 while units.id = 1 does not
        | exist anymore. So we never insert a unit id unless it exists in units.
        */
        $candidateIds = [
            $cartRow['product_unit_id'] ?? null,
            $cartRow['unit_id'] ?? null,
            $product->unit_id ?? null,
        ];

        foreach ($candidateIds as $candidateId) {
            if ($candidateId === null || $candidateId === '' || ! is_numeric($candidateId)) {
                continue;
            }

            $candidateId = (int) $candidateId;

            if ($candidateId > 0 && DB::table('units')->where('id', $candidateId)->exists()) {
                return $candidateId;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Final fallback
        |--------------------------------------------------------------------------
        | If you want sale_items.product_unit_id required visually, we use the first
        | existing unit. If no unit exists, return null. The FK allows SET NULL,
        | so product_unit_id must be nullable in DB.
        */
        $firstUnitId = DB::table('units')->orderBy('id')->value('id');

        return $firstUnitId ? (int) $firstUnitId : null;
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

    private function productImageUrl(?string $image): ?string
    {
        if (!$image) {
            return null;
        }

        return str_contains($image, '/')
            ? asset($image)
            : asset('products/' . $image);
    }

    public function receipt(Sale $sale)
    {
        $sale->load([
            'items.product',
            'items.productUnit',
            'customer',
            'user',
            'payments.paymentMethod',
            'payments.account',
        ]);

        return view('store-panel::pos.receipt_80mm', compact('sale'));
    }
}
