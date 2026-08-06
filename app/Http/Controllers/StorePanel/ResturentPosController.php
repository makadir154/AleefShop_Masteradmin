<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\PaymentMethod;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\RestaurantTable;
use App\Models\StorePanel\VendorEmployee;
use App\Models\StorePanel\User;
use App\StorePanel\Services\LoyaltyPointService;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResturentPosController extends Controller
{
    public function order()
    {
        return view('store-panel::restaurant_pos.order', $this->commonData());
    }

    public function kitchen()
    {
        return view('store-panel::restaurant_pos.kitchen', $this->commonData());
    }

    public function ongoing()
    {
        return view('store-panel::restaurant_pos.ongoing', $this->commonData());
    }

    private function commonData(): array
    {
        $categories = Category::query()
            ->where(function ($q) {
                $q->where('status', 1)->orWhere('status', 'active');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $tables = RestaurantTable::query()
            ->where('status', '!=', 'inactive')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $waiters = VendorEmployee::query()
            ->where(function ($q) {
                $q->where('staff_status', 'active')->orWhereNull('staff_status');
            })
            ->orderBy('id')
            ->get(['id', 'f_name', 'l_name', 'phone']);

        $methods = PaymentMethod::query()
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);

        $accounts = Account::query()
            ->where(function ($q) {
                $q->where('is_active', 1)->orWhereNull('is_active');
            })
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'is_primary']);

        return compact('categories', 'tables', 'waiters', 'methods', 'accounts') + [
            'pointRate' => (float) LoyaltyPointService::config()['exchange_rate'],
            'currencySymbol' => storeConfigHelper::currencySymbol(),
        ];
    }

    public function products(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');
        $storeId = class_exists(storeConfigHelper::class) ? storeConfigHelper::storeId() : null;

        $items = Product::query()
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->when($storeId, fn ($qr) => $qr->where('items.store_id', $storeId))
            ->where(function ($qr) {
                $qr->where('items.status', 1)->orWhere('items.status', 'active');
            })
            ->where(function ($qr) {
                $qr->whereNull('items.is_approved')->orWhere('items.is_approved', 1);
            })
            ->when($categoryId, function ($qr) use ($categoryId) {
                $qr->where(function ($w) use ($categoryId) {
                    $w->where('items.category_id', $categoryId)
                        ->orWhere('items.category_ids', 'like', '%"id":"' . $categoryId . '"%')
                        ->orWhere('items.category_ids', 'like', '%"id":' . $categoryId . '%');
                });
            })
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('items.name', 'like', "%{$q}%")
                        ->orWhere('items.sku', 'like', "%{$q}%")
                        ->orWhere('items.barcode', 'like', "%{$q}%")
                        ->orWhere('items.product_code', 'like', "%{$q}%")
                        ->orWhere('items.slug', 'like', "%{$q}%");
                });
            })
            ->select([
                'items.id', 'items.name', 'items.price', 'items.buy_price', 'items.image', 'items.images',
                'items.category_id', 'items.sku', 'items.barcode', 'items.product_code', 'items.stock',
                'items.track_stock', 'items.currency_code', 'items.coin', 'categories.name as category_name',
            ])
            ->selectSub(function ($sub) {
                $sub->from('stock_movements')
                    ->whereColumn('stock_movements.product_id', 'items.id')
                    ->where('stock_movements.type', 'in')
                    ->where(function ($q) {
                        $q->whereNull('stock_movements.source')->orWhere('stock_movements.source', '!=', 'opening');
                    })
                    ->selectRaw('COALESCE(SUM(stock_movements.quantity), 0)');
            }, 'in_qty')
            ->selectSub(function ($sub) {
                $sub->from('stock_movements')
                    ->whereColumn('stock_movements.product_id', 'items.id')
                    ->where('stock_movements.type', 'out')
                    ->where(function ($q) {
                        $q->whereNull('stock_movements.source')->orWhere('stock_movements.source', '!=', 'opening');
                    })
                    ->selectRaw('COALESCE(SUM(stock_movements.quantity), 0)');
            }, 'out_qty')
            ->orderBy('items.name')
            ->limit(80)
            ->get();

        return response()->json([
            'ok' => true,
            'items' => $items->map(function ($p) {
                $stock = (float) ($p->stock ?? 0) + (float) ($p->in_qty ?? 0) - (float) ($p->out_qty ?? 0);
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float) ($p->price ?? 0),
                    'buy_price' => (float) ($p->buy_price ?? 0),
                    'sku' => $p->sku,
                    'barcode' => $p->barcode,
                    'product_code' => $p->product_code,
                    'category_name' => $p->category_name,
                    'stock' => $stock,
                    'track_stock' => (bool) ($p->track_stock ?? true),
                    'coin' => LoyaltyPointService::productUnitPoints($p, (float) ($p->price ?? 0)),
                    'image_url' => $this->productImageUrl($p->image, $p->images),
                ];
            })->values(),
        ]);
    }

    public function customers(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $users = User::forCurrentStore()
            ->when($q, fn ($qr) => $qr->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('f_name', 'like', "%{$q}%")
                    ->orWhere('l_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            }))
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'f_name', 'l_name', 'phone', 'email']);

        return response()->json([
            'ok' => true,
            'items' => $users->map(fn ($user) => $this->customerPayload($user))->values(),
        ]);
    }

    public function accounts()
    {
        return response()->json([
            'ok' => true,
            'items' => Account::query()
                ->where(function ($q) {
                    $q->where('is_active', 1)->orWhereNull('is_active');
                })
                ->orderByDesc('is_primary')
                ->orderBy('name')
                ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'is_primary']),
        ]);
    }

    public function storeOrder(Request $request)
    {
        $v = $request->validate([
            'order_id' => ['nullable', 'exists:restaurant_orders,id'],
            'restaurant_table_id' => ['nullable', 'exists:restaurant_tables,id'],
            'waiter_id' => ['nullable', VendorEmployee::existsRuleForCurrentStore()],
            'customer_id' => ['nullable', User::existsRuleForCurrentStore()],
            'order_type' => ['required', Rule::in(['dine_in', 'takeaway', 'delivery'])],
            'customer_name' => ['nullable', 'string', 'max:180'],
            'customer_phone' => ['nullable', 'string', 'max:60'],
            'delivery_address' => ['nullable', 'string'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
            'vat' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:items,id'],
            'items.*.product_name' => ['required', 'string', 'max:220'],
            'items.*.size' => ['nullable', 'string', 'max:40'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($v) {
            $subtotal = 0;
            foreach ($v['items'] as $item) {
                $qty = (float) $item['qty'];
                $price = (float) $item['unit_price'];
                $subtotal += round($qty * $price, 2);
            }
            $subtotal = round($subtotal, 2);
            $discount = round((float) ($v['discount'] ?? 0), 2);
            $service = round((float) ($v['service_charge'] ?? 0), 2);
            $vat = round((float) ($v['vat'] ?? 0), 2);
            $total = max(0, round($subtotal - $discount + $service + $vat, 2));

            $customerName = $v['customer_name'] ?? null;
            $customerPhone = $v['customer_phone'] ?? null;

            if (!empty($v['customer_id'])) {
                $user = User::forCurrentStore()->find($v['customer_id']);
                if ($user) {
                    $payload = $this->customerPayload($user);
                    $customerName = $customerName ?: $payload['display_name'];
                    $customerPhone = $customerPhone ?: $payload['phone'];
                }
            }

            $order = !empty($v['order_id'])
                ? RestaurantOrder::where('status', '!=', 'paid')->findOrFail($v['order_id'])
                : new RestaurantOrder();

            if (!$order->exists) {
                $order->order_no = $this->nextOrderNo();
                $order->created_by = \App\StorePanel\Helpers\storeConfigHelper::actorId();
            }

            $alreadyPaid = (float) ($order->paid_amount ?? 0);
            $due = max(0, round($total - $alreadyPaid, 2));

            $orderPayload = [
                'restaurant_table_id' => $v['restaurant_table_id'] ?? null,
                'waiter_id' => $v['waiter_id'] ?? null,
                'customer_id' => $v['customer_id'] ?? null,
                'order_type' => $v['order_type'],
                'status' => $order->status === 'preparing' ? 'preparing' : 'running',
                'kitchen_status' => $order->kitchen_status ?: 'pending',
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'delivery_address' => $v['delivery_address'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'service_charge' => $service,
                'vat' => $vat,
                'total' => $total,
                'paid_amount' => $alreadyPaid,
                'due_amount' => $due,
                'note' => $v['note'] ?? null,
            ];

            $order->fill($this->onlyExistingColumns('restaurant_orders', $orderPayload));
            $order->save();

            $order->items()->delete();

            foreach ($v['items'] as $row) {
                $qty = (float) $row['qty'];
                $price = (float) $row['unit_price'];

                $order->items()->create($this->onlyExistingColumns('restaurant_order_items', [
                    'product_id' => $row['product_id'],
                    'product_name' => $row['product_name'],
                    'size' => $row['size'] ?? 'Regular',
                    'qty' => $qty,
                    'unit_price' => $price,
                    'total' => round($qty * $price, 2),
                    'kitchen_status' => $order->kitchen_status === 'pending' ? 'pending' : 'sent',
                    'note' => $row['note'] ?? null,
                ]));
            }

            $this->syncTableAmount($order);

            return response()->json([
                'ok' => true,
                'message' => 'Order saved successfully.',
                'order' => $this->orderResponse($order->fresh()),
            ]);
        });
    }

    public function sendKitchen(RestaurantOrder $order)
    {
        if ($order->status === 'paid' || $order->status === 'cancelled') {
            return response()->json(['ok' => false, 'message' => 'This order cannot be sent to kitchen.'], 422);
        }

        $order->update([
            'status' => 'sent_to_kitchen',
            'kitchen_status' => 'sent',
        ]);

        $order->items()->update(['kitchen_status' => 'sent']);

        return response()->json(['ok' => true, 'message' => 'Order sent to kitchen.']);
    }

    public function kitchenOrders(Request $request)
    {
        $status = $request->get('status');

        $orders = RestaurantOrder::with(['items', 'table', 'waiter'])
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->whereIn('kitchen_status', ['sent', 'preparing', 'ready'])
            ->when($status, fn ($q) => $q->where('kitchen_status', $status))
            ->latest('id')
            ->get();

        $html = view('store-panel::restaurant_pos.partials.kitchen_cards', compact('orders'))->render();

        return response()->json(['ok' => true, 'html' => $html, 'total' => $orders->count()]);
    }

    public function updateKitchenStatus(Request $request, RestaurantOrder $order)
    {
        $v = $request->validate([
            'kitchen_status' => ['required', Rule::in(['sent', 'preparing', 'ready', 'served'])],
        ]);

        $status = match ($v['kitchen_status']) {
            'preparing' => 'preparing',
            'ready' => 'ready',
            'served' => 'served',
            default => 'sent_to_kitchen',
        };

        $order->update([
            'kitchen_status' => $v['kitchen_status'],
            'status' => $status,
        ]);

        $order->items()->update(['kitchen_status' => $v['kitchen_status']]);

        return response()->json(['ok' => true, 'message' => 'Kitchen status updated.']);
    }

    public function ongoingOrders(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $orders = RestaurantOrder::with(['items', 'table', 'waiter'])
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->get();

        $html = view('store-panel::restaurant_pos.partials.ongoing_cards', compact('orders'))->render();

        return response()->json(['ok' => true, 'html' => $html, 'total' => $orders->count()]);
    }

    public function showOrder(RestaurantOrder $order)
    {
        return response()->json([
            'ok' => true,
            'order' => $this->orderResponse($order),
        ]);
    }

    public function destroyOrder(RestaurantOrder $order)
    {
        if ($order->status === 'paid') {
            return response()->json(['ok' => false, 'message' => 'Paid order cannot be deleted.'], 422);
        }

        return DB::transaction(function () use ($order) {
            $order = RestaurantOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $redeemed = max(0, (float) ($order->point_redeemed ?? 0));

            if ($order->customer_id && $redeemed > 0) {
                $customer = User::query()->whereKey($order->customer_id)->lockForUpdate()->firstOrFail();
                LoyaltyPointService::credit(
                    $customer,
                    $redeemed,
                    $order->order_no,
                    'restaurant_cancel_redeem_refund',
                    ['restaurant_order_id' => $order->id],
                    'admin_adjustment'
                );
            }

            $order->update($this->onlyExistingColumns('restaurant_orders', [
                'status' => 'cancelled',
                'point_redeemed' => 0,
                'point_discount_amount' => 0,
            ]));
            $this->syncTableAmount($order);

            return response()->json(['ok' => true, 'message' => 'Order cancelled successfully.']);
        });
    }

    public function payOrder(Request $request, RestaurantOrder $order)
    {
        $v = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'payment_method' => ['required', 'string', 'max:80'],
            'payment_reference' => ['nullable', 'string', 'max:160'],
            'point_redeemed' => ['nullable', 'numeric', 'min:0'],
            'point_discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($order->status === 'paid' || $order->status === 'cancelled') {
            return response()->json(['ok' => false, 'message' => 'This order cannot be paid.'], 422);
        }

        return DB::transaction(function () use ($v, $order) {
            $order = RestaurantOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $customer = $order->customer_id
                ? User::query()->whereKey($order->customer_id)->lockForUpdate()->firstOrFail()
                : null;
            $pointConfig = LoyaltyPointService::config();
            $pointRate = max(0.000001, (float) $pointConfig['exchange_rate']);
            $total = (float) $order->total;
            $existingPaid = (float) $order->paid_amount;
            $remainingBefore = max(0, $total - $existingPaid);

            $cashPaid = min((float) $v['paid_amount'], $remainingBefore);
            $requestedPoints = (float) ($v['point_redeemed'] ?? 0);
            $pointDiscount = 0;
            $usedPoints = 0;
            $pointBalanceAfter = null;

            if ($requestedPoints > 0) {
                if (empty($order->customer_id)) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Select a user/customer before using points.',
                    ]);
                }

                if (!$pointConfig['enabled']) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Point payment is disabled.',
                    ]);
                }

                $pointBalanceBefore = LoyaltyPointService::balance($customer);
                $maxByRemaining = floor(max(0, $remainingBefore - $cashPaid) * $pointRate);
                $usedPoints = min($requestedPoints, $pointBalanceBefore, $maxByRemaining);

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

                $pointDiscount = round($usedPoints / $pointRate, 2);
                $pointBalanceAfter = round($pointBalanceBefore - $usedPoints, 3);
            }

            if ($cashPaid > 0 && empty($v['account_id'])) {
                throw ValidationException::withMessages([
                    'account_id' => 'Select payment account for cash/card/mobile payment.',
                ]);
            }

            $totalPaidNow = min($cashPaid + $pointDiscount, $remainingBefore);
            $newPaid = min($total, round($existingPaid + $totalPaidNow, 2));
            $due = max(0, round($total - $newPaid, 2));

            $orderPayload = [
                'paid_amount' => $newPaid,
                'due_amount' => $due,
                'payment_method' => $cashPaid > 0 ? $v['payment_method'] : ($usedPoints > 0 ? 'point_wallet' : $v['payment_method']),
                'payment_reference' => $v['payment_reference'] ?? null,
                'status' => $due <= 0 ? 'paid' : $order->status,
                'paid_at' => $due <= 0 ? now() : null,
                'point_redeemed' => round((float) ($order->point_redeemed ?? 0) + $usedPoints, 3),
                'point_discount_amount' => round((float) ($order->point_discount_amount ?? 0) + $pointDiscount, 2),
                'point_exchange_rate' => $pointRate,
            ];

            $order->update($this->onlyExistingColumns('restaurant_orders', $orderPayload));

            if ($cashPaid > 0) {
                AccountTransaction::create($this->onlyExistingColumns('store_account_transactions', [
                    'account_id' => $v['account_id'],
                    'dc' => 'credit',
                    'type' => 'sale',
                    'amount' => $cashPaid,
                    'tx_date' => now()->toDateString(),
                    'reference_no' => $order->order_no,
                    'reference_id' => $order->id,
                    'reference_table' => 'restaurant_orders',
                    'remark' => 'Restaurant POS payment',
                    'created_by' => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            if ($usedPoints > 0) {
                $pointBalanceAfter = LoyaltyPointService::debit(
                    $customer,
                    $usedPoints,
                    $order->order_no,
                    'restaurant_pos_redeem',
                    [
                        'restaurant_order_id' => $order->id,
                        'point_discount_amount' => $pointDiscount,
                        'rate' => $pointRate,
                    ],
                    'restaurant_point_redeem'
                );
            }

            $earnedPoints = 0.0;
            if ($due <= 0 && $order->customer_id) {
                $earnedPoints = $this->awardOrderPoints($order->fresh());
                $pointBalanceAfter = LoyaltyPointService::balance($customer);
            }

            $this->syncTableAmount($order->fresh());
            $order = $order->fresh();

            return response()->json([
                'ok' => true,
                'message' => $due <= 0 ? 'Payment completed.' : 'Partial payment saved.',
                'order' => $this->orderResponse($order),
                'cash_paid' => $cashPaid,
                'point_earned' => $earnedPoints,
                'point_redeemed' => (float) ($order->point_redeemed ?? 0),
                'point_discount_amount' => (float) ($order->point_discount_amount ?? 0),
                'point_balance' => $pointBalanceAfter,
                'print_url' => route('store-panel.restaurant.pos.print', $order),
            ]);
        });
    }

    public function print(RestaurantOrder $order)
    {
        return view('store-panel::restaurant_pos.print', [
            'order' => $order->load(['items', 'table', 'waiter']),
            'customer' => $order->customer_id ? User::forCurrentStore()->find($order->customer_id) : null,
        ]);
    }

    private function nextOrderNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'RO', targetTable: 'restaurant_orders', targetColumn: 'order_no', storeId: storeConfigHelper::storeId()
        );
    }

    private function orderResponse(RestaurantOrder $order): array
    {
        $order->load(['items', 'table', 'waiter']);
        $customer = $order->customer_id ? User::forCurrentStore()->find($order->customer_id) : null;

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'restaurant_table_id' => $order->restaurant_table_id,
            'waiter_id' => $order->waiter_id,
            'customer_id' => $order->customer_id,
            'customer' => $customer ? $this->customerPayload($customer) : null,
            'order_type' => $order->order_type,
            'status' => $order->status,
            'kitchen_status' => $order->kitchen_status,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'delivery_address' => $order->delivery_address,
            'subtotal' => (float) $order->subtotal,
            'discount' => (float) $order->discount,
            'service_charge' => (float) $order->service_charge,
            'vat' => (float) $order->vat,
            'total' => (float) $order->total,
            'paid_amount' => (float) $order->paid_amount,
            'due_amount' => (float) $order->due_amount,
            'point_earned' => (float) ($order->point_earned ?? 0),
            'point_redeemed' => (float) ($order->point_redeemed ?? 0),
            'point_discount_amount' => (float) ($order->point_discount_amount ?? 0),
            'note' => $order->note,
            'items' => $order->items->map(fn ($it) => [
                'product_id' => $it->product_id,
                'product_name' => $it->product_name,
                'size' => $it->size,
                'qty' => (float) $it->qty,
                'unit_price' => (float) $it->unit_price,
                'note' => $it->note,
            ])->values(),
        ];
    }

    private function syncTableAmount(RestaurantOrder $order): void
    {
        if (!$order->restaurant_table_id) {
            return;
        }

        $amount = RestaurantOrder::where('restaurant_table_id', $order->restaurant_table_id)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->sum('due_amount');

        $status = $amount > 0 ? 'occupied' : 'available';

        RestaurantTable::where('id', $order->restaurant_table_id)->update([
            'running_amount' => $amount,
            'status' => $status,
        ]);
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

    private function awardOrderPoints(RestaurantOrder $order): float
    {
        if (!$order->customer_id) {
            return 0.0;
        }

        if (Schema::hasColumn('restaurant_orders', 'points_awarded_at') && $order->points_awarded_at) {
            return (float) ($order->point_earned ?? 0);
        }

        $order->loadMissing('items');
        $products = Product::query()
            ->whereIn('id', $order->items->pluck('product_id')->filter()->unique()->values()->all())
            ->get(['id', 'price', 'coin'])
            ->keyBy('id');

        $points = 0.0;
        foreach ($order->items as $item) {
            $product = $products->get($item->product_id);
            if (!$product) {
                continue;
            }

            $unitPoints = LoyaltyPointService::productUnitPoints($product, (float) $item->unit_price);
            $points += $unitPoints * (float) $item->qty;
        }

        $points = LoyaltyPointService::capEarned($points);

        if ($points > 0) {
            $customer = User::query()->whereKey($order->customer_id)->first();
            $walletResult = LoyaltyPointService::creditFromStore(
                (int) $order->customer_id,
                $points,
                $order->order_no,
                'restaurant_pos_earn',
                [
                    'restaurant_order_id' => $order->id,
                    'reference' => $order->order_no,
                    'order_total' => (float) $order->total,
                    'customer_name' => $customer?->name,
                    'customer_phone' => $customer?->phone,
                ],
                'order_place'
            );
            $points = (float) $walletResult['granted'];
        }

        $order->update($this->onlyExistingColumns('restaurant_orders', [
            'point_earned' => $points,
            'points_awarded_at' => now(),
        ]));

        return $points;
    }

    private function productImageUrl(?string $image, $images = null): ?string
    {
        $imageName = $image;

        if (! $imageName && $images) {
            $decoded = is_array($images) ? $images : json_decode($images, true);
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

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (! Schema::hasTable($table)) {
            return $data;
        }

        $columns = Schema::getColumnListing($table);
        return array_intersect_key($data, array_flip($columns));
    }
}
