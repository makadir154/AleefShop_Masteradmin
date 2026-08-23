{{-- resources/views/pharmacy/pos.blade.php --}}
<!doctype html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pharmacy POS – Quick Sale</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@zxing/library@0.20.0"></script>

    <style>
        :root {
            --primary: #107980;
            --primary-dark: #0d665d;
            --primary-soft: #14766e;
            --primary-hover: #1b7f76;
            --primary-bg: rgba(0, 134, 143, .08);
            --primary-ring: rgba(0, 134, 143, .18);
            --primary-border: rgba(0, 134, 143, .24);
        }

        input[type="checkbox"] {
            accent-color: var(--primary);
        }

        body {
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Inter, Arial;
            font-synthesis-weight: none;
        }

        .theme-topbar {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-bottom: 1px solid var(--primary-dark);
        }

        .theme-pill {
            background: var(--primary);
            color: #fff;
            border: 1px solid var(--primary-dark);
        }

        .theme-pill:hover {
            background: var(--primary-hover);
        }

        .theme-soft-badge {
            background: var(--primary-bg);
            border-color: var(--primary-border);
            color: var(--primary);
        }

        .dd-active,
        .dd-item:hover {
            background: var(--primary-bg) !important;
        }

        .toast-success,
        .toast-info {
            background: var(--primary) !important;
        }

        .toast-warning {
            background: #d97706 !important;
        }

        .toast-danger {
            background: #dc2626 !important;
        }

        .scroll-slim::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .scroll-slim::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        .kbd {
            border: 1px solid #e5e7eb;
            border-bottom-width: 2px;
            padding: .12rem .35rem;
            border-radius: .5rem;
            background: #fff;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .75rem;
            color: #0f172a;
        }

        .amount {
            font-variant-numeric: tabular-nums;
        }

        .pos-input {
            height: 40px;
            border: 1px solid #dbe2ea;
            border-radius: 12px;
            padding: 0 12px;
            outline: none;
            background: #fff;
            font-size: 13px;
            font-weight: 600;
        }

        .pos-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-ring);
        }

        .btn {
            height: 34px;
            border-radius: 10px;
            padding: 0 12px;
            font-size: 13px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: .15s ease;
            border: 1px solid transparent;
        }

        .btn-dark {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #fff;
        }

        .btn-dark:hover {
            background: var(--primary-hover);
            color: #fff;
        }

        .btn-success {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .btn-success:hover {
            background: var(--primary-hover);
        }

        .btn-primary {
            background: var(--primary-soft);
            color: #fff;
            border-color: var(--primary-soft);
        }

        .btn-primary:hover {
            background: var(--primary-hover);
        }

        .btn-outline {
            background: #fff;
            color: #334155;
            border-color: #dbe2ea;
        }

        .btn-outline:hover {
            background: #f8fafc;
        }

        .btn-danger-outline {
            background: #fff;
            color: #dc2626;
            border-color: #fecaca;
        }

        .btn-danger-outline:hover {
            background: #fef2f2;
        }

        .toast {
            min-width: 280px;
            border-radius: 14px;
            padding: 12px 14px;
            box-shadow: 0 15px 40px rgba(15, 23, 42, .18);
            font-size: 13px;
            font-weight: 700;
            color: #fff;
        }

        .modal-backdrop {
            background: rgba(15, 23, 42, .58);
        }

        @media print {
            .no-print {
                display: none !important;
            }
        }
    
        /* Compact Store Panel controls */
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        select, .form-control:not(textarea), .form-select, .search-input {
            height:30px!important; min-height:30px!important; max-height:30px!important;
            padding-top:2px!important; padding-bottom:2px!important;
        }
        .btn:not(.search-select-toggle) {
            min-height:30px!important; max-height:30px!important; height:30px!important;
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
    <style>
        #searchDropdown {
            width: min(760px, calc(100vw - 32px));
            min-width: 100%;
        }
        #searchDropdown .dd-item {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) minmax(150px, .75fr) auto;
            align-items: center;
            gap: 12px;
            min-height: 54px;
        }
        #pharmacyCartTable {
            table-layout: fixed;
        }
        #pharmacyCartTable th,
        #pharmacyCartTable td {
            vertical-align: middle !important;
        }
        #pharmacyCartTable .cart-product-cell {
            min-width: 0;
            overflow-wrap: anywhere;
        }
        #pharmacyCartTable .btn-del,
        #pharmacyCartTable .btn-del:hover,
        #pharmacyCartTable .btn-del:focus {
            width: 30px !important;
            height: 30px !important;
            min-width: 30px !important;
            min-height: 30px !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            color: #dc2626 !important;
        }
        .pharmacy-summary-rows {
            display: grid;
            gap: 6px;
        }
        .pharmacy-summary-rows > div {
            min-height: 20px;
            align-items: center;
            line-height: 1.35;
        }
        #paymentModal > .payment-modal-shell {
            width: min(1120px, calc(100vw - 32px)) !important;
            max-width: 1120px !important;
            max-height: calc(100vh - 32px);
            margin-top: 16px;
            overflow-y: auto;
        }
        #onlineOrdersModal > .online-orders-shell {
            width: min(1040px, calc(100vw - 32px)) !important;
            max-width: 1040px !important;
        }
        @media (max-width: 767px) {
            #searchDropdown .dd-item {
                grid-template-columns: 1fr;
                gap: 3px;
            }
        }
    </style>
    @include('store-panel::layouts.partials.suggestion-readability')
</head>

