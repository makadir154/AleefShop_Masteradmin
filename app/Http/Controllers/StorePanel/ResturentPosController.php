<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\Order;
use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\RestaurantMenu;
use App\Models\StorePanel\RestaurantMenuVariation;
use App\StorePanel\Services\Restaurant\RestaurantMenuService;
use App\Models\StorePanel\RestaurantTable;
use App\Models\StorePanel\PosRegister;
use App\Models\StorePanel\PosRegisterSession;
use App\Models\StorePanel\StoreConfig;
use App\Models\StorePanel\VendorEmployee;
use App\Models\StorePanel\User;
use App\StorePanel\Services\LoyaltyPointService;
use App\StorePanel\Services\StoreDocumentNumberService;
use App\StorePanel\Services\InventoryService;
use App\Services\CountryTaxPolicyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResturentPosController extends Controller
{
    public function order(Request $request)
    {
        $storeId = (int) storeConfigHelper::storeId();
        $registerCount = PosRegister::query()
            ->where('store_id', $storeId)->where('status', 'active')->count();
        $requestedSessionId = max(0, (int) $request->query('register_session_id', 0));
        if ($requestedSessionId <= 0 && $registerCount > 1) {
            return redirect()->route('store-panel.pos-register-flow.start', array_filter([
                'online_order_id' => (int) $request->query('online_order_id', 0) ?: null,
                'edit' => (int) $request->query('edit', 0) ?: null,
            ]));
        }
        $openSession = $this->currentOpenRegisterSession($requestedSessionId ?: null);
        if (! $openSession) {
            return redirect()->route('store-panel.pos-register-flow.start', array_filter([
                'online_order_id' => (int) $request->query('online_order_id', 0) ?: null,
                'edit' => (int) $request->query('edit', 0) ?: null,
            ]));
        }
        return view('store-panel::restaurant_pos.order', $this->commonData($openSession));
    }

    public function kitchen(Request $request)
    {
        abort_unless($this->restaurantWorkflowConfig()['kitchen_screen_enabled'], 403, 'Kitchen workflow is disabled for this Restaurant store.');

        return view('store-panel::restaurant_pos.kitchen', $this->commonData(
            $this->currentOpenRegisterSession((int) $request->query('register_session_id', 0) ?: null)
        ));
    }

    public function ongoing(Request $request)
    {
        abort_unless($this->restaurantWorkflowConfig()['ongoing_orders_enabled'], 403, 'Ongoing orders are disabled for this Restaurant store.');

        return view('store-panel::restaurant_pos.ongoing', $this->commonData(
            $this->currentOpenRegisterSession((int) $request->query('register_session_id', 0) ?: null)
        ));
    }

    private function commonData(?PosRegisterSession $openSession = null): array
    {
        [$storeId, $moduleId] = $this->restaurantContext();
        $restaurantWorkflow = $this->restaurantWorkflowConfig();
        $openSession = $openSession ?: $this->currentOpenRegisterSession();
        $openSession?->loadMissing('register:id,name,location');

        // Category is a module-level master in the core schema. Restaurant POS must not
        // show every category from every module/store, so only expose active categories
        // that are actually used by this restaurant's active menu items.
        $categoryIds = $this->restaurantCategoryIds($storeId, $moduleId);
        $categories = $categoryIds === []
            ? collect()
            : Category::query()
                ->where('module_id', $moduleId)
                ->whereIn('id', $categoryIds)
                ->where('status', 1)
                ->orderBy('parent_id')
                ->orderBy('priority')
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id']);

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

        $accounts = Account::query()
            ->paymentTransaction()
            ->with('method:id,name,code,type')
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'is_primary', 'type', 'code']);

        $storeConfig = Schema::hasTable('store_configs')
            ? StoreConfig::query()->where('store_id', $storeId)->first()
            : null;
        $effectiveVat = app(CountryTaxPolicyResolver::class)->effectiveForStore(
            $storeId,
            $storeConfig,
            storeConfigHelper::store()
        );
        $vatConfig = [
            'enabled' => (bool) $effectiveVat['vat_enabled'],
            'name' => (string) $effectiveVat['vat_name'],
            'rate' => (float) $effectiveVat['vat_rate'],
            'mode' => (string) $effectiveVat['vat_price_mode'],
            'rounding' => (int) $effectiveVat['vat_rounding'],
            'registration_required' => (bool) $effectiveVat['registration_required'],
            'registration_missing' => (bool) (
                $effectiveVat['vat_enabled']
                && $effectiveVat['registration_required']
                && trim((string) ($effectiveVat['vat_registration_no'] ?? '')) === ''
            ),
            'country_policy_configured' => (bool) $effectiveVat['country_policy_configured'],
            'country_tax_revision_id' => $effectiveVat['country_tax_revision_id'] ?? null,
            'country_tax_policy_version' => $effectiveVat['country_tax_policy_version'] ?? null,
        ];

        $pointConfig = LoyaltyPointService::config();

        return compact('categories', 'tables', 'waiters', 'accounts', 'vatConfig', 'restaurantWorkflow') + [
            'pointEnabled' => (bool) ($pointConfig['redeem_enabled'] ?? $pointConfig['enabled']),
            'pointRate' => (float) $pointConfig['exchange_rate'],
            'pointMinimumRedeem' => (float) ($pointConfig['minimum_point'] ?? 0),
            'currencySymbol' => storeConfigHelper::currencySymbol(),
            'defaultVatRate' => (float) ($vatConfig['enabled'] ? $vatConfig['rate'] : 0),
            'restaurantStore' => storeConfigHelper::store(),
            'openRegisterSession' => $openSession,
        ];
    }

    public function products(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');
        [$storeId, $moduleId] = $this->restaurantContext();

        $menus = RestaurantMenu::query()
            ->with([
                'category:id,name',
                'variations' => fn ($query) => $query->where('status', 1)->orderByDesc('is_default')->orderBy('sort_order')->orderBy('id'),
                'directProduct:id,name,price,buy_price,cost_price,image,images,stock,track_stock,status,restaurant_direct_menu,coin',
            ])
            ->where('module_id', $moduleId)
            ->where('status', 1)
            ->when($categoryId, fn ($query) => $query->where('category_id', (int) $categoryId))
            ->when($q, function ($query) use ($q) {
                $query->where(function ($where) use ($q) {
                    $where->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%")
                        ->orWhereHas('directProduct', fn ($product) => $product
                            ->where('barcode', 'like', "%{$q}%")
                            ->orWhere('sku', 'like', "%{$q}%")
                            ->orWhere('product_code', 'like', "%{$q}%"));
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(100)
            ->get();

        $items = $menus->filter(function (RestaurantMenu $menu) {
            if (! $menu->direct_product_id) {
                return true;
            }

            return $menu->directProduct
                && (bool) $menu->directProduct->restaurant_direct_menu
                && (bool) $menu->directProduct->status;
        })->map(function (RestaurantMenu $menu) {
            $product = $menu->directProduct;
            $variations = $menu->variations->map(fn ($variation) => [
                'id' => (int) $variation->id,
                'name' => (string) $variation->name,
                'price' => (float) $variation->price,
                'is_default' => (bool) $variation->is_default,
            ])->values();

            if ($variations->isEmpty()) {
                $variations = collect([[
                    'id' => null,
                    'name' => 'Regular',
                    'price' => (float) $menu->base_price,
                    'is_default' => true,
                ]]);
            }

            return [
                'id' => (int) $menu->id,
                'menu_id' => (int) $menu->id,
                'product_id' => $menu->direct_product_id ? (int) $menu->direct_product_id : null,
                'name' => (string) $menu->name,
                'code' => $menu->code,
                'category_name' => $menu->category?->name ?: 'Uncategorized',
                'price' => (float) ($variations->firstWhere('is_default', true)['price'] ?? $menu->base_price),
                'variations' => $variations->all(),
                'direct_product' => (bool) $menu->direct_product_id,
                'stock' => $product ? max(0, (float) $product->stock) : null,
                'track_stock' => $product ? (bool) $product->track_stock : false,
                'send_to_kitchen' => (bool) $menu->send_to_kitchen,
                'coin' => $product ? LoyaltyPointService::productUnitPoints($product, (float) $menu->base_price) : 0,
                'image_url' => $menu->image
                    ? asset(ltrim($menu->image, '/'))
                    : ($product ? $this->productImageUrl($product->image, $product->images) : null),
            ];
        })->values();

        return response()->json(['ok' => true, 'items' => $items]);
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

    public function accounts(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        return response()->json([
            'ok' => true,
            'items' => Account::query()
                ->paymentTransaction()
                ->with('method:id,name,code,type')
                ->when($q !== '', fn ($query) => $query->where(function ($where) use ($q) {
                    $where->where('name', 'like', "%{$q}%")
                        ->orWhere('account_no', 'like', "%{$q}%")
                        ->orWhere('provider', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                }))
                ->orderByDesc('is_primary')
                ->orderBy('name')
                ->limit(50)
                ->get(['id', 'name', 'account_no', 'provider', 'payment_method_id', 'is_primary', 'type', 'code']),
        ]);
    }

    public function storeOrder(Request $request)
    {
        [$storeId, $moduleId] = $this->restaurantContext();
        $workflow = $this->restaurantWorkflowConfig();
        $v = $request->validate([
            'order_id' => ['nullable', Rule::exists('restaurant_orders', 'id')->where(fn ($q) => $q->where('store_id', $storeId))],
            'online_order_id' => ['nullable', 'integer'],
            'register_session_id' => ['required', 'integer'],
            'restaurant_table_id' => ['nullable', Rule::exists('restaurant_tables', 'id')->where(fn ($q) => $q->where('store_id', $storeId))],
            'waiter_id' => ['nullable', VendorEmployee::existsRuleForCurrentStore()],
            'customer_id' => ['nullable', User::existsRuleForCurrentStore()],
            'order_type' => ['required', Rule::in(['dine_in', 'takeaway', 'delivery', 'online_order'])],
            'customer_name' => ['nullable', 'string', 'max:180'],
            'customer_phone' => ['nullable', 'string', 'max:60'],
            'delivery_address' => ['nullable', 'string'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
            'vat' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', Rule::exists('restaurant_menus', 'id')->where(fn ($q) => $q->where('store_id', $storeId)->where('module_id', $moduleId)->where('status', 1))],
            'items.*.variation_id' => ['nullable', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($workflow['require_table_for_dine_in'] && $v['order_type'] === 'dine_in' && empty($v['restaurant_table_id'])) {
            throw ValidationException::withMessages([
                'restaurant_table_id' => 'Select a table before saving a dine-in order.',
            ]);
        }

        return DB::transaction(function () use ($v, $storeId, $moduleId, $workflow) {
            $registerSession = $this->currentOpenRegisterSession((int) $v['register_session_id']);
            if (! $registerSession) {
                throw ValidationException::withMessages(['register' => 'Open a Restaurant POS register before creating an order.']);
            }
            $onlineOrder = null;
            if (! empty($v['online_order_id'])) {
                $onlineOrder = Order::withoutGlobalScopes()
                    ->where('store_id', $storeId)
                    ->where('module_id', $moduleId)
                    ->whereKey((int) $v['online_order_id'])
                    ->lockForUpdate()->first();
                if (! $onlineOrder || in_array((string) $onlineOrder->order_status, ['canceled','failed','refunded'], true)) {
                    throw ValidationException::withMessages(['online_order_id' => 'This online order cannot be converted to Restaurant POS.']);
                }
                $duplicate = RestaurantOrder::query()->where('online_order_id', (int) $onlineOrder->id)
                    ->when(! empty($v['order_id']), fn ($q) => $q->where('id','!=',(int)$v['order_id']))->exists();
                if ($duplicate) throw ValidationException::withMessages(['online_order_id'=>'This online order has already been converted.']);
            }

            $menus = RestaurantMenu::query()->with(['variations','directProduct','recipes.product'])
                ->where('module_id', $moduleId)
                ->whereIn('id', collect($v['items'])->pluck('menu_id')->unique()->all())
                ->lockForUpdate()->get()->keyBy('id');

            $normalized = [];
            $subtotal = 0.0;
            foreach ($v['items'] as $row) {
                /** @var RestaurantMenu|null $menu */
                $menu = $menus->get((int) $row['menu_id']);
                if (! $menu || ! $menu->status) throw ValidationException::withMessages(['items'=>'One or more menu items are unavailable.']);

                $variation = null;
                if (! empty($row['variation_id'])) {
                    $variation = $menu->variations->firstWhere('id', (int) $row['variation_id']);
                    if (! $variation || ! $variation->status) throw ValidationException::withMessages(['items'=>'Invalid menu variation selected.']);
                } else {
                    $variation = $menu->variations->firstWhere('is_default', true) ?: $menu->variations->firstWhere('status', true);
                }

                $qty = (float) $row['qty'];
                $price = (float) ($variation?->price ?? $menu->base_price);
                $product = $menu->directProduct;
                if ($product && $product->track_stock && ! $onlineOrder && (float)$product->stock + 0.000001 < $qty) {
                    throw ValidationException::withMessages(['items'=>'Insufficient stock for direct menu item: '.$menu->name]);
                }
                $unitCost = RestaurantMenuService::standardCost($menu, $variation?->id);
                $lineTotal = round($qty * $price, 2);
                $subtotal += $lineTotal;
                $normalized[] = [
                    'menu'=>$menu, 'variation'=>$variation, 'qty'=>$qty, 'price'=>$price,
                    'unit_cost'=>$unitCost, 'line_total'=>$lineTotal, 'note'=>$row['note'] ?? null,
                ];
            }
            $subtotal = round($subtotal, 2);
            $discount = round((float)($v['discount'] ?? 0), 2);
            $service = round((float)($v['service_charge'] ?? 0), 2);
            $vatConfigForSale = Schema::hasTable('store_configs')
                ? StoreConfig::query()->where('store_id', $storeId)->first()
                : null;

            if ($onlineOrder) {
                // Online checkout has already calculated discounts, VAT and
                // payable amount. Preserve that breakdown during POS conversion.
                $discount = round(
                    (float) ($onlineOrder->coupon_discount_amount ?? 0)
                    + (float) ($onlineOrder->store_discount_amount ?? 0)
                    + (float) ($onlineOrder->flash_admin_discount_amount ?? 0)
                    + (float) ($onlineOrder->flash_store_discount_amount ?? 0),
                    2
                );
                $service = round(
                    (float) ($onlineOrder->shipping_charge
                        ?? ((float) ($onlineOrder->delivery_charge ?? 0) + (float) ($onlineOrder->additional_charge ?? 0))),
                    2
                );
                $vat = round((float) ($onlineOrder->total_tax_amount ?? 0), 2);
                $vatType = ($onlineOrder->tax_status ?? 'excluded') === 'included' ? 'included' : 'excluded';
                $vatPercent = max(0, (float) ($onlineOrder->tax_percentage ?? 0));
                $vatRevisionId = $onlineOrder->country_tax_revision_id ?? null;
                $vatPolicyVersion = $onlineOrder->country_tax_policy_version ?? null;
                $total = round((float) $onlineOrder->order_amount, 2);
            } else {
                $vatCalculation = app(CountryTaxPolicyResolver::class)->calculateForStore(
                    $storeId,
                    $subtotal + $service,
                    $discount,
                    $vatConfigForSale
                );
                $vat = (float) $vatCalculation['vat_amount'];
                $vatType = $vatCalculation['vat_price_mode'] === 'inclusive' ? 'included' : 'excluded';
                $vatPercent = (float) $vatCalculation['vat_rate'];
                $vatRevisionId = $vatCalculation['country_tax_revision_id'] ?? null;
                $vatPolicyVersion = $vatCalculation['country_tax_policy_version'] ?? null;
                $total = round(
                    (float) $vatCalculation['taxable_base']
                    + (float) $vatCalculation['vat_addition'],
                    2
                );
            }

            $customerName=$v['customer_name']??null; $customerPhone=$v['customer_phone']??null;
            if (!empty($v['customer_id']) && ($user=User::forCurrentStore()->find($v['customer_id']))) { $payload=$this->customerPayload($user); $customerName=$customerName?:$payload['display_name']; $customerPhone=$customerPhone?:$payload['phone']; }

            $order = !empty($v['order_id']) ? RestaurantOrder::where('status','!=','paid')->findOrFail($v['order_id']) : new RestaurantOrder();
            if (!$order->exists) { $order->order_no=$this->nextOrderNo(); $order->created_by=storeConfigHelper::actorId(); }
            $alreadyPaid=min($total,(float)($order->paid_amount??0));
            if(!$order->exists && $onlineOrder && (string)$onlineOrder->payment_status==='paid') $alreadyPaid=min($total,(float)$onlineOrder->order_amount);
            $prepaidAmount = $order->exists
                ? min($total, (float) ($order->prepaid_amount ?? 0))
                : ($onlineOrder && (string) $onlineOrder->payment_status === 'paid' ? $alreadyPaid : 0);
            $due=max(0,round($total-$alreadyPaid,2));

            $order->fill($this->onlyExistingColumns('restaurant_orders',[
                'pos_register_id'=>$order->pos_register_id ?: $registerSession->pos_register_id,
                'pos_register_session_id'=>$order->pos_register_session_id ?: $registerSession->id,
                'online_order_id'=>$onlineOrder?->id ?: ($order->online_order_id??null),
                'restaurant_table_id'=>$v['restaurant_table_id']??null,'waiter_id'=>$v['waiter_id']??null,'customer_id'=>$v['customer_id']??null,
                'order_type'=>$v['order_type'],'status'=>$order->exists && in_array($order->status,['sent_to_kitchen','preparing','ready','served'],true)?$order->status:'running',
                'kitchen_status'=>$order->kitchen_status?:'pending','customer_name'=>$customerName,'customer_phone'=>$customerPhone,
                'delivery_address'=>$v['delivery_address']??null,'subtotal'=>$subtotal,'discount'=>$discount,'service_charge'=>$service,
                'vat'=>$vat,'vat_type'=>$vatType,'vat_percent'=>$vatPercent,
                'country_tax_revision_id'=>$vatRevisionId,'country_tax_policy_version'=>$vatPolicyVersion,'total'=>$total,
                'prepaid_amount'=>$prepaidAmount,'paid_amount'=>$alreadyPaid,'due_amount'=>$due,'payment_method'=>$onlineOrder?->payment_method ?: ($order->payment_method??null),
                'payment_reference'=>$onlineOrder?->transaction_reference ?: ($order->payment_reference??null),
                'stock_posted_at'=>$onlineOrder && Schema::hasColumn('restaurant_orders','stock_posted_at') ? ($order->stock_posted_at?:now()) : ($order->stock_posted_at??null),
                'note'=>$v['note']??null,
            ]));
            $order->save(); $order->items()->delete();

            foreach($normalized as $row){$menu=$row['menu'];$variation=$row['variation'];$direct=(bool)$menu->direct_product_id;$sendToKitchen=$workflow['kitchen_screen_enabled'] && !$direct && (bool)$menu->send_to_kitchen;$order->items()->create($this->onlyExistingColumns('restaurant_order_items',[
                'restaurant_menu_id'=>$menu->id,'restaurant_menu_variation_id'=>$variation?->id,'product_id'=>$menu->direct_product_id,
                'source_type'=>$direct?'direct_product':'menu','send_to_kitchen'=>$sendToKitchen,
                'product_name'=>$menu->name,'size'=>$variation?->name ?: 'Regular','qty'=>$row['qty'],'unit_price'=>$row['price'],
                'buy_price'=>$row['unit_cost'],'buy_total'=>round($row['qty']*$row['unit_cost'],2),'total'=>$row['line_total'],
                'kitchen_status'=>$sendToKitchen?($order->kitchen_status?:'pending'):'served','note'=>$row['note'],
            ]));}
            if (! $workflow['kitchen_screen_enabled']) {
                $order->update(['kitchen_status' => 'served']);
            } elseif ($workflow['auto_send_to_kitchen']) {
                $this->dispatchOrderToKitchen($order);
            }
            $this->syncTableAmount($order);
            return response()->json([
                'ok' => true,
                'message' => $workflow['auto_send_to_kitchen'] && $workflow['kitchen_screen_enabled']
                    ? 'Restaurant order saved and sent to kitchen.'
                    : 'Restaurant menu order saved successfully.',
                'order' => $this->orderResponse($order->fresh()),
                'kitchen_slip_url' => $workflow['kitchen_screen_enabled']
                    ? route('store-panel.restaurant.pos.kitchen_slip', $order)
                    : null,
                'ongoing_url' => $workflow['ongoing_orders_enabled']
                    ? route('store-panel.restaurant.pos.ongoing', ['register_session_id' => $registerSession->id])
                    : null,
            ]);
        });
    }

    public function sendKitchen(RestaurantOrder $order)
    {
        if (! $this->restaurantWorkflowConfig()['kitchen_screen_enabled']) {
            return response()->json(['ok' => false, 'message' => 'Kitchen workflow is disabled for this Restaurant store.'], 422);
        }

        if ($order->status === 'paid' || $order->status === 'cancelled') {
            return response()->json(['ok' => false, 'message' => 'This order cannot be sent to kitchen.'], 422);
        }

        return response()->json(['ok' => true, 'message' => $this->dispatchOrderToKitchen($order)]);
    }

    public function kitchenOrders(Request $request)
    {
        if (! $this->restaurantWorkflowConfig()['kitchen_screen_enabled']) {
            return response()->json(['ok' => false, 'message' => 'Kitchen workflow is disabled for this Restaurant store.'], 403);
        }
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
        if (! $this->restaurantWorkflowConfig()['kitchen_screen_enabled']) {
            return response()->json(['ok' => false, 'message' => 'Kitchen workflow is disabled for this Restaurant store.'], 403);
        }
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

        $order->items()->where('send_to_kitchen', 1)->update(['kitchen_status' => $v['kitchen_status']]);
        $order->items()->where('send_to_kitchen', 0)->update(['kitchen_status' => 'served']);

        return response()->json(['ok' => true, 'message' => 'Kitchen status updated.']);
    }

    public function ongoingOrders(Request $request)
    {
        if (! $this->restaurantWorkflowConfig()['ongoing_orders_enabled']) {
            return response()->json(['ok' => false, 'message' => 'Ongoing orders are disabled for this Restaurant store.'], 403);
        }
        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));
        $orderType = trim((string) $request->get('order_type', ''));

        if ($status !== '' && ! in_array($status, ['running','sent_to_kitchen','preparing','ready','served'], true)) {
            $status = '';
        }
        if ($orderType !== '' && ! in_array($orderType, ['dine_in','takeaway','delivery','online_order'], true)) {
            $orderType = '';
        }

        $orders = RestaurantOrder::with(['items', 'table', 'waiter'])
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->when($orderType, fn ($qr) => $qr->where('order_type', $orderType))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->get();

        $restaurantWorkflow = $this->restaurantWorkflowConfig();
        $html = view('store-panel::restaurant_pos.partials.ongoing_cards', compact('orders', 'restaurantWorkflow'))->render();

        return response()->json(['ok' => true, 'html' => $html, 'total' => $orders->count()]);
    }

    public function showOrder(RestaurantOrder $order)
    {
        return response()->json([
            'ok' => true,
            'order' => $this->orderResponse($order),
        ]);
    }

    public function kitchenSlip(RestaurantOrder $order)
    {
        abort_unless(
            $this->restaurantWorkflowConfig()['kitchen_screen_enabled'],
            403,
            'Kitchen workflow is disabled for this Restaurant store.'
        );

        return view('store-panel::restaurant_pos.kitchen_slip', [
            'order' => $order->load(['items', 'table', 'waiter']),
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
            'register_session_id' => ['required', 'integer'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'account_id' => ['nullable', Account::existsRuleForCurrentStore()],
            'payment_reference' => ['nullable', 'string', 'max:160'],
            'point_redeemed' => ['nullable', 'numeric', 'min:0'],
            'point_discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($order->status === 'paid' || $order->status === 'cancelled') {
            return response()->json(['ok' => false, 'message' => 'This order cannot be paid.'], 422);
        }

        return DB::transaction(function () use ($v, $order) {
            $registerSession = $this->currentOpenRegisterSession((int) $v['register_session_id']);
            if (! $registerSession) {
                throw ValidationException::withMessages(['register' => 'Open a Restaurant POS register before accepting payment.']);
            }
            $order = RestaurantOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $customer = $order->customer_id
                ? User::query()->whereKey($order->customer_id)->lockForUpdate()->firstOrFail()
                : null;
            $pointConfig = LoyaltyPointService::config();
            $pointRate = max(0.000001, (float) $pointConfig['exchange_rate']);
            $total = (float) $order->total;
            $existingPaid = (float) $order->paid_amount;
            $remainingBefore = max(0, $total - $existingPaid);

            $tenderedPaid = min((float) $v['paid_amount'], $remainingBefore);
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

                if (!($pointConfig['redeem_enabled'] ?? $pointConfig['enabled'])) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Point payment is disabled.',
                    ]);
                }

                $pointBalanceBefore = LoyaltyPointService::balance($customer);
                $usedPoints = round(max(0, $requestedPoints), 3);
                $maxByRemaining = LoyaltyPointService::maxRedeemablePointsForAmount($remainingBefore);

                if ($usedPoints <= 0) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Enter a valid point amount.',
                    ]);
                }

                $minimumRedeemPoint = max(0, (float) ($pointConfig['minimum_point'] ?? 0));
                if ($usedPoints + 0.0001 < $minimumRedeemPoint) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Minimum ' . number_format($minimumRedeemPoint, 3, '.', '') . ' points must be redeemed per payment.',
                    ]);
                }

                if ($usedPoints > $pointBalanceBefore + 0.0005) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Customer does not have enough points.',
                    ]);
                }

                if ($usedPoints > $maxByRemaining + 0.0005) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'Point payment cannot be greater than the remaining due.',
                    ]);
                }

                $pointDiscount = LoyaltyPointService::pointsToMoney($usedPoints);
                if ($pointDiscount <= 0) {
                    throw ValidationException::withMessages([
                        'point_redeemed' => 'The selected points have no payable currency value.',
                    ]);
                }
                $pointBalanceAfter = round($pointBalanceBefore - $usedPoints, 3);
            }

            // Point wallet is applied before tendered cash. This avoids the common
            // POS failure where the UI sends the pre-point full due as paid amount.
            $cashPaid = min($tenderedPaid, max(0, round($remainingBefore - $pointDiscount, 2)));
            $paymentAccount = null;
            if ($cashPaid > 0) {
                $paymentAccount = Account::query()
                    ->paymentTransaction()
                    ->with('method:id,name,code,type')
                    ->whereKey((int) ($v['account_id'] ?? 0))
                    ->first();
                if (! $paymentAccount) {
                    throw ValidationException::withMessages([
                        'account_id' => 'Select a valid cash, bank or mobile bank account.',
                    ]);
                }
            }
            $paymentLabel = $paymentAccount?->method?->name ?: $paymentAccount?->provider ?: $paymentAccount?->name;

            $totalPaidNow = min($cashPaid + $pointDiscount, $remainingBefore);
            if (! $this->restaurantWorkflowConfig()['allow_partial_payment'] && $totalPaidNow + 0.000001 < $remainingBefore) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Partial payment is disabled. Receive the complete remaining amount.',
                ]);
            }
            $newPaid = min($total, round($existingPaid + $totalPaidNow, 2));
            $due = max(0, round($total - $newPaid, 2));

            $orderPayload = [
                'pos_register_id' => $registerSession->pos_register_id,
                'pos_register_session_id' => $registerSession->id,
                'paid_amount' => $newPaid,
                'due_amount' => $due,
                'payment_method' => $cashPaid > 0 ? $paymentLabel : ($usedPoints > 0 ? 'point_wallet' : ($order->payment_method ?? null)),
                'payment_account_id' => $cashPaid > 0 ? $paymentAccount?->id : ($order->payment_account_id ?? null),
                'payment_reference' => $v['payment_reference'] ?? null,
                'status' => $due <= 0 ? 'paid' : $order->status,
                'paid_at' => $due <= 0 ? now() : null,
                'point_redeemed' => round((float) ($order->point_redeemed ?? 0) + $usedPoints, 3),
                'point_discount_amount' => round((float) ($order->point_discount_amount ?? 0) + $pointDiscount, 2),
                'point_exchange_rate' => $pointRate,
            ];

            $order->update($this->onlyExistingColumns('restaurant_orders', $orderPayload));

            if ($due <= 0) {
                $this->postRestaurantInventory($order->fresh());
            }

            if ($cashPaid > 0) {
                AccountTransaction::create($this->onlyExistingColumns('store_account_transactions', [
                    'account_id' => $paymentAccount?->id,
                    'pos_register_session_id' => $registerSession->id,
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
            'online_order_id' => $order->online_order_id,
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
            'prepaid_amount' => (float) ($order->prepaid_amount ?? 0),
            'paid_amount' => (float) $order->paid_amount,
            'due_amount' => (float) $order->due_amount,
            'payment_status' => (float) $order->due_amount <= 0 ? 'paid' : ((float) $order->paid_amount > 0 ? 'partially_paid' : 'unpaid'),
            'payment_method' => $order->payment_method,
            'payment_reference' => $order->payment_reference,
            'point_earned' => (float) ($order->point_earned ?? 0),
            'point_redeemed' => (float) ($order->point_redeemed ?? 0),
            'point_discount_amount' => (float) ($order->point_discount_amount ?? 0),
            'note' => $order->note,
            'items' => $order->items->map(fn ($it) => [
                'menu_id' => $it->restaurant_menu_id,
                'variation_id' => $it->restaurant_menu_variation_id,
                'product_id' => $it->product_id,
                'source_type' => $it->source_type,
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
        $pointConfig = LoyaltyPointService::config();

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

    /**
     * @return array{0:int,1:int}
     */
    private function restaurantContext(): array
    {
        $store = storeConfigHelper::store();
        abort_if(! $store, 403, 'No store selected.');

        $moduleType = strtolower((string) storeConfigHelper::moduleType());
        abort_if($moduleType !== 'restaurant', 403, 'Restaurant POS is only available for Restaurant stores.');

        $storeId = (int) $store->id;
        $moduleId = (int) $store->module_id;
        abort_if($storeId <= 0 || $moduleId <= 0, 403, 'Restaurant store/module context is incomplete.');

        return [$storeId, $moduleId];
    }

    private function restaurantWorkflowConfig(): array
    {
        return [
            'kitchen_screen_enabled' => (bool) restaurant('kitchen_screen_enabled', true),
            'ongoing_orders_enabled' => (bool) restaurant('ongoing_orders_enabled', true),
            'show_prepaid_payment' => (bool) restaurant('show_prepaid_payment', true),
            'auto_send_to_kitchen' => (bool) restaurant('auto_send_to_kitchen', false),
            'allow_partial_payment' => (bool) restaurant('allow_partial_payment', true),
            'require_table_for_dine_in' => (bool) restaurant('require_table_for_dine_in', false),
            'default_order_type' => in_array(restaurant('default_order_type', 'dine_in'), ['dine_in', 'takeaway', 'delivery'], true)
                ? restaurant('default_order_type', 'dine_in')
                : 'dine_in',
            'kitchen_refresh_seconds' => max(5, min(300, (int) restaurant('kitchen_refresh_seconds', 30))),
            'ongoing_refresh_seconds' => max(5, min(300, (int) restaurant('ongoing_refresh_seconds', 30))),
        ];
    }

    private function dispatchOrderToKitchen(RestaurantOrder $order): string
    {
        $kitchenCount = $order->items()->where('send_to_kitchen', 1)->count();
        if ($kitchenCount <= 0) {
            $order->update(['status' => 'served', 'kitchen_status' => 'served']);
            $order->items()->update(['kitchen_status' => 'served']);
            return 'No kitchen items. Order marked served.';
        }

        $order->update(['status' => 'sent_to_kitchen', 'kitchen_status' => 'sent']);
        $order->items()->where('send_to_kitchen', 1)->update(['kitchen_status' => 'sent']);
        $order->items()->where('send_to_kitchen', 0)->update(['kitchen_status' => 'served']);

        return 'Kitchen menu items sent successfully.';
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

    private function restaurantCategoryIds(int $storeId, int $moduleId): array
    {
        if (! Schema::hasTable('restaurant_menus')) {
            return [];
        }

        return RestaurantMenu::query()
            ->where('module_id', $moduleId)
            ->where('status', 1)
            ->whereNotNull('category_id')
            ->pluck('category_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function postRestaurantInventory(RestaurantOrder $order): void
    {
        if (! Schema::hasColumn('restaurant_orders', 'stock_posted_at')) {
            return;
        }

        $fresh = RestaurantOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
        if ($fresh->stock_posted_at) {
            return;
        }

        [$storeId, $moduleId] = $this->restaurantContext();
        $fresh->loadMissing('items');

        $products = Product::query()
            ->where('module_id', $moduleId)
            ->whereIn('id', $fresh->items->pluck('product_id')->filter()->unique()->values()->all())
            ->get(['id','unit_id','track_stock','buy_price','cost_price'])
            ->keyBy('id');

        $warehouseId = InventoryService::defaultWarehouseIdForStore($storeId, storeConfigHelper::vendorId());

        foreach ($fresh->items as $item) {
            $product = $products->get((int) $item->product_id);
            if (! $product || ! (bool) ($product->track_stock ?? true)) {
                continue;
            }

            $qty = (float) $item->qty;
            if ($qty <= 0) {
                continue;
            }

            InventoryService::move([
                'store_id' => $storeId,
                'warehouse_id' => $warehouseId,
                'product_id' => (int) $product->id,
                'product_unit_id' => $product->unit_id,
                'movement_type' => 'sale',
                'qty' => $qty,
                'cost' => (float) ($product->buy_price ?: $product->cost_price ?: 0),
                'date' => now()->toDateString(),
                'source' => 'restaurant_order',
                'source_id' => (int) $fresh->id,
                'reference_type' => RestaurantOrder::class,
                'reference_id' => (int) $fresh->id,
                'user_id' => storeConfigHelper::actorId(),
                'note' => 'Restaurant order ' . $fresh->order_no,
            ]);
        }

        DB::table('restaurant_orders')->where('id', $fresh->id)->update([
            'stock_posted_at' => now(),
            'updated_at' => now(),
        ]);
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
