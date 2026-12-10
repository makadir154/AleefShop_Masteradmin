<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Services\CountryTaxPolicyResolver;
use App\Services\OrderRewardSettlementService;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\AddOn;
use App\Models\StorePanel\ProductBundle;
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
use App\StorePanel\Services\PosNegativeStockPolicyService;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\StoreConfig;
use App\StorePanel\Services\LoyaltyPointService;
use App\StorePanel\Services\SaleInvoiceService;
use App\Models\StorePanel\EcommerceOrder;
use App\StorePanel\Services\EcommerceOrderWorkflowService;


class POSController extends Controller
{
    public function index(Request $request)
    {
        $storeId = storeConfigHelper::storeId();
        $zoneId = storeConfigHelper::zoneId();
        $storeSettings = storeConfigHelper::store();
        $storeConfig = StoreConfig::query()->where('store_id', $storeId)->first();
        $vatProfile = app(CountryTaxPolicyResolver::class)->effectiveForStore(
            (int) $storeId,
            $storeConfig,
            $storeSettings
        );
        $deliveryOptions = $this->deliveryOptionsForStore($storeSettings, $storeConfig);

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
        if (($deliveryOptions['home_delivery'] || $deliveryOptions['online_delivery']) && $storeSettings?->self_delivery_system) {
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
            'storeConfig'      => $storeConfig,
            'vatProfile'       => $vatProfile,
            'deliveryOptions'  => $deliveryOptions,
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
            $register = PosRegister::query()
                ->where('store_id', $storeId)
                ->whereKey((int) $v['pos_register_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $location = $this->resolveRegisterLocation($register, $storeId);
            $register->forceFill($location)->save();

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
                'branch_id' => $location['branch_id'],
                'cash_counter_id' => $location['cash_counter_id'],
                'warehouse_id' => $location['warehouse_id'],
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

    private function resolveRegisterLocation(PosRegister $register, int $storeId): array
    {
        $branch = DB::table('branches')
            ->where('store_id', $storeId)
            ->where('is_default', 1)
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();

        if (! $branch) {
            $mainType = DB::table('branches')
                ->where('store_id', $storeId)
                ->where('branch_type', 'main')
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->first();

            if ($mainType) {
                DB::table('branches')->where('id', $mainType->id)->update([
                    'is_default' => 1,
                    'is_active' => 1,
                    'updated_at' => now(),
                ]);
                $branch = DB::table('branches')->where('id', $mainType->id)->first();
            }

            $existingMain = $branch ?: DB::table('branches')
                ->where('store_id', $storeId)
                ->where('code', 'MAIN-S' . $storeId)
                ->first();

            if (! $branch && $existingMain) {
                DB::table('branches')->where('id', $existingMain->id)->update([
                    'deleted_at' => null,
                    'is_default' => 1,
                    'is_active' => 1,
                    'updated_at' => now(),
                ]);
                $branch = DB::table('branches')->where('id', $existingMain->id)->first();
            } elseif (! $branch) {
                $branchId = DB::table('branches')->insertGetId([
                    'store_id' => $storeId,
                    'code' => 'MAIN-S' . $storeId,
                    'name' => 'Main Branch',
                    'branch_type' => 'main',
                    'is_default' => 1,
                    'is_active' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $branch = DB::table('branches')->where('id', $branchId)->first();
            }
        }

        $vendorId = (int) storeConfigHelper::vendorId();
        $warehouseId = (int) ($register->warehouse_id ?: InventoryService::defaultWarehouseIdForStore($storeId, $vendorId ?: null));
        $warehouse = DB::table('warehouses')
            ->where('id', $warehouseId)
            ->where('store_id', $storeId)
            ->when($vendorId > 0, fn ($query) => $query->where(fn ($scope) => $scope->where('vendor_id', $vendorId)->orWhereNull('vendor_id')))
            ->where('is_active', 1)
            ->lockForUpdate()
            ->first();

        abort_unless($warehouse, 422, 'Register warehouse is inactive or outside this store.');

        $branchId = (int) ($register->branch_id ?: ($warehouse->branch_id ?: $branch->id));
        $ownedBranch = DB::table('branches')
            ->where('id', $branchId)
            ->where('store_id', $storeId)
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->exists();
        abort_unless($ownedBranch, 422, 'Register branch is inactive or outside this store.');

        if ($warehouse->branch_id && (int) $warehouse->branch_id !== $branchId) {
            abort(422, 'The register warehouse belongs to a different branch.');
        }

        if (! $warehouse->branch_id) {
            DB::table('warehouses')->where('id', $warehouseId)->where('store_id', $storeId)->update([
                'branch_id' => $branchId,
                'updated_at' => now(),
            ]);
        }

        $counter = $register->cash_counter_id
            ? DB::table('cash_counters')->where('id', $register->cash_counter_id)->where('store_id', $storeId)->where('branch_id', $branchId)->where('is_active', 1)->whereNull('deleted_at')->first()
            : null;

        if (! $counter) {
            $counter = DB::table('cash_counters')
                ->where('store_id', $storeId)
                ->where('branch_id', $branchId)
                ->where('is_default', 1)
                ->where('is_active', 1)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->first();
        }

        if (! $counter) {
            $existingCounter = DB::table('cash_counters')
                ->where('branch_id', $branchId)
                ->where('code', 'MAIN-POS-' . $storeId)
                ->first();

            if ($existingCounter) {
                DB::table('cash_counters')->where('id', $existingCounter->id)->update([
                    'deleted_at' => null,
                    'is_default' => 1,
                    'is_active' => 1,
                    'updated_at' => now(),
                ]);
                $counter = DB::table('cash_counters')->where('id', $existingCounter->id)->first();
            } else {
                $counterId = DB::table('cash_counters')->insertGetId([
                    'store_id' => $storeId,
                    'branch_id' => $branchId,
                    'code' => 'MAIN-POS-' . $storeId,
                    'name' => 'Main Cash Counter',
                    'counter_type' => 'pos',
                    'is_default' => 1,
                    'is_active' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $counter = DB::table('cash_counters')->where('id', $counterId)->first();
            }
        }

        abort_unless($counter && (int) $counter->branch_id === $branchId && (int) $counter->is_active === 1 && empty($counter->deleted_at), 422, 'Cash counter must be active and belong to the same branch as the register.');

        return [
            'branch_id' => $branchId,
            'cash_counter_id' => (int) $counter->id,
            'warehouse_id' => $warehouseId,
        ];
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

        // Blind-count rule: no monetary aggregate is returned to the cashier.
        // Even total sales could reveal the expected drawer amount in a cash-only shift.
        $summary = $this->registerSummary($session, $this->currentStoreId());

        return response()->json([
            'ok' => true,
            'session' => [
                'id' => $session->id,
                'pos_register_id' => $session->pos_register_id,
                'opened_at' => $session->opened_at,
                'opening_cash' => (float) $session->opening_cash,
                'status' => $session->status,
                'register' => $session->register()->first(['id', 'name', 'location']),
            ],
            'summary' => [
                'transaction_count' => (int) $summary['transaction_count'],
                'finance_totals_hidden' => true,
            ],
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
            'declared_tenders' => ['nullable', 'array'],
            'declared_tenders.*' => ['numeric', 'min:0'],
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

            abort_if($session->locked_at || $session->blind_close_submitted_at, 409, 'This POS session has already been submitted and locked.');

            if (! $session->warehouse_id || ! $session->branch_id || ! $session->cash_counter_id) {
                throw ValidationException::withMessages([
                    'session_id' => 'This session has no verified Branch, Warehouse and Cash Counter. Close it only after location mapping is repaired.',
                ]);
            }

            $existing = DB::table('pos_session_reconciliations')
                ->where('pos_register_session_id', $session->id)
                ->lockForUpdate()
                ->first();

            abort_if($existing, 409, 'A reconciliation already exists for this POS session.');

            $summary = $this->registerSummary($session, $storeId);
            $declaredCash = round((float) $v['closing_cash'], 2);
            $expectedCash = round((float) $summary['expected_cash'], 2);
            $cashVariance = round($declaredCash - $expectedCash, 2);
            $declaredTenders = collect($v['declared_tenders'] ?? [])
                ->mapWithKeys(fn ($amount, $code) => [strtolower(trim((string) $code)) => round((float) $amount, 2)])
                ->all();
            if (isset($declaredTenders['cash']) && abs((float) $declaredTenders['cash'] - $declaredCash) > 0.009) {
                throw ValidationException::withMessages([
                    'declared_tenders.cash' => 'The declared cash tender must equal the counted closing cash.',
                ]);
            }
            $declaredTenders['cash'] = $declaredCash;
            $expectedTenders = $this->registerTenderSummary($session, $storeId);
            // The cash tender expected for reconciliation is the drawer total:
            // opening float + cash receipts + cash-in - cash-out - cash refunds.
            $expectedTenders['cash'] = $expectedCash;
            ksort($expectedTenders);
            $currencyCode = DB::table('warehouses')
                ->where('id', $session->warehouse_id)
                ->where('store_id', $storeId)
                ->value('currency_code') ?: config('currency.default', 'BDT');
            $now = now();

            $reconciliationId = DB::table('pos_session_reconciliations')->insertGetId([
                'store_id' => $storeId,
                'branch_id' => $session->branch_id,
                'cash_counter_id' => $session->cash_counter_id,
                'pos_register_id' => $session->pos_register_id,
                'pos_register_session_id' => $session->id,
                'currency_code' => strtoupper(substr((string) $currencyCode, 0, 3)),
                'declared_cash' => $declaredCash,
                'expected_cash' => $expectedCash,
                'cash_variance' => $cashVariance,
                'declared_tenders' => json_encode($declaredTenders, JSON_THROW_ON_ERROR),
                'expected_tenders' => json_encode($expectedTenders, JSON_THROW_ON_ERROR),
                'status' => 'pending',
                'submitted_by' => $actorId,
                'submitted_by_type' => $actorType,
                'submitted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $session->update([
                'closed_by' => $actorId,
                ...(Schema::hasColumn('pos_register_sessions', 'closed_by_type') ? ['closed_by_type' => $actorType] : []),
                'closed_at' => $now,
                'closing_cash' => $declaredCash,
                'cashier_declared_cash' => $declaredCash,
                'sales_total' => $summary['sales_total'],
                'cash_sales_total' => $summary['cash_sales_total'],
                'refund_total' => $summary['refund_total'],
                'cash_in' => $summary['cash_in'],
                'cash_out' => $summary['cash_out'],
                'expected_cash' => $expectedCash,
                'cash_difference' => $cashVariance,
                'closing_note' => $v['closing_note'] ?? null,
                'submitted_at' => $now,
                'blind_close_submitted_at' => $now,
                'finance_review_status' => 'pending',
                'finance_variance' => $cashVariance,
                'locked_at' => $now,
                'status' => 'closed',
            ]);

            DB::table('aleefshop_audit_events')->insert([
                'event_key' => 'pos.cashier.blind_close_submitted',
                'subject_type' => 'pos_register_session',
                'subject_id' => $session->id,
                'actor_id' => $actorId,
                'actor_type' => $actorType,
                'store_id' => $storeId,
                'branch_id' => $session->branch_id,
                'cash_counter_id' => $session->cash_counter_id,
                'ip_address' => request()->ip(),
                'request_id' => request()->header('X-Request-ID') ?: (string) \Illuminate\Support\Str::uuid(),
                'before_data' => json_encode(['status' => 'open'], JSON_THROW_ON_ERROR),
                'after_data' => json_encode([
                    'status' => 'closed',
                    'reconciliation_id' => $reconciliationId,
                    'declared_cash' => $declaredCash,
                    'declared_tenders' => $declaredTenders,
                    'finance_review_status' => 'pending',
                ], JSON_THROW_ON_ERROR),
                'reason' => $v['closing_note'] ?? null,
                'occurred_at' => $now,
            ]);

            // Do not return any system totals or a computed variance to the cashier.
            return response()->json([
                'ok' => true,
                'message' => 'Cash count submitted. Your POS session is locked and is awaiting an independent Finance review.',
                'session_id' => $session->id,
                'reconciliation_id' => $reconciliationId,
                'finance_status' => 'pending',
                'report_url' => route('store-panel.pos-register-flow.report', $session->id),
                'print_url' => route('store-panel.pos-register-flow.report.print', $session->id),
            ], 202);
        });
    }

    private function registerTenderSummary(PosRegisterSession $session, int $storeId): array
    {
        $tenders = [];

        $salesTenders = DB::table('sale_payments as sp')
            ->join('sales as s', 's.id', '=', 'sp.sale_id')
            ->leftJoin('payment_methods as pm', 'pm.id', '=', 'sp.payment_method_id')
            ->where('s.store_id', $storeId)
            ->where('s.pos_register_session_id', $session->id)
            ->where('s.status', '!=', 'cancelled')
            ->selectRaw("LOWER(COALESCE(NULLIF(pm.code, ''), NULLIF(pm.name, ''), 'other')) AS tender_code, SUM(sp.amount) AS amount")
            ->groupBy('pm.code', 'pm.name')
            ->get();

        foreach ($salesTenders as $row) {
            $code = (string) $row->tender_code;
            $tenders[$code] = round(($tenders[$code] ?? 0) + (float) $row->amount, 2);
        }

        if (Schema::hasTable('store_account_transactions')
            && Schema::hasColumn('store_account_transactions', 'pos_register_session_id')) {
            $restaurantTenders = DB::table('store_account_transactions as sat')
                ->leftJoin('accounts as a', 'a.id', '=', 'sat.account_id')
                ->leftJoin('payment_methods as pm', 'pm.id', '=', 'a.payment_method_id')
                ->where('sat.store_id', $storeId)
                ->where('sat.pos_register_session_id', $session->id)
                ->where('sat.reference_table', 'restaurant_orders')
                ->where('sat.dc', 'credit')
                ->selectRaw("LOWER(COALESCE(NULLIF(pm.code, ''), NULLIF(pm.name, ''), a.type, 'other')) AS tender_code, SUM(sat.amount) AS amount")
                ->groupBy('pm.code', 'pm.name', 'a.type')
                ->get();

            foreach ($restaurantTenders as $row) {
                $code = (string) $row->tender_code;
                $tenders[$code] = round(($tenders[$code] ?? 0) + (float) $row->amount, 2);
            }
        }

        ksort($tenders);

        return $tenders;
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
        // Cash refunds are already represented in cash_out by SaleReturnService. Non-cash refunds do not move the drawer.
        $expectedCash = (float) $session->opening_cash + $cashSalesTotal + $cashIn - $cashOut;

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

    /**
     * Normalize the product's configured add-on ID list. Older rows may hold
     * JSON strings or object-like entries, while current product forms save IDs.
     */
    private function normalizeProductAddOnIds($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        return collect($raw)
            ->map(function ($value) {
                if (is_array($value)) {
                    return $value['id'] ?? $value['addon_id'] ?? $value['add_on_id'] ?? null;
                }
                if (is_object($value)) {
                    return $value->id ?? $value->addon_id ?? $value->add_on_id ?? null;
                }
                return $value;
            })
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Resolve cashier-selected add-ons against the product's configured add-ons
     * and the current store's active add-on records. Never trust browser prices.
     * Returns normalized cart rows plus the server-calculated add-on total.
     */
    private function resolvePosCartAddOns(array $cart, int $storeId): array
    {
        $grandAddOnTotal = 0.0;

        foreach ($cart as $index => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $cart[$index]['_resolved_add_ons'] = [];
            $cart[$index]['_addon_line_total'] = 0.0;

            // Bundles are expanded into component products by the caller. No
            // add-ons are implicitly attached to bundle components.
            if ($productId <= 0) {
                continue;
            }

            $product = Product::query()
                ->where('store_id', $storeId)
                ->where('module_id', $this->currentModuleId())
                ->findOrFail($productId);
            $allowedIds = $this->normalizeProductAddOnIds($product->add_ons);

            $requestedRows = collect($item['add_ons'] ?? [])
                ->map(function ($row) {
                    if (is_numeric($row)) {
                        return ['id' => (int) $row, 'quantity' => 1.0];
                    }
                    if (! is_array($row)) {
                        return null;
                    }
                    return [
                        'id' => (int) ($row['id'] ?? $row['addon_id'] ?? $row['add_on_id'] ?? 0),
                        'quantity' => (float) ($row['quantity'] ?? $row['qty'] ?? 1),
                    ];
                })
                ->filter(fn ($row) => is_array($row) && $row['id'] > 0 && $row['quantity'] > 0)
                ->groupBy('id')
                ->map(fn ($rows, $id) => [
                    'id' => (int) $id,
                    'quantity' => round((float) $rows->sum('quantity'), 3),
                ])
                ->values();

            if ($requestedRows->isEmpty()) {
                continue;
            }

            foreach ($requestedRows as $requested) {
                if (! in_array((int) $requested['id'], $allowedIds, true)) {
                    throw ValidationException::withMessages([
                        'cart' => 'An add-on is not assigned to product ' . $product->name . '.',
                    ]);
                }
            }

            $requestedIds = $requestedRows->pluck('id')->all();
            $models = AddOn::query()
                ->where('store_id', $storeId)
                ->where('status', 1)
                ->whereIn('id', $requestedIds)
                ->get(['id', 'name', 'price'])
                ->keyBy('id');

            if ($models->count() !== count($requestedIds)) {
                throw ValidationException::withMessages([
                    'cart' => 'One or more selected add-ons are no longer active. Refresh the product and try again.',
                ]);
            }

            $snapshot = [];
            $unitAddOnTotal = 0.0;
            foreach ($requestedRows as $requested) {
                $addon = $models->get((int) $requested['id']);
                $price = round(max(0, (float) $addon->price), 2);
                $quantity = (float) $requested['quantity'];
                $snapshot[] = [
                    'id' => (int) $addon->id,
                    'name' => (string) $addon->name,
                    'price' => $price,
                    'quantity' => $quantity,
                ];
                $unitAddOnTotal += $price * $quantity;
            }

            $lineAddOnTotal = round($unitAddOnTotal * (float) ($item['qty'] ?? 0), 2);
            $cart[$index]['_resolved_add_ons'] = $snapshot;
            $cart[$index]['_addon_line_total'] = $lineAddOnTotal;
            $grandAddOnTotal += $lineAddOnTotal;
        }

        return [$cart, round($grandAddOnTotal, 2)];
    }

    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $storeId = $this->currentStoreId();
        $moduleId = $this->currentModuleId();
        $isPharmacySearch = $request->routeIs('store-panel.pharmacy.suggest');
        $defaultCurrency = storeConfigHelper::currencyCode() ?: 'BDT';

        $rows = Product::query()
            ->leftJoin('units as item_units', 'items.unit_id', '=', 'item_units.id')
            ->where('items.store_id', $storeId)
            ->where('items.module_id', $moduleId)
            ->where(function ($statusQuery) use ($isPharmacySearch) {
                $statusQuery->where('items.status', 1);
                if ($isPharmacySearch) {
                    $statusQuery->orWhere('items.status', 'active');
                }
            })
            ->where(function ($approvalQuery) use ($isPharmacySearch) {
                $approvalQuery->where('items.is_approved', 1);
                if ($isPharmacySearch) {
                    $approvalQuery->orWhereNull('items.is_approved');
                }
            })
            ->when($q, function ($qr) use ($q) {
                $like = "%{$q}%";
                $qr->where(function ($w) use ($like) {
                    $w->where('items.name', 'like', $like)
                        ->orWhere('items.sku', 'like', $like)
                        ->orWhere('items.barcode', 'like', $like)
                        ->orWhere('items.product_code', 'like', $like)
                        ->orWhere('items.currency_code', 'like', $like)
                        // Older products keep their variant rows in items.variations.
                        ->orWhere('items.variations', 'like', $like)
                        // Also support variants already present in the normalized table.
                        ->orWhereHas('variants', function ($variants) use ($like) {
                            $variants->where('name', 'like', $like)
                                ->orWhere('sku', 'like', $like)
                                ->orWhere('barcode', 'like', $like);
                        });
                });
            })
            ->with('variants')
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
                'items.point',
                'items.maximum_cart_quantity',
                'items.stock',
                'items.expiry_date',
                'items.variations',
                'items.add_ons',
                'item_units.unit as unit_short',
                'item_units.unit as unit_name',
            ])
            ->selectRaw('COALESCE(items.stock, 0) as opening_stock')
            ->orderBy('items.name')
            ->limit(30)
            ->get();

        // Products created before the POS variant integration only have the
        // JSON variation rows. Create their normalized records once so the
        // existing sale/inventory/return pipeline can use variant_id normally.
        foreach ($rows as $product) {
            $this->ensurePosProductVariants($product);
        }
        $rows->load('variants');

        $searchAddOnIds = collect($rows)
            ->flatMap(fn ($product) => $this->normalizeProductAddOnIds($product->add_ons))
            ->unique()
            ->values();
        $searchAddOnMap = $searchAddOnIds->isNotEmpty()
            ? AddOn::query()
                ->where('store_id', $storeId)
                ->where('status', 1)
                ->whereIn('id', $searchAddOnIds)
                ->get(['id', 'name', 'price'])
                ->keyBy('id')
            : collect();
        $addOnOptionsFor = function (Product $product) use ($searchAddOnMap): array {
            return collect($this->normalizeProductAddOnIds($product->add_ons))
                ->map(fn ($id) => $searchAddOnMap->get($id))
                ->filter()
                ->map(fn ($addon) => [
                    'id' => (int) $addon->id,
                    'name' => (string) $addon->name,
                    'price' => (float) $addon->price,
                ])
                ->values()
                ->all();
        };

        $pointConfig = $this->pointConfig();
        $items = collect();

        foreach ($rows as $p) {
            $variationRows = collect(is_array($p->variations) ? $p->variations : [])
                ->filter(fn ($row) => is_array($row) && trim((string) ($row['type'] ?? '')) !== '')
                ->values();

            $parentMatches = $q === '' || $this->posSearchMatches([
                $p->name, $p->sku, $p->barcode, $p->product_code, $p->currency_code,
            ], $q);

            if ($variationRows->isNotEmpty()) {
                foreach ($variationRows as $variationRow) {
                    $variationName = trim((string) ($variationRow['type'] ?? ''));
                    $variant = $p->variants->first(function ($candidate) use ($variationName) {
                        return strcasecmp(trim((string) $candidate->name), $variationName) === 0;
                    });
                    if (! $variant) {
                        continue;
                    }

                    if ($q !== '' && ! $parentMatches && ! $this->posSearchMatches([
                        $variationName, $variant->sku, $variant->barcode,
                    ], $q)) {
                        continue;
                    }

                    $sellPrice = storeConfigHelper::isB2b()
                        ? (float) ($variant->b2b_price ?? $p->b2b_price ?? $p->price ?? 0)
                        : (float) ($variant->sell_price ?? $p->price ?? 0);
                    $buyPrice = (float) ($variant->buy_price ?? $p->buy_price ?? 0);
                    $profit = $sellPrice - $buyPrice;
                    $margin = $sellPrice > 0 ? ($profit / $sellPrice) * 100 : 0;
                    $stock = (float) ($variant->stock ?? 0);
                    $pointPerUnit = LoyaltyPointService::productUnitPoints($p, $sellPrice);

                    $items->push([
                        'id' => (int) $p->id,
                        'product_id' => (int) $p->id,
                        'variant_id' => (int) $variant->id,
                        'variant_name' => $variant->name,
                        'name' => $p->name,
                        'sku' => $variant->sku ?: $p->sku,
                        'barcode' => $variant->barcode ?: $p->barcode,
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
                        'point' => $pointPerUnit,
                        'coin' => $pointPerUnit, // legacy API alias; this value is a Point, not a separate coin
                        'point_value' => $this->pointsToMoney($pointPerUnit, $pointConfig),
                        'maximum_cart_quantity' => $p->maximum_cart_quantity,
                        'expiry_date' => $p->expiry_date ? (string) $p->expiry_date : null,
                        'add_ons' => $addOnOptionsFor($p),
                    ]);

                    if ($items->count() >= 100) {
                        break 2;
                    }
                }
                continue;
            }

            // A product without variations remains a normal single POS item.
            $sellPrice = storeConfigHelper::isB2b()
                ? (float) ($p->b2b_price ?? $p->price ?? 0)
                : (float) ($p->price ?? 0);
            $buyPrice = (float) ($p->buy_price ?? 0);
            $profit = $sellPrice - $buyPrice;
            $margin = $sellPrice > 0 ? ($profit / $sellPrice) * 100 : 0;
            $stock = (float) ($p->stock ?? 0);
            $pointPerUnit = LoyaltyPointService::productUnitPoints($p, $sellPrice);

            $items->push([
                'id' => (int) $p->id,
                'product_id' => (int) $p->id,
                'variant_id' => null,
                'variant_name' => null,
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
                'point' => $pointPerUnit,
                'coin' => $pointPerUnit, // legacy API alias; this value is a Point, not a separate coin
                'point_value' => $this->pointsToMoney($pointPerUnit, $pointConfig),
                'maximum_cart_quantity' => $p->maximum_cart_quantity,
                'expiry_date' => $p->expiry_date ? (string) $p->expiry_date : null,
                'add_ons' => $addOnOptionsFor($p),
            ]);

            if ($items->count() >= 100) {
                break;
            }
        }

        // A bundle is not an 'items' row: search active bundle records as well.
        // The frontend recognises it by bundle_id and sends that identifier
        // rather than a made-up product_id.
        $bundles = ProductBundle::query()
            ->where('store_id', $storeId)
            ->active()
            ->with(['items.product'])
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('bundle_code', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(30)
            ->get()
            ->map(function (ProductBundle $bundle) use ($pointConfig, $defaultCurrency, $storeId, $moduleId) {
                if ($bundle->items->isEmpty()) {
                    return null;
                }
                $required = [];
                foreach ($bundle->items as $component) {
                    $product = $component->product;
                    if (!$product || (int) $product->store_id !== $storeId
                        || (int) $product->module_id !== $moduleId
                        || (int) $product->status !== 1 || (int) $product->is_approved !== 1
                        || (float) $component->qty <= 0) {
                        return null;
                    }
                    $id = (int) $product->id;
                    $required[$id] = ($required[$id] ?? 0) + (float) $component->qty;
                }
                $stock = null;
                foreach ($required as $id => $quantity) {
                    $product = $bundle->items->first(fn ($part) => (int) $part->product_id === $id)->product;
                    $available = (float) ($product->stock ?? 0);
                    $possible = (int) floor(max(0, $available) / $quantity);
                    $stock = is_null($stock) ? $possible : min($stock, $possible);
                }
                $price = (float) $bundle->sale_price;
                $pointPerUnit = (float) $bundle->total_coin;
                return [
                    'id' => 'bundle-' . $bundle->id,
                    'bundle_id' => (int) $bundle->id,
                    'is_bundle' => true,
                    'name' => $bundle->name,
                    'sku' => $bundle->bundle_code,
                    'product_code' => $bundle->bundle_code,
                    'barcode' => $bundle->barcode,
                    'price' => $price,
                    'sell_price' => $price,
                    'buy_price' => (float) $bundle->buy_price,
                    'stock' => $stock ?? 0,
                    'unit_short' => 'bundle',
                    'unit_name' => 'bundle',
                    'point' => $pointPerUnit,
                    'coin' => $pointPerUnit, // legacy API alias; bundle reward is a Point
                    'point_value' => $this->pointsToMoney($pointPerUnit, $pointConfig),
                    'image_url' => $bundle->image_path ? asset(ltrim($bundle->image_path, '/')) : null,
                    'currency_code' => $defaultCurrency,
                    'tax' => 0,
                    'discount' => 0,
                    'components' => $bundle->items->map(fn ($part) => [
                        'name' => $part->product?->name,
                        'qty' => (float) $part->qty,
                    ])->values()->all(),
                ];
            })
            ->filter()
            ->values();

        return response()->json([
            'ok' => true,
            'items' => $items->concat($bundles)->values(),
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
            'items.variant',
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
            $pointPerUnit = Schema::hasColumn('sale_items', 'coin_per_unit')
                ? (float) ($it->coin_per_unit ?? 0)
                : ($product ? LoyaltyPointService::productUnitPoints($product, (float) $it->unit_price) : 0.0);

            return [
                'product_id'      => $it->product_id,
                'variant_id'      => $it->variant_id ?? null,
                'variant_name'    => $it->variant?->name,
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
                'point'           => $pointPerUnit,
                'coin'            => $pointPerUnit, // legacy API alias
                'earned_point'    => Schema::hasColumn('sale_items', 'earned_point')
                    ? (float) ($it->earned_point ?? 0)
                    : round($pointPerUnit * (float) $it->qty, 3),
                'point_value'     => $this->pointsToMoney($pointPerUnit, $pointConfig),
                'add_ons'         => is_array($it->add_ons ?? null) ? $it->add_ons : [],
                'add_on_total'    => (float) ($it->total_add_on_price ?? 0),
            ];
        })->values();

        // Restore each saved bundle as one cart row for edit clients. Its
        // component sale_items remain separate for stock and return reports.
        $ungrouped = $cart;
        $cart = collect();
        $seenGroups = [];
        foreach ($sale->items as $index => $saleItem) {
            $groupKey = (string) ($saleItem->bundle_group_uuid ?? '');
            if (!$groupKey || !$saleItem->product_bundle_id) {
                $cart->push($ungrouped[$index]);
                continue;
            }
            if (isset($seenGroups[$groupKey])) {
                continue;
            }
            $seenGroups[$groupKey] = true;
            $groupRows = $sale->items->filter(fn ($row) => (string) $row->bundle_group_uuid === $groupKey);
            $bundle = ProductBundle::query()->where('store_id', $this->currentStoreId())
                ->find((int) $saleItem->product_bundle_id);
            $bundleQty = max(1, (float) ($saleItem->bundle_qty ?? 1));
            $bundlePrice = round((float) $groupRows->sum('line_total') / $bundleQty, 2);
            $bundlePoints = round((float) $groupRows->sum('earned_point') / $bundleQty, 3);
            $cart->push([
                'bundle_id' => (int) $saleItem->product_bundle_id,
                'product_id' => null,
                'variant_id' => null,
                'is_bundle' => true,
                'name' => $saleItem->bundle_name ?: ($bundle?->name ?? 'Bundle'),
                'price' => $bundlePrice,
                'qty' => $bundleQty,
                'stock' => (float) ($bundle?->available_stock ?? 0),
                'sku' => $bundle?->bundle_code,
                'barcode' => $bundle?->barcode,
                'product_code' => $bundle?->bundle_code,
                'image_url' => $bundle?->image_path ? asset(ltrim($bundle->image_path, '/')) : null,
                'unit_short' => 'bundle',
                'point' => $bundlePoints,
                'coin' => $bundlePoints, // legacy API alias
                'point_value' => $this->pointsToMoney($bundlePoints, $pointConfig),
                'components' => $groupRows->map(fn ($part) => [
                    'name' => $part->product_name,
                    'qty' => round((float) $part->qty / $bundleQty, 3),
                ])->values()->all(),
            ]);
        }
        $cart = $cart->values();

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
                'add_on_total' => (float) ($sale->add_on_total ?? $sale->items->sum('total_add_on_price')),
                'discount'    => (float) $sale->discount,
                'vat'         => (float) $sale->vat,
                'paid_amount' => (float) $sale->paid_amount,
                'due_amount'  => (float) $sale->due_amount,
                'note'        => $sale->note,
                'customer'    => ($sale->customer_id && User::forCurrentStore()->find($sale->customer_id)) ? $this->customerPayload(User::forCurrentStore()->find($sale->customer_id)) : null,
                'cart'        => $cart,
                'payments'    => $payments,
                'sale_type'   => ((float) $sale->due_amount > 0) ? 'credit' : 'cash',
                'order_type' => $sale->order_type ?: 'takeaway',
                'delivery_customer_name' => $sale->delivery_customer_name,
                'delivery_phone' => $sale->delivery_phone,
                'delivery_address' => $sale->delivery_address,
                'delivery_area' => $sale->delivery_area,
                'delivery_note' => $sale->delivery_note,
                'delivery_man_id' => $sale->delivery_man_id,
                'shipping_charge' => (float) ($sale->shipping_charge ?? 0),
                'delivery_status' => $sale->delivery_status,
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
        $isPharmacySale = $request->routeIs('store-panel.pharmacy.store');

        $v = $request->validate([
            'session_id'   => ['required', 'integer'],
            'online_order_id' => ['nullable', 'integer'],
            'sale_type'    => ['required', Rule::in(['cash', 'credit'])],
            'customer_id'  => ['nullable', User::existsRuleForCurrentStore()],
            'order_type'   => ['required', Rule::in(['takeaway', 'home_delivery', 'online_delivery'])],
            'delivery_customer_name' => ['nullable', 'string', 'max:150', 'required_if:order_type,home_delivery,online_delivery'],
            'delivery_phone' => ['nullable', 'string', 'max:30', 'required_if:order_type,home_delivery,online_delivery'],
            'delivery_address' => ['nullable', 'string', 'max:1000', 'required_if:order_type,home_delivery,online_delivery'],
            'delivery_area' => ['nullable', 'string', 'max:150'],
            'delivery_note' => ['nullable', 'string', 'max:500'],
            'affects_stock'      => ['nullable', 'boolean'],
            'allow_out_of_stock' => ['nullable', 'boolean'],

            'cart'         => ['required', 'array', 'min:1'],
            'cart.*.product_id'      => [
                'nullable',
                Rule::exists('items', 'id')->where(fn ($query) => $query->where('store_id', $storeId)->where('module_id', $moduleId)),
            ],
            'cart.*.bundle_id' => [
                'nullable', 'integer',
                Rule::exists('product_bundles', 'id')->where(fn ($query) => $query->where('store_id', $storeId)),
            ],
            'cart.*.variant_id'      => ['nullable', 'exists:product_variants,id'],
            'cart.*.qty'             => ['required', 'numeric', 'min:0.001'],
            'cart.*.price'           => ['required', 'numeric', 'min:0'],
            'cart.*.point_per_unit'  => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'cart.*.product_unit_id' => ['nullable'], // controller resolves/cleans unit id // ignored if invalid; resolved from selected product unit_id
            'cart.*.add_ons' => ['nullable', 'array', 'max:30'],
            'cart.*.add_ons.*.id' => ['required', 'integer', 'min:1'],
            'cart.*.add_ons.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:999'],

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

        if (!empty($v['online_order_id'])) {
            $v['order_type'] = 'online_delivery';
        }
        $this->assertAllowedDeliveryMode((string) $v['order_type']);
        $this->assertDeliveryInformation($v);

        if ($v['sale_type'] === 'credit' && empty($v['customer_id'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Credit sale requires customer.'
            ], 422);
        }

        return DB::transaction(function () use ($v, $storeId, $moduleId, $isPharmacySale) {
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
            $warehouseId = (int) $session->warehouse_id;
            abort_if($warehouseId <= 0, 422, 'The active POS session is not bound to an inventory warehouse. Reopen the register after location setup.');

            $onlineOrder = null;
            if (! empty($v['online_order_id'])) {
                $onlineOrder = Order::query()
                    ->where('store_id', $storeId)
                    ->when($moduleId && Schema::hasColumn('orders', 'module_id'), fn ($query) => $query->where('module_id', $moduleId))
                    ->whereKey((int) $v['online_order_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array((string) $onlineOrder->order_status, ['picked_up', 'delivered', 'failed', 'canceled', 'returned', 'refund_requested', 'refund_request_canceled', 'refunded'], true)) {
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

            $invoiceNo = SaleInvoiceService::next($isPharmacySale ? 'PH' : 'POS', $storeId);

            // Resolve bundles to their real stock-tracked products inside this
            // transaction. Bundle prices/points are allocated to components so
            // inventory, returns, profit reports and accounting remain valid.
            $v['cart'] = $this->expandPosBundleCart($v['cart'], $storeId, $moduleId);
            [$v['cart'], $addOnTotal] = $this->resolvePosCartAddOns($v['cart'], $storeId);
            $sub = 0;
            foreach ($v['cart'] as $it) {
                $sub += isset($it['bundle_line_total'])
                    ? (float) $it['bundle_line_total']
                    : round((float) $it['qty'] * (float) $it['price'], 2);
            }
            $sub = round($sub, 2);

            $discount = (float) ($v['discount'] ?? 0);
            $shippingCharge = (float) ($v['shipping_charge'] ?? 0);

            if ($onlineOrder) {
                // A placed storefront order already has an authoritative
                // server-calculated tax/discount/shipping breakdown. Preserve
                // that final amount during POS conversion; never tax it again
                // or let the cashier/browser change its VAT.
                $discount = round(
                    (float) ($onlineOrder->coupon_discount_amount ?? 0)
                    + (float) ($onlineOrder->store_discount_amount ?? 0)
                    + (float) ($onlineOrder->flash_admin_discount_amount ?? 0)
                    + (float) ($onlineOrder->flash_store_discount_amount ?? 0),
                    2
                );
                $vat = round((float) ($onlineOrder->total_tax_amount ?? 0), 2);
                $vatType = ($onlineOrder->tax_status ?? 'excluded') === 'included' ? 'included' : 'excluded';
                $vatPercent = max(0, (float) ($onlineOrder->tax_percentage ?? 0));
                $vatRevisionId = $onlineOrder->country_tax_revision_id ?? null;
                $vatPolicyVersion = $onlineOrder->country_tax_policy_version ?? null;
                $shippingCharge = round((float) ($onlineOrder->shipping_charge ?? $onlineOrder->delivery_charge ?? 0), 2);
                $total = round((float) $onlineOrder->order_amount, 2);
            } else {
                // Client-submitted VAT is deliberately ignored. Country/Store
                // VAT is resolved inside the transaction and determines the
                // final amount due.
                $vatCalculation = $this->calculateStoreVat($storeId, $sub + $addOnTotal, $discount);
                $vat = (float) $vatCalculation['vat_amount'];
                $vatType = $vatCalculation['vat_price_mode'] === 'inclusive' ? 'included' : 'excluded';
                $vatPercent = (float) $vatCalculation['vat_rate'];
                $vatRevisionId = $vatCalculation['country_tax_revision_id'] ?? null;
                $vatPolicyVersion = $vatCalculation['country_tax_policy_version'] ?? null;
                $total = round(max(
                    0,
                    (float) $vatCalculation['taxable_base']
                        + (float) $vatCalculation['vat_addition']
                        + $shippingCharge
                ), 2);
            }
            $eligibleMerchandise = max(0, $sub + $addOnTotal);
            $earnedPointFactor = $eligibleMerchandise > 0
                ? max(0, ($eligibleMerchandise - min($discount, $eligibleMerchandise)) / $eligibleMerchandise)
                : 0;

            $minimumOrder = max(0, (float) (storeConfigHelper::store()?->minimum_order ?? 0));
            if ($minimumOrder > 0 && $total + 0.0001 < $minimumOrder) {
                throw ValidationException::withMessages([
                    'cart' => 'Minimum order amount is ' . storeConfigHelper::formatAmount($minimumOrder) . '.',
                ]);
            }

            if ($onlineOrder && abs($total - (float) $onlineOrder->order_amount) > 0.01) {
                throw ValidationException::withMessages([
                    'cart' => 'Online order totals cannot be changed during POS conversion. Manage price, discount, tax or shipping from E-commerce Order Management first.',
                ]);
            }

            $payments = $v['payments'] ?? [];
            // Preserve the amount handed over by the customer before limiting
            // the account payment to the actual amount payable. The difference
            // is returned to the customer and printed as change on the receipt.
            $cashTendered = round(collect($payments)->sum(fn ($pm) => max(0, (float) ($pm['amount'] ?? 0))), 2);
            $managedOnlineOrder = $onlineOrder
                ? EcommerceOrder::withoutStore()->where('store_id', $storeId)->whereKey((int) $onlineOrder->id)->first()
                : null;
            $prepaidOnline = $managedOnlineOrder
                ? min($total, max(0, (float) $managedOnlineOrder->paid_amount))
                : 0.0;

            // The online order is authoritative for loyalty. POS conversion must not
            // redeem or award the same points a second time. Normal POS sales keep the
            // existing point workflow unchanged.
            $point = $onlineOrder
                ? ['points' => 0.0, 'amount' => 0.0, 'exchange_rate' => 0.0, 'minimum_point' => 0.0]
                : $this->preparePointPayment($v, $customer, max(0, $total - $prepaidOnline));
            $cashCapacity = round(max(0, $total - $prepaidOnline - $point['amount']), 2);
            $changeAmount = round(max(0, $cashTendered - $cashCapacity), 2);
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

            $affectsStock = $onlineOrder ? 0 : 1;
            $negativeStockPolicy = app(PosNegativeStockPolicyService::class);

            $sale = Sale::create($this->onlyExistingColumns('sales', [
                'invoice_no'              => $invoiceNo,
                'sale_date'               => now()->toDateString(),
                'sale_time'               => now()->format('H:i:s'),
                'sold_at'                 => now(),
                'is_pos'                  => 1,
                'order_type'              => $v['order_type'],

                'customer_id'             => $v['customer_id'] ?? null,
                'payment_type'            => $paymentType,
                'delivery_man_id'         => $v['order_type'] === 'takeaway' ? null : ($v['delivery_man_id'] ?? null),
                'delivery_customer_name'  => $v['order_type'] === 'takeaway' ? null : ($v['delivery_customer_name'] ?? null),
                'delivery_phone'          => $v['order_type'] === 'takeaway' ? null : ($v['delivery_phone'] ?? null),
                'delivery_address'        => $v['order_type'] === 'takeaway' ? null : ($v['delivery_address'] ?? null),
                'delivery_area'           => $v['order_type'] === 'takeaway' ? null : ($v['delivery_area'] ?? null),
                'delivery_note'           => $v['order_type'] === 'takeaway' ? null : ($v['delivery_note'] ?? null),
                'delivery_status'         => $v['order_type'] === 'takeaway' ? 'completed' : 'pending',
                'delivery_assigned_at'    => ($v['order_type'] !== 'takeaway' && !empty($v['delivery_man_id'])) ? now() : null,

                'pos_register_id'         => $session->pos_register_id ?? null,
                'pos_register_session_id' => $session->id,
                'branch_id' => $session->branch_id,
                'cash_counter_id' => $session->cash_counter_id,
                'warehouse_id' => $warehouseId,
                'user_id'                 => \App\StorePanel\Helpers\storeConfigHelper::actorId(),

                'subtotal'                => $sub,
                'add_on_total'            => $addOnTotal,
                'discount'                => $discount,
                'vat'                     => $vat,
                'vat_type'                => $vatType,
                'vat_percent'             => $vatPercent,
                'country_tax_revision_id' => $vatRevisionId,
                'country_tax_policy_version' => $vatPolicyVersion,
                'shipping_charge'         => $shippingCharge,
                'total'                   => $total,

                'paid_amount'             => $paid,
                'due_amount'              => $due,
                'change_amount'           => $changeAmount,

                'point_earned'            => 0,
                'point_redeemed'          => $point['points'],
                'point_discount_amount'   => $point['amount'],
                'point_exchange_rate'     => $point['exchange_rate'],
                'point_minimum_redeem'    => $point['minimum_point'],

                'status'                  => 'confirmed',
                'note'                    => $v['notes'] ?? null,
                'source'                  => $onlineOrder ? 'online_order' : ($isPharmacySale ? 'pharmacy_pos' : ($v['order_type'] === 'home_delivery' ? 'pos_home_delivery' : ($v['order_type'] === 'online_delivery' ? 'pos_online_delivery' : 'pos'))),
                'reference_no'            => $onlineOrder ? ('ONLINE-' . $onlineOrder->id) : null,
                'online_order_id'         => $onlineOrder?->id,

            ]));

            $earnedPoints = 0;

            foreach ($v['cart'] as $it) {
                $product = Product::query()
                    ->where('store_id', $storeId)
                    ->where('module_id', $moduleId)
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
                $price = !empty($it['bundle_id'])
                    ? (float) $it['price']
                    : (storeConfigHelper::isB2b()
                        ? (float) ($variant?->b2b_price ?? $product->b2b_price ?? $product->price ?? 0)
                        : (float) $it['price']);
                $lineTotal = isset($it['bundle_line_total'])
                    ? (float) $it['bundle_line_total']
                    : round($qty * $price, 2);
                $addOnSnapshot = $it['_resolved_add_ons'] ?? [];
                $lineAddOnTotal = round((float) ($it['_addon_line_total'] ?? 0), 2);
                $lineTotal = round($lineTotal + $lineAddOnTotal, 2);
                $buy = $variant
                    ? (float) ($variant->buy_price ?? 0)
                    : (float) ($product->buy_price ?? 0);

                $tracksStock = ! Schema::hasColumn('items', 'track_stock') || (bool) $product->track_stock;
                $lineAffectsStock = $affectsStock && $tracksStock;
                $allowOOS = $lineAffectsStock && $negativeStockPolicy->allows($storeId, $session, $product);
                $curStock = $lineAffectsStock
                    ? $this->currentStock($product->id, $variant?->id, $variant ? (float) ($variant->stock ?? 0) : (float) ($product->stock ?? 0), $warehouseId)
                    : 0.0;

                if ($lineAffectsStock && ! $allowOOS && $curStock < ($qty - 0.0000001)) {
                    throw new \Exception("Insufficient stock in this POS warehouse for: {$product->name}");
                }

                $stockBefore = $curStock;
                $stockAfter  = $lineAffectsStock ? ($stockBefore - $qty) : $stockBefore;
                $pointPerUnit = isset($it['bundle_earned_point']) && $qty > 0
                    ? round((float) $it['bundle_earned_point'] / $qty, 3)
                    : (isset($it['point_per_unit'])
                        ? (float) $it['point_per_unit']
                        : $this->productPoints($product, $price));
                $linePointBeforeDiscount = isset($it['bundle_earned_point'])
                    ? (float) $it['bundle_earned_point']
                    : round($pointPerUnit * $qty, 3);
                $linePoint = round($linePointBeforeDiscount * $earnedPointFactor, 3);
                $earnedPoints += $linePoint;

                /*
                |--------------------------------------------------------------------------
                | Unit fix
                |--------------------------------------------------------------------------
                | Do not trust cart.product_unit_id from request.
                | If frontend sends product id / old id / invalid id, use product.unit_id.
                */
                $unitId = $this->resolveCartProductUnitId($it, $product);

                $item = new SaleItem();
                $item->forceFill($this->onlyExistingColumns('sale_items', [
                    'sale_id'         => $sale->id,
                    'product_id'      => $product->id,
                    'warehouse_id'   => $warehouseId,
                    'product_bundle_id' => $it['bundle_id'] ?? null,
                    'bundle_group_uuid' => $it['bundle_group_uuid'] ?? null,
                    'is_bundle_component' => !empty($it['bundle_id']) ? 1 : 0,
                    'bundle_name' => $it['bundle_name'] ?? null,
                    'bundle_qty' => $it['bundle_qty'] ?? null,
                    'variant_id'      => $variant?->id,
                    'product_unit_id' => $unitId,

                    'product_name'    => $product->name,
                    'sku'             => $variant?->sku ?: $product->sku,
                    'barcode'         => $variant?->barcode ?: $product->barcode,
                    'product_code'    => $product->product_code,

                    'qty'             => $qty,
                    'qty_base'        => $qty,

                    'unit_price'      => $price,
                    'unit_price_base' => $price,

                    'line_subtotal'   => $lineTotal,
                    'line_total'      => $lineTotal,
                    'add_ons'         => $addOnSnapshot,
                    'total_add_on_price' => $lineAddOnTotal,

                    'buy_price'       => $buy,
                    'buy_price_base'  => $buy,
                    'buy_total'       => round($qty * $buy, 2),

                    'profit'          => round($lineTotal - ($qty * $buy), 2),
                    'profit_percent'  => ($lineTotal > 0) ? round((($lineTotal - ($qty * $buy)) / $lineTotal) * 100, 2) : 0,

                    'stock_before'    => $stockBefore,
                    'stock_after'     => $stockAfter,

                    'coin_per_unit'   => $pointPerUnit,
                    'earned_point'  => $linePoint,
                ]))->save();

                $this->forceFillIfColumns($item, [
                    'coin_per_unit' => $pointPerUnit,
                    'earned_point'  => $linePoint,
                ]);

                if ($lineAffectsStock) {
                    InventoryService::move([
                        'warehouse_id' => $warehouseId,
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
                        'reference_type' => SaleItem::class,
                        'reference_id' => $item->id,
                        'user_id' => storeConfigHelper::actorId(),
                        'note' => $invoiceNo . ($allowOOS ? ' [allow-negative]' : ''),
                    ]);
                }
            }

            $earnedPoints = $onlineOrder ? 0.0 : $this->capEarnedPoints($earnedPoints);

            $this->forceFillIfColumns($sale, [
                'point_earned'          => $earnedPoints,
                'point_redeemed'        => $point['points'],
                'point_discount_amount' => $point['amount'],
                'point_exchange_rate'   => $point['exchange_rate'],
                'point_minimum_redeem'  => $point['minimum_point'],
                'points_awarded_at'      => null,
            ]);

            foreach ($payments as $paymentIndex => $pm) {
                $this->saveSalePaymentAndAccountTransaction($sale, $pm, 'sale', 'POS Sale Payment');

                if ($onlineOrder) {
                    app(EcommerceOrderWorkflowService::class)->recordPayment((int) $onlineOrder->id, [
                        'account_id' => (int) $pm['account_id'],
                        'amount' => (float) $pm['amount'],
                        'transaction_no' => $pm['reference'] ?? $sale->invoice_no,
                        'idempotency_key' => 'pos-conversion-' . $sale->id . '-' . $paymentIndex,
                        'note' => 'Payment collected during POS conversion ' . $sale->invoice_no,
                    ]);
                }
            }

            if ($customer && ! $onlineOrder) {
                $this->applyCustomerPoints($customer, $sale, $earnedPoints, $point['points'], 'sale');
            }
            if (! $onlineOrder) {
                app(OrderRewardSettlementService::class)->openPosSale($sale, $customer?->id, $earnedPoints);
            }
            if ($sale->delivery_man_id) {
                $this->syncDeliveryManCurrentOrders((int) $sale->delivery_man_id, $storeId);
            }
            $this->syncOnlineOrderDelivery($sale);

            return response()->json([
                'ok' => true,
                'message' => "Sale saved ({$invoiceNo})",
                'sale_id' => $sale->id,
                'invoice_no' => $invoiceNo,
                'change' => $changeAmount,
                'receipt_url' => $isPharmacySale
                    ? route('store-panel.pharmacy.print', $sale->id)
                    : route('store-panel.pos.sale.receipt', $sale->id),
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

        if (app(OrderRewardSettlementService::class)->isReleased('pos_sale', (int) $sale->id)) {
            return response()->json([
                'ok' => false,
                'message' => 'This POS sale has already passed the reward hold period. Use the Sale Return / credit-note workflow; do not edit the released source sale.'
            ], 422);
        }

        $v = $request->validate([
            'session_id'   => ['required', 'integer'],
            'sale_type'    => ['required', Rule::in(['cash', 'credit'])],
            'customer_id'  => ['nullable', User::existsRuleForCurrentStore()],
            'order_type'   => ['nullable', Rule::in(['takeaway', 'home_delivery', 'online_delivery'])],
            'delivery_customer_name' => ['nullable', 'string', 'max:150', 'required_if:order_type,home_delivery,online_delivery'],
            'delivery_phone' => ['nullable', 'string', 'max:30', 'required_if:order_type,home_delivery,online_delivery'],
            'delivery_address' => ['nullable', 'string', 'max:1000', 'required_if:order_type,home_delivery,online_delivery'],
            'delivery_area' => ['nullable', 'string', 'max:150'],
            'delivery_note' => ['nullable', 'string', 'max:500'],
            'delivery_man_id' => [
                'nullable',
                Rule::exists('delivery_men', 'id')->where(function ($query) use ($storeId) {
                    $query->where('store_id', $storeId)->where('status', 1)->where('active', 1);
                }),
            ],

            'affects_stock'      => ['nullable', 'boolean'],
            'allow_out_of_stock' => ['nullable', 'boolean'],

            'cart'         => ['required', 'array', 'min:1'],
            'cart.*.product_id'      => [
                'nullable',
                Rule::exists('items', 'id')->where(fn ($query) => $query->where('store_id', $storeId)),
            ],
            'cart.*.bundle_id' => [
                'nullable', 'integer',
                Rule::exists('product_bundles', 'id')->where(fn ($query) => $query->where('store_id', $storeId)),
            ],
            'cart.*.variant_id'      => ['nullable', 'exists:product_variants,id'],
            'cart.*.qty'             => ['required', 'numeric', 'min:0.001'],
            'cart.*.price'           => ['required', 'numeric', 'min:0'],
            'cart.*.point_per_unit'  => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'cart.*.product_unit_id' => ['nullable'], // controller resolves/cleans unit id // ignored if invalid; resolved from selected product unit_id
            'cart.*.add_ons' => ['nullable', 'array', 'max:30'],
            'cart.*.add_ons.*.id' => ['required', 'integer', 'min:1'],
            'cart.*.add_ons.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:999'],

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

        $v['order_type'] = $v['order_type'] ?? ($sale->order_type ?: 'takeaway');
        foreach (['delivery_customer_name', 'delivery_phone', 'delivery_address', 'delivery_area', 'delivery_note', 'delivery_man_id'] as $deliveryField) {
            if (!array_key_exists($deliveryField, $v)) {
                $v[$deliveryField] = $sale->{$deliveryField};
            }
        }
        $this->assertAllowedDeliveryMode((string) $v['order_type']);
        $this->assertDeliveryInformation($v);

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
            $warehouseId = (int) $session->warehouse_id;
            abort_if($warehouseId <= 0, 422, 'The active POS session is not bound to an inventory warehouse. Reopen the register after location setup.');

            $sale->load(['items', 'payments']);

            $oldPaid = (float) $sale->paid_amount;
            $oldTotal = (float) $sale->total;
            $oldDeliveryManId = $sale->delivery_man_id ? (int) $sale->delivery_man_id : null;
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

            // Resolve bundles to their real stock-tracked products inside this
            // transaction. Bundle prices/points are allocated to components so
            // inventory, returns, profit reports and accounting remain valid.
            $v['cart'] = $this->expandPosBundleCart($v['cart'], $storeId, $moduleId);
            [$v['cart'], $addOnTotal] = $this->resolvePosCartAddOns($v['cart'], $storeId);
            $sub = 0;
            foreach ($v['cart'] as $it) {
                $sub += isset($it['bundle_line_total'])
                    ? (float) $it['bundle_line_total']
                    : round((float) $it['qty'] * (float) $it['price'], 2);
            }
            $sub = round($sub, 2);

            $discount = (float) ($v['discount'] ?? 0);
            $shippingCharge = (float) ($v['shipping_charge'] ?? 0);

            // Client-submitted VAT is deliberately ignored. Country/Store VAT
            // configuration is resolved again inside the transaction and
            // determines both the VAT amount and the amount payable.
            $vatCalculation = $this->calculateStoreVat($storeId, $sub + $addOnTotal, $discount);
            $vat = (float) $vatCalculation['vat_amount'];
            $vatType = $vatCalculation['vat_price_mode'] === 'inclusive' ? 'included' : 'excluded';
            $vatPercent = (float) $vatCalculation['vat_rate'];
            $vatRevisionId = $vatCalculation['country_tax_revision_id'] ?? null;
            $vatPolicyVersion = $vatCalculation['country_tax_policy_version'] ?? null;
            $total = round(max(
                0,
                (float) $vatCalculation['taxable_base']
                    + (float) $vatCalculation['vat_addition']
                    + $shippingCharge
            ), 2);
            $eligibleMerchandise = max(0, $sub + $addOnTotal);
            $earnedPointFactor = $eligibleMerchandise > 0
                ? max(0, ($eligibleMerchandise - min($discount, $eligibleMerchandise)) / $eligibleMerchandise)
                : 0;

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

            $affectsStock = 1;
            $negativeStockPolicy = app(PosNegativeStockPolicyService::class);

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
                'order_type'              => $v['order_type'],
                'customer_id'             => $v['customer_id'] ?? null,
                'payment_type'            => $paymentType,
                'delivery_man_id'         => $v['order_type'] === 'takeaway' ? null : ($v['delivery_man_id'] ?? null),
                'delivery_customer_name'  => $v['order_type'] === 'takeaway' ? null : ($v['delivery_customer_name'] ?? null),
                'delivery_phone'          => $v['order_type'] === 'takeaway' ? null : ($v['delivery_phone'] ?? null),
                'delivery_address'        => $v['order_type'] === 'takeaway' ? null : ($v['delivery_address'] ?? null),
                'delivery_area'           => $v['order_type'] === 'takeaway' ? null : ($v['delivery_area'] ?? null),
                'delivery_note'           => $v['order_type'] === 'takeaway' ? null : ($v['delivery_note'] ?? null),
                'delivery_status'         => $v['order_type'] === 'takeaway' ? 'completed' : ($sale->delivery_status ?: 'pending'),
                'delivery_assigned_at'    => ($v['order_type'] !== 'takeaway' && !empty($v['delivery_man_id'])) ? ($sale->delivery_assigned_at ?: now()) : null,
                'pos_register_id'         => $session->pos_register_id ?? null,
                'pos_register_session_id' => $session->id,
                'branch_id' => $session->branch_id,
                'cash_counter_id' => $session->cash_counter_id,
                'warehouse_id' => $warehouseId,
                'user_id'                 => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'subtotal'                => $sub,
                'add_on_total'            => $addOnTotal,
                'discount'                => $discount,
                'vat'                     => $vat,
                'vat_type'                => $vatType,
                'vat_percent'             => $vatPercent,
                'country_tax_revision_id' => $vatRevisionId,
                'country_tax_policy_version' => $vatPolicyVersion,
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
                $price = !empty($it['bundle_id'])
                    ? (float) $it['price']
                    : (storeConfigHelper::isB2b()
                        ? (float) ($variant?->b2b_price ?? $product->b2b_price ?? $product->price ?? 0)
                        : (float) $it['price']);
                $lineTotal = isset($it['bundle_line_total'])
                    ? (float) $it['bundle_line_total']
                    : round($qty * $price, 2);
                $addOnSnapshot = $it['_resolved_add_ons'] ?? [];
                $lineAddOnTotal = round((float) ($it['_addon_line_total'] ?? 0), 2);
                $lineTotal = round($lineTotal + $lineAddOnTotal, 2);

                $buy = $variant
                    ? (float) ($variant->buy_price ?? 0)
                    : (float) ($product->buy_price ?? 0);

                $tracksStock = ! Schema::hasColumn('items', 'track_stock') || (bool) $product->track_stock;
                $lineAffectsStock = $affectsStock && $tracksStock;
                $allowOOS = $lineAffectsStock && $negativeStockPolicy->allows($storeId, $session, $product);
                $curStock = $lineAffectsStock
                    ? $this->currentStock($product->id, $variant?->id, $variant ? (float) ($variant->stock ?? 0) : (float) ($product->stock ?? 0), $warehouseId)
                    : 0.0;

                if ($lineAffectsStock && ! $allowOOS && $curStock < ($qty - 0.0000001)) {
                    throw new \Exception("Insufficient stock in this POS warehouse for: {$product->name}");
                }

                $stockBefore = $curStock;
                $stockAfter  = $lineAffectsStock ? ($stockBefore - $qty) : $stockBefore;
                $pointPerUnit = isset($it['bundle_earned_point']) && $qty > 0
                    ? round((float) $it['bundle_earned_point'] / $qty, 3)
                    : (isset($it['point_per_unit'])
                        ? (float) $it['point_per_unit']
                        : $this->productPoints($product, $price));
                $linePointBeforeDiscount = isset($it['bundle_earned_point'])
                    ? (float) $it['bundle_earned_point']
                    : round($pointPerUnit * $qty, 3);
                $linePoint = round($linePointBeforeDiscount * $earnedPointFactor, 3);
                $earnedPoints += $linePoint;

                /*
                |--------------------------------------------------------------------------
                | Unit fix
                |--------------------------------------------------------------------------
                | Do not trust cart.product_unit_id from request.
                | If frontend sends product id / old id / invalid id, use product.unit_id.
                */
                $unitId = $this->resolveCartProductUnitId($it, $product);

                $item = new SaleItem();
                $item->forceFill($this->onlyExistingColumns('sale_items', [
                    'sale_id'         => $sale->id,
                    'product_id'      => $product->id,
                    'warehouse_id'   => $warehouseId,
                    'product_bundle_id' => $it['bundle_id'] ?? null,
                    'bundle_group_uuid' => $it['bundle_group_uuid'] ?? null,
                    'is_bundle_component' => !empty($it['bundle_id']) ? 1 : 0,
                    'bundle_name' => $it['bundle_name'] ?? null,
                    'bundle_qty' => $it['bundle_qty'] ?? null,
                    'variant_id'      => $variant?->id,
                    'product_unit_id' => $unitId,

                    'product_name'    => $product->name,
                    'sku'             => $variant?->sku ?: $product->sku,
                    'barcode'         => $variant?->barcode ?: $product->barcode,
                    'product_code'    => $product->product_code,

                    'qty'             => $qty,
                    'qty_base'        => $qty,

                    'unit_price'      => $price,
                    'unit_price_base' => $price,

                    'line_subtotal'   => $lineTotal,
                    'line_total'      => $lineTotal,
                    'add_ons'         => $addOnSnapshot,
                    'total_add_on_price' => $lineAddOnTotal,

                    'buy_price'       => $buy,
                    'buy_price_base'  => $buy,
                    'buy_total'       => round($qty * $buy, 2),

                    'profit'          => round($lineTotal - ($qty * $buy), 2),
                    'profit_percent'  => ($lineTotal > 0) ? round((($lineTotal - ($qty * $buy)) / $lineTotal) * 100, 2) : 0,

                    'stock_before'    => $stockBefore,
                    'stock_after'     => $stockAfter,

                    'coin_per_unit'   => $pointPerUnit,
                    'earned_point'  => $linePoint,
                ]))->save();

                $this->forceFillIfColumns($item, [
                    'coin_per_unit' => $pointPerUnit,
                    'earned_point'  => $linePoint,
                ]);

                if ($lineAffectsStock) {
                    InventoryService::move([
                        'warehouse_id' => $warehouseId,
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
                        'reference_type' => SaleItem::class,
                        'reference_id' => $item->id,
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
            app(OrderRewardSettlementService::class)->openPosSale($sale, $customer?->id, $earnedPoints);

            $sale->refresh();
            $newDeliveryManId = $sale->delivery_man_id ? (int) $sale->delivery_man_id : null;
            if ($oldDeliveryManId) {
                $this->syncDeliveryManCurrentOrders($oldDeliveryManId, $storeId);
            }
            if ($newDeliveryManId && $newDeliveryManId !== $oldDeliveryManId) {
                $this->syncDeliveryManCurrentOrders($newDeliveryManId, $storeId);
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

            // A void before release reverses the pending claim and prevents the
            // delayed worker from ever crediting the customer's wallet.
            app(OrderRewardSettlementService::class)->reverse(
                'pos_sale',
                (int) $sale->id,
                'vendor',
                (int) storeConfigHelper::actorId(),
                'POS sale voided'
            );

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


    /**
     * Server-authoritative Store/Country VAT calculation for POS create/edit.
     * The browser may display a preview, but its submitted VAT amount is never
     * used to post a sale or calculate its payable total.
     */
    private function calculateStoreVat(int $storeId, float $grossBase, float $discount): array
    {
        $storeConfig = StoreConfig::query()
            ->where('store_id', $storeId)
            ->first();

        return app(CountryTaxPolicyResolver::class)->calculateForStore(
            $storeId,
            $grossBase,
            $discount,
            $storeConfig
        );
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
        return round(max(0, $amount) * $rate, 3);
    }

    private function productPoints(Product $product, ?float $unitPrice = null): float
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
        // Store-level minimum applies to each POS redemption transaction.
        $minimum = max(0, (float) ($config['minimum_point'] ?? 0));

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

        if (!($config['redeem_enabled'] ?? $config['enabled'])) {
            throw new \Exception('Point redemption is disabled for this store.');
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

        if ($points > 0 && $amount <= 0) {
            throw new \Exception('The selected points have no payable currency value.');
        }

        if ($points + 0.0001 < $minimum) {
            throw new \Exception('Minimum ' . number_format($minimum, 3, '.', '') . ' points must be redeemed per sale.');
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
            'minimum_point' => (float) ($config['minimum_point'] ?? 0),
            'exchange_rate' => (float) $config['exchange_rate'],
        ];
    }

    /**
     * Expand an entered bundle into real inventory lines. No synthetic product
     * ids are ever stored in sale_items (which has a product_id foreign key).
     * Price/point allocations are rounded with a final remainder correction.
     */
    private function expandPosBundleCart(array $cart, int $storeId, int $moduleId): array
    {
        $expanded = [];
        foreach ($cart as $row) {
            $bundleId = (int) ($row['bundle_id'] ?? 0);
            if (!$bundleId) {
                if (empty($row['product_id'])) {
                    throw ValidationException::withMessages(['cart' => 'Choose a valid product or bundle.']);
                }
                $expanded[] = $row;
                continue;
            }
            if (!empty($row['product_id']) || !empty($row['variant_id'])) {
                throw ValidationException::withMessages(['cart' => 'A bundle cannot also specify a product or variant.']);
            }
            $bundleQty = (float) ($row['qty'] ?? 0);
            if ($bundleQty < 1 || abs($bundleQty - round($bundleQty)) > 0.000001) {
                throw ValidationException::withMessages(['cart' => 'Bundle quantity must be a whole number (1, 2, 3...).']);
            }
            $bundle = ProductBundle::query()
                ->where('store_id', $storeId)
                ->active()
                ->with(['items.product'])
                ->lockForUpdate()
                ->find($bundleId);
            if (!$bundle || $bundle->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'This bundle is unavailable or inactive.']);
            }
            $components = $bundle->items->values();
            foreach ($components as $part) {
                if (!$part->product || (int) $part->product->store_id !== $storeId
                    || (int) $part->product->module_id !== $moduleId
                    || (int) $part->product->status !== 1
                    || (int) $part->product->is_approved !== 1
                    || (float) $part->qty <= 0) {
                    throw ValidationException::withMessages(['cart' => "Bundle '{$bundle->name}' includes an unavailable product."]);
                }
            }
            $totalCents = (int) round((float) $row['price'] * $bundleQty * 100);
            // The POS may send an edited loyalty rate for each bundle unit.
            // Respect an explicit zero so cashiers can remove the reward.
            $bundlePointsPerUnit = isset($row['point_per_unit'])
                ? max(0, (float) $row['point_per_unit'])
                : (float) $bundle->total_coin;
            $totalPoints = (int) round($bundlePointsPerUnit * $bundleQty * 1000);
            $weights = $components->map(fn ($part) => max(0, (float) $part->line_sell_total))->all();
            $weightSum = array_sum($weights);
            if ($weightSum <= 0) {
                $weights = array_fill(0, $components->count(), 1);
                $weightSum = $components->count();
            }
            $remainingCents = $totalCents;
            $remainingPoints = $totalPoints;
            $group = (string) Str::uuid();
            foreach ($components as $index => $part) {
                $last = $index === $components->count() - 1;
                $lineCents = $last ? $remainingCents : (int) round($totalCents * $weights[$index] / $weightSum);
                $linePoints = $last ? $remainingPoints : (int) round($totalPoints * $weights[$index] / $weightSum);
                $remainingCents -= $lineCents;
                $remainingPoints -= $linePoints;
                $qty = round((float) $part->qty * $bundleQty, 3);
                $lineTotal = round($lineCents / 100, 2);
                $expanded[] = [
                    'product_id' => (int) $part->product_id,
                    'variant_id' => null,
                    'product_unit_id' => $part->product_unit_id ?: $part->product->unit_id,
                    'qty' => $qty,
                    'price' => $qty > 0 ? round($lineTotal / $qty, 2) : 0,
                    'bundle_line_total' => $lineTotal,
                    'bundle_earned_point' => round($linePoints / 1000, 3),
                    'bundle_id' => $bundle->id,
                    'bundle_group_uuid' => $group,
                    'bundle_name' => $bundle->name,
                    'bundle_qty' => $bundleQty,
                ];
            }
        }
        return $expanded;
    }

    private function currentStock(int $productId, ?int $variantId, float $openingStock, ?int $warehouseId = null): float
    {
        if ($warehouseId) {
            return InventoryService::availableQty($warehouseId, $productId, $variantId);
        }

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

        // Earned POS points stay in the settlement ledger as Pending.
        // The settlement service credits the customer's usable point wallet only
        // after seven days, full payment, and the absence of any active hold.
    }

    private function reverseCustomerPoints(User $customer, Sale $sale, float $oldEarned, float $oldRedeemed, string $source): void
    {
        // Pending earned points never entered the customer's wallet or the Store
        // reward wallet. Reversing those balances before settlement would create
        // a false debit; only redeemed points need immediate restoration.
        $pendingWasNeverReleased = app(OrderRewardSettlementService::class)
            ->wasNeverReleased('pos_sale', (int) $sale->id);
        if ($pendingWasNeverReleased) {
            $oldEarned = 0.0;
        }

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
        if (!$takeaway && !$home && !$online) {
            $takeaway = true;
        }

        return ['takeaway' => $takeaway, 'home_delivery' => $home, 'online_delivery' => $online];
    }

    private function assertAllowedDeliveryMode(string $orderType): void
    {
        $options = $this->deliveryOptionsForStore();
        if (!($options[$orderType] ?? false)) {
            throw ValidationException::withMessages([
                'order_type' => 'This order mode is disabled in Store Configuration.',
            ]);
        }
    }

    private function assertDeliveryInformation(array $payload): void
    {
        if (!in_array((string) ($payload['order_type'] ?? 'takeaway'), ['home_delivery', 'online_delivery'], true)) {
            return;
        }

        $errors = [];
        if (trim((string) ($payload['delivery_customer_name'] ?? '')) === '') $errors['delivery_customer_name'] = 'Customer name is required for delivery.';
        if (trim((string) ($payload['delivery_phone'] ?? '')) === '') $errors['delivery_phone'] = 'Customer phone is required for delivery.';
        if (trim((string) ($payload['delivery_address'] ?? '')) === '') $errors['delivery_address'] = 'Delivery address is required.';
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function syncOnlineOrderDelivery(Sale $sale): void
    {
        if (! $sale->online_order_id || ! Schema::hasTable('orders')) {
            return;
        }

        // Keep the E-commerce order as the workflow authority. POS conversion may
        // mirror the delivery assignment, but must not write order/delivery columns
        // directly because that bypasses history, shipment sync and workload counts.
        app(EcommerceOrderWorkflowService::class)->assignDelivery((int) $sale->online_order_id, [
            'delivery_man_id' => $sale->delivery_man_id ?: null,
            'delivery_status' => $sale->delivery_man_id ? 'assigned' : 'pending',
            'note' => 'Converted to POS sale ' . $sale->invoice_no,
        ]);
    }

    private function syncDeliveryManCurrentOrders(int $deliveryManId, int $storeId): void
    {
        if ($deliveryManId <= 0) return;
        $count = Sale::query()->where('store_id', $storeId)
            ->where('delivery_man_id', $deliveryManId)
            ->whereIn('order_type', ['home_delivery', 'online_delivery'])
            ->whereIn('delivery_status', ['pending', 'ready', 'out_for_delivery'])
            ->count();
        DeliveryMan::query()->where('store_id', $storeId)->whereKey($deliveryManId)
            ->update(['current_orders' => $count]);
    }

    /** Create normalized variant rows for legacy products whose variations are JSON-only. */
    private function ensurePosProductVariants(Product $product): void
    {
        $variations = is_array($product->variations) ? $product->variations : [];
        if (! $variations) {
            return;
        }

        $existing = ProductVariant::query()->where('product_id', $product->id)->get();
        $activeNames = [];
        foreach ($variations as $variation) {
            if (! is_array($variation)) {
                continue;
            }
            $name = trim((string) ($variation['type'] ?? ''));
            if ($name === '' || mb_strlen($name) > 120) {
                continue;
            }
            $activeNames[] = $name;

            $variantExists = $existing->contains(function ($variant) use ($name) {
                return strcasecmp(trim((string) $variant->name), $name) === 0;
            });
            if ($variantExists) {
                continue;
            }

            $created = ProductVariant::create([
                'product_id' => $product->id,
                'name' => $name,
                'sku' => ! empty($variation['sku']) ? trim((string) $variation['sku']) : null,
                'barcode' => ! empty($variation['barcode']) ? trim((string) $variation['barcode']) : null,
                'sell_price' => (float) ($variation['retail_price'] ?? $variation['price'] ?? $product->price ?? 0),
                'buy_price' => (float) ($variation['buy_price'] ?? $variation['cost_price'] ?? $product->buy_price ?? 0),
                'stock' => max(0, (float) ($variation['stock'] ?? 0)),
                'b2b_price' => (float) ($variation['b2b_price'] ?? $product->b2b_price ?? 0),
            ]);
            $existing->push($created);
        }

        if ($activeNames) {
            $activeNameKeys = array_map('mb_strtolower', $activeNames);
            $aggregateStock = (float) $existing
                ->filter(fn ($variant) => in_array(mb_strtolower(trim((string) $variant->name)), $activeNameKeys, true))
                ->sum(fn ($variant) => (float) $variant->stock);
            if (abs((float) $product->stock - $aggregateStock) > 0.000001) {
                $product->forceFill(['stock' => $aggregateStock])->save();
            }
        }
    }

    private function posSearchMatches(array $values, string $query): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '' && stripos((string) $value, $query) !== false) {
                return true;
            }
        }
        return false;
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
            'items.variant',
            'items.productUnit',
            'customer',
            'user',
            'deliveryMan',
            'payments.paymentMethod',
            'payments.account',
        ]);

        return view('store-panel::pos.receipt_80mm', compact('sale'));
    }
}
