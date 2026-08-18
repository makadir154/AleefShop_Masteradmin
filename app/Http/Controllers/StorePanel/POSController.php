<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\EcommerceOrder;
use App\Models\Order;

use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\StoreActivityService;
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
use App\Models\StorePanel\StockMovement;
use App\Models\StorePanel\User;
use App\StorePanel\Services\StoreDocumentNumberService;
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
    public function index()
    {
        $storeId = storeConfigHelper::storeId();
        $zoneId = storeConfigHelper::zoneId();
        $storeSettings = storeConfigHelper::store();

        // Always keep one usable register and an open session for the logged-in
        // StorePanel actor. This removes the repeated register-selection step.
        $openSession = $this->ensureOpenRegisterSession();
        $registers = PosRegister::where('status', 'active')->orderBy('name')->get();

        $methods = PaymentMethod::where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);

        $primaryAccount = Account::query()
            ->where('is_primary', 1)
            ->first(['id', 'payment_method_id']);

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
            'methods'         => $methods,
            'primaryAccount'  => $primaryAccount,
            'defaultCustomer' => $defaultCustomer ? $this->customerPayload($defaultCustomer) : null,
            'pointConfig'     => $pointConfig,
            'user'            => \App\StorePanel\Helpers\storeConfigHelper::actor(),
            'deliveryMen'       => $deliveryMen,
            'openSession'      => $openSession,
            'defaultRegisterId'=> $openSession?->pos_register_id,
            'storeSettings'    => $storeSettings,
        ]);
    }

    public function registerStatus()
    {
        $session = PosRegisterSession::query()
            ->where('opened_by', storeConfigHelper::actorId())
            ->where('status', 'open')
            ->latest('id')
            ->first();

        return response()->json(['ok' => true, 'session' => $session]);
    }

    public function openRegister(Request $request)
    {
        $v = $request->validate([
            'pos_register_id' => ['required', 'exists:pos_registers,id'],
            'opening_cash'    => ['nullable', 'numeric', 'min:0'],
        ]);

        $already = PosRegisterSession::where('opened_by', \App\StorePanel\Helpers\storeConfigHelper::actorId())
            ->where('status', 'open')
            ->exists();

        if ($already) {
            $session = PosRegisterSession::where('opened_by', \App\StorePanel\Helpers\storeConfigHelper::actorId())
                ->where('status', 'open')
                ->latest('id')
                ->first();

            return response()->json([
                'ok' => true,
                'message' => 'Register is already open.',
                'session' => $session,
            ]);
        }

        $s = PosRegisterSession::create([
            'pos_register_id' => $v['pos_register_id'],
            'opened_by'       => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            'opened_at'       => now(),
            'opening_cash'    => $v['opening_cash'] ?? 0,
            'status'          => 'open',
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Register opened.',
            'session' => $s
        ]);
    }

    private function ensureOpenRegisterSession(): PosRegisterSession
    {
        $actorId = (int) \App\StorePanel\Helpers\storeConfigHelper::actorId();

        return DB::transaction(function () use ($actorId) {
            $session = PosRegisterSession::where('opened_by', $actorId)
                ->where('status', 'open')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($session) {
                return $session;
            }

            $register = PosRegister::where('status', 'active')->orderBy('id')->lockForUpdate()->first();

            if (! $register) {
                $register = PosRegister::create([
                    'name' => 'Main Register',
                    'location' => 'Main Counter',
                    'status' => 'active',
                ]);
            }

            return PosRegisterSession::create([
                'pos_register_id' => $register->id,
                'opened_by' => $actorId,
                'opened_at' => now(),
                'opening_cash' => 0,
                'status' => 'open',
            ]);
        });
    }

    public function closeRegister(Request $request)
    {
        $v = $request->validate([
            'session_id'   => ['required', 'exists:pos_register_sessions,id'],
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'closing_note' => ['nullable','string','max:255'],
        ]);

        $s = PosRegisterSession::where('id', $v['session_id'])
            ->where('opened_by', storeConfigHelper::actorId())
            ->where('status', 'open')
            ->firstOrFail();

        $salesTotal = Sale::where('pos_register_session_id', $s->id)->where('status', 'confirmed')->sum('total');
        $cashSalesTotal = (float) DB::table('sale_payments as sp')
            ->join('sales as sa','sp.sale_id','=','sa.id')
            ->join('payment_methods as pm','sp.payment_method_id','=','pm.id')
            ->where('sa.pos_register_session_id',$s->id)
            ->where('sa.status','confirmed')
            ->where('pm.type','cash')
            ->sum('sp.amount');

        $cashRefundTotal = 0.0;
        if (Schema::hasTable('sale_return_payments') && Schema::hasTable('sale_returns')) {
            $cashRefundTotal = (float) DB::table('sale_return_payments as srp')
                ->join('sale_returns as sr', 'srp.sale_return_id', '=', 'sr.id')
                ->join('payment_methods as rpm', 'srp.payment_method_id', '=', 'rpm.id')
                ->where('sr.store_id', storeConfigHelper::storeId())
                ->where('sr.pos_register_session_id', $s->id)
                ->where('sr.status', 'confirmed')
                ->where('rpm.type', 'cash')
                ->sum('srp.amount');
        }

        $cashIn  = RegisterCashTransaction::where('pos_register_session_id', $s->id)->where('type', 'in')->sum('amount');
        $cashOut = RegisterCashTransaction::where('pos_register_session_id', $s->id)->where('type', 'out')->sum('amount');
        $expectedCash = round((float) $s->opening_cash + $cashSalesTotal + $cashIn - $cashOut - $cashRefundTotal, 2);

        $s->update([
            'closed_by'    => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            'closed_at'    => now(),
            'closing_cash' => $v['closing_cash'],
            'sales_total'  => $salesTotal,
            'refund_total' => $cashRefundTotal,
            'cash_in'      => $cashIn,
            'cash_out'     => $cashOut,
            'cash_sales_total' => $cashSalesTotal,
            'expected_cash' => $expectedCash,
            'cash_difference' => round((float) $v['closing_cash'] - $expectedCash, 2),
            'closing_note' => $v['closing_note'] ?? null,
            'submitted_at' => now(),
            'status'       => 'closed',
        ]);

        StoreActivityService::log('cash_register_closed','pos','Cash register submitted',['session_id'=>$s->id,'expected_cash'=>$s->expected_cash,'closing_cash'=>$s->closing_cash,'difference'=>$s->cash_difference],$s->id,'REG-'.$s->id);
        return response()->json(['ok' => true, 'message' => 'Register submitted and closed.', 'session'=>$s->fresh()]);
    }

    public function cashTransaction(Request $request)
    {
        $v = $request->validate([
            'session_id' => ['required', 'exists:pos_register_sessions,id'],
            'type'       => ['required', Rule::in(['in', 'out'])],
            'amount'     => ['required', 'numeric', 'min:0.01'],
            'reason'     => ['nullable', 'string', 'max:120'],
            'reference'  => ['nullable', 'string', 'max:120'],
            'note'       => ['nullable', 'string', 'max:255'],
        ]);

        $s = PosRegisterSession::where('id', $v['session_id'])
            ->where('opened_by', storeConfigHelper::actorId())
            ->where('status', 'open')
            ->firstOrFail();

        RegisterCashTransaction::create([
            'pos_register_session_id' => $s->id,
            'type'       => $v['type'],
            'amount'     => $v['amount'],
            'reason'     => $v['reason'] ?? null,
            'reference'  => $v['reference'] ?? null,
            'note'       => $v['note'] ?? null,
            'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            'at'         => now(),
        ]);

        return response()->json(['ok' => true, 'message' => 'Cash transaction saved.']);
    }

    public function accountsByMethod(PaymentMethod $method)
    {
        $items = Account::where('payment_method_id', $method->id)
            ->where('is_active', 1)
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

            $stock = (float) $p->opening_stock + (float) $p->in_qty - (float) $p->out_qty;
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
            'session_id'   => ['required', 'exists:pos_register_sessions,id'],
            'customer_id'  => ['nullable', User::existsRuleForCurrentStore()],
            'note'         => ['nullable', 'string', 'max:255'],
            'cart'         => ['required', 'array', 'min:1'],
            'grand_total'  => ['required', 'numeric', 'min:0'],
        ]);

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
            'session_id'   => ['required', 'exists:pos_register_sessions,id'],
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
            'payments.*.payment_method_id' => ['required', 'exists:payment_methods,id'],
            'payments.*.account_id'        => ['nullable', 'exists:accounts,id'],
            'payments.*.amount'            => ['required', 'numeric', 'min:0.01'],
            'payments.*.reference'         => ['nullable', 'string', 'max:120'],

            'auto_print' => ['nullable', 'boolean'],
            'ecommerce_order_id' => ['nullable','integer','exists:ecommerce_orders,id'],
            'online_order_id' => ['nullable','integer','exists:orders,id'],
            'checkout_started_at' => ['nullable','date'],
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
            $session = PosRegisterSession::where('id', $v['session_id'])
                ->where('opened_by', storeConfigHelper::actorId())
                ->where('status', 'open')
                ->lockForUpdate()
                ->firstOrFail();

            $sourceOrder = null;
            if (!empty($v['ecommerce_order_id'])) {
                $sourceOrder = EcommerceOrder::query()
                    ->where('store_id', $storeId)
                    ->whereKey((int) $v['ecommerce_order_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
                if ($sourceOrder->sale_id) {
                    throw ValidationException::withMessages(['ecommerce_order_id' => 'This online order is already converted to a sale.']);
                }
                if ($sourceOrder->order_status === 'cancelled') {
                    throw ValidationException::withMessages(['ecommerce_order_id' => 'Cancelled online order cannot be converted to sale.']);
                }
                if ($sourceOrder->customer_id) {
                    $v['customer_id'] = (int) $sourceOrder->customer_id;
                }
            }

            $coreOrder = null;
            if (!empty($v['online_order_id'])) {
                if ($sourceOrder) {
                    throw ValidationException::withMessages(['online_order_id' => 'Only one online order source can be converted at a time.']);
                }
                $coreOrder = Order::query()
                    ->where('store_id', $storeId)
                    ->whereKey((int) $v['online_order_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
                if (in_array($coreOrder->order_status, ['canceled','cancelled','refunded','failed'], true)) {
                    throw ValidationException::withMessages(['online_order_id' => 'Cancelled/refunded/failed online order cannot be converted.']);
                }
                if (Sale::query()->where('store_id', $storeId)->where('online_order_id', $coreOrder->id)->exists()) {
                    throw ValidationException::withMessages(['online_order_id' => 'This online order is already converted to a sale.']);
                }
                if ($coreOrder->user_id && !$coreOrder->is_guest) {
                    $v['customer_id'] = (int) $coreOrder->user_id;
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

            if ($sourceOrder) {
                $discount = (float) $sourceOrder->discount + (float) $sourceOrder->coupon_discount + (float) $sourceOrder->point_discount_amount;
                $vat = (float) $sourceOrder->vat;
                $shippingCharge = (float) $sourceOrder->shipping_charge;
                $total = round((float) $sourceOrder->total, 2);
            } elseif ($coreOrder) {
                $total = round((float) $coreOrder->order_amount, 2);
                // Preserve the authoritative website/app total while keeping POS item rows usable.
                // Online checkout already includes item discounts/tax/delivery in order_amount.
                $discount = max(0, round($sub - $total, 2));
                $vat = 0.0;
                $shippingCharge = max(0, round($total - $sub, 2));
            } else {
                $discount = (float) ($v['discount'] ?? 0);
                $vat = (float) ($v['vat'] ?? 0);
                $shippingCharge = (float) ($v['shipping_charge'] ?? 0);
                $total = round(max(0, $sub - $discount + $vat + $shippingCharge), 2);
            }

            $minimumOrder = max(0, (float) (storeConfigHelper::store()?->minimum_order ?? 0));
            if (!$sourceOrder && !$coreOrder && $minimumOrder > 0 && $total + 0.0001 < $minimumOrder) {
                throw ValidationException::withMessages([
                    'cart' => 'Minimum order amount is ' . storeConfigHelper::formatAmount($minimumOrder) . '.',
                ]);
            }

            $payments = $v['payments'] ?? [];
            $cashPaid = 0;
            foreach ($payments as $pm) {
                $cashPaid += (float) $pm['amount'];
            }
            $cashPaid = round($cashPaid, 2);

            // Points may only cover the amount still due after cash/account payments.
            // This prevents point redemption from producing cash change.
            $point = ($sourceOrder || $coreOrder)
                ? [
                    'points' => $sourceOrder ? (float) ($sourceOrder->point_redeemed ?? 0) : 0.0,
                    'amount' => 0.0, // already included in source order total
                    'exchange_rate' => (float) ($sourceOrder?->point_exchange_rate ?? $this->pointConfig()['exchange_rate']),
                    'minimum_point' => (float) $this->pointConfig()['minimum_point'],
                ]
                : $this->preparePointPayment($v, $customer, max(0, $total - $cashPaid));

            $previousOnlinePaid = $sourceOrder ? (float) $sourceOrder->paid_amount : 0.0;
            if ($coreOrder) {
                $previousOnlinePaid = (float) $coreOrder->payments()->where('payment_status','paid')->sum('amount');
            }
            $paid = round($previousOnlinePaid + $cashPaid + $point['amount'], 2);
            $due = round(max(0, $total - $paid), 2);

            $paymentType = 'cash';
            if ($v['sale_type'] === 'credit') {
                $paymentType = $paid > 0 ? 'mixed' : 'credit';
            } else {
                $paymentType = $due > 0.0001 ? 'mixed' : 'cash';
            }

            $affectsStock = (!empty($v['ecommerce_order_id']) || !empty($v['online_order_id'])) ? 0 : (int) ($v['affects_stock'] ?? 1);
            $allowOOS     = (int) ($v['allow_out_of_stock'] ?? 0);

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
                'point_discount_amount'   => $sourceOrder ? (float) ($sourceOrder->point_discount_amount ?? 0) : ($coreOrder ? 0 : $point['amount']),
                'point_exchange_rate'     => $point['exchange_rate'],
                'point_minimum_redeem'    => $point['minimum_point'],

                'status'                  => 'confirmed',
                'note'                    => $v['notes'] ?? null,
                'source'                  => !empty($v['ecommerce_order_id']) ? 'ecommerce_order' : (!empty($v['online_order_id']) ? 'online_order' : 'pos'),
                'ecommerce_order_id'      => $v['ecommerce_order_id'] ?? null,
                'online_order_id'         => $v['online_order_id'] ?? null,
                'checkout_started_at'     => $v['checkout_started_at'] ?? null,
                'checkout_duration_seconds' => !empty($v['checkout_started_at']) ? max(0, now()->diffInSeconds(\Illuminate\Support\Carbon::parse($v['checkout_started_at']))) : null,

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
                $price = ($sourceOrder || $coreOrder)
                    ? (float) $it['price']
                    : (storeConfigHelper::isB2b()
                        ? (float) ($variant?->b2b_price ?? $product->b2b_price ?? $product->price ?? 0)
                        : (float) $it['price']);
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
                    StockMovement::create([
                        'product_id'      => $product->id,
                        'variant_id'      => $variant?->id,
                        'product_unit_id' => $item->product_unit_id ?: $this->resolveCartProductUnitId($it, $product),
                        'date'            => now()->toDateString(),
                        'type'            => 'out',
                        'quantity'        => $qty,
                        'source'          => 'sale',
                        'source_id'       => $sale->id,
                        'note'            => $invoiceNo,
                    ]);
                }
            }

            $earnedPoints = $coreOrder ? 0.0 : $this->capEarnedPoints($earnedPoints);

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
                $this->applyCustomerPoints($customer, $sale, $earnedPoints, ($sourceOrder || $coreOrder) ? 0 : $point['points'], 'sale');
            }

            if ($sourceOrder) {
                $sourceOrder->update([
                    'sale_id' => $sale->id,
                    'converted_at' => now(),
                    'converted_by' => storeConfigHelper::actorId(),
                    'order_status' => 'confirmed',
                ]);
            }
            StoreActivityService::log('sale_created','pos','POS sale completed',['total'=>$sale->total,'checkout_duration_seconds'=>$sale->checkout_duration_seconds,'ecommerce_order_id'=>$v['ecommerce_order_id'] ?? null,'online_order_id'=>$v['online_order_id'] ?? null],$sale->id,$sale->invoice_no);

            return response()->json([
                'ok' => true,
                'message' => "Sale saved ({$invoiceNo})",
                'sale_id' => $sale->id,
                'invoice_no' => $invoiceNo,
                'receipt_url' => route('store-panel.pos.sale.receipt', $sale->id),
                'point' => [
                    'earned' => round($earnedPoints, 3),
                    'redeemed' => round($point['points'], 3),
                    'redeem_amount' => round($point['amount'], 2),
                    'customer_balance' => $customer ? $this->getUserPointBalance($customer->fresh()) : null,
                ],
            ]);
        });
    }

    public function onlineOrder(EcommerceOrder $order)
    {
        abort_if($order->sale_id, 409, 'This online order is already converted to a sale.');
        abort_if($order->order_status === 'cancelled', 422, 'Cancelled online order cannot be converted to sale.');

        $order->load('items');
        $items = $order->items->map(function ($item) {
            $product = Product::query()->find($item->product_id);
            $qty = max(0.001, (float) ($item->qty ?? $item->quantity ?? 0));
            $lineTotal = (float) ($item->line_total ?? $item->total ?? ($qty * (float) ($item->unit_price ?? 0)));
            $effectivePrice = round($lineTotal / $qty, 4);

            return [
                'product_id' => (int) $item->product_id,
                'variant_id' => $item->product_variant_id ?? null,
                'name' => $item->product_name ?? $product?->name,
                'sku' => $item->sku ?? $product?->sku,
                'barcode' => $item->barcode ?? $product?->barcode,
                'product_code' => $item->product_code ?? $product?->product_code,
                'qty' => $qty,
                'price' => $effectivePrice,
                'product_unit_id' => $product?->unit_id,
                'stock' => (float) ($product?->stock ?? 0),
                'coin' => (float) ($product?->coin ?? 0),
            ];
        })->values();

        $customer = $order->customer_id ? User::forCurrentStore()->find($order->customer_id) : null;

        return response()->json([
            'ok' => true,
            'order' => [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'customer' => $customer ? $this->customerPayload($customer) : null,
                'discount' => (float) $order->discount + (float) $order->coupon_discount + (float) $order->point_discount_amount,
                'vat' => (float) $order->vat,
                'shipping_charge' => (float) $order->shipping_charge,
                'total' => (float) $order->total,
                'note' => 'Online order '.$order->order_no.' • '.($order->shipping_address ?? ''),
                'paid_amount' => (float) $order->paid_amount,
                'due_amount' => (float) $order->due_amount,
                'items' => $items,
            ],
        ]);
    }

    public function coreOnlineOrder(Order $order)
    {
        abort_unless((int) $order->store_id === $this->currentStoreId(), 404);
        abort_if(in_array($order->order_status, ['canceled','cancelled','refunded','failed'], true), 422, 'Cancelled/refunded/failed order cannot be converted.');
        abort_if(Sale::query()->where('online_order_id', $order->id)->exists(), 409, 'This online order is already converted to a sale.');

        $order->load(['details.item', 'payments']);
        $items = $order->details->map(function ($detail) {
            $product = Product::query()->find($detail->item_id);
            return [
                'product_id' => (int) $detail->item_id,
                'variant_id' => null,
                'name' => $detail->item?->name ?? $product?->name ?? ('Item #'.$detail->item_id),
                'sku' => $product?->sku,
                'barcode' => $product?->barcode,
                'product_code' => $product?->product_code,
                'qty' => (float) $detail->quantity,
                'price' => (float) $detail->price,
                'product_unit_id' => $product?->unit_id,
                'stock' => (float) ($product?->stock ?? 0),
                'coin' => (float) ($product?->coin ?? 0),
            ];
        })->filter(fn ($row) => $row['product_id'] > 0)->values();

        $customer = (!$order->is_guest && $order->user_id) ? User::forCurrentStore()->find($order->user_id) : null;
        $paid = (float) $order->payments->where('payment_status', 'paid')->sum('amount');
        $cartSubtotal = (float) $items->sum(fn ($item) => (float) $item['qty'] * (float) $item['price']);
        $targetTotal = round((float) $order->order_amount, 2);
        $displayDiscount = max(0, round($cartSubtotal - $targetTotal, 2));
        $displayShipping = max(0, round($targetTotal - $cartSubtotal, 2));

        return response()->json(['ok' => true, 'order' => [
            'id' => $order->id,
            'order_no' => '#'.$order->id,
            'customer' => $customer ? $this->customerPayload($customer) : null,
            'discount' => $displayDiscount,
            'vat' => 0,
            'shipping_charge' => $displayShipping,
            'total' => $targetTotal,
            'note' => 'Website/App online order #'.$order->id,
            'paid_amount' => $paid,
            'due_amount' => max(0, (float) $order->order_amount - $paid),
            'items' => $items,
        ]]);
    }

    public function updateSale(Request $request, Sale $sale)
    {
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();

        if ($sale->status === 'cancelled') {
            return response()->json([
                'ok' => false,
                'message' => 'Cancelled sale cannot be updated.'
            ], 422);
        }

        $v = $request->validate([
            'session_id'   => ['required', 'exists:pos_register_sessions,id'],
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
            'notes'    => ['nullable', 'string', 'max:255'],

            'point_redeem_points' => ['nullable', 'numeric', 'min:0'],
            'point_redeem_amount' => ['nullable', 'numeric', 'min:0'],

            'payments' => ['nullable', 'array'],
            'payments.*.payment_method_id' => ['required', 'exists:payment_methods,id'],
            'payments.*.account_id'        => ['nullable', 'exists:accounts,id'],
            'payments.*.amount'            => ['required', 'numeric', 'min:0.01'],
            'payments.*.reference'         => ['nullable', 'string', 'max:120'],

            'refund' => ['nullable', 'array'],
            'refund.payment_method_id' => ['required_with:refund', 'exists:payment_methods,id'],
            'refund.account_id'        => ['required_with:refund', 'exists:accounts,id'],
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
            $session = PosRegisterSession::where('id', $v['session_id'])
                ->where('opened_by', storeConfigHelper::actorId())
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
            $total    = round(max(0, $sub - $discount + $vat), 2);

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
            $allowOOS     = (int) ($v['allow_out_of_stock'] ?? 0);

            foreach ($sale->items as $oldItem) {
                $hasSaleMove = StockMovement::query()
                    ->where('source', 'sale')
                    ->where('source_id', $sale->id)
                    ->where('product_id', $oldItem->product_id)
                    ->when(
                        $oldItem->variant_id,
                        fn($q) => $q->where('variant_id', $oldItem->variant_id),
                        fn($q) => $q->whereNull('variant_id')
                    )
                    ->where('type', 'out')
                    ->exists();

                if ($hasSaleMove) {
                    StockMovement::create([
                        'product_id'      => $oldItem->product_id,
                        'variant_id'      => $oldItem->variant_id,
                        'product_unit_id' => $oldItem->product_unit_id,
                        'date'            => now()->toDateString(),
                        'type'            => 'in',
                        'quantity'        => (float) $oldItem->qty,
                        'source'          => 'sale_edit_reverse',
                        'source_id'       => $sale->id,
                        'note'            => 'Reverse old ' . $sale->invoice_no,
                    ]);
                }
            }

            foreach ($sale->payments as $p) {
                if ($p->account_id) {
                    AccountTransaction::create([
                        'account_id'      => $p->account_id,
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
                    StockMovement::create([
                        'product_id'      => $product->id,
                        'variant_id'      => $variant?->id,
                        'product_unit_id' => $item->product_unit_id ?: $this->resolveCartProductUnitId($it, $product),
                        'date'            => now()->toDateString(),
                        'type'            => 'out',
                        'quantity'        => $qty,
                        'source'          => 'sale',
                        'source_id'       => $sale->id,
                        'note'            => $sale->invoice_no . ' (updated)',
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
                $refundMethodId  = (int) $refund['payment_method_id'];
                $refundAccountId = (int) $refund['account_id'];
                $refundAmt       = (float) $refund['amount'];

                $ok = Account::where('id', $refundAccountId)
                    ->where('payment_method_id', $refundMethodId)
                    ->exists();

                if (!$ok) {
                    throw new \Exception('Invalid refund account selection.');
                }

                AccountTransaction::create([
                    'account_id'       => $refundAccountId,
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

            foreach ($sale->items as $it) {
                $qty = (float) $it->qty;

                $hasSaleMove = StockMovement::query()
                    ->where('source', 'sale')
                    ->where('source_id', $sale->id)
                    ->where('product_id', $it->product_id)
                    ->when(
                        $it->variant_id,
                        fn($q) => $q->where('variant_id', $it->variant_id),
                        fn($q) => $q->whereNull('variant_id')
                    )
                    ->where('type', 'out')
                    ->exists();

                if (!$hasSaleMove) {
                    continue;
                }

                $alreadyReversed = StockMovement::query()
                    ->where('source', 'sale_void')
                    ->where('source_id', $sale->id)
                    ->where('product_id', $it->product_id)
                    ->when(
                        $it->variant_id,
                        fn($q) => $q->where('variant_id', $it->variant_id),
                        fn($q) => $q->whereNull('variant_id')
                    )
                    ->where('type', 'in')
                    ->exists();

                if ($alreadyReversed) {
                    continue;
                }

                StockMovement::create([
                    'product_id'      => $it->product_id,
                    'variant_id'      => $it->variant_id ?? null,
                    'product_unit_id' => $it->product_unit_id ?? null,
                    'date'            => now()->toDateString(),
                    'type'            => 'in',
                    'quantity'        => $qty,
                    'source'          => 'sale_void',
                    'source_id'       => $sale->id,
                    'note'            => 'Void ' . $sale->invoice_no,
                ]);
            }

            $pays = SalePayment::where('sale_id', $sale->id)->get();

            foreach ($pays as $p) {
                if ($p->account_id) {
                    AccountTransaction::create([
                        'account_id'      => $p->account_id,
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
        $inQuery = StockMovement::query()
            ->where('product_id', $productId)
            ->where('type', 'in')
            ->where(function ($q) {
                $q->whereNull('source')->orWhere('source', '!=', 'opening');
            });

        $outQuery = StockMovement::query()
            ->where('product_id', $productId)
            ->where('type', 'out')
            ->where(function ($q) {
                $q->whereNull('source')->orWhere('source', '!=', 'opening');
            });

        if ($variantId) {
            $inQuery->where('variant_id', $variantId);
            $outQuery->where('variant_id', $variantId);
        } else {
            $inQuery->whereNull('variant_id');
            $outQuery->whereNull('variant_id');
        }

        return $openingStock + (float) $inQuery->sum('quantity') - (float) $outQuery->sum('quantity');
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
        $methodId  = (int) $payment['payment_method_id'];
        $accountId = !empty($payment['account_id']) ? (int) $payment['account_id'] : null;
        $amount    = (float) $payment['amount'];

        if ($accountId) {
            $ok = Account::where('id', $accountId)
                ->where('payment_method_id', $methodId)
                ->exists();

            if (!$ok) {
                throw new \Exception('Invalid account selection.');
            }
        }

        SalePayment::create([
            'sale_id'           => $sale->id,
            'payment_method_id' => $methodId,
            'account_id'        => $accountId,
            'amount'            => $amount,
            'reference'         => $payment['reference'] ?? null,
        ]);

        if ($accountId) {
            AccountTransaction::create([
                'account_id'       => $accountId,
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
            ]);
        }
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
