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
        #payModal .modal-box { width: min(980px, 96vw); margin-top: 34px; }
        #registerCloseModal .modal-box { width: min(760px, 96vw); margin-top: 38px; }
        .payment-grid { display:grid; grid-template-columns:1.05fr 1fr .9fr; gap:12px; align-items:start; }
        .payment-column { border:1px solid var(--line); border-radius:15px; padding:12px; background:#fff; min-height:100%; }
        .payment-summary { display:grid; grid-template-columns:1fr auto; gap:8px 14px; font-size:12px; }
        .payment-summary b { text-align:right; font-variant-numeric:tabular-nums; }
        .payment-summary .total { padding-top:8px; border-top:1px solid var(--line); font-size:15px; font-weight:950; color:var(--p); }
        .register-live { border-color:var(--soft-border); background:linear-gradient(145deg,#f0fdfa,#fff); }
        .register-facts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:7px; margin-top:9px; }
        .register-fact { border:1px solid #ccfbf1; background:#fff; border-radius:10px; padding:7px; }
        .register-fact span { display:block; color:var(--muted); font-size:9px; font-weight:800; text-transform:uppercase; }
        .register-fact b { display:block; margin-top:3px; font-size:11px; }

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
        @media(max-width:800px) {
            .payment-grid { grid-template-columns:1fr; }
            #payModal .modal-box,#registerCloseModal .modal-box { margin:12px auto; max-height:calc(100dvh - 24px); overflow:auto; }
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
    @include('store-panel::layouts.partials.suggestion-readability')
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
                    <div class="mini-card register-live">
                        <div class="flex justify-between items-start gap-3">
                            <div>
                                <div class="r-title-sm">POS Register</div>
                                <div class="r-sub">{{ $openRegisterSession?->register?->name ?? ('Counter #'.($openRegisterSession?->pos_register_id ?? '-')) }}</div>
                            </div>
                            <span class="px-2 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700">OPEN</span>
                        </div>
                        <div class="register-facts">
                            <div class="register-fact"><span>Session</span><b>#{{ $openRegisterSession?->id }}</b></div>
                            <div class="register-fact"><span>Opening Cash</span><b>{{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($openRegisterSession?->opening_cash ?? 0) }}</b></div>
                            <div class="register-fact col-span-2"><span>Opened</span><b>{{ optional($openRegisterSession?->opened_at)->format('d M Y, h:i A') ?: '-' }}</b></div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <a class="r-btn" href="{{ route('store-panel.pos-register-flow.start', ['manage'=>1,'register_session_id'=>$openRegisterSession?->id]) }}">Manage</a>
                            <button id="btnCloseRestaurantRegister" class="r-btn r-btn-dark" type="button">Close Register</button>
                        </div>
                    </div>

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
                                    <option value="dine_in" @selected(($restaurantWorkflow['default_order_type'] ?? 'dine_in') === 'dine_in')>Dine In</option>
                                    <option value="takeaway" @selected(($restaurantWorkflow['default_order_type'] ?? 'dine_in') === 'takeaway')>Takeaway</option>
                                    <option value="delivery" @selected(($restaurantWorkflow['default_order_type'] ?? 'dine_in') === 'delivery')>Delivery</option>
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
                                <label class="r-label">{{ $vatConfig['name'] ?? 'VAT' }} <span class="r-sub">(<span id="vatRateLabel">{{ number_format((float)($vatConfig['rate'] ?? 0), 3) }}% · {{ ucfirst($vatConfig['mode'] ?? 'exclusive') }}</span>)</span></label>
                                <input id="vat" class="r-in text-right" type="number" value="0" placeholder="0" readonly data-default-rate="{{ $defaultVatRate ?? 0 }}">
                            </div>
                        </div>
                        <div class="grand"><span>Total</span><span id="grandTotal">0.00</span></div>

                        @if($restaurantWorkflow['show_prepaid_payment'] ?? true)
                        <div id="orderPaymentStatusBox" class="hidden mt-2 rounded-xl border border-teal-200 bg-teal-50 p-3">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <div><b class="text-teal-900">Payment Status</b><div id="orderPaymentMethod" class="r-sub">No payment received</div></div>
                                <span id="orderPaymentBadge" class="px-2 py-1 rounded-full text-[10px] font-black bg-slate-200 text-slate-700">UNPAID</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-center">
                                <div class="rounded-lg border border-white bg-white p-2"><span class="r-sub block">Prepaid</span><b id="orderPrepaidAmount">@storeCurrency()0.00</b></div>
                                <div class="rounded-lg border border-white bg-white p-2"><span class="r-sub block">Total Paid</span><b id="orderPaidAmount">@storeCurrency()0.00</b></div>
                                <div class="rounded-lg border border-white bg-white p-2"><span class="r-sub block">Due</span><b id="orderDueAmount">@storeCurrency()0.00</b></div>
                            </div>
                        </div>
                        @endif

                        <div class="grid {{ ($restaurantWorkflow['kitchen_screen_enabled'] ?? true) && !($restaurantWorkflow['auto_send_to_kitchen'] ?? false) ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 mt-3">
                            <button id="saveOrder" class="r-btn">Save Order</button>
                            @if(($restaurantWorkflow['kitchen_screen_enabled'] ?? true) && !($restaurantWorkflow['auto_send_to_kitchen'] ?? false))
                            <button id="sendKitchen" class="r-btn r-btn-p">Send Kitchen</button>
                            @endif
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
                    <div class="r-title">Restaurant POS Payment</div>
                    <div class="r-sub">Customer points, payment account and final confirmation</div>
                </div>
                <button class="r-btn" onclick="payModal.classList.remove('show')">✕</button>
            </div>
            <input type="hidden" id="payOrderId">
            <input type="hidden" id="payDue">
            <div class="payment-grid">
                <section class="payment-column">
                    <div class="r-title-sm">Selected Customer</div>
                    <div class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div id="payCustomerName" class="font-black">Walk-in Customer</div>
                        <div id="payCustomerContact" class="r-sub mt-1">No customer selected</div>
                        <div class="grid grid-cols-2 gap-2 mt-3">
                            <div class="bg-white border rounded-xl p-2"><div class="r-sub">Available Points</div><b id="payPointBalance" class="text-[var(--p)]">0.000</b></div>
                            <div class="bg-white border rounded-xl p-2"><div class="r-sub">Point Value</div><b id="payPointValue" class="text-[var(--p)]">@storeCurrency()0.00</b></div>
                        </div>
                    </div>
                    <div class="point-box mt-3">
                        <label class="inline-flex items-center gap-2 font-black text-[var(--p)]">
                            <input type="checkbox" id="usePoints" disabled> Use customer points
                        </label>
                        <label class="r-label mt-3">Points to Use</label>
                        <div class="grid grid-cols-12 gap-2">
                            <div class="col-span-8"><input id="redeemPoints" class="r-in text-right" type="number" min="0" step="0.001" value="0" disabled></div>
                            <div class="col-span-4"><button id="maxPoints" class="r-btn w-full" type="button" disabled>Maximum</button></div>
                        </div>
                        <div class="r-sub mt-2">Point discount: <b id="pointDiscountTxt">@storeCurrency()0.00</b></div>
                    </div>
                </section>

                <section class="payment-column">
                    <div class="r-title-sm">Payment Account</div>
                    <div class="r-sub mb-3">Select a cash, bank or mobile bank account</div>
                    <label class="r-label">Account</label>
                    <input id="accountSearch" class="r-in mb-3" list="paymentAccountOptions" placeholder="Type or select an account" autocomplete="off" value="{{ $accounts->first()?->name }}{{ $accounts->first()?->account_no ? ' — '.$accounts->first()->account_no : '' }}{{ $accounts->first()?->provider ? ' • '.$accounts->first()->provider : '' }}" data-default-value="{{ $accounts->first()?->name }}{{ $accounts->first()?->account_no ? ' — '.$accounts->first()->account_no : '' }}{{ $accounts->first()?->provider ? ' • '.$accounts->first()->provider : '' }}">
                    <datalist id="paymentAccountOptions">
                        @foreach ($accounts as $a)
                            <option value="{{ $a->name }}{{ $a->account_no ? ' — '.$a->account_no : '' }}{{ $a->provider ? ' • '.$a->provider : '' }}" data-id="{{ $a->id }}"></option>
                        @endforeach
                    </datalist>
                    <input id="account_id" type="hidden" value="{{ $accounts->first()?->id }}" data-default-id="{{ $accounts->first()?->id }}">

                    <label class="r-label">Account Paid</label>
                    <input id="paid_amount" class="r-in mb-3 text-right" type="number" min="0" step="0.01">
                    <label class="r-label">Reference</label>
                    <input id="payment_reference" class="r-in" placeholder="Transaction / reference number">
                    <div class="r-sub mt-3">For point-only payment, selecting an account is not required.</div>
                </section>

                <section class="payment-column bg-slate-50">
                    <div class="r-title-sm">Final Summary</div>
                    <div class="payment-summary mt-4">
                        <span>Grand Total</span><b id="payGrandTotal">@storeCurrency()0.00</b>
                        <span>Previously Paid</span><b id="payPreviousPaid">@storeCurrency()0.00</b>
                        <span>Due Before Payment</span><b id="payDueText">@storeCurrency()0.00</b>
                        <span>Point Wallet</span><b id="payPointDiscount">@storeCurrency()0.00</b>
                        <span>Account Paid</span><b id="payAccountPaid">@storeCurrency()0.00</b>
                        <span>Change</span><b id="payChange">@storeCurrency()0.00</b>
                        <span class="total">Remaining Due</span><b id="payRemainingDue" class="total">@storeCurrency()0.00</b>
                        <span class="total">Payable</span><b id="payableTxt" class="total">@storeCurrency()0.00</b>
                    </div>
                    <button id="confirmPay" class="r-btn r-btn-p w-full mt-5">Confirm & Save</button>
                    <button type="button" class="r-btn w-full mt-2" onclick="payModal.classList.remove('show')">Cancel</button>
                </section>
            </div>
        </div>
    </div>

    <div id="registerCloseModal" class="modal">
        <div class="modal-box">
            <div class="flex justify-between items-center mb-3">
                <div>
                    <div class="r-title">Close Restaurant POS Register</div>
                    <div class="r-sub">Review total collection, count drawer cash, then close this session.</div>
                </div>
                <button id="btnDismissRegisterClose" class="r-btn" type="button">✕</button>
            </div>
            <div id="restaurantRegisterPreview" class="rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm">Loading collection summary…</div>
            <div class="grid grid-cols-2 gap-3 mt-4">
                <div>
                    <label class="r-label">Counted Closing Cash</label>
                    <input id="restaurantClosingCash" class="r-in text-right" type="number" min="0" step="0.01" value="0">
                </div>
                <div>
                    <label class="r-label">Closing Note</label>
                    <input id="restaurantClosingNote" class="r-in" placeholder="Optional handover note">
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button id="btnCancelRegisterClose" class="r-btn" type="button">Cancel</button>
                <button id="btnConfirmRegisterClose" class="r-btn r-btn-dark" type="button">Close Register & Open Report</button>
            </div>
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
            POINT_ENABLED = @json((bool) ($pointEnabled ?? true)),
            POINT_RATE = Math.max(0.000001, Number(@json($pointRate ?? 100))),
            POINT_MINIMUM_REDEEM = Math.max(0, Number(@json($pointMinimumRedeem ?? 0))),
            VAT_CONFIG = {!! $restaurantVatConfigJs !!},
            WORKFLOW = @json($restaurantWorkflow ?? []),
            REGISTER_SESSION_ID = Number(@json($openRegisterSession?->id));
        let cart = [],
            selectedTable = null,
            selectedCat = '',
            editOrderId = null,
            lastSavedOrderId = null,
            onlineOrderId = null,
            activePrepaidAmount = 0,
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
            onlineRecent: "{{ route('store-panel.online-orders.recent') }}",
            registerPreview: "{{ route('store-panel.pos-register-flow.preview', ['session_id' => $openRegisterSession?->id]) }}",
            registerClose: "{{ route('store-panel.pos-register-flow.close') }}",
            registerStart: "{{ route('store-panel.pos-register-flow.start') }}"
        };

        function money(n) { return Number(n || 0).toFixed(2); }
        function taka(n) { return '@storeCurrency()' + money(n); }
        function updateOrderPaymentStatus(data = null) {
            const box = document.getElementById('orderPaymentStatusBox');
            if (!data) {
                if (box) box.classList.add('hidden');
                openPay.disabled = false;
                openPay.textContent = 'Payment';
                return;
            }
            const total = Number(data.total ?? data.order_amount ?? 0);
            const prepaid = Number(data.prepaid_amount ?? activePrepaidAmount ?? 0);
            const paid = Number(data.paid_amount ?? prepaid);
            const due = Number(data.due_amount ?? Math.max(0, total - paid));
            const status = String(data.payment_status || (due <= 0 && total > 0 ? 'paid' : (paid > 0 ? 'partially_paid' : 'unpaid')));
            const paymentComplete = due <= 0 && total > 0;
            openPay.disabled = paymentComplete;
            openPay.textContent = paymentComplete ? 'Paid — No Payment Needed' : 'Payment';
            if (!box || !WORKFLOW.show_prepaid_payment) return;
            activePrepaidAmount = prepaid;
            orderPrepaidAmount.textContent = taka(prepaid);
            orderPaidAmount.textContent = taka(paid);
            orderDueAmount.textContent = taka(due);
            orderPaymentMethod.textContent = [data.payment_method, data.payment_reference].filter(Boolean).join(' • ') || (prepaid > 0 ? 'Online prepaid payment' : 'No payment received');
            orderPaymentBadge.textContent = status.replaceAll('_', ' ').toUpperCase();
            orderPaymentBadge.className = 'px-2 py-1 rounded-full text-[10px] font-black ' + (status === 'paid' ? 'bg-emerald-100 text-emerald-700' : (paid > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-700'));
            box.classList.remove('hidden');
        }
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

            if (activeOnlineOrderVatAmount !== null && activeOnlineOrderTotal !== null) {
                // Show the tax and payable amount captured on the original
                // Storefront order when it is loaded into Restaurant POS.
                vatAmount = Math.max(0, Number(activeOnlineOrderVatAmount));
                total = Math.max(0, Number(activeOnlineOrderTotal));
            } else if (rate > 0) {
                if (VAT_CONFIG.mode === 'inclusive') {
                    vatAmount = Math.round((base * rate / (100 + rate)) * Math.pow(10, precision)) / Math.pow(10, precision);
                    total = base;
                } else {
                    vatAmount = Math.round((base * rate / 100) * Math.pow(10, precision)) / Math.pow(10, precision);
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
            const selectedName = String(selectedCustomer?.display_name || '').trim();
            if (selectedCustomer && q !== selectedName) {
                selectedCustomer = null;
                customer_id.value = '';
                customerName.innerText = q || 'Walk-in Customer';
                customerPhone.innerText = 'No registered user selected';
                customerPoints.innerText = '0.000';
                customerPointValue.innerText = taka(0);
            }
            if (!selectedCustomer) {
                customer_name.value = q;
            }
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
        function resetOrderForm() {
            cart = [];
            editOrderId = null;
            lastSavedOrderId = null;
            onlineOrderId = null;
            activePrepaidAmount = 0;
            activeOnlineOrderVatAmount = null;
            activeOnlineOrderTaxStatus = 'excluded';
            activeOnlineOrderTotal = null;
            if (document.getElementById('vatRateLabel')) {
                document.getElementById('vatRateLabel').textContent = Number(VAT_CONFIG.rate || 0).toFixed(3) + '% · ' + String(VAT_CONFIG.mode || 'exclusive');
            }
            selectedTable = null;
            document.querySelectorAll('[data-table]').forEach(button => button.classList.remove('active'));
            setCustomer(null);
            waiter_id.value = '';
            discount.value = '0';
            service_charge.value = '0';
            vat.value = '0';
            note.value = '';
            editText.innerText = 'New order';
            activeOnlineOrderText.textContent = 'Only pending orders for this store';
            order_type.value = WORKFLOW.default_order_type || 'dine_in';
            updateOrderPaymentStatus(null);
            renderCart();
        }
        clearAllBtn.onclick = resetOrderForm;

        function payload() {
            return {
                register_session_id: REGISTER_SESSION_ID,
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

        async function saveCurrent({ resetAfterSave = false, kitchenSlipTab = null } = {}) {
            if (!cart.length) {
                toast('Add item first');
                if (kitchenSlipTab) kitchenSlipTab.close();
                return null;
            }
            let res;
            let data;
            try {
                res = await fetch(routes.store, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload())
                });
                data = await res.json().catch(() => ({}));
            } catch (error) {
                if (kitchenSlipTab) kitchenSlipTab.close();
                toast('Could not save the order. Check the connection and try again.');
                return null;
            }
            if (!res.ok || !data.ok) {
                if (kitchenSlipTab) kitchenSlipTab.close();
                toast(data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Failed');
                return null;
            }
            lastSavedOrderId = data.order.id;
            editOrderId = data.order.id;
            editText.innerText = data.order.order_no;
            updateOrderPaymentStatus(data.order);
            localStorage.setItem('restaurant-order-updated', String(Date.now()));
            if (kitchenSlipTab) {
                if (data.kitchen_slip_url) kitchenSlipTab.location.href = data.kitchen_slip_url;
                else kitchenSlipTab.close();
            }
            toast(data.message);
            const savedOrder = data.order;
            if (resetAfterSave) resetOrderForm();
            return savedOrder;
        }

        saveOrder.onclick = async () => {
            const kitchenSlipTab = WORKFLOW.kitchen_screen_enabled ? window.open('', '_blank') : null;
            await saveCurrent({ resetAfterSave: true, kitchenSlipTab });
        };
        if (typeof sendKitchen !== 'undefined' && sendKitchen) sendKitchen.onclick = async () => {
            const kitchenSlipTab = window.open('', '_blank');
            let id = lastSavedOrderId;
            if (!id) {
                let o = await saveCurrent();
                id = o && o.id;
            }
            if (!id) { kitchenSlipTab?.close(); return; }
            try {
                const response = await fetch(routes.send + id + '/send-kitchen', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) throw new Error(data.message || 'Could not send order to kitchen.');
                kitchenSlipTab.location.href = routes.send + id + '/kitchen-slip';
                localStorage.setItem('restaurant-order-updated', String(Date.now()));
                toast(data.message || 'Sent to kitchen');
                resetOrderForm();
            } catch (error) {
                kitchenSlipTab?.close();
                toast(error.message || 'Could not send order to kitchen.');
            }
        };

        function pointCalc() {
            let due = Number(payDue.value || 0);
            let bal = Math.max(0, Number(payOrder?.customer?.point_balance || 0));
            let maxByDue = Math.floor(Math.max(0, due) * POINT_RATE * 1000) / 1000;
            let requested = Math.round(Math.max(0, Number(redeemPoints.value || 0)) * 1000) / 1000;
            let use = usePoints.checked && POINT_ENABLED ? Math.min(requested, bal, maxByDue) : 0;
            if (use > 0 && use + 0.0001 < POINT_MINIMUM_REDEEM) use = 0;
            let disc = Math.round((use / POINT_RATE + Number.EPSILON) * 100) / 100;
            if (use > 0 && disc <= 0) use = 0;
            if (use <= 0) disc = 0;
            let payable = Math.max(0, due - disc);
            let tendered = Math.max(0, Number(paid_amount.value || 0));
            let accountPaid = Math.min(tendered, payable);
            let change = Math.max(0, tendered - payable);
            let remaining = Math.max(0, payable - accountPaid);
            pointDiscountTxt.innerText = taka(disc);
            payableTxt.innerText = taka(payable);
            payPointDiscount.innerText = '- ' + taka(disc);
            payAccountPaid.innerText = taka(accountPaid);
            payChange.innerText = taka(change);
            payRemainingDue.innerText = taka(remaining);
            return { points: use, discount: disc, payable, accountPaid, change, remaining };
        }

        function openPayment(order) {
            payOrder = order;
            payOrderId.value = order.id;
            payDue.value = money(order.due_amount);
            payCustomerName.innerText = order.customer?.display_name || order.customer_name || 'Walk-in Customer';
            payCustomerContact.innerText = order.customer
                ? [order.customer.phone, order.customer.email].filter(Boolean).join(' • ') || 'Customer selected'
                : 'No customer selected';
            payPointBalance.innerText = order.customer ? Number(order.customer.point_balance || 0).toFixed(3) : '0.000';
            payPointValue.innerText = taka(order.customer?.point_value || 0);
            payGrandTotal.innerText = taka(order.total || 0);
            payPreviousPaid.innerText = taka(order.paid_amount || 0);
            payDueText.innerText = taka(order.due_amount || 0);
            usePoints.checked = false;
            usePoints.disabled = !POINT_ENABLED || !order.customer
                || Number(order.customer.point_balance || 0) + 0.0001 < Math.max(POINT_MINIMUM_REDEEM, 0.001)
                || Number(order.customer.point_value || 0) <= 0;
            redeemPoints.value = 0;
            redeemPoints.disabled = true;
            maxPoints.disabled = true;
            paid_amount.value = money(order.due_amount);
            payment_reference.value = '';
            accountSearch.value = accountSearch.dataset.defaultValue || '';
            account_id.value = account_id.dataset.defaultId || '';
            syncPaymentAccount();
            pointCalc();
            payModal.classList.add('show');
        }

        openPay.onclick = async () => {
            let id = lastSavedOrderId;
            if (!id) {
                let o = await saveCurrent({ resetAfterSave: false });
                id = o && o.id;
            }
            if (!id) return;
            let res = await fetch(routes.show + id);
            let data = await res.json();
            if (data.ok && Number(data.order?.due_amount || 0) <= 0) {
                toast('This order is already fully paid.');
                updateOrderPaymentStatus(data.order);
                return;
            }
            if (data.ok) openPayment(data.order);
        };

        usePoints.onchange = () => {
            const balance = Number(payOrder?.customer?.point_balance || 0);
            const due = Number(payDue.value || 0);
            const maxByDue = Math.floor(Math.max(0, due) * POINT_RATE * 1000) / 1000;
            const maximum = Math.min(balance, maxByDue);
            if (usePoints.checked && !POINT_ENABLED) { usePoints.checked = false; toast('Point redemption is disabled for this store.'); }
            if (usePoints.checked && !payOrder?.customer) { usePoints.checked = false; toast('Select a registered customer before using points.'); }
            if (usePoints.checked && (maximum + 0.0001 < Math.max(POINT_MINIMUM_REDEEM, 0.001) || Number(payOrder?.customer?.point_value || 0) <= 0)) {
                usePoints.checked = false;
                toast(POINT_MINIMUM_REDEEM > 0 && balance < POINT_MINIMUM_REDEEM
                    ? `Customer must have at least ${POINT_MINIMUM_REDEEM.toFixed(3)} points to redeem.`
                    : 'The available points are below the minimum for this payment.');
            }
            redeemPoints.disabled = !usePoints.checked;
            maxPoints.disabled = !usePoints.checked;
            if (usePoints.checked) redeemPoints.value = maximum.toFixed(3);
            pointCalc();
        };
        redeemPoints.oninput = pointCalc;
        paid_amount.oninput = pointCalc;
        maxPoints.onclick = () => {
            let due = Number(payDue.value || 0), bal = Math.max(0, Number(payOrder?.customer?.point_balance || 0));
            let maxByDue = Math.floor(Math.max(0, due) * POINT_RATE * 1000) / 1000;
            const maximum = Math.min(bal, maxByDue);
            redeemPoints.value = maximum + 0.0001 >= Math.max(POINT_MINIMUM_REDEEM, 0.001) ? maximum.toFixed(3) : '0';
            if (Number(redeemPoints.value) <= 0 && POINT_MINIMUM_REDEEM > 0) toast('The available points are below the minimum for this payment.');
            pointCalc();
        };
        function syncPaymentAccount() {
            const typed = accountSearch.value.trim();
            const match = Array.from(paymentAccountOptions.options).find(option => option.value === typed);
            account_id.value = match ? String(match.dataset.id || '') : '';
        }
        accountSearch.oninput = syncPaymentAccount;
        accountSearch.onchange = syncPaymentAccount;

        confirmPay.onclick = async () => {
            const p = pointCalc();
            syncPaymentAccount();
            if (p.accountPaid > 0 && !account_id.value) {
                toast('Select a valid payment account.');
                accountSearch.focus();
                return;
            }
            confirmPay.disabled = true;
            try {
                const response = await fetch(routes.pay + payOrderId.value + '/pay', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        register_session_id: REGISTER_SESSION_ID,
                        paid_amount: p.accountPaid,
                        account_id: account_id.value || null,
                        payment_reference: payment_reference.value,
                        point_redeemed: p.points,
                        point_discount_amount: p.discount
                    })
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Payment failed');
                }
                if (data.print_url) window.open(data.print_url, '_blank');
                updateOrderPaymentStatus(data.order);
                payModal.classList.remove('show');
                localStorage.setItem('restaurant-order-updated', String(Date.now()));
                toast(data.message || 'Paid');
                if (Number(data.order?.due_amount || 0) <= 0) resetOrderForm();
            } catch (error) {
                toast(error.message || 'Payment failed.');
            } finally {
                confirmPay.disabled = false;
            }
        };

        function dismissRegisterClose() {
            registerCloseModal.classList.remove('show');
        }

        async function showRegisterClose() {
            registerCloseModal.classList.add('show');
            restaurantRegisterPreview.className = 'rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm';
            restaurantRegisterPreview.textContent = 'Loading collection summary…';
            restaurantClosingNote.value = '';
            try {
                const response = await fetch(routes.registerPreview, {
                    credentials: 'same-origin',
                    headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) throw new Error(data.message || 'Could not load register summary.');
                const s = data.summary || {};
                restaurantRegisterPreview.innerHTML =
                    '<div class="grid grid-cols-2 gap-x-6 gap-y-2">' +
                    '<span>Transactions</span><b class="text-right">' + (s.transaction_count || 0) + '</b>' +
                    '<span>Total Sales</span><b class="text-right">' + taka(s.sales_total) + '</b>' +
                    '<span class="text-base font-black text-[var(--p)]">Total Collection</span><b class="text-right text-base text-[var(--p)]">' + taka(s.collection_total) + '</b>' +
                    '<span>Cash Collection</span><b class="text-right">' + taka(s.cash_sales_total) + '</b>' +
                    '<span>Opening Cash</span><b class="text-right">' + taka(s.opening_cash) + '</b>' +
                    '<span>Expected Drawer Cash</span><b class="text-right">' + taka(s.expected_cash) + '</b>' +
                    '</div>';
                restaurantClosingCash.value = money(s.expected_cash);
            } catch (error) {
                restaurantRegisterPreview.className = 'rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700';
                restaurantRegisterPreview.textContent = error.message;
            }
        }

        async function closeRestaurantRegister() {
            const reportTab = window.open('', '_blank');
            btnConfirmRegisterClose.disabled = true;
            try {
                const response = await fetch(routes.registerClose, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF},
                    body: JSON.stringify({
                        session_id: REGISTER_SESSION_ID,
                        closing_cash: Math.max(0, Number(restaurantClosingCash.value || 0)),
                        closing_note: restaurantClosingNote.value.trim() || null
                    })
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Could not close register.');
                }
                if (reportTab) reportTab.location.href = data.report_url;
                else window.open(data.report_url, '_blank');
                window.location.assign(routes.registerStart);
            } catch (error) {
                if (reportTab) reportTab.close();
                toast(error.message);
                btnConfirmRegisterClose.disabled = false;
            }
        }

        btnCloseRestaurantRegister.onclick = showRegisterClose;
        btnDismissRegisterClose.onclick = dismissRegisterClose;
        btnCancelRegisterClose.onclick = dismissRegisterClose;
        btnConfirmRegisterClose.onclick = closeRestaurantRegister;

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
                activeOnlineOrderVatAmount = Number(o.total_tax_amount ?? o.vat ?? 0);
                activeOnlineOrderTaxStatus = o.tax_status === 'included' ? 'included' : 'excluded';
                activeOnlineOrderTotal = Number(o.order_amount || 0);
                if (document.getElementById('vatRateLabel')) {
                    document.getElementById('vatRateLabel').textContent = Number(o.tax_percentage || 0).toFixed(3) + '% · ' + activeOnlineOrderTaxStatus;
                }
                delivery_address.value = o.delivery_address || '';
                discount.value = Number(o.discount || 0).toFixed(2);
                service_charge.value = Number(o.shipping_charge || o.delivery_charge || 0).toFixed(2);
                note.value = o.note || ('Online order #' + o.id);
                activePrepaidAmount = Number(o.prepaid_amount || 0);
                updateOrderPaymentStatus({
                    total: Number(o.order_amount || 0),
                    prepaid_amount: activePrepaidAmount,
                    paid_amount: activePrepaidAmount,
                    due_amount: Math.max(0, Number(o.order_amount || 0) - activePrepaidAmount),
                    payment_status: o.payment_status || (activePrepaidAmount > 0 ? 'paid' : 'unpaid'),
                    payment_method: o.payment_method,
                    payment_reference: o.transaction_reference
                });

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
                activePrepaidAmount = Number(o.prepaid_amount || 0);
                updateOrderPaymentStatus(o);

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
