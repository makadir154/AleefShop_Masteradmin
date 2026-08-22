{{-- resources/views/pharmacy/pos.blade.php --}}
<!doctype html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pharmacy POS – Quick Sale (Kiosk)</title>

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
        body {
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Inter, Arial;
            font-synthesis-weight: none
        }

        .scroll-slim::-webkit-scrollbar {
            width: 8px;
            height: 8px
        }

        .scroll-slim::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px
        }

        .kbd {
            border: 1px solid #e5e7eb;
            border-bottom-width: 2px;
            padding: .12rem .35rem;
            border-radius: .5rem;
            background: #fff;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .75rem;
            color: #0f172a
        }

        .amount {
            font-variant-numeric: tabular-nums
        }

        .pos-input {
            height: 40px;
            border: 1px solid #dbe2ea;
            border-radius: 12px;
            padding: 0 12px;
            outline: none;
            background: #fff;
            font-size: 13px;
            font-weight: 600
        }

        .pos-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-ring)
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
            border: 1px solid transparent
        }

        .btn-dark {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #fff
        }

        .btn-dark:hover {
            background: var(--primary-hover);
            color: #fff
        }

        .btn-success {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary)
        }

        .btn-success:hover {
            background: var(--primary-hover)
        }

        .btn-primary {
            background: var(--primary-soft);
            color: #fff;
            border-color: var(--primary-soft)
        }

        .btn-primary:hover {
            background: var(--primary-hover)
        }

        .btn-outline {
            background: #fff;
            color: #334155;
            border-color: #dbe2ea
        }

        .btn-outline:hover {
            background: #f8fafc
        }

        .btn-danger-outline {
            background: #fff;
            color: #dc2626;
            border-color: #fecaca
        }

        .btn-danger-outline:hover {
            background: #fef2f2
        }

        .toast {
            min-width: 280px;
            border-radius: 14px;
            padding: 12px 14px;
            box-shadow: 0 15px 40px rgba(15, 23, 42, .18);
            font-size: 13px;
            font-weight: 700;
            color: #fff
        }

        .modal-backdrop {
            background: rgba(15, 23, 42, .58)
        }

        @media print {
            .no-print {
                display: none !important
            }
        }
    </style>
</head>

