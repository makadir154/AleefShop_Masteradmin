<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Restaurant Order POS</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        :root {
            --p: #107980;
            --pd: #0d665d;
            --bg: #f4f7fb;
            --line: #e2e8f0;
            --line2: #cbd5e1;
            --text: #0f172a;
            --muted: #64748b;
            --soft: rgba(0, 134, 143, .08);
            --soft-border: rgba(0, 134, 143, .24);
        }

        * { box-sizing: border-box; }

        html,
        body {
            height: 100%;
            margin: 0;
            overflow: hidden;
        }

        body {
            background: var(--bg);
            font-family: Inter, system-ui, Arial;
            color: var(--text);
            font-size: 13px;
        }

        button, input, select, textarea { font-family: inherit; }
        button { cursor: pointer; }

        .r-wrap {
            height: 100dvh;
            padding: 10px;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            gap: 10px;
            overflow: hidden;
        }

        .r-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: 0 10px 26px rgba(15, 23, 42, .06);
        }

        .r-panel {
            min-height: 0;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: 0 10px 26px rgba(15, 23, 42, .06);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .r-head {
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            background: linear-gradient(180deg, #ffffff, #f8fafc);
            flex: 0 0 auto;
        }

        .r-body {
            min-height: 0;
            padding: 10px;
            overflow: auto;
        }

        .r-body-tight { padding: 8px; }

        .r-title {
            font-size: 18px;
            font-weight: 950;
            letter-spacing: -.03em;
        }

        .r-title-sm {
            font-size: 14px;
            font-weight: 950;
            letter-spacing: -.02em;
        }

        .r-sub {
            font-size: 11px;
            color: var(--muted);
            font-weight: 750;
        }

        .r-btn {
            height: 34px;
            border-radius: 10px;
            border: 1px solid var(--line2);
            background: #fff;
            padding: 0 12px;
            font-weight: 900;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
        }

        .r-btn:hover { background: #f8fafc; }
        .r-btn-p { background: var(--p); border-color: var(--p); color: #fff; }
        .r-btn-p:hover { background: var(--pd); color: #fff; }
        .r-btn-d { background: #fff1f2; color: #be123c; border-color: #fecdd3; }
        .r-btn-d:hover { background: #ffe4e6; }
        .r-btn-dark { background: #0f172a; color: #fff; border-color: #0f172a; }
        .r-btn-dark:hover { background: #1e293b; color: #fff; }

        .r-in {
            height: 34px;
            border: 1px solid var(--line2);
            border-radius: 10px;
            padding: 0 10px;
            width: 100%;
            outline: 0;
            font-weight: 750;
            font-size: 12px;
            background: #fff;
        }

        textarea.r-in {
            height: auto;
            min-height: 54px;
            padding-top: 8px;
            resize: vertical;
        }

        .r-in:focus {
            border-color: var(--p);
            box-shadow: 0 0 0 3px rgba(0, 134, 143, .1);
        }

        .r-label {
            display: block;
            font-size: 11px;
            color: #475569;
            font-weight: 900;
            margin: 0 0 4px;
        }

        .r-topnav {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .r-topnav a {
            text-decoration: none;
            color: #334155;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            padding: 9px 14px;
            font-weight: 900;
            font-size: 12px;
        }

        .r-topnav a.active {
            background: var(--p);
            border-color: var(--p);
            color: #fff;
        }

        .grid-pos {
            min-height: 0;
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr) 430px;
            gap: 10px;
            overflow: hidden;
        }

        .left-categories {
            min-height: 0;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            overflow: hidden;
        }

        .cat-list {
            min-height: 0;
            overflow: auto;
            display: grid;
            gap: 6px;
            align-content: start;
        }

        .cat-pill {
            width: 100%;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 950;
            color: #334155;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            text-align: left;
        }

        .cat-pill.active,
        .cat-pill:hover {
            background: var(--soft);
            color: var(--p);
            border-color: var(--soft-border);
        }

        .center-workspace {
            min-height: 0;
            display: grid;
            grid-template-rows: auto minmax(0, 52%) minmax(0, 48%);
            gap: 10px;
            overflow: hidden;
        }

        .search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 110px;
            gap: 8px;
            align-items: end;
        }

        .food-grid {
            min-height: 0;
            overflow: auto;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
            gap: 10px;
            align-content: start;
            padding-right: 4px;
        }

        .food {
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fff;
            overflow: hidden;
            min-height: 150px;
        }

        .food:hover {
            border-color: var(--soft-border);
            box-shadow: 0 8px 18px rgba(15,23,42,.07);
        }

        .food-img {
            height: 76px;
            background: linear-gradient(135deg, #fde68a, #fecaca, #dbeafe);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-size: 28px;
        }

        .food-img img { width: 100%; height: 100%; object-fit: cover; }
        .food-name { font-weight: 950; line-height: 1.2; min-height: 34px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

        .cart-panel {
            min-height: 0;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            overflow: hidden;
        }

        .cart-toolbar {
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: 10px;
            background: #fbfdff;
        }

        .cart-scroll { min-height: 0; overflow: auto; padding: 10px; }
        .order-row { border: 1px solid var(--line); border-radius: 13px; padding: 9px; background: #fff; }
        .qty { display: grid; grid-template-columns: 30px 50px 30px; border: 1px solid var(--line2); border-radius: 10px; overflow: hidden; height: 32px; }
        .qty button { border: 0; font-weight: 950; background: #f8fafc; }
        .qty input { border: 0; text-align: center; font-weight: 950; outline: 0; width: 100%; font-size: 12px; }

        .right-stack {
            min-height: 0;
            display: grid;
            grid-template-rows: minmax(0, 1fr);
            overflow: hidden;
        }

        .right-scroll {
            min-height: 0;
            overflow: auto;
            display: grid;
            gap: 10px;
            align-content: start;
            padding-right: 4px;
        }

        .mini-card {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            padding: 10px;
        }

        .table-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
            max-height: 190px;
            overflow: auto;
            padding-right: 3px;
        }

        .table-pill {
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 950;
            text-align: left;
        }

        .table-pill.active,
        .table-pill:hover {
            background: var(--soft);
            color: var(--p);
            border-color: var(--soft-border);
        }

        .point-box {
            border: 1px solid var(--soft-border);
            background: rgba(0, 134, 143, .06);
            border-radius: 14px;
            padding: 10px;
        }

        .money { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 7px; color: #475569; font-weight: 850; }
        .money b { color: var(--text); font-variant-numeric: tabular-nums; }
        .grand { background: var(--p); color: #fff; border-radius: 14px; padding: 12px; display: flex; justify-content: space-between; font-weight: 950; font-size: 18px; }

        .dd { position: absolute; z-index: 3000; left: 0; right: 0; top: 38px; background: #fff; border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 20px 50px rgba(15, 23, 42, .12); max-height: 260px; overflow: auto; display: none; }
        .dd.show { display: block; }
        .dd-item { padding: 9px 12px; border-bottom: 1px solid #f1f5f9; cursor: pointer; }
        .dd-item:hover { background: var(--soft); }

        .modal { position: fixed; inset: 0; background: rgba(0,0,0,.45); display: none; z-index: 9999; }
        .modal.show { display: block; }
        .modal-box { background: #fff; border-radius: 20px; border: 1px solid var(--line); width: min(620px, 94vw); margin: 50px auto; padding: 18px; box-shadow: 0 30px 80px rgba(0,0,0,.25); }

        .toast { position: fixed; right: 18px; top: 18px; z-index: 99999; background: var(--p); color: #fff; padding: 12px 14px; border-radius: 14px; font-weight: 900; box-shadow: 0 18px 40px rgba(15,23,42,.18); }

        .slim::-webkit-scrollbar { width: 8px; height: 8px; }
        .slim::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; border: 2px solid #f8fafc; }
        .slim::-webkit-scrollbar-track { background: #f8fafc; }

        @media(max-width:1200px) {
            html, body { overflow: auto; height: auto; }
            .r-wrap { height: auto; min-height: 100dvh; overflow: visible; }
            .grid-pos { grid-template-columns: 1fr; overflow: visible; }
            .center-workspace { grid-template-rows: auto auto auto; overflow: visible; }
            .r-panel, .food-grid, .cart-scroll, .right-scroll, .cat-list { overflow: visible; max-height: none; }
        }
    </style>

<style id="store-panel-unified-controls">
body,button,input,select,textarea{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif!important}
button:not(.search-select-toggle),.btn:not(.search-select-toggle),a.btn,a[role="button"],input[type="button"],input[type="submit"]{height:30px!important;min-height:30px!important;max-height:30px!important;padding:3px 9px!important;background:#107980!important;border-color:#107980!important;color:#fff!important;border-radius:3px!important;box-shadow:none!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;line-height:22px!important}
button:not(.search-select-toggle):hover,.btn:not(.search-select-toggle):hover,a.btn:hover,a[role="button"]:hover,input[type="button"]:hover,input[type="submit"]:hover{background:#0d665d!important;border-color:#0d665d!important;color:#fff!important}
input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),select,.form-control:not(textarea),.form-select,.search-input{height:30px!important;min-height:30px!important;max-height:30px!important;border-radius:3px!important}
table th,table td{padding-top:4px!important;padding-bottom:4px!important}
</style>
    <link rel="stylesheet" href="{{ asset('store-panel/assets/standalone-theme.css') }}">
</head>

<body>
    <div class="r-wrap">
        @include('store-panel::restaurant_pos.nav')

        <div class="grid-pos">
            {{-- LEFT: Category only --}}
            <aside class="r-panel left-categories">
                <div class="r-head">
                    <div class="r-title-sm">Categories</div>
                    <div class="r-sub">{{ $restaurantStore->name ?? 'Restaurant' }} menu categories only</div>
                </div>
                <div class="r-body cat-list slim">
                    <button class="cat-pill active" data-cat=""><span>All Items</span><span>›</span></button>
                    @forelse ($categories as $cat)
                        <button class="cat-pill" data-cat="{{ $cat->id }}"><span>{{ $cat->name }}</span><span>›</span></button>
                    @empty
                        <div class="r-sub p-2 border rounded-lg bg-slate-50">
                            No Restaurant category is linked to this store's menu yet.
                            <a href="{{ route('store-panel.categories.index') }}" target="_blank" class="font-black text-[var(--p)] underline">Manage categories</a>
                        </div>
                    @endforelse
                </div>
            </aside>

            {{-- MIDDLE: Restaurant Menu + cart --}}
            <main class="center-workspace">
                <div class="r-card p-3">
                    <div class="search-row">
                        <div>
                            <label class="r-label">Search Menu</label>
                            <input id="productSearch" class="r-in" placeholder="Search menu / direct drink / code" autofocus>
                        </div>
                        <button id="btnProductSearch" type="button" class="r-btn r-btn-p h-[34px]">Search</button>
                    </div>
                </div>

                <section class="r-panel">
                    <div class="r-head flex justify-between items-start gap-2">
                        <div>
                            <div class="r-title-sm">Restaurant Menus</div>
                            <div class="r-sub">Choose variation and add menu to cart</div>
                        </div>
                        <span class="r-sub font-black" id="productCountText">Loading...</span>
                    </div>
                    <div class="r-body slim">
                        <div id="productList" class="food-grid slim">
                            <div class="text-gray-500">Loading menu...</div>
                        </div>
                    </div>
                </section>

                <section class="r-panel cart-panel">
                    <div class="cart-toolbar">
                        <div>
                            <div class="r-title-sm">Cart</div>
                            <div class="r-sub"><span id="cartCount">0</span> item(s) • editable quantity and note</div>
                        </div>
                        <button class="r-btn r-btn-d" id="clearCart">Clear Cart</button>
                    </div>
                    <div id="cartRows" class="cart-scroll slim space-y-2">
                        <div class="text-center text-gray-500 py-8">No item added</div>
                    </div>
                </section>
            </main>

            {{-- RIGHT: Customer, table, bill --}}
            <aside class="r-panel right-stack">
                <div class="r-body right-scroll slim">
                    <div class="mini-card">
                        <div class="r-title-sm">Customer</div>
                        <div class="r-sub mb-2">Search from users table or use walk-in</div>
                        <input type="hidden" id="customer_id" value="">
                        <div class="relative mb-2">
                            <input id="customerSearch" class="r-in" placeholder="Search user by name / phone / email" autocomplete="off">
                            <div id="customerDD" class="dd slim"></div>
                        </div>

                        <div class="point-box mb-2">
                            <div class="font-black" id="customerName">Walk-in Customer</div>
                            <div class="r-sub" id="customerPhone">No user selected</div>
                            <div class="grid grid-cols-2 gap-2 mt-2">
                                <div class="bg-white border rounded-xl p-2">
                                    <div class="r-sub">Points</div>
                                    <div id="customerPoints" class="font-black text-[var(--p)]">0</div>
                                </div>
                                <div class="bg-white border rounded-xl p-2">
                                    <div class="r-sub">Value</div>
                                    <div id="customerPointValue" class="font-black text-[var(--p)]">@storeCurrency()0.00</div>
                                </div>
                            </div>
                            <div class="r-sub mt-1">{{ number_format((float) ($pointRate ?? 100), 3) }} points = @storeCurrency()1</div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <input id="customer_name" class="r-in" placeholder="Customer name">
                            <input id="customer_phone" class="r-in" placeholder="Customer phone">
                        </div>
                        <input id="delivery_address" class="r-in mb-2" placeholder="Delivery address">
                        <button class="r-btn w-full" id="clearCustomer" type="button">Use Walk-in</button>
                    </div>

                    <div class="mini-card">
                        <div class="flex justify-between items-start gap-2 mb-2">
                            <div><div class="r-title-sm">Online Orders</div><div class="r-sub" id="activeOnlineOrderText">Only pending orders for this store</div></div>
                            <a class="r-btn" href="{{ route('store-panel.online-orders.index') }}">Manage</a>
                        </div>
                        <button id="openOnlineOrders" type="button" class="r-btn r-btn-p w-full">Open Online Orders</button>
                    </div>

                    <div class="mini-card">
                        <div class="r-title-sm">Table & Order</div>
                        <div class="r-sub mb-2">Select dine-in table, waiter and order type</div>

                        <div class="table-grid slim mb-3">
                            @foreach ($tables as $t)
                                <button class="table-pill" data-table="{{ $t->id }}">
                                    <b>{{ $t->name }}</b><br>
                                    <span class="r-sub">{{ $t->seats }} seats • @storeCurrency(){{ number_format($t->running_amount, 0) }}</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <div>
                                <label class="r-label">Waiter / Employee</label>
                                <select id="waiter_id" class="r-in">
                                    <option value="">Select waiter</option>
                                    @foreach ($waiters as $w)
                                        <option value="{{ $w->id }}">
                                            {{ trim(($w->f_name ?? '') . ' ' . ($w->l_name ?? '')) ?: 'Staff #' . $w->id }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="r-label">Order Type</label>
                                <select id="order_type" class="r-in">
                                    <option value="dine_in">Dine In</option>
                                    <option value="takeaway">Takeaway</option>
                                    <option value="delivery">Delivery</option>
                                    <option value="online_order">Online Order</option>
                                </select>
                            </div>
                        </div>

                        <label class="r-label">Order Note</label>
                        <input id="note" class="r-in" placeholder="Order note">
                    </div>

                    <div class="mini-card">
                        <div class="flex justify-between items-start gap-2 mb-2">
                            <div>
                                <div class="r-title-sm">Bill Section</div>
                                <div class="r-sub" id="editText">New order</div>
                            </div>
                            <button class="r-btn r-btn-d" id="clearAllBtn" type="button">Clear</button>
                        </div>

                        <div class="money"><span>Subtotal</span><b id="subtotal">0.00</b></div>
                        <div class="grid grid-cols-3 gap-2 mb-2">
                            <div>
                                <label class="r-label">Discount</label>
                                <input id="discount" class="r-in text-right" type="number" value="0" placeholder="0">
                            </div>
                            <div>
                                <label class="r-label">Service</label>
                                <input id="service_charge" class="r-in text-right" type="number" value="0" placeholder="0">
                            </div>
                            <div>
                                <label class="r-label">{{ $vatConfig['name'] ?? 'VAT' }} <span class="r-sub">({{ number_format((float)($vatConfig['rate'] ?? 0), 2) }}%)</span></label>
                                <input id="vat" class="r-in text-right" type="number" value="0" placeholder="0" readonly data-default-rate="{{ $defaultVatRate ?? 0 }}">
                            </div>
                        </div>
                        <div class="grand"><span>Total</span><span id="grandTotal">0.00</span></div>

                        <div class="grid grid-cols-2 gap-2 mt-3">
                            <button id="saveOrder" class="r-btn">Save Order</button>
                            <button id="sendKitchen" class="r-btn r-btn-p">Send Kitchen</button>
                        </div>
                        <button id="openPay" class="r-btn r-btn-p w-full mt-2">Payment</button>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <div id="onlineOrderModal" class="modal">
        <div class="modal-box" style="width:min(850px,96vw)">
            <div class="flex justify-between items-center mb-3">
                <div><div class="r-title">Online Orders</div><div class="r-sub">Unconverted storefront orders for this restaurant only</div></div>
                <button type="button" class="r-btn" id="closeOnlineOrders">✕</button>
            </div>
            <div id="onlineOrderList" class="space-y-2"><div class="r-sub">Loading...</div></div>
            <div class="flex justify-end mt-3"><a class="r-btn" href="{{ route('store-panel.online-orders.index') }}">Full Online Order List</a></div>
        </div>
    </div>

    <div id="payModal" class="modal">
        <div class="modal-box">
            <div class="flex justify-between items-center mb-3">
                <div>
                    <div class="r-title">Payment</div>
                    <div class="r-sub">Use cash/account and optional customer points</div>
                </div>
                <button class="r-btn" onclick="payModal.classList.remove('show')">✕</button>
            </div>
            <input type="hidden" id="payOrderId">
            <div class="grid grid-cols-2 gap-2 mb-2">
                <div><label class="r-label">Due</label><input id="payDue" class="r-in" readonly></div>
                <div><label class="r-label">Customer Points</label><input id="payPointBalance" class="r-in" readonly></div>
            </div>
            <div class="point-box mb-2">
                <label class="inline-flex items-center gap-2 font-black text-[var(--p)]">
                    <input type="checkbox" id="usePoints"> Use point wallet
                </label>
                <div class="grid grid-cols-12 gap-2 mt-2">
                    <div class="col-span-8"><input id="redeemPoints" class="r-in" type="number" min="0" step="1" value="0" disabled></div>
                    <div class="col-span-4"><button id="maxPoints" class="r-btn w-full" disabled>Max</button></div>
                </div>
                <div class="r-sub mt-1">Point discount: <b id="pointDiscountTxt">@storeCurrency()0.00</b> • Payable: <b id="payableTxt">@storeCurrency()0.00</b></div>
            </div>
            <label class="r-label">Paid Amount</label>
            <input id="paid_amount" class="r-in mb-2" type="number" min="0" step="0.01">
            <label class="r-label">Payment Account</label>
            <input id="accountSearch" class="r-in mb-2" placeholder="Search cash / bank / mobile bank account">
            <select id="account_id" class="r-in mb-2">
                <option value="">Select account</option>
                @foreach ($accounts as $a)
                    <option value="{{ $a->id }}">{{ $a->name }}{{ $a->account_no ? ' — ' . $a->account_no : '' }}{{ $a->provider ? ' • ' . $a->provider : '' }}</option>
                @endforeach
            </select>
            <label class="r-label">Reference</label>
            <input id="payment_reference" class="r-in mb-4" placeholder="Transaction reference optional">
            <button id="confirmPay" class="r-btn r-btn-p w-full">Confirm Payment & Print Slip</button>
        </div>
    </div>

    @php
        $restaurantVatConfigJs = json_encode(
            $vatConfig ?? [
                'enabled' => false,
                'rate' => 0,
                'mode' => 'exclusive',
                'rounding' => 2,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    @endphp
    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content,
            POINT_RATE = {{ $pointRate ?? 100 }},
            VAT_CONFIG = {!! $restaurantVatConfigJs !!};
        let cart = [],
            selectedTable = null,
            selectedCat = '',
            editOrderId = null,
            lastSavedOrderId = null,
            onlineOrderId = null,
            selectedCustomer = null,
            payOrder = null,
            menuCatalog = [];

        const routes = {
            products: "{{ route('store-panel.restaurant.pos.products') }}",
            customers: "{{ route('store-panel.restaurant.pos.customers.search') }}",
            store: "{{ route('store-panel.restaurant.pos.store') }}",
            send: "{{ url('/store-erp/restaurant-pos/orders') }}/",
            show: "{{ url('/store-erp/restaurant-pos/orders') }}/",
            pay: "{{ url('/store-erp/restaurant-pos/orders') }}/",
            onlineData: "{{ url('/store-erp/online-orders') }}/",
            onlineRecent: "{{ route('store-panel.online-orders.recent') }}"
        };

        function money(n) { return Number(n || 0).toFixed(2); }
        function taka(n) { return '@storeCurrency()' + money(n); }
        function toast(m) {
            let d = document.createElement('div');
            d.className = 'toast';
            d.innerText = m;
            document.body.appendChild(d);
            setTimeout(() => d.remove(), 2500);
        }
        function esc(s) {
            return String(s || '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            } [m]));
        }

        async function loadProducts() {
            productList.innerHTML = '<div class="text-gray-500">Loading restaurant menus...</div>';
            try {
                const response = await fetch(routes.products + "?q=" + encodeURIComponent(productSearch.value) + "&category_id=" + encodeURIComponent(selectedCat), {
                    headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials: 'same-origin'
                });
                const res = await response.json().catch(() => ({}));
                if (!response.ok || !res.ok) throw new Error(res.message || 'Failed to load restaurant menus.');
                menuCatalog = res.items || [];
                productList.innerHTML = '';
                productCountText.innerText = menuCatalog.length + ' menu(s)';
                if (!menuCatalog.length) { productList.innerHTML = '<div class="text-gray-500">No restaurant menu found.</div>'; return menuCatalog; }
                menuCatalog.forEach(p => {
                    const out = p.track_stock && Number(p.stock || 0) <= 0;
                    const vars = (p.variations || []).length ? p.variations : [{id:null,name:'Regular',price:p.price,is_default:true}];
                    let div = document.createElement('div'); div.className = 'food';
                    const options = vars.map(v => `<option value="${v.id || ''}" data-price="${Number(v.price||0)}">${esc(v.name)} — @storeCurrency()${money(v.price)}</option>`).join('');
                    div.innerHTML = `<div class="food-img">${p.image_url ? `<img src="${esc(p.image_url)}">` : '🍽'}</div><div class="p-3"><div class="food-name">${esc(p.name)}</div><div class="r-sub mt-1">${esc(p.category_name || 'Uncategorized')} • ${p.direct_product ? 'Direct Product' : 'Prepared Menu'}</div><select class="r-in mt-2 menu-var">${options}</select><div class="r-sub mb-2 mt-1">${p.direct_product && p.track_stock ? 'Stock: '+money(p.stock) : (p.direct_product ? 'Direct item' : 'No finished-stock tracking')}</div><button class="r-btn r-btn-p w-full" ${out?'disabled':''}>${out?'Out of Stock':'Add Menu'}</button></div>`;
                    const sel=div.querySelector('.menu-var'), btn=div.querySelector('button'); if(!out) btn.onclick=()=>addItem(p, sel.value || null); productList.appendChild(div);
                });
                return menuCatalog;
            } catch (error) { productCountText.innerText='Load failed'; productList.innerHTML=`<div class="text-red-600">${esc(error.message || 'Failed to load restaurant menus.')}</div>`; return []; }
        }

        function addItem(p, variationId = null, qty = 1) {
            const variation = (p.variations || []).find(v => String(v.id || '') === String(variationId || '')) || (p.variations || []).find(v=>v.is_default) || (p.variations || [])[0] || {id:null,name:'Regular',price:p.price};
            let row = cart.find(i => String(i.menu_id) === String(p.menu_id) && String(i.variation_id || '') === String(variation.id || ''));
            if (row) row.qty = Number(row.qty) + Number(qty || 1);
            else cart.push({menu_id:p.menu_id, variation_id:variation.id || null, product_id:p.product_id || null, product_name:p.name, size:variation.name || 'Regular', qty:Number(qty||1), unit_price:Number(variation.price ?? p.price ?? 0), note:''});
            renderCart();
        }

        function renderCart() {
            cartCount.innerText = cart.length;
            if (!cart.length) {
                cartRows.innerHTML = '<div class="text-center text-gray-500 py-8">No item added</div>';
            } else {
                cartRows.innerHTML = cart.map((i, idx) =>
                    `<div class="order-row">
                        <div class="flex justify-between gap-2">
                            <div>
                                <b>${esc(i.product_name)}</b>
                                <div class="r-sub">${esc(i.size || 'Regular')} • @storeCurrency()${money(i.unit_price)}</div>
                            </div>
                            <button onclick="cart.splice(${idx},1);renderCart()" class="r-btn r-btn-d" style="height:30px">✕</button>
                        </div>
                        <div class="flex justify-between items-center mt-2">
                            <div class="qty">
                                <button onclick="cart[${idx}].qty=Math.max(.01,Number(cart[${idx}].qty)-1);renderCart()">-</button>
                                <input value="${i.qty}" onchange="cart[${idx}].qty=this.value;renderCart()">
                                <button onclick="cart[${idx}].qty=Number(cart[${idx}].qty)+1;renderCart()">+</button>
                            </div>
                            <b>@storeCurrency()${money(i.qty*i.unit_price)}</b>
                        </div>
                        <input class="r-in mt-2" placeholder="Item note" value="${esc(i.note || '')}" onchange="cart[${idx}].note=this.value">
                    </div>`
                ).join('');
            }
            calc();
        }

        function calc() {
            const sub = cart.reduce((sum, item) => sum + (Number(item.qty) * Number(item.unit_price)), 0);
            const base = Math.max(0, sub - Number(discount.value || 0) + Number(service_charge.value || 0));
            const rate = VAT_CONFIG.enabled ? Number(VAT_CONFIG.rate || 0) : 0;
            const precision = Math.max(0, Math.min(4, Number(VAT_CONFIG.rounding ?? 2)));
            let vatAmount = 0;
            let total = base;

            if (rate > 0) {
                if (VAT_CONFIG.mode === 'inclusive') {
                    vatAmount = base - (base / (1 + (rate / 100)));
                    total = base;
                } else {
                    vatAmount = base * rate / 100;
                    total = base + vatAmount;
                }
            }

            vat.value = Number(vatAmount).toFixed(precision);
            subtotal.innerText = money(sub);
            grandTotal.innerText = money(total);
            return { sub, total, vat: vatAmount };
        }

        [discount, service_charge].forEach(el => el.oninput = calc);

        document.querySelectorAll('[data-table]').forEach(b => b.onclick = () => {
            document.querySelectorAll('[data-table]').forEach(x => x.classList.remove('active'));
            b.classList.add('active');
            selectedTable = b.dataset.table;
        });

        document.querySelectorAll('[data-cat]').forEach(b => b.onclick = () => {
            document.querySelectorAll('[data-cat]').forEach(x => x.classList.remove('active'));
            b.classList.add('active');
            selectedCat = b.dataset.cat;
            loadProducts();
        });

        let prodTimer;
        productSearch.oninput = () => {
            clearTimeout(prodTimer);
            prodTimer = setTimeout(loadProducts, 200);
        };
        btnProductSearch.onclick = loadProducts;

        function setCustomer(c) {
            selectedCustomer = c;
            customer_id.value = c ? c.id : '';
            customerSearch.value = c ? c.display_name : '';
            customer_name.value = c ? c.display_name : '';
            customer_phone.value = c ? (c.phone || '') : '';
            delivery_address.value = c ? (c.address || [c.house, c.road, c.floor, c.area, c.city].filter(Boolean).join(', ')) : '';
            customerName.innerText = c ? c.display_name : 'Walk-in Customer';
            customerPhone.innerText = c ? ([c.phone, c.email].filter(Boolean).join(' • ') || 'No contact') : 'No user selected';
            customerPoints.innerText = c ? Number(c.point_balance || 0).toFixed(3) : '0';
            customerPointValue.innerText = taka(c ? c.point_value : 0);
        }

        let custTimer;
        customerSearch.oninput = () => {
            clearTimeout(custTimer);
            let q = customerSearch.value.trim();
            if (!q) {
                customerDD.classList.remove('show');
                return;
            }
            custTimer = setTimeout(() => fetch(routes.customers + '?q=' + encodeURIComponent(q)).then(r => r.json())
                .then(res => {
                    customerDD.innerHTML = '';
                    (res.items || []).forEach(c => {
                        let d = document.createElement('div');
                        d.className = 'dd-item';
                        d.innerHTML = `<b>${esc(c.display_name)}</b><div class="r-sub">${esc(c.phone || 'No phone')} • Points: ${Number(c.point_balance || 0).toFixed(3)} • ${taka(c.point_value || 0)}</div>`;
                        d.onclick = () => {
                            setCustomer(c);
                            customerDD.classList.remove('show');
                        };
                        customerDD.appendChild(d);
                    });
                    customerDD.classList.toggle('show', !!(res.items || []).length);
                }), 200);
        };

        document.addEventListener('click', e => {
            if (!e.target.closest('.relative')) customerDD.classList.remove('show');
        });

        clearCustomer.onclick = () => setCustomer(null);
        clearCart.onclick = () => { cart = []; renderCart(); };
        clearAllBtn.onclick = () => {
            cart = [];
            editOrderId = null;
            lastSavedOrderId = null;
            onlineOrderId = null;
            editText.innerText = 'New order';
            renderCart();
        };

        function payload() {
            return {
                order_id: editOrderId,
                online_order_id: onlineOrderId,
                restaurant_table_id: selectedTable,
                waiter_id: waiter_id.value,
                customer_id: customer_id.value || null,
                order_type: order_type.value,
                customer_name: customer_name.value,
                customer_phone: customer_phone.value,
                delivery_address: delivery_address.value,
                discount: discount.value,
                service_charge: service_charge.value,
                vat: vat.value,
                note: note.value,
                items: cart
            };
        }

        async function saveCurrent() {
            if (!cart.length) {
                toast('Add item first');
                return null;
            }
            let res = await fetch(routes.store, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload())
            });
            let data = await res.json();
            if (!res.ok || !data.ok) {
                toast(data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Failed');
                return null;
            }
            lastSavedOrderId = data.order.id;
            editOrderId = data.order.id;
            editText.innerText = data.order.order_no;
            toast(data.message);
            return data.order;
        }

        saveOrder.onclick = saveCurrent;
        sendKitchen.onclick = async () => {
            let id = lastSavedOrderId;
            if (!id) {
                let o = await saveCurrent();
                id = o && o.id;
            }
            if (!id) return;
            fetch(routes.send + id + '/send-kitchen', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
            }).then(r => r.json()).then(res => toast(res.message || 'Done'));
        };

        function pointCalc() {
            let due = Number(payDue.value || 0);
            let bal = payOrder?.customer?.point_balance || 0;
            let use = usePoints.checked ? Math.min(Number(redeemPoints.value || 0), bal, Math.floor(due * POINT_RATE)) : 0;
            let disc = use / POINT_RATE;
            let payable = Math.max(0, due - disc);
            pointDiscountTxt.innerText = taka(disc);
            payableTxt.innerText = taka(payable);
            if (Number(paid_amount.value || 0) > payable) paid_amount.value = payable.toFixed(2);
            return { points: use, discount: disc, payable };
        }

        function openPayment(order) {
            payOrder = order;
            payOrderId.value = order.id;
            payDue.value = money(order.due_amount);
            payPointBalance.value = order.customer ? Number(order.customer.point_balance || 0).toFixed(3) : '0';
            usePoints.checked = false;
            redeemPoints.value = 0;
            redeemPoints.disabled = true;
            maxPoints.disabled = true;
            paid_amount.value = money(order.due_amount);
            pointCalc();
            payModal.classList.add('show');
        }

        openPay.onclick = async () => {
            let id = lastSavedOrderId;
            if (!id) {
                let o = await saveCurrent();
                id = o && o.id;
            }
            if (!id) return;
            let res = await fetch(routes.show + id);
            let data = await res.json();
            if (data.ok) openPayment(data.order);
        };

        usePoints.onchange = () => {
            redeemPoints.disabled = !usePoints.checked;
            maxPoints.disabled = !usePoints.checked;
            pointCalc();
        };
        redeemPoints.oninput = pointCalc;
        maxPoints.onclick = () => {
            let due = Number(payDue.value || 0), bal = payOrder?.customer?.point_balance || 0;
            redeemPoints.value = Math.min(bal, Math.floor(due * POINT_RATE));
            pointCalc();
        };
        accountSearch.oninput = () => {
            const q = accountSearch.value.trim().toLowerCase();
            Array.from(account_id.options).forEach((opt, index) => {
                if (index === 0) return;
                opt.hidden = q !== '' && !opt.textContent.toLowerCase().includes(q);
            });
        };

        confirmPay.onclick = () => {
            let p = pointCalc();
            fetch(routes.pay + payOrderId.value + '/pay', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    paid_amount: paid_amount.value,
                    account_id: account_id.value || null,
                    payment_reference: payment_reference.value,
                    point_redeemed: p.points,
                    point_discount_amount: p.discount
                })
            }).then(r => r.json()).then(res => {
                if (!res.ok) {
                    toast(res.message || Object.values(res.errors || {})?.[0]?.[0] || 'Payment failed');
                    return;
                }
                if (res.print_url) window.open(res.print_url, '_blank');
                payModal.classList.remove('show');
                toast(res.message || 'Paid');
            });
        };

        async function loadOnlineOrder(sourceId) {
            if (!sourceId) return false;
            try {
                const response = await fetch(routes.onlineData + encodeURIComponent(sourceId) + '/pos-data', {
                    headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
                    credentials: 'same-origin'
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok || !data.order) throw new Error(data.message || 'Could not load online order.');

                const o = data.order;
                onlineOrderId = o.id;
                editOrderId = null;
                lastSavedOrderId = null;
                editText.innerText = 'Online #' + o.id;
                cart = [];
                for (const item of (o.cart || [])) {
                    const pid = item.product_id || item.id;
                    const menu = menuCatalog.find(m => String(m.product_id || '') === String(pid || ''));
                    if (!menu) throw new Error('Online item "' + (item.product_name || item.name || pid) + '" is not mapped as a Direct Restaurant Menu. Enable “Use Directly as Restaurant Menu” on that product.');
                    const variation = (menu.variations || []).find(v => v.is_default) || (menu.variations || [])[0];
                    cart.push({menu_id:menu.menu_id,variation_id:variation?.id||null,product_id:menu.product_id||null,product_name:menu.name,size:variation?.name||'Regular',qty:Number(item.qty||item.quantity||0),unit_price:Number(variation?.price??menu.price??0),note:''});
                }
                order_type.value = o.restaurant_order_type || 'online_order';
                delivery_address.value = o.delivery_address || '';
                discount.value = Number(o.discount || 0).toFixed(2);
                service_charge.value = Number(o.shipping_charge || o.delivery_charge || 0).toFixed(2);
                note.value = o.note || ('Online order #' + o.id);

                if (o.customer) {
                    setCustomer(o.customer);
                    customer_name.value = o.customer.name || o.customer.display_name || '';
                    customer_phone.value = o.customer.phone || '';
                } else {
                    setCustomer(null);
                }
                selectedTable = null;
                document.querySelectorAll('[data-table]').forEach(button => button.classList.remove('active'));
                renderCart();
                toast('Online order #' + o.id + ' loaded into Restaurant POS');
                return true;
            } catch (error) {
                toast(error.message || 'Could not load online order');
                return false;
            }
        }

        async function loadOnlineOrderFromUrl() {
            const sourceId = new URLSearchParams(window.location.search).get('online_order_id');
            return sourceId ? loadOnlineOrder(sourceId) : false;
        }

        async function showOnlineOrders() {
            onlineOrderModal.classList.add('show');
            onlineOrderList.innerHTML = '<div class="r-sub">Loading...</div>';
            try {
                const response = await fetch(routes.onlineRecent, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
                const data = await response.json().catch(()=>({}));
                if (!response.ok || !data.ok) throw new Error(data.message || 'Could not load online orders.');
                const items = data.items || [];
                if (!items.length) { onlineOrderList.innerHTML = '<div class="r-sub">No pending online orders for this restaurant.</div>'; return; }
                onlineOrderList.innerHTML = items.map(o => `<div class="mini-card flex justify-between items-center gap-3"><div><b>Order #${esc(o.id)}</b><div class="r-sub">${esc(o.customer||'Guest')} ${o.phone?'• '+esc(o.phone):''} • ${esc(o.status||'')} • ${esc(o.payment_status||'')} • @storeCurrency()${money(o.amount)}</div></div><button type="button" class="r-btn r-btn-p" data-load-online="${o.id}">Load to POS</button></div>`).join('');
                onlineOrderList.querySelectorAll('[data-load-online]').forEach(btn => btn.onclick = async () => {
                    if (await loadOnlineOrder(btn.dataset.loadOnline)) {
                        onlineOrderModal.classList.remove('show');
                        activeOnlineOrderText.textContent = 'Loaded online order #' + btn.dataset.loadOnline;
                    }
                });
            } catch (error) { onlineOrderList.innerHTML = `<div class="text-red-600">${esc(error.message||'Could not load online orders.')}</div>`; }
        }

        openOnlineOrders.onclick = showOnlineOrders;
        closeOnlineOrders.onclick = () => onlineOrderModal.classList.remove('show');

        async function loadEditOrderFromUrl() {
            const editId = new URLSearchParams(window.location.search).get('edit');
            if (!editId) return;
            try {
                const response = await fetch(routes.show + encodeURIComponent(editId), {
                    headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
                    credentials: 'same-origin'
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok || !data.order) throw new Error(data.message || 'Could not load order.');

                const o = data.order;
                editOrderId = o.id;
                lastSavedOrderId = o.id;
                editText.innerText = o.order_no || ('Order #' + o.id);
                cart = (o.items || []).map(item => ({
                    menu_id: item.menu_id,
                    variation_id: item.variation_id || null,
                    product_id: item.product_id || null,
                    product_name: item.product_name,
                    size: item.size || 'Regular',
                    qty: Number(item.qty || 0),
                    unit_price: Number(item.unit_price || 0),
                    note: item.note || ''
                }));

                order_type.value = o.order_type || 'dine_in';
                waiter_id.value = o.waiter_id || '';
                customer_id.value = o.customer_id || '';
                customer_name.value = o.customer_name || '';
                customer_phone.value = o.customer_phone || '';
                delivery_address.value = o.delivery_address || '';
                discount.value = Number(o.discount || 0).toFixed(2);
                service_charge.value = Number(o.service_charge || 0).toFixed(2);
                note.value = o.note || '';

                selectedTable = o.restaurant_table_id || null;
                document.querySelectorAll('[data-table]').forEach(button => {
                    button.classList.toggle('active', String(button.dataset.table) === String(selectedTable));
                });

                if (o.customer) {
                    setCustomer(o.customer);
                } else {
                    customerName.innerText = o.customer_name || 'Walk-in Customer';
                    customerPhone.innerText = o.customer_phone || 'No user selected';
                }

                renderCart();
                toast('Order loaded for editing');
            } catch (error) {
                toast(error.message || 'Could not load order for editing');
            }
        }

        renderCart();
        loadProducts().then(() => loadOnlineOrderFromUrl()).then(loaded => { if (!loaded) loadEditOrderFromUrl(); });
    </script>

    @include('store-panel::layouts.partials.footer')
</body>

</html>
