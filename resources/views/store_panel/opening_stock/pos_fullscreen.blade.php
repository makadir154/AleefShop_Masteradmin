<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Opening Stock • {{ restaurant('name', 'My Shop') }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#0f172a',
                        muted: '#64748b',
                        app: '#f1f5f9',
                        panel: '#ffffff',
                        soft: '#f8fafc',
                        green: '#16a34a',
                        greenDark: '#15803d'
                    }
                }
            }
        }
    </script>

    <style>
        :root { --primary:#107980; --primary-dark:#0d665d; --primary-soft:rgba(16,121,128,.10); }
        html,
        body {
            height: 100%;
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
        }

        .panel {
            background: #fff;
            border-radius: 18px;
        }

        .soft {
            background: #f8fafc;
            border-radius: 14px;
        }

        .in {
            height: 38px;
            width: 100%;
            border: 0;
            outline: 0;
            border-radius: 12px;
            background: #f1f5f9;
            padding: 0 11px;
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
        }

        .in::placeholder {
            color: #94a3b8;
            font-weight: 600;
        }

        .in:focus {
            background: #dcfce7;
        }

        .btn {
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: 0;
            outline: 0;
            border-radius: 12px;
            padding: 0 13px;
            font-size: 13px;
            font-weight: 900;
            white-space: nowrap;
        }

        .btn-primary {
            background: #16a34a;
            color: #fff;
        }

        .btn-primary:hover {
            background: #15803d;
        }

        .btn-soft {
            background: #ecfdf5;
            color: #166534;
        }

        .btn-soft:hover {
            background: #dcfce7;
        }

        .btn-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .kbd {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 20px;
            padding: 1px 7px;
            border-radius: 7px;
            background: rgba(15, 23, 42, .09);
            color: #0f172a;
            font-size: 10px;
            font-weight: 900;
            line-height: 1;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
        }

        .btn-primary .kbd {
            background: rgba(255, 255, 255, .22);
            color: #fff;
        }

        .product-card {
            background: #f8fafc;
            border-radius: 14px;
        }

        .product-card:hover {
            background: #ecfdf5;
        }

        .cart-row td {
            background: #f8fafc;
            vertical-align: middle;
        }

        .cart-row td:first-child {
            border-radius: 12px 0 0 12px;
        }

        .cart-row td:last-child {
            border-radius: 0 12px 12px 0;
        }

        .toast {
            border-radius: 14px;
            background: #fff;
            padding: 10px 12px;
            font-size: 13px;
        }

        .toast.ok {
            background: #ecfdf5;
            color: #166534;
        }

        .toast.err {
            background: #fef2f2;
            color: #991b1b;
        }

        input[type="file"]::file-selector-button {
            border: 0;
            background: #dcfce7;
            color: #166534;
            font-size: 12px;
            font-weight: 900;
            border-radius: 10px;
            padding: 7px 10px;
            margin-right: 9px;
            cursor: pointer;
        }

        .thin-scroll::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }

        .thin-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 20px;
        }

        @media (max-width: 640px) {
            .btn {
                width: 100%;
            }

            .mobile-stack {
                flex-direction: column;
                align-items: stretch;
            }
        }
    
        /* Unified Store Panel action/control standard */
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]), select, .form-control:not(textarea), .form-select, .search-input {
            height:30px!important; min-height:30px!important; max-height:30px!important;
        }
        .btn:not(.search-select-toggle) {
            height:30px!important; min-height:30px!important; max-height:30px!important;
            background:var(--primary)!important; border-color:var(--primary)!important; color:#fff!important;
            padding:2px 8px!important;
        }
        .btn:not(.search-select-toggle):hover { background:var(--primary-dark)!important; border-color:var(--primary-dark)!important; color:#fff!important; }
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

<body class="h-full overflow-hidden">
    <div class="h-full w-full flex flex-col" id="app">

        {{-- TOP BAR --}}
        <header class="p-2 pb-0">
            <div class="panel px-3 py-2.5 flex items-center justify-between gap-2 flex-wrap">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="h-9 w-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-black shrink-0">OS</div>
                        <div class="min-w-0">
                            <h1 class="text-[17px] font-black leading-tight truncate">Opening Stock</h1>
                            <p class="text-[12px] text-muted truncate">{{ restaurant('name', 'My Shop') }} • Fast stock entry</p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap justify-end mobile-stack">
                    <div class="soft h-[38px] px-2.5 flex items-center gap-2">
                        <span class="text-[12px] font-black text-muted">Date</span>
                        <input id="opDate" type="date" value="{{ now()->toDateString() }}"
                            class="h-7 rounded-lg bg-white px-2 text-[12px] font-black text-ink outline-none">
                    </div>

                    <button id="btnSave" class="btn btn-primary min-w-[150px]">
                        Save Stock <span class="kbd">F4</span>
                    </button>
                </div>
            </div>
        </header>

        {{-- MAIN --}}
        <main class="flex-1 min-h-0 p-2">
            <div class="h-full grid grid-cols-12 gap-2">

                {{-- LEFT: CART --}}
                <section class="panel col-span-12 xl:col-span-7 min-h-0 flex flex-col overflow-hidden">
                    <div class="px-3 py-2 flex items-center justify-between gap-2 flex-wrap">
                        <div class="min-w-0">
                            <h2 class="font-black text-[15px] leading-tight">Opening Cart</h2>
                            <div class="text-[11px] text-muted mt-0.5 flex flex-wrap items-center gap-1.5">
                                <span class="kbd">F2</span> Search
                                <span>•</span>
                                <span class="kbd">Enter</span> Add first
                                <span>•</span>
                                <span class="kbd">F4</span> Save
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <div class="soft px-2.5 py-1.5 min-w-[72px]">
                                <div class="text-[10px] font-black text-muted uppercase">Items</div>
                                <div id="cartCount" class="mono text-[15px] font-black">0</div>
                            </div>
                            <div class="soft px-2.5 py-1.5 min-w-[82px]">
                                <div class="text-[10px] font-black text-muted uppercase">Qty</div>
                                <div id="cartQtyTotal" class="mono text-[15px] font-black text-emerald-700">0</div>
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 min-h-0 overflow-auto thin-scroll px-2 pb-1">
                        <table class="w-full text-[13px] border-separate border-spacing-y-1.5">
                            <thead class="sticky top-0 z-10 bg-white">
                                <tr class="text-[10px] uppercase tracking-[.10em] text-slate-400">
                                    <th class="text-left px-2 py-1.5 font-black">Product</th>
                                    <th class="text-right px-2 py-1.5 font-black w-[110px]">Current</th>
                                    <th class="text-right px-2 py-1.5 font-black w-[125px]">Add Qty</th>
                                    <th class="text-right px-2 py-1.5 font-black w-[120px]">New</th>
                                    <th class="text-right px-2 py-1.5 font-black w-[44px]"></th>
                                </tr>
                            </thead>
                            <tbody id="cartTbody">
                                <tr>
                                    <td colspan="5" class="px-2 py-8 text-center">
                                        <div class="text-2xl">📦</div>
                                        <div class="mt-1 font-black text-slate-700">No items</div>
                                        <div class="text-[12px] text-muted">Search or scan product to add stock.</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-2 pt-1">
                        <div class="soft p-2">
                            <input id="note" class="in bg-white" placeholder="Note (optional)">
                        </div>
                    </div>
                </section>

                {{-- RIGHT: SEARCH + IMPORT --}}
                <section class="col-span-12 xl:col-span-5 min-h-0 flex flex-col gap-2">

                    {{-- Product search --}}
                    <div class="panel p-2.5">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="min-w-0">
                                <h2 class="font-black text-[15px] leading-tight">Product Search</h2>
                                <p class="text-[11px] text-muted truncate">Name • SKU • barcode • code</p>
                            </div>
                            <button id="btnFocus" class="btn btn-soft !h-8 !px-2.5 !text-[12px]">
                                F2
                            </button>
                        </div>

                        <div class="relative">
                            <span class="absolute left-3 top-2.5 text-slate-400 text-sm">⌕</span>
                            <input id="productSearch" class="in pl-9" placeholder="Type or scan product..." autocomplete="off">
                        </div>
                    </div>

                    {{-- Excel Import --}}
                    <div class="panel p-2.5">
                        <div class="flex items-start justify-between gap-2 flex-wrap mb-2">
                            <div class="min-w-0">
                                <h2 class="font-black text-[15px] leading-tight">Excel Import</h2>
                                <p class="text-[11px] text-muted truncate">Need: qty + product_code / sku / barcode</p>
                            </div>
                            <span class="soft px-2 py-1 text-[11px] font-black text-emerald-700">Bulk</span>
                        </div>

                        <form action="{{ route('store-panel.opening.stock.import.upload') }}" method="POST" enctype="multipart/form-data"
                            class="flex gap-2 mobile-stack">
                            @csrf
                            <input type="file" name="file" class="in flex-1" required>
                            <button class="btn btn-soft">Preview</button>
                        </form>

                        @if ($errors->any())
                            <div class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-[12px] text-red-700 font-semibold">
                                @foreach ($errors->all() as $e)
                                    <div>• {{ $e }}</div>
                                @endforeach
                            </div>
                        @endif

                        @if (session('success'))
                            <div class="mt-2 rounded-xl bg-emerald-50 px-3 py-2 text-[12px] text-emerald-700 font-black">
                                {{ session('success') }}
                            </div>
                        @endif
                    </div>

                    {{-- Product list --}}
                    <div class="panel flex-1 min-h-0 overflow-hidden flex flex-col">
                        <div class="px-3 py-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="font-black text-[15px] leading-tight">Products</h2>
                                <p class="text-[11px] text-muted truncate">Click result to add</p>
                            </div>
                            <div id="resultCount" class="soft px-2.5 py-1.5 text-[11px] font-black text-slate-600">0 found</div>
                        </div>

                        <div id="productList" class="flex-1 min-h-0 overflow-auto thin-scroll p-2 grid gap-2 content-start">
                            <div class="px-3 py-8 text-center soft">
                                <div class="text-2xl">🔎</div>
                                <div class="mt-1 font-black text-slate-700">Start typing</div>
                                <div class="text-[12px] text-muted">Product results will appear here.</div>
                            </div>
                        </div>
                    </div>

                </section>
            </div>
        </main>

        {{-- TOAST --}}
        <div id="toastContainer" class="fixed top-3 right-3 z-[9999] grid gap-2 max-w-[calc(100vw-1.5rem)]"></div>
    </div>

    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            const num = (n) => Number(n || 0);
            const money = (n) => Number(n || 0).toLocaleString('en-BD', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            });
            const esc = (v) => String(v ?? '').replace(/[&<>'"]/g, (c) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            } [c]));

            const emptyCartHtml = `
                <tr>
                    <td colspan="5" class="px-2 py-8 text-center">
                        <div class="text-2xl">📦</div>
                        <div class="mt-1 font-black text-slate-700">No items</div>
                        <div class="text-[12px] text-muted">Search or scan product to add stock.</div>
                    </td>
                </tr>`;

            const emptySearchHtml = `
                <div class="px-3 py-8 text-center soft">
                    <div class="text-2xl">🔎</div>
                    <div class="mt-1 font-black text-slate-700">Start typing</div>
                    <div class="text-[12px] text-muted">Product results will appear here.</div>
                </div>`;

            const toast = (msg, type = "success") => {
                const $c = $("#toastContainer");
                const $t = $(`<div class="toast ${type === 'error' ? 'err' : 'ok'} flex items-start justify-between gap-3 min-w-[240px] max-w-[360px]">
                    <div class="font-bold">${esc(msg)}</div>
                    <button class="text-slate-500 hover:text-slate-900 font-black">✕</button>
                </div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(180, () => $t.remove()), 2200);
            };

            let cart = [];
            let lastSearch = [];
            let req = null,
                tmr = null;

            function renderCart() {
                const totalQty = cart.reduce((sum, r) => sum + num(r.qty), 0);

                $("#cartCount").text(cart.length);
                $("#cartQtyTotal").text(totalQty);

                if (!cart.length) {
                    $("#cartTbody").html(emptyCartHtml);
                    return;
                }

                const rows = cart.map(r => {
                    const current = num(r.current_stock);
                    const add = num(r.qty);
                    const newStock = current + add;

                    return `
                    <tr class="cart-row">
                        <td class="px-2 py-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="h-8 w-8 rounded-lg bg-white text-emerald-700 flex items-center justify-center font-black shrink-0 text-[12px]">${esc((r.name || 'P').charAt(0).toUpperCase())}</div>
                                <div class="min-w-0">
                                    <div class="font-black text-ink truncate leading-tight">${esc(r.name)}</div>
                                    <div class="text-[11px] text-muted mono truncate">
                                        ${esc(r.sku || '-')} ${r.barcode ? ` • ${esc(r.barcode)}` : ''} ${r.product_code ? ` • ${esc(r.product_code)}` : ''}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-2 py-2 text-right mono font-black text-slate-600">${current}</td>
                        <td class="px-2 py-2 text-right">
                            <input class="in !h-8 max-w-[105px] text-right mono font-black bg-white"
                                   type="number" step="1" min="1" value="${add}"
                                   data-qty="${r.product_id}">
                        </td>
                        <td class="px-2 py-2 text-right mono font-black text-emerald-700">${newStock}</td>
                        <td class="px-2 py-2 text-right">
                            <button class="btn btn-danger !h-8 !w-8 !p-0" data-del="${r.product_id}" title="Remove item">✕</button>
                        </td>
                    </tr>`;
                }).join("");

                $("#cartTbody").html(rows);
            }

            function addToCart(p) {
                const id = Number(p.id);
                const idx = cart.findIndex(x => Number(x.product_id) === id);

                if (idx >= 0) {
                    cart[idx].qty = num(cart[idx].qty) + 1;
                    toast("Quantity increased");
                } else {
                    cart.push({
                        product_id: id,
                        name: p.name,
                        sku: p.sku,
                        barcode: p.barcode,
                        product_code: p.product_code,
                        current_stock: num(p.stock || 0),
                        qty: 1
                    });
                    toast("Product added");
                }
                renderCart();
            }

            function setResultCount(count) {
                $("#resultCount").text(`${count} found`);
            }

            async function searchProducts(q) {
                q = (q || "").trim();
                if (!q) {
                    $("#productList").html(emptySearchHtml);
                    lastSearch = [];
                    setResultCount(0);
                    return;
                }

                if (req) req.abort();
                $("#productList").html(`
                    <div class="px-3 py-8 text-center soft">
                        <div class="text-2xl animate-pulse">⌕</div>
                        <div class="mt-1 font-black text-slate-700">Searching...</div>
                    </div>`);
                setResultCount(0);

                req = $.get("{{ route('store-panel.opening.stock.products.search') }}", {
                    q
                });

                try {
                    const res = await req;
                    if (!res.ok) throw new Error("bad");

                    lastSearch = res.items || [];
                    setResultCount(lastSearch.length);

                    if (!lastSearch.length) {
                        $("#productList").html(`
                            <div class="px-3 py-8 text-center soft">
                                <div class="text-2xl">☹</div>
                                <div class="mt-1 font-black text-slate-700">No products found</div>
                                <div class="text-[12px] text-muted">Try name, SKU, barcode, or code.</div>
                            </div>`);
                        return;
                    }

                    $("#productList").html(lastSearch.map(p => `
                        <div class="product-card cursor-pointer p-2 flex items-center justify-between gap-2" data-add="${p.id}">
                            <div class="min-w-0 flex items-center gap-2">
                                <div class="h-8 w-8 rounded-lg bg-white flex items-center justify-center text-emerald-700 font-black shrink-0 text-[12px]">${esc((p.name || 'P').charAt(0).toUpperCase())}</div>
                                <div class="min-w-0">
                                    <div class="font-black text-ink truncate leading-tight">${esc(p.name)}</div>
                                    <div class="text-[11px] text-muted mono truncate">
                                        ${esc(p.sku || '-')} ${p.barcode ? ` • ${esc(p.barcode)}` : ''} ${p.product_code ? ` • ${esc(p.product_code)}` : ''}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap gap-1.5">
                                        <span>Stock: <b class="text-slate-800 mono">${esc(p.stock ?? '-')}</b></span>
                                        <span>Buy: <b class="text-slate-800">@storeCurrency() ${money(p.buy_price)}</b></span>
                                        <span>Sell: <b class="text-slate-800">@storeCurrency() ${money(p.sell_price)}</b></span>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-lg bg-white px-2 py-1 text-[11px] font-black text-emerald-700 shrink-0">Add</div>
                        </div>
                    `).join(""));
                } catch (e) {
                    if (e.statusText === 'abort') return;
                    $("#productList").html(`
                        <div class="px-3 py-8 text-center soft">
                            <div class="text-2xl">⚠</div>
                            <div class="mt-1 font-black text-slate-700">Search failed</div>
                            <div class="text-[12px] text-muted">Please try again.</div>
                        </div>`);
                }
            }

            $("#btnFocus").on("click", () => $("#productSearch").focus().select());

            $("#productSearch").on("input", function() {
                clearTimeout(tmr);
                const q = $(this).val();
                tmr = setTimeout(() => searchProducts(q), 140);
            });

            $("#productSearch").on("keydown", function(e) {
                if (e.key === "Enter") {
                    e.preventDefault();
                    const p = lastSearch?.[0];
                    if (p) {
                        addToCart(p);
                        $("#productSearch").val("");
                        $("#productList").html(`
                            <div class="px-3 py-8 text-center soft">
                                <div class="text-2xl">✅</div>
                                <div class="mt-1 font-black text-slate-700">Item added</div>
                                <div class="text-[12px] text-muted">Scan or search next item.</div>
                            </div>`);
                        lastSearch = [];
                        setResultCount(0);
                    }
                }
            });

            $(document).on("click", "[data-add]", function() {
                const id = Number($(this).attr("data-add"));
                const p = lastSearch.find(x => Number(x.id) === id);
                if (!p) return;
                addToCart(p);
                $("#productSearch").val("").focus();
                $("#productList").html(emptySearchHtml);
                lastSearch = [];
                setResultCount(0);
            });

            $(document).on("input", "[data-qty]", function() {
                const id = Number($(this).attr("data-qty"));
                const idx = cart.findIndex(x => Number(x.product_id) === id);
                if (idx < 0) return;
                cart[idx].qty = Math.max(1, num($(this).val()));
                renderCart();
            });

            $(document).on("click", "[data-del]", function() {
                const id = Number($(this).attr("data-del"));
                cart = cart.filter(x => Number(x.product_id) !== id);
                renderCart();
                toast("Item removed");
            });

            async function saveOpening() {
                if (!cart.length) return toast("Cart is empty", "error");

                const payload = {
                    date: $("#opDate").val(),
                    note: ($("#note").val() || "").trim() || null,
                    items: cart.map(r => ({
                        product_id: r.product_id,
                        qty: num(r.qty),
                    }))
                };

                try {
                    const res = await $.ajax({
                        url: "{{ route('store-panel.opening.stock.store') }}",
                        type: "POST",
                        data: payload
                    });

                    if (res.ok) {
                        toast(res.message || "Opening stock saved");
                        cart = [];
                        renderCart();
                        $("#note").val("");
                        $("#productSearch").focus();
                    }
                } catch (xhr) {
                    toast(xhr?.responseJSON?.message || "Save failed", "error");
                }
            }

            $("#btnSave").on("click", saveOpening);

            $(document).on("keydown", function(e) {
                if (e.key === "F2") {
                    e.preventDefault();
                    $("#productSearch").focus().select();
                }
                if (e.key === "F4") {
                    e.preventDefault();
                    saveOpening();
                }
            });

            renderCart();
            setResultCount(0);
            $("#productSearch").focus();
        })();
    </script>

    @include('store-panel::layouts.partials.footer')
</body>

</html>
