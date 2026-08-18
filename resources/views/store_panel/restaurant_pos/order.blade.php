<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Restaurant Order POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --p: #00645f;
            --pd: #004e4a;
            --bg: #f4f7fb;
            --line: #e2e8f0;
            --line2: #cbd5e1;
            --text: #0f172a;
            --muted: #64748b;
            --soft: rgba(0, 100, 95, .08);
            --soft-border: rgba(0, 100, 95, .24);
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
            box-shadow: 0 0 0 3px rgba(0, 100, 95, .1);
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
            background: rgba(0, 100, 95, .06);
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
</head>

<body>
    <div class="r-wrap">
        @include('store-panel::restaurant_pos.nav')

        <div class="grid-pos">
            {{-- LEFT: Category only --}}
            <aside class="r-panel left-categories">
                <div class="r-head">
                    <div class="r-title-sm">Categories</div>
                    <div class="r-sub">Filter products like POS</div>
                </div>
                <div class="r-body cat-list slim">
                    <button class="cat-pill active" data-cat=""><span>All Items</span><span>›</span></button>
                    @foreach ($categories as $cat)
                        <button class="cat-pill" data-cat="{{ $cat->id }}"><span>{{ $cat->name }}</span><span>›</span></button>
                    @endforeach
                </div>
            </aside>

            {{-- MIDDLE: Product + cart --}}
            <main class="center-workspace">
                <div class="r-card p-3">
                    <div class="search-row">
                        <div>
                            <label class="r-label">Search Product</label>
                            <input id="productSearch" class="r-in" placeholder="Search food / product / barcode / SKU / item code" autofocus>
                        </div>
                        <button id="btnProductSearch" type="button" class="r-btn r-btn-p h-[34px]">Search</button>
                    </div>
                </div>

                <section class="r-panel">
                    <div class="r-head flex justify-between items-start gap-2">
                        <div>
                            <div class="r-title-sm">Products</div>
                            <div class="r-sub">Click add to move item into cart</div>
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
                                            {{ trim(($w->first_name ?? '') . ' ' . ($w->last_name ?? '')) ?: 'Staff #' . $w->id }}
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
                                <label class="r-label">VAT</label>
                                <input id="vat" class="r-in text-right" type="number" value="0" placeholder="0">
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
            <label class="r-label">Account</label>
            <select id="account_id" class="r-in mb-2">
                <option value="">Select account</option>
                @foreach ($accounts as $a)
                    <option value="{{ $a->id }}">{{ $a->name }}{{ $a->account_no ? ' — ' . $a->account_no : '' }}</option>
                @endforeach
            </select>
            <label class="r-label">Payment Method</label>
            <select id="payment_method" class="r-in mb-2">
                @foreach ($methods as $m)
                    <option value="{{ $m->name }}">{{ $m->name }}</option>
                @endforeach
            </select>
            <label class="r-label">Reference</label>
            <input id="payment_reference" class="r-in mb-4" placeholder="Txn/Card ref optional">
            <button id="confirmPay" class="r-btn r-btn-p w-full">Confirm Payment & Print Slip</button>
        </div>
    </div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content,
            POINT_RATE = {{ $pointRate ?? 100 }};
        let cart = [],
            selectedTable = null,
            selectedCat = '',
            editOrderId = null,
            lastSavedOrderId = null,
            selectedCustomer = null,
            payOrder = null;

        const routes = {
            products: "{{ route('store-panel.restaurant.pos.products') }}",
            customers: "{{ route('store-panel.restaurant.pos.customers.search') }}",
            store: "{{ route('store-panel.restaurant.pos.store') }}",
            send: "{{ url('/store-erp/restaurant-pos/orders') }}/",
            show: "{{ url('/store-erp/restaurant-pos/orders') }}/",
            pay: "{{ url('/store-erp/restaurant-pos/orders') }}/"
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

        function loadProducts() {
            productList.innerHTML = '<div class="text-gray-500">Loading menu...</div>';
            fetch(routes.products + "?q=" + encodeURIComponent(productSearch.value) + "&category_id=" + selectedCat)
                .then(r => r.json())
                .then(res => {
                    productList.innerHTML = '';
                    productCountText.innerText = (res.items || []).length + ' item(s)';

                    if (!res.items || !res.items.length) {
                        productList.innerHTML = '<div class="text-gray-500">No product found</div>';
                        return;
                    }

                    res.items.forEach(p => {
                        let div = document.createElement('div');
                        div.className = 'food';
                        div.innerHTML =
                            `<div class="food-img">${p.image_url ? `<img src="${esc(p.image_url)}">` : '🍽'}</div>
                            <div class="p-3">
                                <div class="food-name">${esc(p.name)}</div>
                                <div class="r-sub mt-1">${esc(p.category_name || '')} ${p.barcode ? '• BC: ' + esc(p.barcode) : ''}</div>
                                <div class="r-sub mb-2">@storeCurrency() ${money(p.price)} • Stock: ${money(p.stock)}</div>
                                <button class="r-btn r-btn-p w-full">Add</button>
                            </div>`;
                        div.querySelector('button').onclick = () => addItem(p);
                        productList.appendChild(div);
                    });
                });
        }

        function addItem(p) {
            let row = cart.find(i => i.product_id == p.id && i.size == 'Regular');
            if (row) row.qty++;
            else cart.push({
                product_id: p.id,
                product_name: p.name,
                size: 'Regular',
                qty: 1,
                unit_price: p.price,
                note: ''
            });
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
            let sub = cart.reduce((s, i) => s + (Number(i.qty) * Number(i.unit_price)), 0);
            let total = Math.max(0, sub - Number(discount.value || 0) + Number(service_charge.value || 0) + Number(vat.value || 0));
            subtotal.innerText = money(sub);
            grandTotal.innerText = money(total);
            return { sub, total };
        }

        [discount, service_charge, vat].forEach(el => el.oninput = calc);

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
            editText.innerText = 'New order';
            renderCart();
        };

        function payload() {
            return {
                order_id: editOrderId,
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
            if (Number(paid_amount.value) > payable) {} else paid_amount.value = payable.toFixed(2);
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
                    payment_method: payment_method.value,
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

        loadProducts();
        renderCart();
    </script>
</body>

</html>