<body class="h-full overflow-hidden bg-[#eef2f7] text-slate-900">

    <div
        class="h-14 bg-gradient-to-b from-slate-900 to-sky-900 text-slate-200 flex items-center px-3 border-b border-slate-950 select-none">
        <div class="flex items-center gap-3 mr-auto">
            <div class="font-black tracking-wide">Pharmacy POS</div>
            <div class="hidden md:block text-xs opacity-70">Quick Sale · <span id="currentTime">—</span></div>
            <span class="ml-2 text-sm">Cashier: {{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'Admin' }}</span>
        </div>
        <div class="flex items-center gap-2">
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

    <div class="h-[calc(100%-56px)] grid grid-cols-1 xl:grid-cols-[1fr_360px] gap-3 p-3 min-h-0">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-lg shadow-slate-900/5 flex flex-col min-h-0">
            <div class="p-3 pb-0">
                <div class="relative">
                    <div class="grid grid-cols-12 gap-2 items-end">
                        <div class="col-span-12 lg:col-span-5">
                            <label class="block mb-1 text-sm font-semibold text-slate-700">Search product / barcode
                                <span class="text-slate-500 text-xs font-normal">(Enter to add)</span></label>
                            <div class="flex"><span
                                    class="h-10 w-11 rounded-l-xl border border-r-0 border-slate-300 bg-slate-50 flex items-center justify-center text-slate-500">🔍</span><input
                                    id="inpSearch" class="pos-input rounded-l-none w-full"
                                    placeholder="Type name / scan barcode" autocomplete="off" autofocus></div>
                            <div id="searchDropdown"
                                class="hidden absolute z-[2000] left-0 right-0 top-[72px] bg-white border border-slate-200 rounded-xl mt-1 max-h-[280px] overflow-auto shadow-2xl scroll-slim">
                            </div>
                        </div>
                        <div class="col-span-6 lg:col-span-2"><label
                                class="block mb-1 text-sm font-semibold text-slate-700">MRP</label><input id="inpMrp"
                                type="number" min="0" step="0.01" class="pos-input w-full"
                                placeholder="0.00"></div>
                        <div class="col-span-6 lg:col-span-2"><label
                                class="block mb-1 text-sm font-semibold text-slate-700">Qty</label><input id="inpQty"
                                type="number" min="1" step="1" value="1" class="pos-input w-full">
                        </div>
                        <div class="col-span-6 lg:col-span-2"><label
                                class="block mb-1 text-sm font-semibold text-slate-700">Expire</label><input
                                id="inpExpire" type="date" class="pos-input w-full"></div>
                        <div class="col-span-6 lg:col-span-1"><button id="btnAdd"
                                class="btn btn-success w-full h-10">＋ Add</button></div>
                    </div>
                    <div class="border-t border-dashed border-slate-200 mt-3 pt-2 flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" id="voiceToggle"
                                class="accent-green-600"> Voice</label>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" id="imageToggle"
                                class="accent-green-600"> Image</label>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" id="autoQtyToggle"
                                class="accent-green-600" checked> Auto-qty 1</label>
                        <div class="ml-auto flex gap-2"><button class="btn btn-outline" id="btnVoice"
                                title="Voice">🎙</button><button class="btn btn-outline" id="btnImage"
                                title="Image">🖼</button><button class="btn btn-primary" id="btnBarcode"
                                title="Barcode (F3)">▦ Scan</button></div>
                    </div>
                </div>
            </div>
            <div class="p-2 pt-2 overflow-auto min-h-0 flex-1 scroll-slim">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50">
                        <tr class="border-b border-slate-200 text-slate-700">
                            <th class="w-[34px] px-2 py-3"></th>
                            <th class="text-left px-2 py-3 font-black">Product</th>
                            <th class="text-right px-2 py-3 font-black w-[120px]">Expire</th>
                            <th class="text-right px-2 py-3 font-black w-[110px]">Price</th>
                            <th class="text-right px-2 py-3 font-black w-[110px]">Qty</th>
                            <th class="text-right px-2 py-3 font-black w-[120px]">Line Total</th>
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
            <div class="flex items-center justify-between mb-2">
                <h6 class="font-black text-sm">👤 Customer</h6>
                <div class="flex gap-1"><button class="btn btn-outline h-8 px-2" id="btnReloadCustomers"
                        title="Reload">↻</button><button class="btn btn-outline h-8 px-2 text-blue-700"
                        id="btnAddCustomer" title="Add customer">＋</button></div>
            </div>
            <select id="selCustomer" class="pos-input w-full h-9 mb-2 text-sm">
                <option value="">Walk-in Customer</option>
                @isset($customers) @foreach ($customers as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' — ' . $c->phone : '' }}
                    </option>
                @endforeach @endisset
            </select>
            <div id="addCustomerRow" class="hidden grid grid-cols-12 gap-2 items-end mb-2">
                <div class="col-span-6"><input id="newCustName" class="pos-input h-9 text-sm w-full"
                        placeholder="Customer name"></div>
                <div class="col-span-4"><input id="newCustPhone" class="pos-input h-9 text-sm w-full"
                        placeholder="Phone"></div>
                <div class="col-span-2"><button id="btnSaveCustomer"
                        class="btn btn-success h-9 w-full px-0">✓</button></div>
            </div>
            <div class="grid grid-cols-12 gap-2 mt-2">
                <div class="col-span-7"><label class="block mb-1 text-sm font-semibold text-slate-700">Discount <span
                            class="text-slate-500 text-xs">(F7)</span></label><input id="inpDiscount" type="number"
                        min="0" step="0.01" class="pos-input w-full" placeholder="0.00"></div>
                <div class="col-span-5"><label
                        class="block mb-1 text-sm font-semibold text-slate-700">Type</label><select id="selDiscType"
                        class="pos-input w-full">
                        <option value="percent">%</option>
                        <option value="fixed">Fixed</option>
                    </select></div>
            </div>
            <div class="mt-3">
                <div class="flex items-center justify-between">
                    <div
                        class="inline-flex items-center gap-2 rounded-full bg-blue-50 border border-blue-100 text-blue-700 px-3 py-1 text-xs font-bold">
                        🧾 Summary</div><span id="lblItemsCount" class="text-slate-500 text-xs">0 items</span>
                </div>
                <div class="mt-2 space-y-1">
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
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Paid <span
                                class="text-xs">(F8)</span></span><span id="tPaid"
                            class="amount font-bold">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Change</span><span
                            id="tChange" class="amount font-bold">@storeCurrency()0.00</span></div>
                    <div class="flex justify-between gap-3 text-sm"><span>Due</span><span id="tDue"
                            class="amount font-bold text-red-600">@storeCurrency()0.00</span></div>
                </div>
            </div>
            <div class="mt-3">
                <div class="flex items-center justify-between mb-2">
                    <h6 class="font-black text-sm">Payment</h6>
                    <div class="text-slate-500 text-xs">⚡ Paid auto-fills to Grand</div>
                </div>
                <div class="grid grid-cols-12 gap-2 items-end">
                    <div class="col-span-7"><label
                            class="block mb-1 text-sm font-semibold text-slate-700">Account</label><select
                            id="selAccount" class="pos-input w-full h-9 text-sm">
                            @if (isset($accounts) && $accounts->count())
                                @foreach ($accounts as $a)
                                    <option value="{{ $a->id }}" data-type="{{ $a->type ?? 'cash' }}">
                                        {{ $a->name }} — {{ ucfirst($a->type ?? 'cash') }}</option>
                            @endforeach @else<option value="">Loading…</option>
                            @endif
                        </select></div>
                    <div class="col-span-5"><label
                            class="block mb-1 text-sm font-semibold text-slate-700">Paid</label>
                        <div class="flex"><span
                                class="h-9 w-9 rounded-l-lg border border-r-0 border-slate-300 bg-slate-50 flex items-center justify-center text-sm">{{ $pos['sales']['currency_symbol'] ?? \App\StorePanel\Helpers\storeConfigHelper::currencySymbol() }}</span><input
                                id="inpPaid" type="number" min="0" step="0.01"
                                class="pos-input rounded-l-none h-9 w-full" placeholder="0.00"></div>
                    </div>
                </div>
            </div>
            <div class="mt-3 grid gap-2">
                <div class="flex gap-2"><button class="btn btn-outline w-full" id="btnCalcOpen">🧮
                        Calculator</button><button id="btnHold" class="btn btn-outline w-full">📥 Hold
                        (F10)</button></div><button id="btnProcess" class="btn btn-success h-12 text-base w-full">✓
                    Process & Save (F9)</button>
                <div class="flex gap-2"><button id="btnPrintLast" class="btn btn-outline w-full text-blue-700">🖨
                        Print Last</button><button id="btnClear" class="btn btn-danger-outline w-full">🗑
                        Clear</button></div>
            </div>
        </div>
    </div>

    <div
        class="fixed left-3 bottom-2 z-[1050] flex gap-2 items-center bg-slate-900/10 border border-slate-200 rounded-xl px-2 py-1.5 backdrop-blur overflow-x-auto max-w-[65vw] scroll-slim no-print">
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">F2</span> Search</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">F3</span> Barcode</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">F4</span> Qty</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">F7</span> Discount</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">F8</span> Paid</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">F9</span> Process</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">F10</span> Hold</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">Ctrl+N</span> New</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">Ctrl+P</span> Print</div>
        <div class="bg-sky-950 text-slate-200 border border-slate-900 rounded-lg px-2 py-1 text-xs flex-none"><span
                class="kbd">Esc</span> Close</div>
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
            <div class="p-4 bg-slate-900 text-white flex items-center justify-between">
                <h5 class="font-black">▦ Barcode Scanner</h5><button class="font-black"
                    data-close-modal="barcodeModal">✕</button>
            </div><video id="barcodeVideo" class="w-full h-[300px] object-cover" playsinline autoplay muted></video>
            <div class="p-3 border-t flex justify-end gap-2"><button class="btn btn-outline" id="flipCamBtn">↻
                    Flip</button><button class="btn btn-danger-outline" data-close-modal="barcodeModal">Close</button>
            </div>
        </div>
    </div>
    <div id="toastContainer" class="fixed top-4 right-4 z-[99999] grid gap-2"></div>

    <script>
        (function() {
            const CSRF = document.querySelector('meta[name="csrf-token"]').content,
                currencySymbol = '{{ $pos['sales']['currency_symbol'] ?? \App\StorePanel\Helpers\storeConfigHelper::currencySymbol() }}',
                TAX_RATE = Number('{{ $pos['sales']['tax_rate'] ?? 0 }}' || 0),
                ROUND_TO = Number('{{ $pos['sales']['round_to'] ?? 1 }}' || 1),
                ROUND_MODE = '{{ $pos['sales']['round_mode'] ?? 'nearest' }}';
            const routes = {
                suggest: "{{ route('store-panel.pharmacy.suggest') }}",
                store: "{{ route('store-panel.pharmacy.store') }}",
                hold: "{{ route('store-panel.pharmacy.hold') }}",
                holds: "{{ route('store-panel.pharmacy.holds') }}",
                resumeHoldBase: "{{ url('/store-erp/pharmacy/hold') }}"
            };
            let cart = [],
                selectedSuggest = null,
                autoPaid = true,
                ddIndex = -1,
                suggestTimer = null,
                lastSuggestAbort = null,
                barcodeRunning = false,
                videoInputDevices = [],
                currentCamIndex = 0,
                codeReader = null;
            const qs = id => document.getElementById(id),
                qsa = s => Array.from(document.querySelectorAll(s)),
                money = x => currencySymbol + Number(x || 0).toFixed(2);
            qs('lblTaxRate').innerText = TAX_RATE;

            function toast(m, t = 'info') {
                const cls = {
                        success: 'bg-green-600',
                        danger: 'bg-red-600',
                        warning: 'bg-amber-500',
                        info: 'bg-sky-600'
                    } [t] || 'bg-sky-600',
                    d = document.createElement('div');
                d.className = `toast ${cls}`;
                d.innerHTML =
                    `<div class="flex items-center justify-between gap-3"><span>${escapeHtml(m)}</span><button class="font-black opacity-80 hover:opacity-100">✕</button></div>`;
                d.querySelector('button').onclick = () => d.remove();
                qs('toastContainer').appendChild(d);
                setTimeout(() => d.remove(), 2800)
            }

            function escapeHtml(s) {
                return String(s || '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [m]))
            }

            function tick() {
                qs('currentTime').innerText = new Date().toLocaleString()
            }
            tick();
            setInterval(tick, 1000);

            function roundBy(v, step = ROUND_TO, mode = ROUND_MODE) {
                if (!step || step <= 0) return v;
                const f = v / step;
                let r = Math.round(f);
                if (mode === 'up') r = Math.ceil(f);
                if (mode === 'down') r = Math.floor(f);
                return r * step
            }

            function methodFromAccountType(type) {
                switch ((type || '').toLowerCase()) {
                    case 'cash':
                        return 'cash';
                    case 'bank':
                        return 'card';
                    case 'credit':
                        return 'credit';
                    default:
                        return 'other'
                }
            }

            function currentAccountType() {
                return String(qs('selAccount').selectedOptions[0]?.dataset?.type || 'cash').toLowerCase()
            }

            function ddItems() {
                return Array.from(qs('searchDropdown').querySelectorAll('.dd-item'))
            }

            function setActive(i) {
                const items = ddItems();
                items.forEach(el => el.classList.remove('bg-blue-50'));
                if (!items.length) {
                    ddIndex = -1;
                    return
                }
                if (i < 0) i = items.length - 1;
                if (i >= items.length) i = 0;
                ddIndex = i;
                items[ddIndex].classList.add('bg-blue-50');
                items[ddIndex].scrollIntoView({
                    block: 'nearest'
                })
            }

            function renderSearchItems(list) {
                const box = qs('searchDropdown');
                box.innerHTML = '';
                if (!list || !list.length) {
                    box.classList.add('hidden');
                    return
                }
                list.slice(0, 12).forEach(item => {
                    const div = document.createElement('div');
                    div.className =
                        'dd-item px-3 py-2 border-b border-slate-100 cursor-pointer hover:bg-blue-50';
                    div.innerHTML =
                        `<div class="font-bold text-slate-900 break-words">${escapeHtml(item.display_name||item.name||'—')}</div><div class="text-xs text-slate-500">${item.barcode?'#'+escapeHtml(item.barcode):'—'} · Stock: ${item.stock??0} · ${money(item.sell_price??item.price??0)}</div><div class="text-[11px] text-slate-400">${item.category?escapeHtml(item.category)+' · ':''}${item.brand?escapeHtml(item.brand)+' · ':''}${item.batch_no?'Batch: '+escapeHtml(item.batch_no):''}</div>`;
                    div.onmouseenter = () => setActive(ddItems().indexOf(div));
                    div.onclick = () => pickSuggestion(item);
                    box.appendChild(div)
                });
                box.classList.remove('hidden')
            }
            async function searchSuggest(q) {
                if (suggestTimer) clearTimeout(suggestTimer);
                if (lastSuggestAbort) lastSuggestAbort.abort();
                if (!q) {
                    qs('searchDropdown').classList.add('hidden');
                    qs('searchDropdown').innerHTML = '';
                    return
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
                        renderSearchItems(await res.json())
                    } catch (e) {}
                }, 160)
            }

            function pickSuggestion(item) {
                selectedSuggest = item;
                qs('inpSearch').value = item.name || item.display_name || '';
                qs('inpMrp').value = Number(item.sell_price || item.price || 0).toFixed(2);
                qs('inpExpire').value = item.expiry_date || '';
                qs('searchDropdown').classList.add('hidden');
                if (qs('autoQtyToggle').checked) {
                    qs('inpQty').value = 1;
                    addLine()
                } else setTimeout(() => qs('inpQty').select(), 0)
            }

            function clearEntry() {
                qs('inpSearch').value = '';
                qs('inpMrp').value = '';
                qs('inpQty').value = 1;
                qs('inpExpire').value = '';
                selectedSuggest = null;
                qs('inpSearch').focus()
            }

            function addLine() {
                const name = qs('inpSearch').value.trim(),
                    price = Number(qs('inpMrp').value || selectedSuggest?.sell_price || selectedSuggest?.price || 0),
                    qty = Math.max(1, parseInt(qs('inpQty').value || 1)),
                    exp = qs('inpExpire').value || null;
                if (!name) return toast('Enter a product name', 'warning');
                if (price <= 0) return toast('Enter a valid price', 'warning');
                const key = `${selectedSuggest?.id||name}|${price}|${exp||''}`,
                    found = cart.find(x => x.key === key);
                if (found) {
                    found.qty += qty;
                    found.total = found.qty * found.price
                } else cart.push({
                    key,
                    id: selectedSuggest?.id || null,
                    name,
                    price,
                    qty,
                    exp,
                    stock: selectedSuggest?.stock ?? null,
                    total: price * qty
                });
                renderCart();
                updatePaidAuto();
                clearEntry()
            }

            function renderCart() {
                const tb = qs('tbodySale');
                tb.innerHTML = '';
                if (!cart.length) {
                    qs('emptyHint').classList.remove('hidden');
                    qs('lblItemsCount').innerText = '0 items';
                    recalcTotals();
                    return
                }
                qs('emptyHint').classList.add('hidden');
                cart.forEach((it, idx) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML =
                        `<td class="px-2 py-2 text-center"><button class="btn btn-danger-outline h-8 w-8 px-0 btn-del" data-idx="${idx}">🗑</button></td><td class="px-2 py-2"><div class="font-bold">${escapeHtml(it.name)}</div><div class="text-xs text-slate-500">${it.exp?'EXP: '+escapeHtml(it.exp):'No expiry'} ${it.stock!==null?' · Stock: '+it.stock:''}</div></td><td class="px-2 py-2 text-right"><input type="date" class="pos-input h-8 text-xs inp-exp w-[118px]" data-idx="${idx}" value="${it.exp||''}"></td><td class="px-2 py-2 text-right"><input type="number" min="0" step="0.01" class="pos-input h-8 text-xs text-right inp-price w-[105px]" data-idx="${idx}" value="${Number(it.price).toFixed(2)}"></td><td class="px-2 py-2 text-right"><input type="number" min="1" step="1" class="pos-input h-8 text-xs text-right inp-qty w-[105px]" data-idx="${idx}" value="${it.qty}"></td><td class="px-2 py-2 text-right amount font-bold">${money(it.total)}</td>`;
                    tb.appendChild(tr)
                });
                qs('lblItemsCount').innerText = `${cart.reduce((s,i)=>s+Number(i.qty||0),0)} items`;
                recalcTotals()
            }

            function baseTotals() {
                const subtotal = cart.reduce((s, i) => s + (Number(i.price) * Number(i.qty)), 0),
                    dVal = Math.max(0, parseFloat(qs('inpDiscount').value) || 0),
                    disc = qs('selDiscType').value === 'percent' ? subtotal * (dVal / 100) : Math.min(dVal, subtotal),
                    after = Math.max(0, subtotal - disc),
                    tax = after * (TAX_RATE / 100);
                return {
                    subtotal,
                    disc,
                    tax,
                    gross: after + tax
                }
            }

            function totals() {
                const b = baseTotals(),
                    rounded = roundBy(b.gross),
                    roundOff = +(rounded - b.gross).toFixed(2);
                return {
                    subtotal: +b.subtotal.toFixed(2),
                    disc: +b.disc.toFixed(2),
                    tax: +b.tax.toFixed(2),
                    roundOff,
                    grand: +rounded.toFixed(2)
                }
            }

            function sumPaid() {
                return currentAccountType() === 'credit' ? 0 : Math.max(0, parseFloat(qs('inpPaid').value) || 0)
            }

            function recalcTotals() {
                const t = totals();
                qs('tSub').innerText = money(t.subtotal);
                qs('tDisc').innerText = '-' + money(t.disc);
                qs('tTax').innerText = money(t.tax);
                qs('tRound').innerText = (t.roundOff >= 0 ? '+' : '-') + money(Math.abs(t.roundOff));
                qs('tGrand').innerText = money(t.grand);
                if (autoPaid && currentAccountType() !== 'credit') qs('inpPaid').value = t.grand.toFixed(2);
                else if (currentAccountType() === 'credit') qs('inpPaid').value = '';
                const paid = sumPaid(),
                    change = paid > t.grand ? paid - t.grand : 0,
                    due = Math.max(0, t.grand - paid);
                qs('tPaid').innerText = money(paid);
                qs('tChange').innerText = money(change);
                qs('tDue').innerText = money(due)
            }

            function updatePaidAuto() {
                if (!autoPaid) {
                    recalcTotals();
                    return
                }
                const t = totals();
                qs('inpPaid').value = currentAccountType() === 'credit' ? '' : t.grand.toFixed(2);
                recalcTotals()
            }
            async function processSale() {
                if (!cart.length) return toast('Cart is empty', 'warning');
                const t = totals(),
                    paid = sumPaid(),
                    due = Math.max(0, t.grand - paid),
                    accId = qs('selAccount').value,
                    method = methodFromAccountType(currentAccountType()),
                    custId = qs('selCustomer').value || null;
                if (((currentAccountType() === 'credit') || due > 0) && !custId) return toast(
                    'Select a customer for credit sale', 'warning');
                const payload = {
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
                    paid_amount: paid,
                    account_id: accId ? parseInt(accId, 10) : null,
                    payment_method: method,
                    reference: '',
                    note: ''
                };
                try {
                    const btn = qs('btnProcess');
                    btn.disabled = true;
                    btn.innerHTML = 'Saving…';
                    const res = await fetch(routes.store, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(payload)
                        }),
                        data = await res.json();
                    if (!res.ok) throw data;
                    window.LAST_RECEIPT = {
                        saleId: data.sale_id || data.id,
                        items: [...cart],
                        totals: t,
                        paid,
                        due,
                        change: Math.max(0, paid - t.grand),
                        printUrl: data.print_url || null
                    };
                    toast(data.message || 'Sale completed', 'success');
                    if (data.print_url) window.open(data.print_url, '_blank');
                    cart = [];
                    renderCart();
                    qs('inpDiscount').value = '';
                    qs('inpPaid').value = '';
                    autoPaid = true;
                    recalcTotals();
                    btn.disabled = false;
                    btn.innerHTML = '✓ Process & Save (F9)'
                } catch (e) {
                    toast(e.message || 'Save failed', 'danger');
                    qs('btnProcess').disabled = false;
                    qs('btnProcess').innerHTML = '✓ Process & Save (F9)'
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
                        }),
                        data = await res.json();
                    if (!res.ok) throw data;
                    toast(data.message || 'Held current sale', 'success');
                    cart = [];
                    renderCart();
                    refreshHoldsMenu()
                } catch (e) {
                    toast(e.message || 'Hold failed', 'danger')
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
                        }),
                        data = await res.json(),
                        list = data.items || [];
                    if (!list.length) {
                        menu.innerHTML = '<div class="text-slate-500 text-xs px-2 py-2">No holds</div>';
                        return
                    }
                    menu.innerHTML = '';
                    list.forEach(h => {
                        const d = document.createElement('div');
                        d.className =
                            'flex items-center justify-between border-b border-slate-100 py-2 gap-2';
                        d.innerHTML =
                            `<div class="text-xs"><div class="font-bold">${escapeHtml(h.hold_no||'Hold')}</div><div class="text-slate-500">${new Date(h.created_at).toLocaleString()} · ${money(h.grand_total||0)}</div></div><div class="flex gap-1"><button class="btn btn-outline h-8 text-xs btn-resume" data-id="${h.id}">Resume</button><button class="btn btn-danger-outline h-8 text-xs btn-delhold" data-id="${h.id}">×</button></div>`;
                        menu.appendChild(d)
                    })
                } catch (e) {
                    menu.innerHTML = '<div class="text-red-600 text-xs px-2 py-2">Failed to load holds</div>'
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
                        }),
                        data = await res.json();
                    if (!res.ok) throw data;
                    cart = (data.cart || []).map(i => ({
                        key: i.key || `${i.id}|${i.price}|${i.exp||i.expiry||''}`,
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
                    toast('Hold resumed', 'success')
                } catch (e) {
                    toast(e.message || 'Resume failed', 'danger')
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
                        }),
                        data = await res.json();
                    if (!res.ok) throw data;
                    toast(data.message || 'Hold deleted', 'success');
                    refreshHoldsMenu()
                } catch (e) {
                    toast(e.message || 'Delete failed', 'danger')
                }
            }
            qs('inpSearch').addEventListener('input', e => {
                selectedSuggest = null;
                ddIndex = -1;
                searchSuggest(e.target.value.trim())
            });
            qs('inpSearch').addEventListener('keydown', e => {
                const visible = !qs('searchDropdown').classList.contains('hidden'),
                    has = ddItems().length > 0;
                if ((e.key === 'ArrowDown' || e.key === 'Down') && visible && has) {
                    e.preventDefault();
                    setActive(ddIndex + 1);
                    return
                }
                if ((e.key === 'ArrowUp' || e.key === 'Up') && visible && has) {
                    e.preventDefault();
                    setActive(ddIndex - 1);
                    return
                }
                if (e.key === 'Escape' && visible) {
                    e.preventDefault();
                    qs('searchDropdown').classList.add('hidden');
                    qs('searchDropdown').innerHTML = '';
                    ddIndex = -1;
                    return
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (visible && has && ddIndex >= 0) ddItems()[ddIndex].click();
                    else addLine()
                }
            });
            qs('inpSearch').addEventListener('blur', () => setTimeout(() => {
                qs('searchDropdown').classList.add('hidden');
                qs('searchDropdown').innerHTML = '';
                ddIndex = -1
            }, 140));
            qs('btnAdd').onclick = addLine;
            document.addEventListener('input', e => {
                if (e.target.classList.contains('inp-price') || e.target.classList.contains('inp-qty') || e
                    .target.classList.contains('inp-exp')) {
                    const i = Number(e.target.dataset.idx);
                    if (e.target.classList.contains('inp-price')) cart[i].price = Math.max(0, parseFloat(e
                        .target.value) || 0);
                    if (e.target.classList.contains('inp-qty')) cart[i].qty = Math.max(1, parseInt(e.target
                        .value) || 1);
                    if (e.target.classList.contains('inp-exp')) cart[i].exp = e.target.value || null;
                    cart[i].total = cart[i].price * cart[i].qty;
                    renderCart();
                    updatePaidAuto()
                }
            });
            document.addEventListener('click', e => {
                if (e.target.closest('.btn-del')) {
                    cart.splice(Number(e.target.closest('.btn-del').dataset.idx), 1);
                    renderCart();
                    updatePaidAuto()
                }
                if (e.target.closest('.btn-resume')) resumeHold(e.target.closest('.btn-resume').dataset.id);
                if (e.target.closest('.btn-delhold')) deleteHold(e.target.closest('.btn-delhold').dataset.id);
                const close = e.target.closest('[data-close-modal]');
                if (close) qs(close.dataset.closeModal).classList.add('hidden')
            });
            ['inpDiscount', 'selDiscType'].forEach(id => qs(id).addEventListener(id === 'selDiscType' ? 'change' :
                'input', () => {
                    recalcTotals();
                    updatePaidAuto()
                }));
            qs('inpPaid').oninput = function() {
                autoPaid = (this.value === '' || this.value === null);
                recalcTotals()
            };
            qs('selAccount').onchange = () => {
                if (currentAccountType() === 'credit') {
                    qs('inpPaid').value = '';
                    autoPaid = true
                }
                recalcTotals()
            };
            qs('btnReload').onclick = () => location.reload();
            qs('btnKiosk').onclick = () => {
                if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
                else document.exitFullscreen?.()
            };
            qs('btnAddCustomer').onclick = () => qs('addCustomerRow').classList.toggle('hidden');
            qs('btnSaveCustomer').onclick = () => toast('Hook this button to CustomerController store route', 'info');
            qs('btnReloadCustomers').onclick = () => toast('Customers already loaded', 'info');
            qs('btnHoldsDD').onclick = () => {
                qs('holdsMenu').classList.toggle('hidden');
                if (!qs('holdsMenu').classList.contains('hidden')) refreshHoldsMenu()
            };
            qs('btnHold').onclick = holdCurrent;
            qs('btnProcess').onclick = processSale;
            qs('btnClear').onclick = () => {
                cart = [];
                renderCart();
                qs('inpDiscount').value = '';
                qs('inpPaid').value = '';
                autoPaid = true;
                recalcTotals()
            };
            qs('btnCalcOpen').onclick = () => qs('calcModal').classList.remove('hidden');
            qs('btnBarcode').onclick = () => {
                qs('barcodeModal').classList.remove('hidden');
                toast('Barcode modal ready', 'info')
            };
            qsa('.calc-key').forEach(b => b.onclick = () => {
                let v = qs('calcDisplay').value;
                if (v === '0') v = '';
                qs('calcDisplay').value = v + b.innerText
            });
            qsa('.calc-op').forEach(b => b.onclick = () => {
                let v = qs('calcDisplay').value;
                if (b.innerText === 'C') qs('calcDisplay').value = '0';
                else if (b.innerText === '←') qs('calcDisplay').value = v.length > 1 ? v.slice(0, -1) : '0';
                else if (b.innerText === '.' && !v.includes('.')) qs('calcDisplay').value = v + '.'
            });
            qs('calcGrand').onclick = () => qs('calcDisplay').value = (totals().grand || 0).toFixed(2);
            qs('calcApply').onclick = qs('calcToPaid').onclick = () => {
                qs('inpPaid').value = qs('calcDisplay').value;
                autoPaid = false;
                recalcTotals()
            };
            qs('calcToDisc').onclick = () => {
                qs('inpDiscount').value = qs('calcDisplay').value;
                qs('selDiscType').value = 'fixed';
                recalcTotals()
            };
            window.addEventListener('keydown', e => {
                if (e.key === 'F2') {
                    e.preventDefault();
                    qs('inpSearch').focus();
                    qs('inpSearch').select()
                }
                if (e.key === 'F3') {
                    e.preventDefault();
                    qs('btnBarcode').click()
                }
                if (e.key === 'F4') {
                    e.preventDefault();
                    qs('inpQty').focus();
                    qs('inpQty').select()
                }
                if (e.key === 'F7') {
                    e.preventDefault();
                    qs('inpDiscount').focus();
                    qs('inpDiscount').select()
                }
                if (e.key === 'F8') {
                    e.preventDefault();
                    qs('inpPaid').focus();
                    qs('inpPaid').select()
                }
                if (e.key === 'F9') {
                    e.preventDefault();
                    processSale()
                }
                if (e.key === 'F10') {
                    e.preventDefault();
                    holdCurrent()
                }
                if (e.ctrlKey && e.key.toLowerCase() === 'n') {
                    e.preventDefault();
                    qs('btnClear').click()
                }
                if (e.key === 'Escape') {
                    qs('searchDropdown').classList.add('hidden');
                    qs('calcModal').classList.add('hidden');
                    qs('barcodeModal').classList.add('hidden')
                }
            });
            renderCart();
        })();
    </script>
</body>

</html>