<body class="h-full overflow-hidden bg-[#eef2f7] text-slate-900">
    <div class="h-14 theme-topbar text-white flex items-center px-3 select-none">
        <div class="flex items-center gap-3 mr-auto">
            <div class="font-black tracking-wide">Pharmacy POS</div>
            <div class="hidden md:block text-xs opacity-70">Quick Sale · <span id="currentTime">—</span></div>
            <span class="ml-2 text-sm">Cashier: {{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'Admin' }}</span>
        </div>
        <div class="flex items-center gap-2">
            <button class="btn btn-dark" id="btnRegisterPanel" type="button" title="POS Register">
                🧾 Register: <span id="registerTopStatus">{{ $openSession ? 'Open #' . $openSession->id : 'Closed' }}</span>
            </button>
            <div class="relative">
                <button class="btn btn-dark" id="btnHoldsDD" title="Holds (F10)">📥 Holds</button>
                <div id="holdsMenu"
                    class="hidden absolute right-0 top-10 z-[2000] w-[310px] rounded-xl border border-slate-200 bg-white text-slate-700 shadow-2xl p-2">
                    <div class="text-slate-500 text-xs px-2 py-2">No holds</div>
                </div>
            </div>
            <button class="btn btn-dark" id="btnReload" title="Reload (Ctrl+R)">↻ Reload</button>
            <button class="btn btn-dark" id="btnKiosk" title="Toggle Fullscreen (F11)">⛶ Kiosk</button>
        </div>
    </div>

    <div class="h-[calc(100%-56px)] grid grid-cols-1 xl:grid-cols-[1fr_365px] gap-3 p-3 min-h-0">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-lg shadow-slate-900/5 flex flex-col min-h-0">
            <div class="p-3 pb-0">
                <div class="relative">
                    <div class="grid grid-cols-12 gap-2 items-end">
                        <div class="relative col-span-12 lg:col-span-5">
                            <label class="block mb-1 text-sm font-semibold text-slate-700">Search product / barcode /
                                item code
                                <span class="text-slate-500 text-xs font-normal">(Enter to add)</span></label>
                            <div class="flex">
                                <input id="inpSearch" class="pos-input w-full"
                                    placeholder="Type name / scan barcode / SKU / item code" autocomplete="off"
                                    autofocus>
                            </div>
                            <div id="searchDropdown"
                                class="hidden absolute z-[4000] left-0 top-full bg-white border border-slate-200 rounded-xl mt-1 max-h-[320px] overflow-auto shadow-2xl scroll-slim">
                            </div>
                        </div>
                        <div class="col-span-6 lg:col-span-2">
                            <label class="block mb-1 text-sm font-semibold text-slate-700">MRP</label>
                            <input id="inpMrp" type="number" min="0" step="0.01" class="pos-input w-full"
                                placeholder="0.00">
                        </div>
                        <div class="col-span-6 lg:col-span-2">
                            <label class="block mb-1 text-sm font-semibold text-slate-700">Qty</label>
                            <input id="inpQty" type="number" min="1" step="1" value="1"
                                class="pos-input w-full">
                        </div>
                        <div class="col-span-6 lg:col-span-2">
                            <label class="block mb-1 text-sm font-semibold text-slate-700">Expire</label>
                            <input id="inpExpire" type="date" class="pos-input w-full">
                        </div>
                        <div class="col-span-6 lg:col-span-1">
                            <button id="btnAdd" class="btn btn-success w-full h-10">＋ Add</button>
                        </div>
                    </div>
                    <div class="border-t border-dashed border-slate-200 mt-3 pt-2 flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" id="voiceToggle">
                            Voice</label>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" id="imageToggle">
                            Image</label>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" id="autoQtyToggle"
                                checked> Auto-qty 1</label>
                        <span class="inline-flex items-center text-xs font-bold {{ \App\StorePanel\Helpers\storeConfigHelper::allowNegativeStockSale() ? 'text-emerald-700' : 'text-slate-500' }}">
                            Negative stock: {{ \App\StorePanel\Helpers\storeConfigHelper::allowNegativeStockSale() ? 'Allowed' : 'Blocked' }}
                        </span>
                        <div class="ml-auto flex gap-2">
                            <button class="btn btn-outline" id="btnVoice" title="Voice">🎙</button>
                            <button class="btn btn-outline" id="btnImage" title="Image">🖼</button>
                            <button class="btn btn-primary" id="btnBarcode" title="Barcode (F3)">▦ Scan</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-2 pt-2 overflow-auto min-h-0 flex-1 scroll-slim">
                <table id="pharmacyCartTable" class="w-full text-sm">
                    <colgroup>
                        <col style="width:54px">
                        <col>
                        <col style="width:112px">
                        <col style="width:112px">
                        <col style="width:122px">
                        <col style="width:54px">
                    </colgroup>
                    <thead class="sticky top-0 z-10 bg-slate-50">
                        <tr class="border-b border-slate-200 text-slate-700">
                            <th class="px-2 py-3 text-center font-black">SL</th>
                            <th class="text-left px-2 py-3 font-black">Product</th>
                            <th class="text-right px-2 py-3 font-black w-[110px]">Quantity</th>
                            <th class="text-right px-2 py-3 font-black w-[110px]">Price</th>
                            <th class="text-right px-2 py-3 font-black w-[120px]">Line Total</th>
                            <th class="px-2 py-3 text-center font-black">Action</th>
                        </tr>
                    </thead>
                    <tbody id="tbodySale" class="divide-y divide-slate-100"></tbody>
                </table>
                <div id="emptyHint" class="text-center text-slate-500 py-10">💊 No items. Search and press <span
                        class="kbd">Enter</span>.</div>
            </div>
        </div>

        <div
            class="bg-white border border-slate-200 rounded-2xl shadow-lg shadow-slate-900/5 p-3 min-w-[340px] flex flex-col min-h-0 overflow-auto scroll-slim">
            <div id="registerPanel" class="rounded-xl border border-slate-200 bg-slate-50 p-3 mb-3">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h6 class="font-black text-sm">🧾 POS Register</h6>
                    <span id="registerBadge" class="px-2 py-1 rounded-full text-xs font-black {{ $openSession ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $openSession ? 'Open' : 'Closed' }}
                    </span>
                </div>
                <select id="registerSelect" class="pos-input w-full mb-2" {{ $openSession ? 'disabled' : '' }}>
                    @forelse ($registers ?? [] as $register)
                        <option value="{{ $register->id }}" @selected((int) ($defaultRegisterId ?? 0) === (int) $register->id)>{{ $register->name }}</option>
                    @empty
                        <option value="">No active register configured</option>
                    @endforelse
                </select>
                <div id="registerOpenControls" class="{{ $openSession ? 'hidden' : '' }}">
                    <label class="block mb-1 text-xs font-semibold text-slate-600">Opening Cash</label>
                    <input id="openingCash" class="pos-input w-full text-right mb-2" type="number" min="0" step="0.01" value="0">
                    <button id="btnOpenRegister" type="button" class="btn btn-success w-full" @disabled(empty($registers) || $registers->isEmpty())>Open Register</button>
                </div>
                <div id="registerActiveControls" class="{{ $openSession ? '' : 'hidden' }}">
                    <div class="text-xs text-slate-500 mb-2">Session <b id="registerSessionNo">{{ $openSession ? '#' . $openSession->id : '-' }}</b> is tracking this cashier.</div>
                    <button id="btnCloseRegister" type="button" class="btn btn-outline w-full">Submit / Close Register</button>
                </div>
            </div>

            <div id="onlineOrderPanel" class="rounded-xl border border-slate-200 bg-slate-50 p-3 mb-3">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h6 class="font-black text-sm">🌐 Online Orders</h6>
                    <span class="px-2 py-1 rounded-full text-[11px] font-black bg-cyan-100 text-cyan-800">Orders</span>
                </div>
                <div id="activeOnlineOrderBox" class="text-xs text-slate-500 mb-2">No online order loaded.</div>
                <button id="btnOnlineOrders" type="button" class="btn btn-outline w-full">Open Online Orders</button>
            </div>

            <div class="flex items-center justify-between mb-2">
                <h6 class="font-black text-sm">👤 Customer</h6>
                <button class="btn btn-outline h-8 px-2" id="btnClearCustomer" title="Clear">Walk-in</button>
            </div>

            <input type="hidden" id="selCustomer" value="">
            <div class="relative mb-2">
                <input id="customerSearch" class="pos-input w-full h-9 text-sm"
                    placeholder="Search user by name / phone / email" autocomplete="off">
                <div id="customerDropdown"
                    class="hidden absolute z-[2500] left-0 right-0 top-[40px] bg-white border border-slate-200 rounded-xl mt-1 max-h-[260px] overflow-auto shadow-2xl scroll-slim">
                </div>
            </div>

            <div id="customerCard" class="rounded-xl border border-slate-200 bg-slate-50 p-3 mb-2">
                <div class="font-black text-sm" id="customerName">Walk-in Customer</div>
                <div class="text-xs text-slate-500" id="customerPhone">No user selected</div>
                <div class="grid grid-cols-2 gap-2 mt-2">
                    <div class="rounded-lg border border-[var(--primary-border)] bg-white p-2">
                        <div class="text-[11px] text-slate-500">Available Points</div>
                        <div class="font-black amount text-[var(--primary)]" id="customerPoints">0</div>
                    </div>
                    <div class="rounded-lg border border-[var(--primary-border)] bg-white p-2">
                        <div class="text-[11px] text-slate-500">Point Value</div>
                        <div class="font-black amount text-[var(--primary)]" id="customerPointValue">@storeCurrency()0.00</div>
                    </div>
                </div>
                <div class="text-[11px] text-slate-500 mt-2">{{ number_format((float) ($pos['sales']['point_rate'] ?? 100), 3) }} points =
                    {{ $pos['sales']['currency_symbol'] ?? \App\StorePanel\Helpers\storeConfigHelper::currencySymbol() }}1</div>
            </div>

            <div class="rounded-xl border border-[var(--primary-border)] bg-[var(--primary-bg)] p-3 mb-2">
                <div class="flex items-start gap-2 text-xs text-slate-600">
                    <span class="font-black text-[var(--primary)]">Point Wallet</span>
                    <span>can be applied from the payment popup. {{ number_format((float) ($pos['sales']['point_rate'] ?? 100), 3) }} points =
                        {{ $pos['sales']['currency_symbol'] ?? \App\StorePanel\Helpers\storeConfigHelper::currencySymbol() }}1.</span>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-2 mt-2">
                <div class="col-span-7">
                    <label class="block mb-1 text-sm font-semibold text-slate-700">Discount <span
                            class="text-slate-500 text-xs">(F7)</span></label>
                    <input id="inpDiscount" type="number" min="0" step="0.01" class="pos-input w-full"
                        placeholder="0.00">
                </div>
                <div class="col-span-5">
                    <label class="block mb-1 text-sm font-semibold text-slate-700">Type</label>
                    <select id="selDiscType" class="pos-input w-full">
                        <option value="percent">%</option>
                        <option value="fixed">Fixed</option>
                    </select>
                </div>
            </div>


            <div class="mb-2">
                <label class="block mb-1 text-sm font-semibold text-slate-700">🚚 Delivery Man</label>

                <select id="selDeliveryMan" class="pos-input w-full h-9 text-sm">
                    <option value="">No Delivery Man</option>

                    @foreach ($deliveryMen ?? [] as $dm)
                        @php
                            $dmName = trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? ''));
                        @endphp

                        <option value="{{ $dm->id }}">
                            {{ $dmName ?: 'Delivery Man #' . $dm->id }}
                            @if ($dm->phone)
                                — {{ $dm->phone }}
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mt-3">
                <div class="flex items-center justify-between">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-[var(--primary-border)] bg-[var(--primary-bg)] text-[var(--primary)] px-3 py-1 text-xs font-bold">
                        🧾 Summary</div>
                    <span id="lblItemsCount" class="text-slate-500 text-xs">0 items</span>
                </div>
                <div class="mt-2 pharmacy-summary-rows">
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Subtotal</span><span
                            id="tSub" class="amount font-bold">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Discount</span><span
                            id="tDisc" class="amount font-bold">-@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Tax (<span
                                id="lblTaxRate">0</span>%)</span><span id="tTax"
                            class="amount font-bold">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Round Off</span><span
                            id="tRound" class="amount font-bold">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 font-black pt-1"><span class="text-slate-500">Grand
                            Total</span><span id="tGrand" class="amount text-xl">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Point
                            Wallet</span><span id="tPointDiscount"
                            class="amount font-bold text-[var(--primary)]">-@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 font-black border-t border-dashed border-slate-200 pt-1">
                        <span class="text-slate-500">Payable</span><span id="tPayable"
                            class="amount text-lg text-[var(--primary)]">@storeCurrency()0.00</span>
                    </div>
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Account Paid <span
                                class="text-xs">(F8)</span></span><span id="tPaid"
                            class="amount font-bold">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Change</span><span
                            id="tChange" class="amount font-bold">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span>Due</span><span id="tDue"
                            class="amount font-bold text-red-600">@storeCurrency()0.00</span></div>
                </div>
            </div>

            <div class="mt-3 grid gap-2">
                <div class="flex gap-2"><button class="btn btn-outline w-full" id="btnCalcOpen">🧮
                        Calculator</button><button id="btnHold" class="btn btn-outline w-full">📥 Hold
                        (F10)</button></div>
                <button id="btnProcess" class="btn btn-success h-12 text-base w-full">💳 Payment (F9)</button>
                <div class="flex gap-2"><button id="btnPrintLast"
                        class="btn btn-outline w-full text-[var(--primary)]">🖨 Print Last</button><button
                        id="btnClear" class="btn btn-danger-outline w-full">🗑 Clear</button></div>
            </div>
        </div>
    </div>

    <div
        class="fixed left-3 bottom-2 z-[1050] flex gap-2 items-center bg-white/80 border border-[var(--primary-border)] rounded-xl px-2 py-1.5 backdrop-blur overflow-x-auto max-w-[65vw] scroll-slim no-print shadow-lg shadow-slate-900/5">
        <div class="theme-pill rounded-lg px-2 py-1 text-xs flex-none"><span class="kbd">F2</span> Search</div>
        <div class="theme-pill rounded-lg px-2 py-1 text-xs flex-none"><span class="kbd">F3</span> Barcode</div>
        <div class="theme-pill rounded-lg px-2 py-1 text-xs flex-none"><span class="kbd">F4</span> Qty</div>
        <div class="theme-pill rounded-lg px-2 py-1 text-xs flex-none"><span class="kbd">F7</span> Discount</div>
        <div class="theme-pill rounded-lg px-2 py-1 text-xs flex-none"><span class="kbd">F8</span> Payment</div>
        <div class="theme-pill rounded-lg px-2 py-1 text-xs flex-none"><span class="kbd">F9</span> Payment</div>
        <div class="theme-pill rounded-lg px-2 py-1 text-xs flex-none"><span class="kbd">F10</span> Hold</div>
    </div>


    <div id="paymentModal" class="hidden fixed inset-0 z-[9999] modal-backdrop p-4">
        <div class="payment-modal-shell sp-modal-wide bg-white rounded-2xl shadow-2xl mx-auto overflow-hidden">
            <div class="p-4 theme-topbar text-white flex items-center justify-between">
                <div>
                    <h5 class="font-black text-lg">💳 Payment</h5>
                    <div class="text-xs opacity-80">Customer points, payment account and final confirmation</div>
                </div>
                <button class="font-black text-xl" data-close-modal="paymentModal">✕</button>
            </div>

            <div class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <div class="text-xs text-slate-500">Selected Customer</div>
                            <div class="font-black text-slate-900" id="payCustomerName">Walk-in Customer</div>
                            <div class="text-xs text-slate-500" id="payCustomerPhone">No user selected</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 mb-3">
                        <div class="rounded-xl border border-[var(--primary-border)] bg-white p-3">
                            <div class="text-[11px] text-slate-500">Available Points</div>
                            <div class="font-black amount text-[var(--primary)]" id="payCustomerPoints">0</div>
                        </div>
                        <div class="rounded-xl border border-[var(--primary-border)] bg-white p-3">
                            <div class="text-[11px] text-slate-500">Point Value</div>
                            <div class="font-black amount text-[var(--primary)]" id="payCustomerPointValue">@storeCurrency()0.00
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-[var(--primary-border)] bg-[var(--primary-bg)] p-3">
                        <label class="inline-flex items-center gap-2 text-sm font-black text-[var(--primary)]">
                            <input type="checkbox" id="usePoints"> Use point wallet
                        </label>
                        <div class="grid grid-cols-12 gap-2 mt-2 items-end">
                            <div class="col-span-8">
                                <label class="block mb-1 text-xs font-semibold text-slate-600">Points to redeem</label>
                                <input id="redeemPoints" type="number" min="0" step="1"
                                    value="0" class="pos-input w-full h-9 text-sm" disabled>
                            </div>
                            <div class="col-span-4">
                                <button id="btnMaxPoint" class="btn btn-outline h-9 w-full" disabled>Max</button>
                            </div>
                        </div>
                        <div class="flex justify-between gap-3 text-xs mt-2">
                            <span class="text-slate-500">Point discount</span>
                            <span id="tPointDiscountMini" class="font-black amount text-[var(--primary)]">@storeCurrency()0.00</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-4">
                    <h6 class="font-black text-sm mb-3">Payment Account</h6>

                    <div class="mb-3">
                        <label class="block mb-1 text-sm font-semibold text-slate-700">Account</label>
                        <input id="accountSearch" class="pos-input w-full h-10 text-sm mb-2" placeholder="Search cash / bank / mobile bank account">
                        <select id="selAccount" class="pos-input w-full h-10 text-sm">
                            @if (isset($accounts) && $accounts->count())
                                @foreach ($accounts as $a)
                                    <option value="{{ $a->id }}" data-type="{{ $a->method?->type ?? $a->type ?? 'cash' }}">
                                        {{ $a->name }} — {{ ucfirst($a->type ?? 'cash') }}</option>
                                @endforeach
                            @else
                                <option value="">No account</option>
                            @endif
                        </select>
                        <div class="text-[11px] text-slate-500 mt-1">If points fully cover payable, account is not
                            required.</div>
                    </div>

                    <div>
                        <label class="block mb-1 text-sm font-semibold text-slate-700">Account Paid</label>
                        <div class="flex">
                            <span
                                class="h-10 w-10 rounded-l-lg border border-r-0 border-slate-300 bg-slate-50 flex items-center justify-center text-sm">{{ $pos['sales']['currency_symbol'] ?? \App\StorePanel\Helpers\storeConfigHelper::currencySymbol() }}</span>
                            <input id="inpPaid" type="number" min="0" step="0.01"
                                class="pos-input rounded-l-none h-10 w-full" placeholder="0.00">
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" id="btnExactPay" class="btn btn-outline h-10 w-full">Exact
                            Payable</button>
                        <button type="button" id="btnClearPay" class="btn btn-outline h-10 w-full">Clear
                            Paid</button>
                    </div>
                </div>

                <div class="lg:col-span-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <h6 class="font-black text-sm mb-3">Final Summary</h6>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><span class="text-slate-500">Grand Total</span><span
                                id="payGrand" class="font-black amount">@storeCurrency()0.00</span></div>
                        <div class="flex justify-between gap-3"><span class="text-slate-500">Point Wallet</span><span
                                id="payPointDiscount" class="font-black amount text-[var(--primary)]">-@storeCurrency()0.00</span>
                        </div>
                        <div class="flex justify-between gap-3 border-t border-dashed border-slate-300 pt-2"><span
                                class="text-slate-500">Payable</span><span id="payPayable"
                                class="font-black amount text-lg text-[var(--primary)]">@storeCurrency()0.00</span></div>
                        <div class="flex justify-between gap-3"><span class="text-slate-500">Account
                                Paid</span><span id="payPaid" class="font-black amount">@storeCurrency()0.00</span></div>
                        <div class="flex justify-between gap-3"><span class="text-slate-500">Change</span><span
                                id="payChange" class="font-black amount">@storeCurrency()0.00</span></div>
                        <div class="flex justify-between gap-3"><span class="text-slate-500">Due</span><span
                                id="payDue" class="font-black amount text-red-600">@storeCurrency()0.00</span></div>
                    </div>

                    <button id="btnConfirmPayment" class="btn btn-success h-12 w-full text-base mt-5">✓ Confirm &
                        Save</button>
                    <button type="button" class="btn btn-outline h-10 w-full mt-2"
                        data-close-modal="paymentModal">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <div id="registerCloseModal" class="hidden fixed inset-0 z-[9999] modal-backdrop p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl mx-auto mt-12 overflow-hidden">
            <div class="p-4 theme-topbar text-white flex items-center justify-between">
                <div>
                    <h5 class="font-black text-lg">Submit Pharmacy POS Register</h5>
                    <div class="text-xs opacity-80">Count cash and close the current cashier session.</div>
                </div>
                <button type="button" class="font-black text-xl" data-close-modal="registerCloseModal">✕</button>
            </div>
            <div class="p-4 space-y-4">
                <div>
                    <label class="block mb-1 text-sm font-semibold text-slate-700">Closing Cash</label>
                    <input id="closingCash" class="pos-input w-full text-right" type="number" min="0" step="0.01" value="0">
                </div>
                <div>
                    <label class="block mb-1 text-sm font-semibold text-slate-700">Closing Note</label>
                    <textarea id="closingNote" class="w-full min-h-[90px] border border-slate-300 rounded-xl p-3" placeholder="Optional shift note"></textarea>
                </div>
                <div id="registerCloseSummary" class="rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm">Loading current collection…</div>
            </div>
            <div class="p-4 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" class="btn btn-outline" data-close-modal="registerCloseModal">Cancel</button>
                <button id="btnConfirmCloseRegister" type="button" class="btn btn-success">Submit Register</button>
            </div>
        </div>
    </div>

    <div id="onlineOrdersModal" class="hidden fixed inset-0 z-[9999] modal-backdrop p-4">
        <div class="online-orders-shell bg-white rounded-2xl shadow-2xl mx-auto mt-8 overflow-hidden">
            <div class="p-4 theme-topbar text-white flex items-center justify-between gap-3">
                <div>
                    <h5 class="font-black text-lg">🌐 Online Orders</h5>
                    <div class="text-xs opacity-80">Load an unconverted order from the store orders table into Pharmacy POS.</div>
                </div>
                <div class="flex items-center gap-2">
                    <a class="btn btn-dark" href="{{ route('store-panel.online-orders.index') }}">Full Order List</a>
                    <button type="button" class="font-black text-xl" data-close-modal="onlineOrdersModal">✕</button>
                </div>
            </div>
            <div id="onlineOrderList" class="p-4 max-h-[70vh] overflow-auto scroll-slim">
                <div class="text-center text-slate-500 py-8">Loading...</div>
            </div>
        </div>
    </div>

    <div id="calcModal" class="hidden fixed inset-0 z-[9999] modal-backdrop p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-auto mt-24 overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <h6 class="font-black">🧮 Calculator</h6><button class="text-slate-500 font-black"
                    data-close-modal="calcModal">✕</button>
            </div>
            <div class="p-4"><input id="calcDisplay" class="pos-input w-full text-right mb-2" value="0"
                    readonly>
                <div class="grid grid-cols-4 gap-2"><button class="btn btn-outline calc-key">7</button><button
                        class="btn btn-outline calc-key">8</button><button
                        class="btn btn-outline calc-key">9</button><button
                        class="btn btn-danger-outline calc-op">C</button><button
                        class="btn btn-outline calc-key">4</button><button
                        class="btn btn-outline calc-key">5</button><button
                        class="btn btn-outline calc-key">6</button><button
                        class="btn btn-outline calc-op">←</button><button
                        class="btn btn-outline calc-key">1</button><button
                        class="btn btn-outline calc-key">2</button><button
                        class="btn btn-outline calc-key">3</button><button
                        class="btn btn-outline calc-op">.</button><button
                        class="btn btn-outline calc-key">0</button><button
                        class="btn btn-outline calc-key">00</button><button class="btn btn-outline"
                        id="calcGrand">Grand</button><button class="btn btn-primary" id="calcApply">Apply</button>
                </div>
            </div>
            <div class="p-3 border-t flex justify-between">
                <div class="flex gap-2"><button class="btn btn-outline h-8" id="calcToPaid">→ Paid</button><button
                        class="btn btn-outline h-8" id="calcToDisc">→ Discount</button></div><button
                    class="btn btn-dark h-8" data-close-modal="calcModal">Close</button>
            </div>
        </div>
    </div>

    <div id="barcodeModal" class="hidden fixed inset-0 z-[9999] modal-backdrop p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-auto mt-16 overflow-hidden">
            <div class="p-4 theme-topbar text-white flex items-center justify-between">
                <h5 class="font-black">▦ Barcode Scanner</h5><button class="font-black"
                    data-close-modal="barcodeModal">✕</button>
            </div>
            <video id="barcodeVideo" class="w-full h-[300px] object-cover" playsinline autoplay muted></video>
            <div class="p-3 border-t flex justify-end gap-2"><button class="btn btn-outline" id="flipCamBtn">↻
                    Flip</button><button class="btn btn-danger-outline" data-close-modal="barcodeModal">Close</button>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="fixed top-4 right-4 z-[99999] grid gap-2"></div>

    <script>
        (function() {
            const CSRF = document.querySelector('meta[name="csrf-token"]').content;
            const currencySymbol = '{{ $pos['sales']['currency_symbol'] ?? \App\StorePanel\Helpers\storeConfigHelper::currencySymbol() }}';
            const TAX_RATE = Number('{{ $pos['sales']['tax_rate'] ?? 0 }}' || 0);
            const ROUND_TO = Number('{{ $pos['sales']['round_to'] ?? 1 }}' || 1);
            const ROUND_MODE = '{{ $pos['sales']['round_mode'] ?? 'nearest' }}';
            const POINT_RATE = Number('{{ $pos['sales']['point_rate'] ?? 100 }}' || 100);
            const INITIAL_ONLINE_ORDER_ID = Number('{{ $initialOnlineOrderId ?? 0 }}' || 0);
            const routes = {
                suggest: "{{ route('store-panel.pharmacy.suggest') }}",
                customers: "{{ url('/store-erp/pharmacy/customers') }}",
                store: "{{ route('store-panel.pharmacy.store') }}",
                registerStatus: "{{ route('store-panel.pharmacy.register.status', ['session_id' => $openSession?->id]) }}",
                registerOpen: "{{ route('store-panel.pharmacy.register.open') }}",
                registerClose: "{{ route('store-panel.pharmacy.register.close') }}",
                registerPreview: "{{ route('store-panel.pos-register-flow.preview', ['session_id' => $openSession?->id]) }}",
                hold: "{{ route('store-panel.pharmacy.hold') }}",
                holds: "{{ route('store-panel.pharmacy.holds') }}",
                resumeHoldBase: "{{ url('/store-erp/pharmacy/hold') }}",
                onlineRecent: "{{ route('store-panel.online-orders.recent') }}",
                onlineDataBase: "{{ url('/store-erp/online-orders') }}"
            };

            let cart = [],
                selectedSuggest = null,
                selectedCustomer = null,
                autoPaid = true,
                ddIndex = -1,
                customerDDIndex = -1,
                suggestTimer = null,
                customerTimer = null,
                lastSuggestAbort = null,
                lastCustomerAbort = null,
                onlineOrderId = null,
                onlineOrderTax = null,
                openSession = @json($openSession ?? null);

            const qs = id => document.getElementById(id);
            const qsa = s => Array.from(document.querySelectorAll(s));
            const money = x => currencySymbol + Number(x || 0).toFixed(2);

            qs('lblTaxRate').innerText = TAX_RATE;

            function toast(m, t = 'info') {
                const cls = {
                    success: 'toast-success',
                    danger: 'toast-danger',
                    warning: 'toast-warning',
                    info: 'toast-info'
                } [t] || 'toast-info';
                const d = document.createElement('div');
                d.className = `toast ${cls}`;
                d.innerHTML =
                    `<div class="flex items-center justify-between gap-3"><span>${escapeHtml(m)}</span><button class="font-black opacity-80 hover:opacity-100">✕</button></div>`;
                d.querySelector('button').onclick = () => d.remove();
                qs('toastContainer').appendChild(d);
                setTimeout(() => d.remove(), 2800);
            }

            function escapeHtml(s) {
                return String(s || '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [m]));
            }

            function tick() {
                qs('currentTime').innerText = new Date().toLocaleString();
            }
            tick();
            setInterval(tick, 1000);

            function roundBy(v, step = ROUND_TO, mode = ROUND_MODE) {
                if (!step || step <= 0) return v;
                const f = v / step;
                let r = Math.round(f);
                if (mode === 'up') r = Math.ceil(f);
                if (mode === 'down') r = Math.floor(f);
                return r * step;
            }

            function methodFromAccountType(type) {
                switch ((type || '').toLowerCase()) {
                    case 'cash':
                        return 'cash';
                    case 'bank':
                        return 'card';
                    case 'credit':
                        return 'credit';
                    case 'wallet':
                        return 'wallet';
                    default:
                        return 'other';
                }
            }

            function currentAccountType() {
                return String(qs('selAccount').selectedOptions[0]?.dataset?.type || 'cash').toLowerCase();
            }

            function ddItems() {
                return Array.from(qs('searchDropdown').querySelectorAll('.dd-item'));
            }

            function setActive(i) {
                const items = ddItems();
                items.forEach(el => el.classList.remove('dd-active'));
                if (!items.length) {
                    ddIndex = -1;
                    return;
                }
                if (i < 0) i = items.length - 1;
                if (i >= items.length) i = 0;
                ddIndex = i;
                items[ddIndex].classList.add('dd-active');
                items[ddIndex].scrollIntoView({
                    block: 'nearest'
                });
            }

            function renderSearchItems(list) {
                const box = qs('searchDropdown');
                box.innerHTML = '';
                if (!list || !list.length) {
                    box.classList.add('hidden');
                    return;
                }
                list.slice(0, 12).forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'dd-item px-3 py-2 border-b border-slate-100 cursor-pointer';
                    div.innerHTML =
                        `<div class="min-w-0"><div class="font-bold text-slate-900 break-words">${escapeHtml(item.display_name || item.name || '—')}</div><div class="text-xs text-slate-500">${item.category ? escapeHtml(item.category) : 'Uncategorized'}${item.batch_no ? ' · Batch: '+escapeHtml(item.batch_no) : ''}</div></div><div class="text-xs text-slate-500"><div>Code: <b class="text-slate-700">${escapeHtml(item.product_code || item.sku || '—')}</b></div><div>${item.barcode ? 'Barcode: '+escapeHtml(item.barcode) : 'No barcode'}</div></div><div class="text-right"><div class="font-black text-[var(--primary)]">${money(item.sell_price ?? item.price ?? 0)}</div><div class="text-xs text-slate-500">Stock: ${Number(item.stock ?? 0)}</div></div>`;
                    div.onmouseenter = () => setActive(ddItems().indexOf(div));
                    div.onclick = () => pickSuggestion(item);
                    box.appendChild(div);
                });
                box.classList.remove('hidden');
            }

            async function searchSuggest(q) {
                if (suggestTimer) clearTimeout(suggestTimer);
                if (lastSuggestAbort) lastSuggestAbort.abort();
                if (!q) {
                    qs('searchDropdown').classList.add('hidden');
                    qs('searchDropdown').innerHTML = '';
                    return;
                }
                suggestTimer = setTimeout(async () => {
                    try {
                        lastSuggestAbort = new AbortController();
                        const res = await fetch(routes.suggest + '?q=' + encodeURIComponent(q), {
                            signal: lastSuggestAbort.signal,
                            headers: {
                                Accept: 'application/json'
                            }
                        });
                        renderSearchItems(await res.json());
                    } catch (e) {}
                }, 160);
            }

            function pickSuggestion(item) {
                selectedSuggest = item;
                qs('inpSearch').value = item.name || item.display_name || '';
                qs('inpMrp').value = Number(item.sell_price || item.price || 0).toFixed(2);
                qs('inpExpire').value = item.expiry_date || '';
                qs('searchDropdown').classList.add('hidden');
                if (qs('autoQtyToggle').checked) {
                    qs('inpQty').value = 1;
                    addLine();
                } else setTimeout(() => qs('inpQty').select(), 0);
            }

            function clearEntry() {
                qs('inpSearch').value = '';
                qs('inpMrp').value = '';
                qs('inpQty').value = 1;
                qs('inpExpire').value = '';
                selectedSuggest = null;
                qs('inpSearch').focus();
            }

            function addLine() {
                const name = qs('inpSearch').value.trim();
                const price = Number(qs('inpMrp').value || selectedSuggest?.sell_price || selectedSuggest?.price || 0);
                const qty = Math.max(1, parseInt(qs('inpQty').value || 1));
                const exp = qs('inpExpire').value || null;
                if (!selectedSuggest?.id) return toast('Select product from suggestion first', 'warning');
                if (!name) return toast('Enter a product name', 'warning');
                if (price <= 0) return toast('Enter a valid price', 'warning');
                const key = `${selectedSuggest.id}|${price}|${exp || ''}`;
                const found = cart.find(x => x.key === key);
                if (found) {
                    found.qty += qty;
                    found.total = found.qty * found.price;
                } else cart.push({
                    key,
                    id: selectedSuggest.id,
                    name,
                    price,
                    qty,
                    exp,
                    stock: selectedSuggest?.stock ?? null,
                    total: price * qty
                });
                renderCart();
                updatePaidAuto();
                clearEntry();
            }

            function renderCart() {
                const tb = qs('tbodySale');
                tb.innerHTML = '';
                if (!cart.length) {
                    qs('emptyHint').classList.remove('hidden');
                    qs('lblItemsCount').innerText = '0 items';
                    recalcTotals();
                    return;
                }
                qs('emptyHint').classList.add('hidden');
                cart.forEach((it, idx) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML =
                        `<td class="px-2 py-2 text-center font-bold text-slate-600">${idx + 1}</td>
                         <td class="cart-product-cell px-3 py-2"><div class="font-bold text-slate-900 break-words">${escapeHtml(it.name)}</div><div class="mt-1 text-xs text-slate-500">${it.exp ? 'EXP: '+escapeHtml(it.exp) : 'No expiry'}${it.stock !== null ? ' · Stock: '+Number(it.stock) : ''}</div></td>
                         <td class="px-2 py-2"><input type="number" min="1" step="1" class="pos-input h-8 text-xs text-right inp-qty w-full" data-idx="${idx}" value="${it.qty}"></td>
                         <td class="px-2 py-2"><input type="number" min="0" step="0.01" class="pos-input h-8 text-xs text-right inp-price w-full" data-idx="${idx}" value="${Number(it.price).toFixed(2)}"></td>
                         <td class="cart-line-total px-3 py-2 text-right amount font-black text-slate-900">${money(it.total)}</td>
                         <td class="px-2 py-2 text-center"><button type="button" class="btn-del" data-idx="${idx}" title="Remove item" aria-label="Remove item"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg></button></td>`;
                    tb.appendChild(tr);
                });
                qs('lblItemsCount').innerText = `${cart.reduce((s, i) => s + Number(i.qty || 0), 0)} items`;
                recalcTotals();
            }

            function customerItems() {
                return Array.from(qs('customerDropdown').querySelectorAll('.cust-item'));
            }

            function setCustomerActive(i) {
                const items = customerItems();
                items.forEach(el => el.classList.remove('dd-active'));
                if (!items.length) {
                    customerDDIndex = -1;
                    return;
                }
                if (i < 0) i = items.length - 1;
                if (i >= items.length) i = 0;
                customerDDIndex = i;
                items[customerDDIndex].classList.add('dd-active');
                items[customerDDIndex].scrollIntoView({
                    block: 'nearest'
                });
            }

            function renderCustomerItems(list) {
                const box = qs('customerDropdown');
                box.innerHTML = '';
                if (!list || !list.length) {
                    box.classList.add('hidden');
                    return;
                }
                list.forEach(c => {
                    const div = document.createElement('div');
                    div.className = 'cust-item dd-item px-3 py-2 border-b border-slate-100 cursor-pointer';
                    div.innerHTML =
                        `<div class="font-bold text-slate-900">${escapeHtml(c.display_name || c.name || 'Customer')}</div><div class="text-xs text-slate-500">${escapeHtml(c.phone || 'No phone')} · Points: ${Number(c.point_balance || 0).toFixed(3)} · Value: ${money(c.point_value || 0)}</div>`;
                    div.onmouseenter = () => setCustomerActive(customerItems().indexOf(div));
                    div.onclick = () => pickCustomer(c);
                    box.appendChild(div);
                });
                box.classList.remove('hidden');
            }

            async function searchCustomers(q) {
                if (customerTimer) clearTimeout(customerTimer);
                if (lastCustomerAbort) lastCustomerAbort.abort();
                if (!q) {
                    qs('customerDropdown').classList.add('hidden');
                    qs('customerDropdown').innerHTML = '';
                    return;
                }
                customerTimer = setTimeout(async () => {
                    try {
                        lastCustomerAbort = new AbortController();
                        const res = await fetch(routes.customers + '?q=' + encodeURIComponent(q), {
                            signal: lastCustomerAbort.signal,
                            headers: {
                                Accept: 'application/json'
                            }
                        });
                        const data = await res.json();
                        renderCustomerItems(data.items || data || []);
                    } catch (e) {}
                }, 180);
            }

            function pickCustomer(c) {
                selectedCustomer = c;
                qs('selCustomer').value = c.id || '';
                qs('customerSearch').value = c.display_name || c.name || '';
                qs('customerName').innerText = c.display_name || c.name || 'Customer';
                qs('customerPhone').innerText = [c.phone, c.email].filter(Boolean).join(' · ') || 'No contact info';
                qs('customerPoints').innerText = Number(c.point_balance || 0).toFixed(3);
                qs('customerPointValue').innerText = money(c.point_value || 0);
                qs('customerDropdown').classList.add('hidden');
                qs('usePoints').disabled = false;
                qs('btnMaxPoint').disabled = !qs('usePoints').checked;
                qs('redeemPoints').disabled = !qs('usePoints').checked;
                recalcTotals();
            }

            function clearCustomer() {
                selectedCustomer = null;
                qs('selCustomer').value = '';
                qs('customerSearch').value = '';
                qs('customerName').innerText = 'Walk-in Customer';
                qs('customerPhone').innerText = 'No user selected';
                qs('customerPoints').innerText = '0';
                qs('customerPointValue').innerText = money(0);
                qs('usePoints').checked = false;
                qs('usePoints').disabled = false;
                qs('redeemPoints').value = 0;
                qs('redeemPoints').disabled = true;
                qs('btnMaxPoint').disabled = true;
                recalcTotals();
            }

            function baseTotals() {
                const subtotal = cart.reduce((s, i) => s + (Number(i.price) * Number(i.qty)), 0);
                const dVal = Math.max(0, parseFloat(qs('inpDiscount').value) || 0);
                const disc = qs('selDiscType').value === 'percent' ? subtotal * (dVal / 100) : Math.min(dVal, subtotal);
                const after = Math.max(0, subtotal - disc);
                const tax = onlineOrderId && onlineOrderTax !== null ? Number(onlineOrderTax || 0) : after * (TAX_RATE / 100);
                return {
                    subtotal,
                    disc,
                    tax,
                    gross: after + tax
                };
            }

            function pointUsage(grand) {
                if (!selectedCustomer || !qs('usePoints').checked) return {
                    points: 0,
                    value: 0
                };
                const available = Math.max(0, Number(selectedCustomer.point_balance || 0));
                const maxByGrand = Math.floor(Number(grand || 0) * POINT_RATE);
                const requested = Math.max(0, Math.floor(Number(qs('redeemPoints').value || 0)));
                const points = Math.min(requested, available, maxByGrand);
                return {
                    points,
                    value: +(points / POINT_RATE).toFixed(2)
                };
            }

            function maxRedeemablePoints() {
                const b = baseTotals();
                const rounded = roundBy(b.gross);
                const available = selectedCustomer ? Math.max(0, Number(selectedCustomer.point_balance || 0)) : 0;
                return Math.min(available, Math.floor(rounded * POINT_RATE));
            }

            function totals() {
                const b = baseTotals();
                const rounded = roundBy(b.gross);
                const roundOff = +(rounded - b.gross).toFixed(2);
                const p = pointUsage(rounded);
                const payable = Math.max(0, rounded - p.value);
                return {
                    subtotal: +b.subtotal.toFixed(2),
                    disc: +b.disc.toFixed(2),
                    tax: +b.tax.toFixed(2),
                    roundOff,
                    grand: +rounded.toFixed(2),
                    pointRedeemed: p.points,
                    pointDiscount: p.value,
                    payable: +payable.toFixed(2)
                };
            }

            function sumPaid() {
                return currentAccountType() === 'credit' ? 0 : Math.max(0, parseFloat(qs('inpPaid').value) || 0);
            }

            function recalcTotals() {
                const t = totals();
                qs('tSub').innerText = money(t.subtotal);
                qs('tDisc').innerText = '-' + money(t.disc);
                qs('tTax').innerText = money(t.tax);
                qs('tRound').innerText = (t.roundOff >= 0 ? '+' : '-') + money(Math.abs(t.roundOff));
                qs('tGrand').innerText = money(t.grand);
                qs('tPointDiscount').innerText = '-' + money(t.pointDiscount);
                qs('tPointDiscountMini').innerText = money(t.pointDiscount);
                qs('tPayable').innerText = money(t.payable);
                if (autoPaid && currentAccountType() !== 'credit') qs('inpPaid').value = t.payable.toFixed(2);
                else if (currentAccountType() === 'credit') qs('inpPaid').value = '';
                const paid = Math.min(sumPaid(), t.payable);
                const rawPaid = sumPaid();
                const change = rawPaid > t.payable ? rawPaid - t.payable : 0;
                const due = Math.max(0, t.payable - paid);
                qs('tPaid').innerText = money(paid);
                qs('tChange').innerText = money(change);
                qs('tDue').innerText = money(due);
                updatePaymentModal(t, paid, change, due);
            }

            function updatePaymentModal(t = null, paid = null, change = null, due = null) {
                if (!qs('payGrand')) return;
                t = t || totals();
                const rawPaid = sumPaid();
                paid = paid ?? Math.min(rawPaid, t.payable);
                change = change ?? (rawPaid > t.payable ? rawPaid - t.payable : 0);
                due = due ?? Math.max(0, t.payable - paid);

                qs('payGrand').innerText = money(t.grand);
                qs('payPointDiscount').innerText = '-' + money(t.pointDiscount);
                qs('payPayable').innerText = money(t.payable);
                qs('payPaid').innerText = money(paid);
                qs('payChange').innerText = money(change);
                qs('payDue').innerText = money(due);

                qs('payCustomerName').innerText = selectedCustomer?.display_name || selectedCustomer?.name ||
                    'Walk-in Customer';
                qs('payCustomerPhone').innerText = selectedCustomer ? [selectedCustomer.phone, selectedCustomer.email]
                    .filter(Boolean).join(' · ') || 'No contact info' : 'No user selected';
                qs('payCustomerPoints').innerText = Number(selectedCustomer?.point_balance || 0).toFixed(3);
                qs('payCustomerPointValue').innerText = money(selectedCustomer?.point_value || 0);
            }

            async function openPaymentModal() {
                if (!cart.length) return toast('Cart is empty', 'warning');
                if (!openSession) await checkRegister();
                if (!openSession) {
                    qs('registerPanel').scrollIntoView({behavior: 'smooth', block: 'start'});
                    return toast('Open Pharmacy POS register before payment', 'warning');
                }
                updatePaidAuto();
                updatePaymentModal();
                qs('paymentModal').classList.remove('hidden');
                setTimeout(() => qs('inpPaid')?.focus(), 80);
            }

            function refreshRegisterUi() {
                const isOpen = !!openSession;
                qs('registerTopStatus').innerText = isOpen ? `Open #${openSession.id}` : 'Closed';
                qs('registerBadge').innerText = isOpen ? 'Open' : 'Closed';
                qs('registerBadge').className = isOpen
                    ? 'px-2 py-1 rounded-full text-xs font-black bg-emerald-100 text-emerald-700'
                    : 'px-2 py-1 rounded-full text-xs font-black bg-slate-200 text-slate-600';
                qs('registerOpenControls').classList.toggle('hidden', isOpen);
                qs('registerActiveControls').classList.toggle('hidden', !isOpen);
                qs('registerSelect').disabled = isOpen;
                qs('registerSessionNo').innerText = isOpen ? `#${openSession.id}` : '-';
                if (isOpen && openSession.pos_register_id) {
                    qs('registerSelect').value = String(openSession.pos_register_id);
                }
            }

            async function checkRegister() {
                try {
                    const res = await fetch(routes.registerStatus, {
                        headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                        credentials: 'same-origin'
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.message || 'Could not check register');
                    openSession = data.session || null;
                } catch (e) {
                    openSession = null;
                }
                refreshRegisterUi();
                return openSession;
            }

            async function openRegister() {
                const registerId = Number(qs('registerSelect').value || 0);
                if (!registerId) return toast('Create or select an active POS register first', 'warning');
                const button = qs('btnOpenRegister');
                button.disabled = true;
                try {
                    const res = await fetch(routes.registerOpen, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json'},
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            pos_register_id: registerId,
                            opening_cash: Math.max(0, Number(qs('openingCash').value || 0))
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || data.ok === false) throw new Error(data.message || 'Could not open register');
                    openSession = data.session || null;
                    refreshRegisterUi();
                    toast(data.message || 'Pharmacy POS register opened', 'success');
                } catch (e) {
                    toast(e.message || 'Could not open register', 'danger');
                    await checkRegister();
                } finally {
                    button.disabled = false;
                }
            }

            async function closeRegister() {
                if (!openSession) return toast('No open register session', 'warning');
                const button = qs('btnConfirmCloseRegister');
                const reportTab = window.open('', '_blank');
                button.disabled = true;
                try {
                    const res = await fetch(routes.registerClose, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json'},
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            session_id: openSession.id,
                            closing_cash: Math.max(0, Number(qs('closingCash').value || 0)),
                            closing_note: qs('closingNote').value.trim() || null
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || data.ok === false) throw new Error(data.message || 'Could not close register');
                    openSession = null;
                    refreshRegisterUi();
                    toast(data.message || 'Register submitted', 'success');
                    if (reportTab) reportTab.location.href = data.report_url;
                    else window.open(data.report_url, '_blank');
                    window.location.assign("{{ route('store-panel.pos-register-flow.start') }}");
                } catch (e) {
                    if (reportTab) reportTab.close();
                    toast(e.message || 'Could not close register', 'danger');
                } finally {
                    button.disabled = false;
                }
            }

            async function loadRegisterClosePreview() {
                const box = qs('registerCloseSummary');
                box.className = 'rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm';
                box.textContent = 'Loading current collection…';
                try {
                    const res = await fetch(routes.registerPreview, {
                        headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                        credentials: 'same-origin'
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || data.ok === false) throw new Error(data.message || 'Could not load register collection');
                    const s = data.summary || {};
                    box.innerHTML = `<div class="grid grid-cols-2 gap-x-6 gap-y-2"><span>Transactions</span><b class="text-right">${s.transaction_count || 0}</b><span>Total Sales</span><b class="text-right">${money(s.sales_total)}</b><span class="text-base font-black text-teal-800">Total Collection</span><b class="text-right text-base text-teal-800">${money(s.collection_total)}</b><span>Cash Collection</span><b class="text-right">${money(s.cash_sales_total)}</b><span>Opening Cash</span><b class="text-right">${money(s.opening_cash)}</b><span>Expected Drawer Cash</span><b class="text-right">${money(s.expected_cash)}</b></div>`;
                    qs('closingCash').value = Number(s.expected_cash || 0).toFixed(2);
                } catch (error) {
                    box.className = 'rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700';
                    box.textContent = error.message;
                }
            }

            async function showOnlineOrders() {
                qs('onlineOrdersModal').classList.remove('hidden');
                qs('onlineOrderList').innerHTML = '<div class="text-center text-slate-500 py-8">Loading...</div>';
                try {
                    const res = await fetch(routes.onlineRecent, {
                        headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                        credentials: 'same-origin'
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || data.ok === false) throw new Error(data.message || 'Could not load online orders');
                    const items = data.items || [];
                    if (!items.length) {
                        qs('onlineOrderList').innerHTML = '<div class="text-center text-slate-500 py-8">No unconverted online orders for this pharmacy store.</div>';
                        return;
                    }
                    qs('onlineOrderList').innerHTML = `<div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr><th class="text-left">SL</th><th class="text-left">Order</th><th class="text-left">Customer</th><th class="text-left">Status</th><th class="text-left">Payment</th><th class="text-right">Amount</th><th class="text-right">Action</th></tr></thead><tbody>${items.map((o, i) => `<tr><td class="font-mono font-black">${i + 1}</td><td><b>#${o.id}</b><div class="text-xs text-slate-500">${escapeHtml(o.created_at || '')}</div></td><td><b>${escapeHtml(o.customer || 'Guest')}</b><div class="text-xs text-slate-500">${escapeHtml(o.phone || '')}</div></td><td>${escapeHtml(o.status || '')}</td><td>${escapeHtml(o.payment_status || '')}</td><td class="text-right font-black">${money(o.amount)}</td><td class="text-right"><button type="button" class="btn btn-success" data-load-online="${o.id}">Load to Cart</button></td></tr>`).join('')}</tbody></table></div>`;
                    qs('onlineOrderList').querySelectorAll('[data-load-online]').forEach(button => {
                        button.addEventListener('click', () => loadOnlineOrder(button.dataset.loadOnline));
                    });
                } catch (e) {
                    qs('onlineOrderList').innerHTML = `<div class="text-center text-red-600 py-8">${escapeHtml(e.message || 'Could not load online orders')}</div>`;
                }
            }

            function updatePaidAuto() {
                if (!autoPaid) {
                    recalcTotals();
                    return;
                }
                const t = totals();
                qs('inpPaid').value = currentAccountType() === 'credit' ? '' : t.payable.toFixed(2);
                recalcTotals();
            }

            async function processSale() {
                if (!cart.length) return toast('Cart is empty', 'warning');
                if (!openSession) await checkRegister();
                if (!openSession) return toast('Open Pharmacy POS register before completing the sale', 'warning');
                const t = totals();
                const paid = Math.min(sumPaid(), t.payable);
                const due = Math.max(0, t.payable - paid);
                const accId = qs('selAccount').value;
                const custId = qs('selCustomer').value || null;
                if (t.pointRedeemed > 0 && !custId) return toast('Select customer before using points', 'warning');
                if (((currentAccountType() === 'credit') || due > 0) && !custId) return toast(
                    'Select a customer for credit/due sale', 'warning');
                if (paid > 0 && !accId) return toast('Select payment account', 'warning');

                const payload = {
                    session_id: openSession.id,
                    online_order_id: onlineOrderId,
                    items: cart.map(i => ({
                        id: i.id,
                        quantity: i.qty,
                        name: i.name,
                        price: i.price,
                        expire: i.exp
                    })),
                    discount: Math.max(0, parseFloat(qs('inpDiscount').value) || 0),
                    tax: t.tax,
                    customer_id: custId,
                    delivery_man_id: qs('selDeliveryMan').value ? parseInt(qs('selDeliveryMan').value, 10) :
                        null,
                    paid_amount: paid,
                    account_id: paid > 0 && accId ? parseInt(accId, 10) : null,
                    point_redeemed: t.pointRedeemed,
                    point_discount_amount: t.pointDiscount,
                    reference: '',
                    note: ''
                };

                try {
                    const btn = qs('btnConfirmPayment');
                    const openBtn = qs('btnProcess');
                    btn.disabled = true;
                    openBtn.disabled = true;
                    btn.innerHTML = 'Saving…';
                    openBtn.innerHTML = 'Saving…';
                    const res = await fetch(routes.store, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!res.ok) throw data;
                    window.LAST_RECEIPT = {
                        saleId: data.sale_id || data.id,
                        items: [...cart],
                        totals: t,
                        paid,
                        due,
                        change: Math.max(0, paid - t.payable),
                        printUrl: data.print_url || null
                    };
                    toast(data.message || 'Sale completed', 'success');
                    if (data.print_url) window.open(data.print_url, '_blank');
                    if (selectedCustomer && data.point_balance !== undefined) {
                        selectedCustomer.point_balance = Number(data.point_balance || 0);
                        selectedCustomer.point_value = selectedCustomer.point_balance / POINT_RATE;
                        pickCustomer(selectedCustomer);
                    }
                    cart = [];
                    onlineOrderId = null;
                    onlineOrderTax = null;
                    qs('activeOnlineOrderBox').innerHTML = 'No online order loaded.';
                    renderCart();
                    qs('inpDiscount').value = '';
                    qs('inpPaid').value = '';
                    qs('redeemPoints').value = 0;
                    qs('usePoints').checked = false;
                    qs('redeemPoints').disabled = true;
                    qs('btnMaxPoint').disabled = true;
                    autoPaid = true;
                    recalcTotals();
                    qs('paymentModal').classList.add('hidden');
                    btn.disabled = false;
                    openBtn.disabled = false;
                    btn.innerHTML = '✓ Confirm & Save';
                    openBtn.innerHTML = '💳 Payment (F9)';
                } catch (e) {
                    toast(e.message || Object.values(e.errors || {})?.[0]?.[0] || 'Save failed', 'danger');
                    qs('btnConfirmPayment').disabled = false;
                    qs('btnConfirmPayment').innerHTML = '✓ Confirm & Save';
                    qs('btnProcess').disabled = false;
                    qs('btnProcess').innerHTML = '💳 Payment (F9)';
                }
            }

            async function holdCurrent() {
                if (!cart.length) return toast('Nothing to hold', 'warning');
                try {
                    const res = await fetch(routes.hold, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            customer_id: qs('selCustomer').value || null,
                            cart: cart,
                            grand_total: totals().grand,
                            note: ''
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw data;
                    toast(data.message || 'Held current sale', 'success');
                    cart = [];
                    renderCart();
                    refreshHoldsMenu();
                } catch (e) {
                    toast(e.message || 'Hold failed', 'danger');
                }
            }

            async function refreshHoldsMenu() {
                const menu = qs('holdsMenu');
                menu.innerHTML = '<div class="text-slate-500 text-xs px-2 py-2">Loading...</div>';
                try {
                    const res = await fetch(routes.holds, {
                        headers: {
                            Accept: 'application/json'
                        }
                    });
                    const data = await res.json();
                    const list = data.items || [];
                    if (!list.length) {
                        menu.innerHTML = '<div class="text-slate-500 text-xs px-2 py-2">No holds</div>';
                        return;
                    }
                    menu.innerHTML = '';
                    list.forEach(h => {
                        const d = document.createElement('div');
                        d.className =
                            'flex items-center justify-between border-b border-slate-100 py-2 gap-2';
                        d.innerHTML =
                            `<div class="text-xs"><div class="font-bold">${escapeHtml(h.hold_no || 'Hold')}</div><div class="text-slate-500">${new Date(h.created_at).toLocaleString()} · ${money(h.grand_total || 0)}</div></div><div class="flex gap-1"><button class="btn btn-outline h-8 text-xs btn-resume" data-id="${h.id}">Resume</button><button class="btn btn-danger-outline h-8 text-xs btn-delhold" data-id="${h.id}">×</button></div>`;
                        menu.appendChild(d);
                    });
                } catch (e) {
                    menu.innerHTML = '<div class="text-red-600 text-xs px-2 py-2">Failed to load holds</div>';
                }
            }

            async function resumeHold(id) {
                try {
                    const res = await fetch(`${routes.resumeHoldBase}/${id}/resume`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (!res.ok) throw data;
                    cart = (data.cart || []).map(i => ({
                        key: i.key || `${i.id}|${i.price}|${i.exp || i.expiry || ''}`,
                        id: i.id,
                        name: i.name,
                        price: Number(i.price || i.sell_price || 0),
                        qty: Number(i.qty || i.quantity || 1),
                        exp: i.exp || i.expiry || null,
                        stock: i.stock ?? null,
                        total: Number(i.price || i.sell_price || 0) * Number(i.qty || i.quantity || 1)
                    }));
                    renderCart();
                    qs('holdsMenu').classList.add('hidden');
                    toast('Hold resumed', 'success');
                } catch (e) {
                    toast(e.message || 'Resume failed', 'danger');
                }
            }

            async function deleteHold(id) {
                try {
                    const res = await fetch(`${routes.resumeHoldBase}/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (!res.ok) throw data;
                    toast(data.message || 'Hold deleted', 'success');
                    refreshHoldsMenu();
                } catch (e) {
                    toast(e.message || 'Delete failed', 'danger');
                }
            }

            qs('inpSearch').addEventListener('input', e => {
                selectedSuggest = null;
                ddIndex = -1;
                searchSuggest(e.target.value.trim());
            });
            qs('inpSearch').addEventListener('keydown', e => {
                const visible = !qs('searchDropdown').classList.contains('hidden'),
                    has = ddItems().length > 0;
                if ((e.key === 'ArrowDown' || e.key === 'Down') && visible && has) {
                    e.preventDefault();
                    setActive(ddIndex + 1);
                    return;
                }
                if ((e.key === 'ArrowUp' || e.key === 'Up') && visible && has) {
                    e.preventDefault();
                    setActive(ddIndex - 1);
                    return;
                }
                if (e.key === 'Escape' && visible) {
                    e.preventDefault();
                    qs('searchDropdown').classList.add('hidden');
                    qs('searchDropdown').innerHTML = '';
                    ddIndex = -1;
                    return;
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (visible && has && ddIndex >= 0) ddItems()[ddIndex].click();
                    else addLine();
                }
            });
            qs('inpSearch').addEventListener('blur', () => setTimeout(() => {
                qs('searchDropdown').classList.add('hidden');
                qs('searchDropdown').innerHTML = '';
                ddIndex = -1;
            }, 140));
            qs('btnAdd').onclick = addLine;

            qs('customerSearch').addEventListener('input', e => {
                customerDDIndex = -1;
                searchCustomers(e.target.value.trim());
            });
            qs('customerSearch').addEventListener('keydown', e => {
                const visible = !qs('customerDropdown').classList.contains('hidden'),
                    has = customerItems().length > 0;
                if ((e.key === 'ArrowDown' || e.key === 'Down') && visible && has) {
                    e.preventDefault();
                    setCustomerActive(customerDDIndex + 1);
                    return;
                }
                if ((e.key === 'ArrowUp' || e.key === 'Up') && visible && has) {
                    e.preventDefault();
                    setCustomerActive(customerDDIndex - 1);
                    return;
                }
                if (e.key === 'Enter' && visible && has && customerDDIndex >= 0) {
                    e.preventDefault();
                    customerItems()[customerDDIndex].click();
                }
                if (e.key === 'Escape') {
                    qs('customerDropdown').classList.add('hidden');
                }
            });
            qs('customerSearch').addEventListener('blur', () => setTimeout(() => qs('customerDropdown').classList.add(
                'hidden'), 150));
            qs('btnClearCustomer').onclick = clearCustomer;

            qs('usePoints').addEventListener('change', () => {
                if (qs('usePoints').checked && !selectedCustomer) {
                    qs('usePoints').checked = false;
                    return toast('Select customer first', 'warning');
                }
                qs('redeemPoints').disabled = !qs('usePoints').checked;
                qs('btnMaxPoint').disabled = !qs('usePoints').checked;
                if (qs('usePoints').checked) qs('redeemPoints').value = maxRedeemablePoints();
                else qs('redeemPoints').value = 0;
                updatePaidAuto();
            });
            qs('redeemPoints').addEventListener('input', updatePaidAuto);
            qs('btnMaxPoint').onclick = () => {
                qs('redeemPoints').value = maxRedeemablePoints();
                updatePaidAuto();
            };

            document.addEventListener('input', e => {
                if (e.target.classList.contains('inp-price') || e.target.classList.contains('inp-qty')) {
                    const i = Number(e.target.dataset.idx);
                    if (e.target.classList.contains('inp-price')) cart[i].price = Math.max(0, parseFloat(e
                        .target.value) || 0);
                    if (e.target.classList.contains('inp-qty')) cart[i].qty = Math.max(1, parseInt(e.target
                        .value) || 1);
                    cart[i].total = cart[i].price * cart[i].qty;
                    const row = e.target.closest('tr');
                    const lineTotal = row?.querySelector('.cart-line-total');
                    if (lineTotal) lineTotal.innerText = money(cart[i].total);
                    qs('lblItemsCount').innerText = `${cart.reduce((sum, item) => sum + Number(item.qty || 0), 0)} items`;
                    updatePaidAuto();
                }
            });

            document.addEventListener('click', e => {
                if (e.target.closest('.btn-del')) {
                    cart.splice(Number(e.target.closest('.btn-del').dataset.idx), 1);
                    renderCart();
                    updatePaidAuto();
                }
                if (e.target.closest('.btn-resume')) resumeHold(e.target.closest('.btn-resume').dataset.id);
                if (e.target.closest('.btn-delhold')) deleteHold(e.target.closest('.btn-delhold').dataset.id);
                const close = e.target.closest('[data-close-modal]');
                if (close) qs(close.dataset.closeModal).classList.add('hidden');
            });

            ['inpDiscount', 'selDiscType'].forEach(id => qs(id).addEventListener(id === 'selDiscType' ? 'change' :
                'input', () => {
                    recalcTotals();
                    updatePaidAuto();
                }));
            qs('inpPaid').oninput = function() {
                autoPaid = (this.value === '' || this.value === null);
                recalcTotals();
            };
            qs('accountSearch').oninput = function() {
                const q = this.value.trim().toLowerCase();
                Array.from(qs('selAccount').options).forEach((opt, index) => {
                    if (index === 0 && !opt.value) return;
                    opt.hidden = q !== '' && !opt.textContent.toLowerCase().includes(q);
                });
            };
            qs('selAccount').onchange = () => {
                if (currentAccountType() === 'credit') {
                    qs('inpPaid').value = '';
                    autoPaid = true;
                }
                recalcTotals();
            };
            qs('btnReload').onclick = () => location.reload();
            qs('btnRegisterPanel').onclick = () => qs('registerPanel').scrollIntoView({behavior: 'smooth', block: 'start'});
            qs('btnOpenRegister').onclick = openRegister;
            qs('btnCloseRegister').onclick = () => {
                qs('closingCash').value = '0';
                qs('closingNote').value = '';
                qs('registerCloseModal').classList.remove('hidden');
                loadRegisterClosePreview();
            };
            qs('btnConfirmCloseRegister').onclick = closeRegister;
            qs('btnOnlineOrders').onclick = showOnlineOrders;
            qs('btnKiosk').onclick = () => {
                if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
                else document.exitFullscreen?.();
            };
            qs('btnHoldsDD').onclick = () => {
                qs('holdsMenu').classList.toggle('hidden');
                if (!qs('holdsMenu').classList.contains('hidden')) refreshHoldsMenu();
            };
            qs('btnHold').onclick = holdCurrent;
            qs('btnProcess').onclick = openPaymentModal;
            qs('btnConfirmPayment').onclick = processSale;
            qs('btnExactPay').onclick = () => {
                qs('inpPaid').value = totals().payable.toFixed(2);
                autoPaid = false;
                recalcTotals();
            };
            qs('btnClearPay').onclick = () => {
                qs('inpPaid').value = '';
                autoPaid = false;
                recalcTotals();
            };
            qs('btnClear').onclick = () => {
                cart = [];
                onlineOrderId = null;
                onlineOrderTax = null;
                qs('activeOnlineOrderBox').innerHTML = 'No online order loaded.';
                renderCart();
                qs('inpDiscount').value = '';
                qs('inpPaid').value = '';
                qs('redeemPoints').value = 0;
                qs('usePoints').checked = false;
                qs('redeemPoints').disabled = true;
                qs('btnMaxPoint').disabled = true;
                autoPaid = true;
                recalcTotals();
            };
            qs('btnPrintLast').onclick = () => {
                if (window.LAST_RECEIPT?.printUrl) window.open(window.LAST_RECEIPT.printUrl, '_blank');
                else toast('No last receipt found', 'warning');
            };
            qs('btnCalcOpen').onclick = () => qs('calcModal').classList.remove('hidden');
            qs('btnBarcode').onclick = () => {
                qs('barcodeModal').classList.remove('hidden');
                toast('Barcode modal ready', 'info');
            };
            qs('btnVoice').onclick = () => toast('Voice button ready for integration', 'info');
            qs('btnImage').onclick = () => toast('Image button ready for integration', 'info');

            qsa('.calc-key').forEach(b => b.onclick = () => {
                let v = qs('calcDisplay').value;
                if (v === '0') v = '';
                qs('calcDisplay').value = v + b.innerText;
            });
            qsa('.calc-op').forEach(b => b.onclick = () => {
                let v = qs('calcDisplay').value;
                if (b.innerText === 'C') qs('calcDisplay').value = '0';
                else if (b.innerText === '←') qs('calcDisplay').value = v.length > 1 ? v.slice(0, -1) : '0';
                else if (b.innerText === '.' && !v.includes('.')) qs('calcDisplay').value = v + '.';
            });
            qs('calcGrand').onclick = () => qs('calcDisplay').value = (totals().payable || 0).toFixed(2);
            qs('calcApply').onclick = qs('calcToPaid').onclick = () => {
                qs('inpPaid').value = qs('calcDisplay').value;
                autoPaid = false;
                recalcTotals();
            };
            qs('calcToDisc').onclick = () => {
                qs('inpDiscount').value = qs('calcDisplay').value;
                qs('selDiscType').value = 'fixed';
                recalcTotals();
            };

            async function loadOnlineOrder(id) {
                if (!id) return;
                try {
                    const res = await fetch(routes.onlineDataBase + '/' + encodeURIComponent(id) + '/pos-data', {
                        headers: {Accept:'application/json','X-Requested-With':'XMLHttpRequest'},
                        credentials: 'same-origin'
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok || !data.order) throw new Error(data.message || 'Could not load online order');
                    const o = data.order;
                    onlineOrderId = Number(o.id);
                    onlineOrderTax = Number(o.vat || 0);
                    cart = (o.cart || []).map(item => ({
                        key: `${item.product_id || item.id}|${Number(item.price || item.unit_price || 0)}|${item.expiry_date || ''}`,
                        id: item.product_id || item.id,
                        name: item.name || item.product_name,
                        price: Number(item.price || item.unit_price || 0),
                        qty: Math.max(1, Number(item.qty || item.quantity || 1)),
                        exp: item.expiry_date || null,
                        stock: item.stock ?? null,
                        total: Number(item.price || item.unit_price || 0) * Math.max(1, Number(item.qty || item.quantity || 1))
                    }));
                    qs('inpDiscount').value = Number(o.discount || 0).toFixed(2);
                    qs('selDiscType').value = 'fixed';
                    if (o.customer) pickCustomer(o.customer); else clearCustomer();
                    qs('inpPaid').value = Number(o.prepaid_amount || 0).toFixed(2);
                    autoPaid = false;
                    qs('activeOnlineOrderBox').innerHTML = `<b class="text-slate-800">Order #${escapeHtml(o.id)}</b><br>${escapeHtml(o.status || '')} · ${escapeHtml(o.payment_status || '')} · Total ${money(o.order_amount || 0)}`;
                    renderCart();
                    recalcTotals();
                    qs('onlineOrdersModal').classList.add('hidden');
                    toast('Online order #' + o.id + ' loaded into Pharmacy POS', 'success');
                } catch (e) {
                    toast(e.message || 'Failed to load online order', 'danger');
                }
            }

            window.addEventListener('keydown', e => {
                if (e.key === 'F2') {
                    e.preventDefault();
                    qs('inpSearch').focus();
                    qs('inpSearch').select();
                }
                if (e.key === 'F3') {
                    e.preventDefault();
                    qs('btnBarcode').click();
                }
                if (e.key === 'F4') {
                    e.preventDefault();
                    qs('inpQty').focus();
                    qs('inpQty').select();
                }
                if (e.key === 'F7') {
                    e.preventDefault();
                    qs('inpDiscount').focus();
                    qs('inpDiscount').select();
                }
                if (e.key === 'F8') {
                    e.preventDefault();
                    openPaymentModal();
                }
                if (e.key === 'F9') {
                    e.preventDefault();
                    openPaymentModal();
                }
                if (e.key === 'F10') {
                    e.preventDefault();
                    holdCurrent();
                }
                if (e.key === 'Escape') {
                    qs('searchDropdown').classList.add('hidden');
                    qs('customerDropdown').classList.add('hidden');
                    qs('calcModal').classList.add('hidden');
                    qs('paymentModal').classList.add('hidden');
                    qs('barcodeModal').classList.add('hidden');
                }
            });

            renderCart();
            refreshRegisterUi();
            checkRegister();
            if (INITIAL_ONLINE_ORDER_ID > 0) loadOnlineOrder(INITIAL_ONLINE_ORDER_ID);
        })();
    </script>

    @include('store-panel::layouts.partials.footer')
</body>

</html>
