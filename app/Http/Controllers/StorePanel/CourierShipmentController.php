<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\CourierBranch;
use App\Models\StorePanel\CourierService;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\CourierTrackingEvent;
use App\Models\StorePanel\User;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\LoyaltyPointService;
use App\StorePanel\Services\StoreDocumentNumberService;
use App\StorePanel\Services\CourierPaymentPostingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourierShipmentController extends Controller
{
    private array $statuses = [
        'booked',
        'picked_up',
        'cargo_loaded',
        'in_transit',
        'destination_received',
        'arrived',
        'out_for_delivery',
        'delivered',
        'returned',
        'cancelled',
        'receiver_hold',
    ];

    public function index()
    {
        return view('store-panel::courier.shipments.index', [
            'statuses' => $this->statuses,
            'branches' => CourierBranch::where('is_active', 1)->orderBy('name')->get(),
            'services' => CourierService::where('is_active', 1)->orderBy('name')->get(),
            'pointRate' => (float) LoyaltyPointService::config()['exchange_rate'],
            'paymentAccounts' => $this->paymentAccounts(),
        ]);
    }

    public function create()
    {
        return view('store-panel::courier.shipments.create', $this->formData());
    }

    public function edit(CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);

        return view('store-panel::courier.shipments.edit', array_merge($this->formData(), [
            'shipment' => $shipment,
        ]));
    }

    private function formData(): array
    {
        $pointConfig = LoyaltyPointService::config();

        return [
            'branches' => CourierBranch::where('is_active', 1)->orderBy('name')->get(),
            'services' => CourierService::where('is_active', 1)->orderBy('name')->get(),
            'statuses' => $this->statuses,
            'pointRate' => (float) $pointConfig['exchange_rate'],
            'courierPointApplicable' => (bool) $pointConfig['courier_point_applicable'],
            'courierPointPerCurrency' => (float) $pointConfig['courier_point_per_currency'],
            'paymentAccounts' => $this->paymentAccounts(),
        ];
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');
        $paymentStatus = $request->get('payment_status');
        $branchId = $request->get('branch_id');
        $serviceId = $request->get('service_id');

        $base = CourierShipment::query()
            ->where('store_id', $this->currentStoreId())
            ->with([
                'pickupBranch:id,name,code',
                'destinationBranch:id,name,code',
                'service:id,name,code',
            ])
            ->when($status, fn($qr) => $qr->where('status', $status))
            ->when($paymentStatus, fn($qr) => $qr->where('payment_status', $paymentStatus))
            ->when($serviceId, fn($qr) => $qr->where('courier_service_id', $serviceId))
            ->when($branchId, function ($qr) use ($branchId) {
                $qr->where(function ($w) use ($branchId) {
                    $w->where('pickup_branch_id', $branchId)
                        ->orWhere('destination_branch_id', $branchId);
                });
            })
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('tracking_no', 'like', "%{$q}%")
                        ->orWhere('parcel_description', 'like', "%{$q}%");

                    foreach (['sender_name', 'sender_phone', 'receiver_name', 'receiver_phone'] as $column) {
                        if (Schema::hasColumn('courier_shipments', $column)) {
                            $w->orWhere($column, 'like', "%{$q}%");
                        }
                    }
                });
            });

        $items = (clone $base)
            ->orderByDesc('id')
            ->paginate(12)
            ->appends($request->query());

        $summary = clone $base;

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::courier.shipments.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::courier.shipments.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
            'summary' => [
                'total_charge' => round((float) (clone $summary)->sum('total_charge'), 2),
                'cod_amount' => round((float) (clone $summary)->sum('cod_amount'), 2),
                'paid_amount' => round((float) (clone $summary)->sum('paid_amount'), 2),
                'due_amount' => round((float) (clone $summary)->sum('due_amount'), 2),
                'delivered' => (clone $summary)->where('status', 'delivered')->count(),
                'active' => (clone $summary)->whereNotIn('status', ['delivered', 'cancelled', 'returned'])->count(),
            ],
        ]);
    }

    public function customerSearch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = User::forCurrentStore()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('f_name', 'like', "%{$q}%")
                        ->orWhere('l_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");

                    if (Schema::hasColumn('users', 'code')) {
                        $w->orWhere('code', 'like', "%{$q}%");
                    }
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get($this->availableUserColumns());

        return response()->json([
            'ok' => true,
            'items' => $items->map(function ($u) {
                $name = trim($u->name ?: trim(($u->f_name ?? '') . ' ' . ($u->l_name ?? '')));
                $address = $u->address ?: collect([
                    $u->house ?? null,
                    $u->road ?? null,
                    $u->floor ?? null,
                    $u->area ?? null,
                    $u->city ?? null,
                ])->filter()->join(', ');

                $points = LoyaltyPointService::balance((int) $u->id);

                return [
                    'id' => $u->id,
                    'name' => $name,
                    'display_name' => $name,
                    'phone' => $u->phone,
                    'email' => $u->email,
                    'address' => $address,
                    'city' => $u->city ?? null,
                    'area' => $u->area ?? null,
                    'point_balance' => $points,
                    'point_value' => LoyaltyPointService::pointsToMoney($points),
                ];
            })->values(),
        ]);
    }

    private function availableUserColumns(): array
    {
        $columns = ['id'];
        foreach (['name', 'f_name', 'l_name', 'phone', 'email', 'address', 'area', 'city', 'road', 'house', 'floor', 'code'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                $columns[] = $column;
            }
        }
        return array_values(array_unique($columns));
    }

    public function serviceCharge(Request $request)
    {
        $service = CourierService::find($request->get('courier_service_id'));

        $weight = max(0, (float) $request->get('weight', 0));
        $cod = max(0, (float) $request->get('cod_amount', 0));

        $baseCharge = $service ? (float) $service->base_charge : 0;
        $perKgCharge = $service ? (float) $service->per_kg_charge : 0;
        $codPercent = $service ? (float) $service->cod_percent : 0;

        $deliveryCharge = $service
            ? round($baseCharge + ($weight * $perKgCharge), 2)
            : 0;

        $codCharge = $service
            ? round($cod * ($codPercent / 100), 2)
            : 0;

        $total = round($deliveryCharge + $codCharge, 2);
        $earnedPoint = LoyaltyPointService::capEarned(
            LoyaltyPointService::courierPoints($total, $service)
        );
        $config = LoyaltyPointService::config();
        $serviceRate = $service && Schema::hasColumn('courier_services', 'point_per_currency')
            ? max(0, (float) ($service->point_per_currency ?? 0))
            : 0;
        $effectivePointRate = $serviceRate > 0
            ? $serviceRate
            : ((bool) $config['courier_point_applicable'] ? (float) $config['courier_point_per_currency'] : 0);

        return response()->json([
            'ok' => true,
            'base_charge' => round($baseCharge, 2),
            'per_kg_charge' => round($perKgCharge, 2),
            'cod_percent' => round($codPercent, 2),
            'delivery_charge' => $deliveryCharge,
            'cod_charge' => $codCharge,
            'total' => $total,
            'point_per_currency' => $effectivePointRate,
            'earned_point' => $earnedPoint,
            'formula' => $service
                ? 'Base ' . number_format($baseCharge, 2) . ' + ' . $weight . 'kg × ' . number_format($perKgCharge, 2)
                : 'No service selected',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateShipment($request);

        return DB::transaction(function () use ($data) {
            if (!empty($data['sender_user_id'])) {
                User::query()->whereKey($data['sender_user_id'])->lockForUpdate()->firstOrFail();
            }

            [$deliveryCharge, $codCharge, $totalCharge] = $this->calculateCharge($data);
            [$pointRedeemed, $pointDiscount] = $this->preparePointRedeem($data, $totalCharge);

            $paidAmount = min(max(0, (float) ($data['paid_amount'] ?? 0)), max(0, $totalCharge - $pointDiscount));
            $paymentAccount = $paidAmount > 0 ? $this->resolvePaymentAccount((int) ($data['payment_account_id'] ?? 0)) : null;
            $paymentMethod = $paymentAccount ? $this->paymentMethodFromAccount($paymentAccount) : null;
            $dueAmount = max(0, round($totalCharge - $pointDiscount - $paidAmount, 2));
            $service = !empty($data['courier_service_id'])
                ? CourierService::find($data['courier_service_id'])
                : null;
            $pointEarned = !empty($data['sender_user_id'])
                ? LoyaltyPointService::capEarned(LoyaltyPointService::courierPoints($totalCharge, $service))
                : 0.0;
            $pointConfig = LoyaltyPointService::config();

            $payload = $this->filterShipmentColumns([
                'store_id' => storeConfigHelper::storeId(),
                'tracking_no' => $this->generateTrackingNo(),
                'booking_date' => $data['booking_date'],
                'sender_user_id' => $data['sender_user_id'] ?? null,
                'sender_name' => $data['sender_name'],
                'sender_phone' => $data['sender_phone'],
                'sender_email' => $data['sender_email'] ?? null,
                'sender_address' => $data['sender_address'] ?? null,
                'sender_city' => $data['sender_city'] ?? null,
                'sender_area' => $data['sender_area'] ?? null,
                'receiver_name' => $data['receiver_name'],
                'receiver_phone' => $data['receiver_phone'],
                'receiver_address' => $data['receiver_address'],
                'receiver_city' => $data['receiver_city'] ?? null,
                'receiver_area' => $data['receiver_area'] ?? null,
                'pickup_branch_id' => $data['pickup_branch_id'] ?? null,
                'destination_branch_id' => $data['destination_branch_id'] ?? null,
                'courier_service_id' => $data['courier_service_id'] ?? null,
                'parcel_type' => $data['parcel_type'],
                'parcel_description' => $data['parcel_description'] ?? null,
                'weight' => round((float) $data['weight'], 2),
                'quantity' => (int) $data['quantity'],
                'declared_value' => round((float) ($data['declared_value'] ?? 0), 2),
                'cod_amount' => round((float) ($data['cod_amount'] ?? 0), 2),
                'delivery_charge' => $deliveryCharge,
                'cod_charge' => $codCharge,
                'total_charge' => $totalCharge,
                'paid_amount' => 0,
                'due_amount' => max(0, round($totalCharge - $pointDiscount, 2)),
                'payment_status' => ($totalCharge - $pointDiscount) <= 0 ? 'paid' : ($pointDiscount > 0 ? 'partial' : 'unpaid'),
                'status' => 'booked',
                'priority' => $data['priority'],
                'payment_type' => $data['payment_type'],
                'payment_method' => $paymentMethod,
                'payment_reference' => $data['payment_reference'] ?? null,
                'point_redeemed' => $pointRedeemed,
                'point_discount_amount' => $pointDiscount,
                'point_earned' => $pointEarned,
                'point_exchange_rate' => (float) $pointConfig['exchange_rate'],
                'points_awarded_at' => $pointEarned > 0 ? now() : null,
                'note' => $data['note'] ?? null,
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);

            $shipment = CourierShipment::create($payload);

            if ($paidAmount > 0) {
                CourierPaymentPostingService::post(
                    $shipment,
                    $paidAmount,
                    (int) $paymentAccount->id,
                    $data['payment_reference'] ?? null,
                    $data['booking_date'],
                    'Payment received at courier booking'
                );
                $shipment->refresh();
            }

            if ($pointRedeemed > 0 && !empty($data['sender_user_id'])) {
                LoyaltyPointService::debit(
                    (int) $data['sender_user_id'],
                    $pointRedeemed,
                    $shipment->tracking_no,
                    'courier_point_redeem',
                    ['courier_shipment_id' => $shipment->id, 'point_discount_amount' => $pointDiscount],
                    'courier_point_redeem'
                );
            }

            if ($pointEarned > 0 && !empty($data['sender_user_id'])) {
                LoyaltyPointService::credit(
                    (int) $data['sender_user_id'],
                    $pointEarned,
                    $shipment->tracking_no,
                    'courier_booking_earn',
                    ['courier_shipment_id' => $shipment->id, 'total_charge' => $totalCharge],
                    'order_place'
                );
            }

            $this->addTracking($shipment, 'booked', $shipment->pickupBranch?->name, 'Shipment booked');

            return response()->json([
                'ok' => true,
                'message' => 'Shipment booked successfully.',
                'shipment_id' => $shipment->id,
                'point_earned' => $pointEarned,
                'point_redeemed' => $pointRedeemed,
                'point_balance' => !empty($data['sender_user_id'])
                    ? LoyaltyPointService::balance((int) $data['sender_user_id'])
                    : 0,
                'print_url' => route('store-panel.courier.shipments.print', $shipment),
                'redirect_url' => route('store-panel.courier.shipments.index'),
            ]);
        });
    }

    public function update(Request $request, CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);
        $data = $this->validateShipment($request, $shipment);

        return DB::transaction(function () use ($data, $shipment) {
            $shipment = CourierShipment::query()
                ->where('store_id', $this->currentStoreId())
                ->lockForUpdate()
                ->findOrFail($shipment->id);

            $hasPointHistory = (float) ($shipment->point_earned ?? 0) > 0
                || (float) ($shipment->point_redeemed ?? 0) > 0;

            if ($hasPointHistory && (int) ($data['sender_user_id'] ?? 0) !== (int) ($shipment->sender_user_id ?? 0)) {
                abort(422, 'Sender user cannot be changed after courier points are earned or redeemed.');
            }

            [$deliveryCharge, $codCharge, $totalCharge] = $this->calculateCharge($data);

            $paidAmount = (float) ($shipment->paid_amount ?? 0);
            $pointDiscount = (float) ($shipment->point_discount_amount ?? 0);
            $dueAmount = max(0, round($totalCharge - $pointDiscount - $paidAmount, 2));
            $service = !empty($data['courier_service_id'])
                ? CourierService::find($data['courier_service_id'])
                : null;
            $newPointEarned = !empty($data['sender_user_id']) && $shipment->status !== 'cancelled'
                ? LoyaltyPointService::capEarned(LoyaltyPointService::courierPoints($totalCharge, $service))
                : 0.0;

            $this->syncShipmentEarnedPoints($shipment, $newPointEarned, (int) ($data['sender_user_id'] ?? 0));

            $payload = $this->filterShipmentColumns([
                'booking_date' => $data['booking_date'],
                'sender_user_id' => $data['sender_user_id'] ?? null,
                'sender_name' => $data['sender_name'],
                'sender_phone' => $data['sender_phone'],
                'sender_email' => $data['sender_email'] ?? null,
                'sender_address' => $data['sender_address'] ?? null,
                'sender_city' => $data['sender_city'] ?? null,
                'sender_area' => $data['sender_area'] ?? null,
                'receiver_name' => $data['receiver_name'],
                'receiver_phone' => $data['receiver_phone'],
                'receiver_address' => $data['receiver_address'],
                'receiver_city' => $data['receiver_city'] ?? null,
                'receiver_area' => $data['receiver_area'] ?? null,
                'pickup_branch_id' => $data['pickup_branch_id'] ?? null,
                'destination_branch_id' => $data['destination_branch_id'] ?? null,
                'courier_service_id' => $data['courier_service_id'] ?? null,
                'parcel_type' => $data['parcel_type'],
                'parcel_description' => $data['parcel_description'] ?? null,
                'weight' => round((float) $data['weight'], 2),
                'quantity' => (int) $data['quantity'],
                'declared_value' => round((float) ($data['declared_value'] ?? 0), 2),
                'cod_amount' => round((float) ($data['cod_amount'] ?? 0), 2),
                'delivery_charge' => $deliveryCharge,
                'cod_charge' => $codCharge,
                'total_charge' => $totalCharge,
                'due_amount' => $dueAmount,
                'payment_status' => $dueAmount <= 0 ? 'paid' : ($paidAmount > 0 || $pointDiscount > 0 ? 'partial' : 'unpaid'),
                'point_earned' => $newPointEarned,
                'points_awarded_at' => $newPointEarned > 0 ? ($shipment->points_awarded_at ?: now()) : null,
                'priority' => $data['priority'],
                'payment_type' => $data['payment_type'],
                'note' => $data['note'] ?? null,
            ]);

            $shipment->update($payload);

            return response()->json([
                'ok' => true,
                'message' => 'Shipment updated successfully.',
                'print_url' => route('store-panel.courier.shipments.print', $shipment),
                'redirect_url' => route('store-panel.courier.shipments.index'),
            ]);
        });
    }

    public function show(CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);
        $shipment->load(['pickupBranch', 'destinationBranch', 'service']);

        return response()->json([
            'ok' => true,
            'shipment' => $this->shipmentPayload($shipment),
        ]);
    }

    public function payment(Request $request, CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);
        $data = $request->validate([
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_account_id' => ['nullable', Account::existsRuleForCurrentStore()],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'point_redeemed' => ['nullable', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($data, $shipment) {
            $shipment = CourierShipment::query()
                ->where('store_id', $this->currentStoreId())
                ->lockForUpdate()
                ->findOrFail($shipment->id);
            $senderUserId = (int) ($shipment->sender_user_id ?? 0);
            if ($senderUserId) {
                User::query()->whereKey($senderUserId)->lockForUpdate()->firstOrFail();
            }
            CourierPaymentPostingService::recalculate($shipment);
            $shipment->refresh();

            $totalCharge = (float) $shipment->total_charge;
            $oldPointDiscount = (float) ($shipment->point_discount_amount ?? 0);
            $remaining = max(0, (float) $shipment->due_amount);

            // Redeem points first, then cap the account payment to the remaining due.
            $requestedPoints = max(0, (int) floor((float) ($data['point_redeemed'] ?? 0)));
            $rate = max(0.000001, (float) LoyaltyPointService::config()['exchange_rate']);
            $available = $senderUserId ? floor(LoyaltyPointService::balance($senderUserId)) : 0;
            $pointRedeemed = min($requestedPoints, $available, floor($remaining * $rate));
            $pointDiscount = round($pointRedeemed / $rate, 2);
            $addPaid = min(max(0, (float) ($data['paid_amount'] ?? 0)), max(0, $remaining - $pointDiscount));
            $paymentAccount = $addPaid > 0 ? $this->resolvePaymentAccount((int) ($data['payment_account_id'] ?? 0)) : null;
            $paymentMethod = $paymentAccount ? $this->paymentMethodFromAccount($paymentAccount) : ($shipment->payment_method ?? null);
            $totalPointDiscount = round($oldPointDiscount + $pointDiscount, 2);

            $shipment->update($this->filterShipmentColumns([
                'payment_method' => $paymentMethod,
                'payment_reference' => $data['payment_reference'] ?? $shipment->payment_reference,
                'point_redeemed' => (int) floor((float) ($shipment->point_redeemed ?? 0) + $pointRedeemed),
                'point_discount_amount' => $totalPointDiscount,
                'point_exchange_rate' => $rate,
            ]));

            if ($addPaid > 0) {
                CourierPaymentPostingService::post(
                    $shipment,
                    $addPaid,
                    (int) $paymentAccount->id,
                    $data['payment_reference'] ?? null,
                    now()->toDateString(),
                    'Payment received from shipment screen'
                );
            } else {
                CourierPaymentPostingService::recalculate($shipment);
            }
            $shipment->refresh();

            if ($pointRedeemed > 0 && $senderUserId) {
                LoyaltyPointService::debit(
                    $senderUserId,
                    $pointRedeemed,
                    $shipment->tracking_no,
                    'courier_point_redeem',
                    ['courier_shipment_id' => $shipment->id, 'point_discount_amount' => $pointDiscount],
                    'courier_point_redeem'
                );
            }

            $this->addTracking($shipment, $shipment->status ?: 'booked', null, 'Payment updated.');

            return response()->json([
                'ok' => true,
                'message' => 'Payment updated successfully.',
                'point_redeemed' => $pointRedeemed,
                'point_balance' => $senderUserId ? LoyaltyPointService::balance($senderUserId) : 0,
                'print_url' => route('store-panel.courier.shipments.print', $shipment),
            ]);
        });
    }

    public function updateStatus(Request $request, CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);
        $data = $request->validate([
            'status' => ['required', Rule::in($this->statuses)],
            'location' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:500'],
            'event_time' => ['nullable', 'date'],
        ]);

        return DB::transaction(function () use ($data, $shipment) {
            $shipment = CourierShipment::query()
                ->where('store_id', $this->currentStoreId())
                ->lockForUpdate()
                ->findOrFail($shipment->id);

            if ($shipment->status === 'cancelled' && $data['status'] !== 'cancelled') {
                abort(422, 'Cancelled shipment cannot be reopened.');
            }

            if ($data['status'] === 'cancelled') {
                $this->reverseShipmentPoints($shipment);
            }

            $shipment->update(['status' => $data['status']]);
            $this->addTracking($shipment, $data['status'], $data['location'] ?? null, $data['note'] ?? null, $data['event_time'] ?? now());

            return response()->json([
                'ok' => true,
                'message' => 'Shipment status updated successfully.',
            ]);
        });
    }

    public function inquiryStore(Request $request, CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);
        $data = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        if (Schema::hasTable('courier_inquiries')) {
            DB::table('courier_inquiries')->insert([
                'courier_shipment_id' => $shipment->id,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'subject' => $data['subject'],
                'message' => $data['message'],
                'status' => 'open',
                'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->addTracking($shipment, $shipment->status ?: 'booked', null, 'Inquiry: ' . $data['subject']);

        return response()->json([
            'ok' => true,
            'message' => 'Inquiry added successfully.',
        ]);
    }

    public function trackingStore(Request $request, CourierShipment $shipment)
    {
        return $this->updateStatus($request, $shipment);
    }

    public function destroy(CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);

        return DB::transaction(function () use ($shipment) {
            $shipment = CourierShipment::query()
                ->where('store_id', $this->currentStoreId())
                ->lockForUpdate()
                ->findOrFail($shipment->id);
            $this->reverseShipmentPoints($shipment);
            $shipment->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Shipment deleted successfully.',
            ]);
        });
    }

    public function print(CourierShipment $shipment)
    {
        $this->ensureOwnShipment($shipment);
        $shipment->load([
            'pickupBranch',
            'destinationBranch',
            'service',
            'trackingEvents' => fn($q) => $q->orderByDesc('event_time')->orderByDesc('id'),
        ]);

        return view('store-panel::courier.shipments.print', compact('shipment'));
    }

    private function validateShipment(Request $request, ?CourierShipment $shipment = null): array
    {
        return $request->validate([
            'booking_date' => ['required', 'date'],
            'sender_user_id' => ['nullable', User::existsRuleForCurrentStore()],
            'sender_name' => ['required', 'string', 'max:160'],
            'sender_phone' => ['required', 'string', 'max:40'],
            'sender_email' => ['nullable', 'email', 'max:160'],
            'sender_address' => ['nullable', 'string', 'max:500'],
            'sender_city' => ['nullable', 'string', 'max:120'],
            'sender_area' => ['nullable', 'string', 'max:120'],
            'receiver_name' => ['required', 'string', 'max:160'],
            'receiver_phone' => ['required', 'string', 'max:40'],
            'receiver_address' => ['required', 'string', 'max:500'],
            'receiver_city' => ['nullable', 'string', 'max:120'],
            'receiver_area' => ['nullable', 'string', 'max:120'],
            'pickup_branch_id' => [
                'nullable',
                Rule::exists('courier_branches', 'id')->where(fn ($query) => $query->where('store_id', $this->currentStoreId())),
            ],
            'destination_branch_id' => [
                'nullable',
                Rule::exists('courier_branches', 'id')->where(fn ($query) => $query->where('store_id', $this->currentStoreId())),
            ],
            'courier_service_id' => [
                'nullable',
                Rule::exists('courier_services', 'id')->where(fn ($query) => $query->where('store_id', $this->currentStoreId())),
            ],
            'parcel_type' => ['required', Rule::in(['document', 'parcel', 'fragile', 'food', 'other'])],
            'parcel_description' => ['nullable', 'string', 'max:180'],
            'weight' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:1'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
            'cod_amount' => ['nullable', 'numeric', 'min:0'],
            'delivery_charge' => ['nullable', 'numeric', 'min:0'],
            'cod_charge' => ['nullable', 'numeric', 'min:0'],
            'priority' => ['required', Rule::in(['normal', 'urgent'])],
            'payment_type' => ['required', Rule::in(['prepaid', 'cod', 'credit'])],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_account_id' => ['nullable', Account::existsRuleForCurrentStore()],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'point_redeemed' => ['nullable', 'integer', 'min:0'],
            'point_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function paymentAccounts()
    {
        return Account::query()
            ->paymentTransaction()
            ->with('method:id,name,code,type')
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'type', 'is_primary']);
    }

    private function resolvePaymentAccount(int $accountId): Account
    {
        $account = Account::query()
            ->paymentTransaction()
            ->with('method:id,name,code,type')
            ->whereKey($accountId)
            ->first();

        if (! $account) {
            throw ValidationException::withMessages([
                'payment_account_id' => ['Select a valid cash, bank or mobile bank account.'],
            ]);
        }

        return $account;
    }

    private function paymentMethodFromAccount(Account $account): string
    {
        $type = strtolower((string) ($account->method?->type ?: $account->type ?: ''));
        $code = strtolower((string) ($account->method?->code ?: ''));
        $provider = strtolower((string) ($account->provider ?: ''));
        $haystack = trim($type.' '.$code.' '.$provider.' '.strtolower((string) $account->name));

        if (str_contains($haystack, 'bkash')) return 'bkash';
        if (str_contains($haystack, 'nagad')) return 'nagad';
        if (str_contains($haystack, 'mobile') || str_contains($haystack, 'rocket')) return 'other';
        if (str_contains($haystack, 'bank')) return 'bank';
        return 'cash';
    }

    private function calculateCharge(array $data): array
    {
        $service = !empty($data['courier_service_id']) ? CourierService::find($data['courier_service_id']) : null;
        $weight = max(0, (float) ($data['weight'] ?? 0));
        $cod = max(0, (float) ($data['cod_amount'] ?? 0));

        $deliveryCharge = isset($data['delivery_charge']) && $data['delivery_charge'] !== null && $data['delivery_charge'] !== ''
            ? round((float) $data['delivery_charge'], 2)
            : round((float) ($service?->base_charge ?? 0) + ($weight * (float) ($service?->per_kg_charge ?? 0)), 2);

        $codCharge = isset($data['cod_charge']) && $data['cod_charge'] !== null && $data['cod_charge'] !== ''
            ? round((float) $data['cod_charge'], 2)
            : round($cod * ((float) ($service?->cod_percent ?? 0) / 100), 2);

        return [$deliveryCharge, $codCharge, round($deliveryCharge + $codCharge, 2)];
    }

    private function preparePointRedeem(array $data, float $totalCharge): array
    {
        $senderUserId = (int) ($data['sender_user_id'] ?? 0);
        $requestedPoints = max(0, (int) floor((float) ($data['point_redeemed'] ?? 0)));
        $config = LoyaltyPointService::config();

        if (!$senderUserId || !$config['enabled'] || $requestedPoints <= 0) {
            return [0.0, 0.0];
        }

        $available = floor(LoyaltyPointService::balance($senderUserId));
        $rate = max(0.000001, (float) $config['exchange_rate']);
        $maxByCharge = floor(max(0, $totalCharge) * $rate);
        $points = min($requestedPoints, $available, $maxByCharge);

        return [(int) floor($points), round($points / $rate, 2)];
    }

    private function syncShipmentEarnedPoints(CourierShipment $shipment, float $newPoints, ?int $targetUserId = null): void
    {
        $userId = (int) ($targetUserId ?: ($shipment->sender_user_id ?? 0));
        $oldPoints = max(0, (float) ($shipment->point_earned ?? 0));
        $newPoints = max(0, round($newPoints, 3));

        if (!$userId || abs($newPoints - $oldPoints) < 0.0005) {
            return;
        }

        User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
        $difference = round($newPoints - $oldPoints, 3);

        if ($difference > 0) {
            LoyaltyPointService::credit(
                $userId,
                $difference,
                $shipment->tracking_no,
                'courier_booking_adjustment',
                ['courier_shipment_id' => $shipment->id, 'old_point' => $oldPoints, 'new_point' => $newPoints],
                'admin_adjustment'
            );
        } else {
            $pointsToRemove = abs($difference);
            if (LoyaltyPointService::balance($userId) + 0.0005 < $pointsToRemove) {
                throw ValidationException::withMessages([
                    'courier_service_id' => 'Shipment points cannot be reduced because the sender has already spent them.',
                ]);
            }

            LoyaltyPointService::debit(
                $userId,
                $pointsToRemove,
                $shipment->tracking_no,
                'courier_booking_adjustment',
                ['courier_shipment_id' => $shipment->id, 'old_point' => $oldPoints, 'new_point' => $newPoints],
                'admin_adjustment'
            );
        }
    }

    private function reverseShipmentPoints(CourierShipment $shipment): void
    {
        $earned = max(0, (float) ($shipment->point_earned ?? 0));
        $redeemed = max(0, (float) ($shipment->point_redeemed ?? 0));
        $userId = (int) ($shipment->sender_user_id ?? 0);

        if ($userId && ($earned > 0 || $redeemed > 0)) {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $availableAfterRedeemRefund = LoyaltyPointService::balance($userId) + $redeemed;

            if ($earned > $availableAfterRedeemRefund + 0.0005) {
                throw ValidationException::withMessages([
                    'status' => 'Shipment cannot be cancelled because the sender has already spent some earned points.',
                ]);
            }

            // Refund redeemed points before removing booking points, so the complete
            // booking transaction is reversed without silently capping the debit.
            if ($redeemed > 0) {
                LoyaltyPointService::credit(
                    $userId,
                    $redeemed,
                    $shipment->tracking_no,
                    'courier_redeem_refund',
                    ['courier_shipment_id' => $shipment->id, 'reason' => 'shipment_cancelled_or_deleted'],
                    'admin_adjustment'
                );
            }

            if ($earned > 0) {
                LoyaltyPointService::debit(
                    $userId,
                    $earned,
                    $shipment->tracking_no,
                    'courier_booking_reverse',
                    ['courier_shipment_id' => $shipment->id, 'reason' => 'shipment_cancelled_or_deleted'],
                    'admin_adjustment'
                );
            }
        }

        $shipment->update($this->filterShipmentColumns([
            'point_earned' => 0,
            'point_redeemed' => 0,
            'point_discount_amount' => 0,
            'points_awarded_at' => null,
        ]));
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();
        abort_if(!$storeId, 403, 'No store assigned to this user.');

        return (int) $storeId;
    }

    private function ensureOwnShipment(CourierShipment $shipment): void
    {
        abort_if(
            (int) ($shipment->store_id ?? 0) !== $this->currentStoreId(),
            403,
            'This shipment does not belong to your store.'
        );
    }

    private function addTracking(CourierShipment $shipment, string $status, ?string $location = null, ?string $note = null, $eventTime = null): void
    {
        if (!class_exists(CourierTrackingEvent::class) || !Schema::hasTable('courier_tracking_events')) {
            return;
        }

        CourierTrackingEvent::create([
            'courier_shipment_id' => $shipment->id,
            'status' => $status,
            'location' => $location,
            'note' => $note,
            'event_time' => $eventTime ?: now(),
        ]);
    }

    private function filterShipmentColumns(array $payload): array
    {
        return collect($payload)
            ->filter(fn($value, $column) => Schema::hasColumn('courier_shipments', $column))
            ->all();
    }

    private function shipmentPayload(CourierShipment $shipment): array
    {
        return [
            'id' => $shipment->id,
            'tracking_no' => $shipment->tracking_no,
            'due_amount' => (float) $shipment->due_amount,
            'total_charge' => (float) $shipment->total_charge,
            'paid_amount' => (float) $shipment->paid_amount,
            'sender_user_id' => $shipment->sender_user_id ?? null,
            'sender_name' => $shipment->sender_name ?? null,
            'sender_phone' => $shipment->sender_phone ?? null,
            'point_earned' => (float) ($shipment->point_earned ?? 0),
            'point_redeemed' => (float) ($shipment->point_redeemed ?? 0),
            'point_discount_amount' => (float) ($shipment->point_discount_amount ?? 0),
            'point_balance' => LoyaltyPointService::balance((int) ($shipment->sender_user_id ?? 0)),
        ];
    }

    private function generateTrackingNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'CN', targetTable: 'courier_shipments', targetColumn: 'tracking_no', storeId: storeConfigHelper::storeId()
        );
    }
}
