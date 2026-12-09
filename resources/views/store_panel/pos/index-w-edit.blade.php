{{-- resources/views/pos/fullscreen.blade.php --}}
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>POS • {{ restaurant('name', 'My Shop') }}</title>

    {{-- Tailwind CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>

    {{-- Optional: better font --}}

    <style>
        html,
        body {
            height: 100%;
        }

        body {
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Inter, Arial;
        }

        .pos-shadow {
            box-shadow: 0 18px 40px rgba(2, 6, 23, .10);
        }

        .pos-border {
            border: 2px solid rgb(229 231 235);
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
        }

        .scroll-slim::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        .scroll-slim::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 999px;
            border: 2px solid #f9fafb;
        }

        .scroll-slim::-webkit-scrollbar-track {
            background: #f9fafb;
        }

        .toast {
            border: 2px solid #e5e7eb;
            background: #fff;
            padding: 10px 12px;
            box-shadow: 0 18px 40px rgba(2, 6, 23, .10);
        }

        .toast.ok {
            border-color: #bbf7d0;
            color: #166534;
        }

        .toast.err {
            border-color: #fecaca;
            color: #991b1b;
        }

        .toast button {
            background: transparent;
            border: 0;
            cursor: pointer;
        }

        .in {
            height: 44px;
            border: 2px solid #e5e7eb;
            outline: none;
            padding: 0 12px;
        }

        .in:focus {
            border-color: #111827;
        }

        input[type=number]::-webkit-outer-spin-button,
        input[type=number]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            -moz-appearance: textfield;
        }

        .disabled-ui {
            opacity: .65;
            pointer-events: none;
            filter: grayscale(.1);
        }
    </style>

    <style>
        .calc-btn {
            height: 44px;
            border: 2px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
            user-select: none;
            cursor: pointer;
        }

        .calc-btn:hover {
            background: #f9fafb;
        }

        .calc-btn:active {
            transform: translateY(1px);
        }

        .calc-btn.dark {
            background: #111827;
            color: #fff;
            border-color: #111827;
        }

        .calc-btn.dark:hover {
            background: #0b1220;
        }

        .calc-btn.warn {
            background: #fff7ed;
            border-color: #fdba74;
            color: #9a3412;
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

    <link rel="stylesheet" href="{{ asset('store-panel/assets/standalone-theme.css') }}">
    @include('store-panel::layouts.partials.suggestion-readability')
</head>

<body class="h-full bg-gray-50">
    <div id="app" class="h-full w-full flex flex-col">

        {{-- TOP BAR --}}
        <header class="pos-border bg-white pos-shadow">
            <div class="px-4 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div
                        class="h-10 w-10 rounded-xl bg-green-900 text-white flex items-center justify-center font-black">
                        POS</div>
                    <div>
                        <div class="text-lg font-black tracking-tight text-gray-900">{{ restaurant('name', 'My Shop') }}
                        </div>
                        <div class="text-xs text-gray-500">Grocery POS • Scan • Hold • Multi Pay • Thermal Receipt</div>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap justify-end">

                    {{-- Clock --}}
                    <div class="pos-border rounded-full px-3 py-1 text-xs bg-white">
                        🕒 <span id="clockTxt" class="mono font-black">--:--:--</span>
                    </div>

                    {{-- Logged user --}}
                    <div class="pos-border rounded-full px-3 py-1 text-xs bg-white">
                        👤 <span class="font-black">{{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'User' }}</span>
                    </div>

                    {{-- Invoice search + print + void --}}
                    <div class="pos-border bg-white rounded-xl px-2 py-1 flex items-center gap-2">
                        <input id="invoiceSearch" class="h-9 outline-none text-sm w-[220px] px-2"
                            placeholder="Invoice no (reprint/void)">
                        <button id="btnInvFind"
                            class="h-9 px-3 pos-border bg-white hover:bg-gray-50 font-bold text-sm">Find</button>
                    </div>

                    <button id="btnInvPrint" class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-bold text-sm"
                        disabled>Print</button>
                    <button id="btnInvVoid"
                        class="h-10 px-3 pos-border bg-white hover:bg-red-50 font-bold text-sm text-red-600"
                        disabled>Void</button>

                    <div class="w-px h-8 bg-gray-200 mx-1"></div>

                    <div id="regChip" class="pos-border rounded-full px-3 py-1 text-xs bg-white">
                        Register: <span id="regTxt" class="font-black">Checking...</span>
                    </div>

                    <button id="btnOpenReg"
                        class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-bold text-sm">Open</button>
                    <button id="btnCloseReg"
                        class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-bold text-sm">Close</button>

                    <div class="w-px h-8 bg-gray-200 mx-1"></div>

                    <label
                        class="h-10 px-3 pos-border bg-white inline-flex items-center gap-2 text-sm font-semibold cursor-pointer select-none">
                        <input id="scanMode" type="checkbox" class="accent-gray-900" checked>
                        Scan Mode
                    </label>

                    <label
                        class="h-10 px-3 pos-border bg-white inline-flex items-center gap-2 text-sm font-semibold cursor-pointer select-none">
                        <input id="autoPrint" type="checkbox" class="accent-gray-900" checked>
                        Auto Print
                    </label>

                    <label
                        class="h-10 px-3 pos-border bg-white inline-flex items-center gap-2 text-sm font-semibold cursor-pointer select-none">
                        <input id="creditToggle" type="checkbox" class="accent-gray-900">
                        Credit
                    </label>

                    {{-- Stock options --}}
                    <label
                        class="h-10 px-3 pos-border bg-white inline-flex items-center gap-2 text-sm font-semibold cursor-pointer select-none">
                        <input id="affectsStock" type="checkbox" class="accent-gray-900" checked>
                        Stock Out
                    </label>

                    <label
                        class="h-10 px-3 pos-border bg-white inline-flex items-center gap-2 text-sm font-semibold cursor-pointer select-none">
                        <input id="allowOOS" type="checkbox" class="accent-gray-900">
                        Allow OOS
                    </label>

                    <button id="btnHolds"
                        class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-bold text-sm">Holds</button>
                    <button id="btnPay"
                        class="h-10 px-4 pos-border bg-green-900 hover:bg-gray-800 text-white font-black text-sm">Pay
                        (F4)</button>
                </div>
            </div>
        </header>

        {{-- MAIN --}}
        <main class="flex-1 min-h-0">
            <div class="h-full grid grid-cols-12 gap-3 p-3">

                {{-- LEFT: CART --}}
                <section class="col-span-12 xl:col-span-7 min-h-0 flex flex-col pos-border bg-white pos-shadow">
                    <div class="px-4 py-3 border-b-2 border-gray-200 flex items-start justify-between gap-3">
                        <div>
                            <div class="text-base font-black text-gray-900">Cart</div>
                            <div class="text-xs text-gray-500 mt-1">
                                <span class="mono border border-gray-200 px-1.5 py-0.5 bg-gray-50">F2</span> Search
                                <span class="mx-1">•</span>
                                <span class="mono border border-gray-200 px-1.5 py-0.5 bg-gray-50">F4</span> Pay
                                <span class="mx-1">•</span>
                                <span class="mono border border-gray-200 px-1.5 py-0.5 bg-gray-50">F6</span> Hold
                                <span class="mx-1">•</span>
                                <span class="mono border border-gray-200 px-1.5 py-0.5 bg-gray-50">Ctrl</span>+
                                <span class="mono border border-gray-200 px-1.5 py-0.5 bg-gray-50">Enter</span> Save
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="text-sm text-gray-700">Items: <b id="cartCount" class="mono">0</b></div>
                            <button id="btnClear"
                                class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-bold text-sm">Clear</button>
                        </div>
                    </div>

                    <div id="cartArea" class="flex-1 min-h-0 overflow-auto scroll-slim">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-gray-50 border-b-2 border-gray-200 z-10">
                                <tr>
                                    <th class="text-left px-3 py-3 font-black">Product</th>
                                    <th class="text-right px-3 py-3 font-black w-[140px]">Price</th>
                                    <th class="text-right px-3 py-3 font-black w-[120px]">Qty</th>
                                    <th class="text-right px-3 py-3 font-black w-[140px]">Total</th>
                                    <th class="text-right px-3 py-3 font-black w-[64px]">✕</th>
                                </tr>
                            </thead>
                            <tbody id="cartTbody" class="divide-y divide-gray-200">
                                <tr>
                                    <td colspan="5" class="px-3 py-10 text-center text-gray-500">No items in cart
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t-2 border-gray-200 p-4 grid gap-3">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="pos-border bg-gray-50 p-3">
                                <div class="text-xs text-gray-500">Sub Total</div>
                                <div class="mono text-lg font-black" id="subTotal">0.00</div>
                            </div>

                            <div class="pos-border bg-gray-50 p-3">
                                <div class="text-xs text-gray-500">Discount</div>
                                <input id="discount" type="number" step="0.01" min="0" value="0"
                                    class="in w-full bg-white text-right mono font-bold">
                            </div>

                            <div class="pos-border bg-gray-50 p-3">
                                <div class="text-xs text-gray-500">VAT</div>
                                <input id="vat" type="number" step="0.01" min="0" value="0" readonly aria-readonly="true"
                                    title="VAT is recalculated by the server from the active Country and Store VAT policy"
                                    class="in w-full bg-white text-right mono font-bold">
                            </div>

                            <div class="pos-border bg-green-900 p-3 text-white">
                                <div class="text-xs opacity-80">Grand Total</div>
                                <div class="mono text-2xl font-black" id="grandTotal">0.00</div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div class="flex items-center gap-4">
                                <div class="text-sm text-gray-700">Paid: <b class="mono" id="paidTotal">0.00</b>
                                </div>
                                <div class="text-sm text-gray-700">Due: <b class="mono" id="dueTotal">0.00</b>
                                </div>
                            </div>

                            <div class="flex gap-2">
                                <button id="btnHold"
                                    class="h-11 px-4 pos-border bg-white hover:bg-gray-50 font-black">Hold
                                    (F6)</button>
                                <button id="btnSave"
                                    class="h-11 px-5 pos-border bg-green-900 hover:bg-gray-800 text-white font-black">Save
                                    & Print</button>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- RIGHT: SEARCH + PRODUCTS --}}
                <section class="col-span-12 xl:col-span-5 min-h-0 flex flex-col gap-3">
                    <div class="pos-border bg-white pos-shadow p-3">
                        <div class="flex items-center gap-2">
                            <div class="flex-1 relative">
                                <span class="absolute left-3 top-3.5 text-gray-400">🔎</span>
                                <input id="searchInput" class="in w-full pl-10 pr-3"
                                    placeholder="Search/Scan: name • SKU • barcode • code" autocomplete="off">
                            </div>
                            <button id="btnFocus"
                                class="h-11 px-3 pos-border bg-white hover:bg-gray-50 font-black">F2</button>
                        </div>

                        <div class="mt-2 text-xs text-gray-500">
                            Use <b>↑</b> <b>↓</b> to select, <b>Enter</b> to add (scan mode).
                        </div>
                    </div>

                    <div class="pos-border bg-white pos-shadow flex-1 min-h-0 overflow-auto scroll-slim">
                        <div class="p-3 border-b-2 border-gray-200 flex items-center justify-between">
                            <div>
                                <div class="font-black text-gray-900">Products</div>
                                <div class="text-xs text-gray-500">Click to add. Shows stock + profit margin.</div>
                            </div>
                            <div class="text-xs text-gray-500"><span class="mono">Enter</span> add</div>
                        </div>

                        <div id="productList" class="p-3 grid gap-3">
                            <div class="px-4 py-10 text-center text-gray-500">Start typing to search products…</div>
                        </div>
                    </div>
                </section>

            </div>
        </main>

        {{-- TOAST --}}
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] grid gap-2"></div>

        {{-- PAYMENT MODAL --}}
        <div id="payModal" class="fixed inset-0 z-[9999] hidden">
            <div class="absolute inset-0 bg-black/50"></div>
            <div class="relative mx-auto mt-2 w-[99.5vw] max-w-[1600px] min-h-[85vh] pos-border bg-white pos-shadow">
                <div class="px-4 py-3 border-b-2 border-gray-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-lg font-black">Payment</div>
                        <div class="text-xs text-gray-500">Method + Account supported (Cash/Card/Bkash etc.)</div>
                    </div>
                    <button class="h-10 w-10 pos-border bg-white hover:bg-gray-50 font-black"
                        data-close="payModal">✕</button>
                </div>

                <div class="p-4 grid grid-cols-12 gap-3">
                    {{-- left summary --}}
                    <div class="col-span-12 lg:col-span-5 grid gap-3">
                        <div class="pos-border bg-gray-50 p-4">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-500">Grand Total</div>
                                <div class="mono text-2xl font-black" id="payGrand">0.00</div>
                            </div>
                            <div class="mt-2 flex items-center justify-between">
                                <div class="text-sm text-gray-500">Paid</div>
                                <div class="mono font-black" id="payPaid">0.00</div>
                            </div>
                            <div class="mt-1 flex items-center justify-between">
                                <div class="text-sm text-gray-500">Due</div>
                                <div class="mono font-black" id="payDue">0.00</div>
                            </div>
                        </div>

                        <div class="pos-border bg-white p-4 grid gap-3">
                            <div>
                                <label class="text-xs text-gray-500 font-semibold">Customer (Required for
                                    Credit)</label>
                                <div class="mt-2 relative">
                                    <input id="customerSearch" class="in w-full"
                                        placeholder="Search customer name/mobile">
                                    <div id="customerSuggest"
                                        class="absolute left-0 right-0 top-[46px] bg-white pos-border max-h-60 overflow-auto hidden z-20">
                                    </div>
                                </div>

                                <div id="customerPicked"
                                    class="hidden mt-3 pos-border p-3 flex items-center justify-between gap-3 bg-gray-50">
                                    <div>
                                        <div class="font-black" id="customerName">Customer</div>
                                        <div class="text-xs text-gray-500 mono" id="customerMobile"></div>
                                    </div>
                                    <button id="btnClearCustomer"
                                        class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-black"
                                        type="button">Remove</button>
                                </div>
                            </div>

                            <div>
                                <label class="text-xs text-gray-500 font-semibold">Note</label>
                                <input id="saleNote" class="in w-full mt-2" placeholder="Optional note...">
                            </div>
                        </div>
                    </div>

                    {{-- right payments --}}
                    <div class="col-span-12 lg:col-span-7 grid gap-3">
                        <div class="pos-border bg-white p-4">

                            {{-- CALCULATOR --}}
                            <div class="pos-border bg-gray-50 p-4 mb-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex-1">
                                        <div class="text-xs text-gray-500 font-semibold">Calculator</div>

                                        <div class="mt-2 pos-border bg-white p-3 rounded-xl">
                                            <div class="text-[11px] text-gray-500 mono" id="calcExpr"> </div>
                                            <div class="mono text-3xl font-black text-gray-900 text-right leading-tight"
                                                id="calcDisp">0</div>

                                            <div class="mt-2 flex items-center justify-between gap-2">
                                                <div class="text-xs text-gray-500">
                                                    Target: <span class="mono font-black" id="calcTarget">Last
                                                        amount</span>
                                                </div>
                                                <div class="flex gap-2">
                                                    <button type="button" id="btnCalcUse"
                                                        class="h-10 px-3 pos-border bg-green-900 hover:bg-gray-800 text-white font-black text-sm rounded-xl">
                                                        Use ↵
                                                    </button>
                                                    <button type="button" id="btnCalcClear"
                                                        class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-black text-sm rounded-xl">
                                                        C
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-3 grid grid-cols-6 gap-2">
                                            <button type="button" class="calc-btn" data-q="due">Exact Due</button>
                                            <button type="button" class="calc-btn" data-q="grand">Grand</button>
                                            <button type="button" class="calc-btn" data-q="paid">Paid</button>
                                            <button type="button" class="calc-btn" data-q="round100">Round
                                                100</button>
                                            <button type="button" class="calc-btn" data-q="round500">Round
                                                500</button>
                                            <button type="button" class="calc-btn" data-q="round1000">Round
                                                1000</button>
                                        </div>
                                    </div>

                                    <div class="shrink-0 w-full max-w-[360px]">
                                        <div class="grid grid-cols-4 gap-2">
                                            <button type="button" class="calc-btn warn" data-act="back">⌫</button>
                                            <button type="button" class="calc-btn warn" data-act="clear">AC</button>
                                            <button type="button" class="calc-btn" data-act="pct">%</button>
                                            <button type="button" class="calc-btn" data-op="/">÷</button>

                                            <button type="button" class="calc-btn" data-num="7">7</button>
                                            <button type="button" class="calc-btn" data-num="8">8</button>
                                            <button type="button" class="calc-btn" data-num="9">9</button>
                                            <button type="button" class="calc-btn" data-op="*">×</button>

                                            <button type="button" class="calc-btn" data-num="4">4</button>
                                            <button type="button" class="calc-btn" data-num="5">5</button>
                                            <button type="button" class="calc-btn" data-num="6">6</button>
                                            <button type="button" class="calc-btn" data-op="-">−</button>

                                            <button type="button" class="calc-btn" data-num="1">1</button>
                                            <button type="button" class="calc-btn" data-num="2">2</button>
                                            <button type="button" class="calc-btn" data-num="3">3</button>
                                            <button type="button" class="calc-btn" data-op="+">+</button>

                                            <button type="button" class="calc-btn" data-num="0"
                                                style="grid-column: span 2;">0</button>
                                            <button type="button" class="calc-btn" data-num=".">.</button>
                                            <button type="button" class="calc-btn dark" data-act="eq">=</button>
                                        </div>

                                        <div class="mt-2 grid grid-cols-4 gap-2">
                                            <button type="button" class="calc-btn" data-add="100">+100</button>
                                            <button type="button" class="calc-btn" data-add="500">+500</button>
                                            <button type="button" class="calc-btn" data-add="1000">+1000</button>
                                            <button type="button" class="calc-btn dark" data-act="use">Use</button>
                                        </div>
                                    </div>
                                </div>
                            </div>



                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="font-black">Payments</div>
                                    <div class="text-xs text-gray-500">Method + Account + Amount</div>
                                </div>
                                <button id="btnAddPayRow"
                                    class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-black" type="button">+
                                    Add</button>
                            </div>

                            <div id="payRows" class="mt-4 grid gap-2"></div>

                            <div class="mt-4 flex justify-end gap-2">
                                <button class="h-11 px-4 pos-border bg-white hover:bg-gray-50 font-black"
                                    data-close="payModal" type="button">Cancel</button>
                                <button id="btnConfirmPay"
                                    class="h-11 px-5 pos-border bg-green-900 hover:bg-gray-800 text-white font-black"
                                    type="button">
                                    Confirm & Save
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- OPEN REGISTER MODAL --}}
        <div id="openRegModal" class="fixed inset-0 z-[9999] hidden">
            <div class="absolute inset-0 bg-black/50"></div>
            <div class="relative mx-auto mt-12 w-[96vw] max-w-xl pos-border bg-white pos-shadow">
                <div class="px-4 py-3 border-b-2 border-gray-200 flex items-center justify-between">
                    <div class="text-lg font-black">Open Register</div>
                    <button class="h-10 w-10 pos-border bg-white hover:bg-gray-50 font-black"
                        data-close="openRegModal">✕</button>
                </div>
                <div class="p-4 grid gap-3">
                    <div>
                        <label class="text-xs text-gray-500 font-semibold">Register</label>
                        <select id="regSelect" class="in w-full mt-2 bg-white">
                            @foreach ($registers as $r)
                                <option value="{{ $r->id }}">
                                    {{ $r->name }}{{ $r->location ? " - {$r->location}" : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 font-semibold">Opening Cash</label>
                        <input id="openingCash" type="number" step="0.01" min="0" value="0"
                            class="in w-full mt-2 text-right mono font-black">
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button class="h-11 px-4 pos-border bg-white hover:bg-gray-50 font-black"
                            data-close="openRegModal" type="button">Cancel</button>
                        <button id="btnOpenRegConfirm"
                            class="h-11 px-5 pos-border bg-green-900 hover:bg-gray-800 text-white font-black"
                            type="button">Open</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- CLOSE REGISTER MODAL --}}
        <div id="closeRegModal" class="fixed inset-0 z-[9999] hidden">
            <div class="absolute inset-0 bg-black/50"></div>
            <div class="relative mx-auto mt-12 w-[96vw] max-w-xl pos-border bg-white pos-shadow">
                <div class="px-4 py-3 border-b-2 border-gray-200 flex items-center justify-between">
                    <div class="text-lg font-black">Close Register</div>
                    <button class="h-10 w-10 pos-border bg-white hover:bg-gray-50 font-black"
                        data-close="closeRegModal">✕</button>
                </div>
                <div class="p-4 grid gap-3">
                    <div class="pos-border bg-gray-50 p-3 flex items-center justify-between">
                        <div class="text-sm text-gray-500">Session</div>
                        <div class="mono font-black" id="closeSessTxt">-</div>
                    </div>

                    <div>
                        <label class="text-xs text-gray-500 font-semibold">Counted Closing Cash</label>
                        <input id="closingCash" type="number" step="0.01" min="0" value="0"
                            class="in w-full mt-2 text-right mono font-black">
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 font-semibold">Optional Tender Totals (JSON)</label>
                        <input id="declaredTenders" type="text" placeholder='{"cash":0,"card":0}'
                            class="in w-full mt-2 mono">
                        <p class="mt-1 text-xs text-gray-500">System expected totals remain hidden from the cashier.</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button class="h-11 px-4 pos-border bg-white hover:bg-gray-50 font-black"
                            data-close="closeRegModal" type="button">Cancel</button>
                        <button id="btnCloseRegConfirm"
                            class="h-11 px-5 pos-border bg-green-900 hover:bg-gray-800 text-white font-black"
                            type="button">Close</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- HOLDS MODAL --}}
        <div id="holdsModal" class="fixed inset-0 z-[9999] hidden">
            <div class="absolute inset-0 bg-black/50"></div>
            <div class="relative mx-auto mt-6 w-[96vw] max-w-4xl pos-border bg-white pos-shadow">
                <div class="px-4 py-3 border-b-2 border-gray-200 flex items-center justify-between">
                    <div>
                        <div class="text-lg font-black">Held Orders</div>
                        <div class="text-xs text-gray-500">Resume / Delete held carts</div>
                    </div>
                    <button class="h-10 w-10 pos-border bg-white hover:bg-gray-50 font-black"
                        data-close="holdsModal">✕</button>
                </div>

                <div class="p-4">
                    <div id="holdsList" class="grid gap-3">
                        <div class="px-4 py-10 text-center text-gray-500">Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- PASS METHODS FROM CONTROLLER --}}


        {{-- JQUERY --}}
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script>
            window.__PAYMENT_METHODS__ = @json($methods ?? []);
            window.__PRIMARY_ACCOUNT__ = @json($primaryAccount ?? null);
            window.__DEFAULT_CUSTOMER__ = @json($defaultCustomer ?? null);
        </script>
        <script>
            (function() {
                $.ajaxSetup({
                    headers: {
                        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                    }
                });

                const money = (n) => (Number(n || 0)).toFixed(2);
                const num = (n) => Number(n || 0);

                function parseDecimalLoose(v) {
                    v = (v ?? "").toString().trim();
                    if (v === "" || v === "." || v === "-") return null;
                    const n = Number(v);
                    return Number.isFinite(n) ? n : null;
                }

                function markInvalid($el, bad) {
                    $el.toggleClass("border-red-400", !!bad);
                    $el.toggleClass("bg-red-50", !!bad);
                }

                function esc(s) {
                    return (s ?? "").toString()
                        .replaceAll("&", "&amp;")
                        .replaceAll("<", "&lt;")
                        .replaceAll(">", "&gt;")
                        .replaceAll('"', "&quot;")
                        .replaceAll("'", "&#039;");
                }

                function toast(msg, type = "success") {
                    const $c = $("#toastContainer");
                    const $t = $(`
                <div class="toast ${type === 'error' ? 'err' : 'ok'} flex items-start justify-between gap-3 min-w-[260px]">
                    <div>${msg}</div>
                    <button class="text-gray-600 hover:text-gray-900 font-black">✕</button>
                </div>
            `);
                    $t.find("button").on("click", () => $t.remove());
                    $c.append($t);
                    setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
                }

                function tickClock() {
                    const d = new Date();
                    $("#clockTxt").text(d.toLocaleTimeString([], {
                        hour: "2-digit",
                        minute: "2-digit",
                        second: "2-digit"
                    }));
                }
                setInterval(tickClock, 1000);
                tickClock();

                let session = null;
                let cart = [];
                let customer = null;
                let lastSearchRes = [];
                let searchReq = null;
                let saving = false;
                let activeIndex = -1;
                let pickedSale = null;
                let custReq = null;
                let st = null;
                let ct = null;
                let $activeAmount = null;

                const defC = window.__DEFAULT_CUSTOMER__ || null;

                function isCreditSale() {
                    return $("#creditToggle").is(":checked");
                }

                function applyCreditUi() {
                    const credit = isCreditSale();

                    if (credit) {
                        $("#payRows .pm-row").each(function() {
                            $(this).find(".pm-amount").val("").prop("readonly", true).addClass("bg-gray-50");
                        });
                        syncPaySummary();
                        updateTotalsOnly();
                    } else {
                        $("#payRows .pm-row").each(function() {
                            $(this).find(".pm-amount").prop("readonly", false).removeClass("bg-gray-50");
                        });
                        autoFillCashPaymentRows();
                    }
                }

                function applyRegisterLock() {
                    const isOpen = !!session;

                    const lockSel = [
                        "#btnPay", "#btnHold", "#btnHolds", "#btnSave", "#btnClear",
                        "#scanMode", "#autoPrint", "#creditToggle", "#affectsStock", "#allowOOS",
                        "#searchInput", "#btnFocus",
                        "#discount", "#vat",
                        "#cartArea",
                        "#cartTbody input", "#cartTbody button",
                        "#payModal input", "#payModal select", "#payModal button",
                        "#invoiceSearch", "#btnInvFind", "#btnInvPrint", "#btnInvVoid",
                        "#saleNote", "#customerSearch", "#btnAddPayRow", "#btnConfirmPay"
                    ].join(",");

                    if (!isOpen) {
                        $(lockSel).addClass("disabled-ui");
                        $("#btnOpenReg").removeClass("disabled-ui");
                        $("#btnCloseReg").addClass("disabled-ui");
                        $("#payModal,#holdsModal,#closeRegModal").addClass("hidden");
                    } else {
                        $(lockSel).removeClass("disabled-ui");
                        $("#btnCloseReg").removeClass("disabled-ui");
                    }
                }

                function renderActiveProduct() {
                    $("#productList [data-add]").removeClass("border-gray-900 bg-gray-50");
                    if (activeIndex >= 0 && lastSearchRes[activeIndex]) {
                        const id = lastSearchRes[activeIndex].id;
                        const $el = $(`#productList [data-add="${id}"]`);
                        $el.addClass("border-gray-900 bg-gray-50");
                        const el = $el.get(0);
                        if (el) el.scrollIntoView({
                            block: "nearest"
                        });
                    }
                }

                async function loadRegisterStatus() {
                    try {
                        const res = await $.get("{{ route('store-panel.pos.register.status') }}");
                        session = res.session || null;

                        if (session) {
                            $("#regTxt").text("OPEN").addClass("text-green-700");
                            $("#regChip").css("border-color", "#bbf7d0");
                        } else {
                            $("#regTxt").text("CLOSED").removeClass("text-green-700");
                            $("#regChip").css("border-color", "#fecaca");
                        }

                        applyRegisterLock();
                    } catch (e) {
                        $("#regTxt").text("ERROR");
                        session = null;
                        applyRegisterLock();
                    }
                }

                function addToCart(p, qtyAdd = 1) {
                    const id = Number(p.id);
                    const idx = cart.findIndex(x => Number(x.product_id) === id);

                    if (idx >= 0) {
                        cart[idx].qty = num(cart[idx].qty) + num(qtyAdd);
                    } else {
                        cart.push({
                            product_id: id,
                            name: p.name,
                            price: num(p.sell_price),
                            qty: num(qtyAdd),
                            stock: num(p.stock),
                            profit: num(p.profit),
                            margin: num(p.margin),
                            sku: p.sku,
                            barcode: p.barcode,
                            product_code: p.product_code,
                            image_url: p.image_url,
                            unit_short: p.unit_short || null
                        });
                    }
                    renderCart();
                }

                function removeFromCart(product_id) {
                    cart = cart.filter(x => Number(x.product_id) !== Number(product_id));
                    renderCart();
                }

                function clearCart() {
                    cart = [];
                    renderCart();
                }

                function totals() {
                    const sub = cart.reduce((s, r) => s + (num(r.qty) * num(r.price)), 0);
                    const discount = Math.max(0, num($("#discount").val()));
                    const vat = Math.max(0, num($("#vat").val()));
                    const grand = Math.max(0, sub - discount + vat);
                    return {
                        sub,
                        discount,
                        vat,
                        grand
                    };
                }

                function currentPaidSum() {
                    let sum = 0;
                    $("#payRows .pm-amount").each(function() {
                        sum += num($(this).val());
                    });
                    return sum;
                }

                function updateTotalsOnly() {
                    const t = totals();
                    $("#subTotal").text(money(t.sub));
                    $("#grandTotal").text(money(t.grand));

                    const paid = currentPaidSum();
                    $("#paidTotal").text(money(paid));
                    $("#dueTotal").text(money(Math.max(0, t.grand - paid)));

                    syncPaySummary();
                }

                function renderCart() {
                    $("#cartCount").text(cart.length);

                    if (!cart.length) {
                        $("#cartTbody").html(
                            `<tr><td colspan="5" class="px-3 py-10 text-center text-gray-500">No items in cart</td></tr>`
                        );
                    } else {
                        const rows = cart.map(r => {
                            const line = num(r.qty) * num(r.price);
                            const stockTxt = (num(r.stock) <= 0) ?
                                `<span class="text-red-600 font-extrabold">Out</span>` :
                                `<span class="text-gray-500">Stock: ${num(r.stock)}</span>`;

                            const profitTxt =
                                `<span class="text-gray-500">Profit: ${money(r.profit)} (${money(r.margin)}%)</span>`;
                            const unitTxt = r.unit_short ?
                                `<span class="text-gray-500">Unit: ${esc(r.unit_short)}</span>` :
                                `<span class="text-gray-400">Unit: -</span>`;

                            return `
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-3">
                                <div class="flex gap-3 items-start">
                                    ${r.image_url
                                        ? `<img class="h-12 w-12 rounded-xl border border-gray-200 object-cover bg-gray-50" src="${esc(r.image_url)}">`
                                        : `<div class="h-12 w-12 rounded-xl border border-gray-200 bg-gray-50"></div>`
                                    }
                                    <div>
                                        <div class="font-extrabold text-gray-900">${esc(r.name)}</div>
                                        <div class="text-xs text-gray-500 mono mt-0.5">
                                            ${esc(r.sku || "-")}
                                            ${r.barcode ? ` • ${esc(r.barcode)}` : ``}
                                            ${r.product_code ? ` • ${esc(r.product_code)}` : ``}
                                        </div>
                                        <div class="text-xs mt-1">${stockTxt} • ${unitTxt} • ${profitTxt}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-3 text-right">
                                <input class="in !h-10 w-[130px] bg-white text-right mono font-extrabold"
                                    type="number" step="0.01" min="0" value="${money(r.price)}" data-price="${r.product_id}">
                            </td>

                            <td class="px-3 py-3 text-right">
                                <input class="in !h-10 w-[110px] bg-white text-right mono font-extrabold"
                                    type="number" step="0.001" min="0.001" value="${Number(r.qty).toFixed(3)}" data-qty="${r.product_id}">
                            </td>

                            <td class="px-3 py-3 text-right mono font-extrabold">${money(line)}</td>

                            <td class="px-3 py-3 text-right">
                                <button class="h-10 w-10 pos-border bg-white hover:bg-red-50 font-black text-red-600" data-remove="${r.product_id}">✕</button>
                            </td>
                        </tr>
                    `;
                        }).join("");

                        $("#cartTbody").html(rows);
                    }

                    updateTotalsOnly();
                }

                async function searchProducts(q) {
                    q = (q || "").trim();

                    if (!q) {
                        $("#productList").html(
                            `<div class="px-4 py-10 text-center text-gray-500">Start typing to search products…</div>`
                        );
                        lastSearchRes = [];
                        activeIndex = -1;
                        return;
                    }

                    if (searchReq) searchReq.abort();

                    $("#productList").html(`<div class="px-4 py-10 text-center text-gray-500">Searching...</div>`);
                    searchReq = $.get("{{ route('store-panel.pos.products.search') }}", {
                        q
                    });

                    try {
                        const res = await searchReq;
                        if (!res.ok) throw new Error("bad");

                        lastSearchRes = res.items || [];
                        activeIndex = lastSearchRes.length ? 0 : -1;

                        if (!lastSearchRes.length) {
                            $("#productList").html(
                                `<div class="px-4 py-10 text-center text-gray-500">No products found</div>`
                            );
                            return;
                        }

                        $("#productList").html(lastSearchRes.map(p => {
                            const stock = num(p.stock);
                            const stockTxt = stock <= 0 ?
                                `<span class="text-red-600 font-extrabold">Out</span>` :
                                `<span class="text-gray-500">Stock: ${stock}</span>`;
                            const profitTxt =
                                `<span class="text-gray-500">Profit: ${money(p.profit)} (${money(p.margin)}%)</span>`;
                            const unitTxt = p.unit_short ?
                                `<span class="text-gray-500">Unit: ${esc(p.unit_short)}</span>` :
                                `<span class="text-gray-400">Unit: -</span>`;

                            return `
                        <div class="pos-border hover:border-gray-400 hover:bg-gray-50 cursor-pointer p-3 flex gap-3 items-center" data-add="${p.id}">
                            ${p.image_url
                                ? `<img class="h-14 w-14 rounded-xl border border-gray-200 object-cover bg-gray-50" src="${esc(p.image_url)}">`
                                : `<div class="h-14 w-14 rounded-xl border border-gray-200 bg-gray-50"></div>`
                            }
                            <div class="flex-1">
                                <div class="font-extrabold text-gray-900">${esc(p.name)}</div>
                                <div class="text-xs text-gray-500 mono mt-0.5">
                                    ${esc(p.sku || "-")}
                                    ${p.barcode ? ` • ${esc(p.barcode)}` : ``}
                                    ${p.product_code ? ` • ${esc(p.product_code)}` : ``}
                                </div>
                                <div class="text-xs mt-1">${stockTxt} • ${unitTxt} • ${profitTxt}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-black text-gray-900">@storeCurrency() ${money(p.sell_price)}</div>
                                <div class="text-xs text-gray-500">Buy: @storeCurrency() ${money(p.buy_price)}</div>
                            </div>
                        </div>
                    `;
                        }).join(""));

                        renderActiveProduct();
                    } catch (e) {
                        $("#productList").html(`<div class="px-4 py-10 text-center text-gray-500">Search failed</div>`);
                    }
                }

                async function searchCustomers(q) {
                    q = (q || "").trim();
                    if (!q) {
                        $("#customerSuggest").addClass("hidden").html("");
                        return;
                    }
                    if (custReq) custReq.abort();

                    custReq = $.get("{{ route('store-panel.pos.customers.search') }}", {
                        q
                    });

                    try {
                        const res = await custReq;
                        if (!res.ok) return;

                        const items = res.items || [];
                        if (!items.length) {
                            $("#customerSuggest").removeClass("hidden").html(
                                `<div class="px-3 py-3 text-sm text-gray-500">No customer found</div>`
                            );
                            return;
                        }

                        const list = items.map(c => `
                    <button type="button" class="w-full text-left px-3 py-3 hover:bg-gray-50 border-b border-gray-100"
                        data-cust='${JSON.stringify(c).replaceAll("'", "&#039;")}'>
                        <div class="font-extrabold text-gray-900">${esc(c.name)}</div>
                        <div class="text-xs text-gray-500 mono">${esc(c.mobile || "-")}</div>
                    </button>
                `).join("");

                        $("#customerSuggest").removeClass("hidden").html(list);
                    } catch (e) {}
                }

                function setCustomer(c) {
                    customer = c;
                    $("#customerPicked").removeClass("hidden");
                    $("#customerName").text(c.name);
                    $("#customerMobile").text(c.mobile ? `(${c.mobile})` : "");
                    $("#customerSearch").val("").prop("disabled", true);
                    $("#customerSuggest").addClass("hidden").html("");
                }

                function clearCustomer() {
                    customer = null;
                    $("#customerPicked").addClass("hidden");
                    $("#customerSearch").prop("disabled", false).val("").focus();
                }

                function methodOptions() {
                    const arr = window.__PAYMENT_METHODS__ || [];
                    return arr.map(m => `<option value="${m.id}">${esc(m.name)}</option>`).join("");
                }

                async function loadAccountsForRow($row) {
                    const methodId = $row.find(".pm-method").val();
                    const $acc = $row.find(".pm-account");

                    if (!methodId) {
                        $acc.html(`<option value="">Select Account</option>`);
                        return;
                    }

                    $acc.prop("disabled", true).html(`<option value="">Loading...</option>`);

                    try {
                        const url = "{{ route('store-panel.pos.accounts.by_method', ['method' => '__ID__']) }}".replace("__ID__",
                            methodId);
                        const res = await $.get(url);

                        const items = res.items || [];
                        if (!items.length) {
                            $acc.html(`<option value="">No account</option>`).prop("disabled", false);
                            return;
                        }

                        $acc.html(
                            `<option value="">Select Account</option>` +
                            items.map(a => {
                                const extra = (a.provider || a.account_no) ?
                                    ` (${[a.provider, a.account_no].filter(Boolean).join(" • ")})` :
                                    "";
                                return `<option value="${a.id}">${esc(a.name)}${esc(extra)}</option>`;
                            }).join("")
                        );

                        $acc.prop("disabled", false);
                    } catch (e) {
                        $acc.html(`<option value="">Load failed</option>`).prop("disabled", false);
                    }
                }

                function syncPaySummary() {
                    const t = totals();
                    const paid = currentPaidSum();
                    const due = Math.max(0, t.grand - paid);
                    $("#payGrand").text(money(t.grand));
                    $("#payPaid").text(money(paid));
                    $("#payDue").text(money(due));
                }

                function getPaymentsPayload() {
                    const pays = [];

                    if (isCreditSale()) {
                        return pays;
                    }

                    $("#payRows .pm-row").each(function() {
                        const methodId = $(this).find(".pm-method").val();
                        const accountId = $(this).find(".pm-account").val();
                        const amount = num($(this).find(".pm-amount").val());
                        const ref = ($(this).find(".pm-ref").val() || "").trim();

                        if (!methodId || amount <= 0) return;

                        pays.push({
                            payment_method_id: methodId,
                            account_id: accountId || null,
                            amount,
                            reference: ref || null
                        });
                    });

                    return pays;
                }

                function addPayRow(methodId = null, accountId = null, amount = "", reference = "") {
                    const opts = methodOptions();
                    const pa = window.__PRIMARY_ACCOUNT__ || null;

                    if (!methodId && pa?.payment_method_id) methodId = pa.payment_method_id;
                    if (!accountId && pa?.id) accountId = pa.id;

                    const $row = $(`
                <div class="grid grid-cols-12 gap-2 items-center pm-row">
                    <select class="pm-method in col-span-12 md:col-span-4 bg-white">${opts}</select>

                    <select class="pm-account in col-span-12 md:col-span-4 bg-white">
                        <option value="">Select Account</option>
                    </select>

                    <input class="pm-amount in col-span-6 md:col-span-2 text-right mono font-extrabold"
                        type="number" step="0.01" min="0" placeholder="0.00">

                    <input class="pm-ref in col-span-5 md:col-span-1" type="text" placeholder="Ref">

                    <button class="pm-del h-11 w-11 pos-border bg-white hover:bg-red-50 font-black text-red-600 col-span-1" type="button">✕</button>
                </div>
            `);

                    if (methodId) $row.find(".pm-method").val(methodId);
                    $row.find(".pm-amount").val(amount !== "" && amount !== null ? money(amount) : "");
                    $row.find(".pm-ref").val(reference);

                    $row.find(".pm-del").on("click", () => {
                        $row.remove();
                        syncPaySummary();
                        updateTotalsOnly();
                    });

                    $row.find(".pm-amount").on("input", () => {
                        $row.find(".pm-account").removeClass("border-red-400 bg-red-50");
                        syncPaySummary();
                        updateTotalsOnly();
                    });

                    async function refreshAccountsAndSelect(preferAccountId = null) {
                        await loadAccountsForRow($row);

                        const $acc = $row.find(".pm-account");
                        const methodNow = Number($row.find(".pm-method").val());

                        if (preferAccountId && $acc.find(`option[value="${preferAccountId}"]`).length) {
                            $acc.val(preferAccountId);
                            return;
                        }

                        if (accountId && $acc.find(`option[value="${accountId}"]`).length) {
                            $acc.val(accountId);
                            return;
                        }

                        if (pa && Number(pa.payment_method_id) === methodNow) {
                            if ($acc.find(`option[value="${pa.id}"]`).length) {
                                $acc.val(pa.id);
                            }
                        }
                    }

                    $row.find(".pm-method").on("change", async () => {
                        $row.find(".pm-account").removeClass("border-red-400 bg-red-50");
                        await refreshAccountsAndSelect(null);
                    });

                    $("#payRows").append($row);

                    setTimeout(async () => {
                        await refreshAccountsAndSelect(accountId || null);
                        applyCreditUi();
                        syncPaySummary();
                        updateTotalsOnly();
                    }, 0);
                }

                function openModal(id) {
                    $("#" + id).removeClass("hidden");
                }

                function closeModal(id) {
                    $("#" + id).addClass("hidden");
                }

                function setCalcTargetEl($el) {
                    $activeAmount = $el && $el.length ? $el : null;
                    $("#calcTarget").text($activeAmount ? "Focused amount" : "Last amount");
                }

                function getFallbackAmountEl() {
                    const $els = $("#payRows .pm-amount");
                    if ($els.length) return $($els.get($els.length - 1));
                    return null;
                }

                function autoFillCashPaymentRows() {
                    if (isCreditSale()) {
                        syncPaySummary();
                        updateTotalsOnly();
                        return;
                    }

                    const grand = totals().grand;
                    const $rows = $("#payRows .pm-row");
                    if (!$rows.length) return;

                    let filled = false;

                    $rows.each(function(i) {
                        const $amt = $(this).find(".pm-amount");
                        if (i === 0) {
                            $amt.val(money(grand)).trigger("input");
                            filled = true;
                        } else {
                            $amt.val("").trigger("input");
                        }
                    });

                    if (filled) {
                        const $first = $rows.first().find(".pm-amount");
                        setCalcTargetEl($first);
                    }

                    syncPaySummary();
                    updateTotalsOnly();
                }

                async function preparePaymentModal() {
                    if (!cart.length) {
                        toast("Cart is empty.", "error");
                        return false;
                    }

                    openModal("payModal");

                    const pa = window.__PRIMARY_ACCOUNT__ || null;

                    $("#payRows").html("");
                    addPayRow(pa?.payment_method_id || null, pa?.id || null);

                    await new Promise(resolve => setTimeout(resolve, 80));

                    const $row = $("#payRows .pm-row").first();
                    if ($row.length) {
                        await loadAccountsForRow($row);

                        if (pa?.id) {
                            $row.find(".pm-account").val(String(pa.id));
                        }

                        if (isCreditSale()) {
                            $row.find(".pm-amount").val("").trigger("input");
                        } else {
                            const t = totals();
                            $row.find(".pm-amount").val(money(t.grand)).trigger("input");
                            setCalcTargetEl($row.find(".pm-amount"));
                        }
                    }

                    calcReset(true);
                    calcFillFrom("grand");
                    applyCreditUi();
                    syncPaySummary();
                    updateTotalsOnly();

                    return true;
                }

                async function holdCart() {
                    if (!session) return toast("Open register first.", "error");
                    if (!cart.length) return toast("Cart is empty.", "error");

                    const t = totals();
                    const payload = {
                        session_id: session.id,
                        customer_id: customer?.id || null,
                        note: ($("#saleNote").val() || "").trim() || null,
                        cart: cart.map(r => ({
                            product_id: r.product_id,
                            variant_id: null,
                            qty: num(r.qty),
                            price: num(r.price)
                        })),
                        grand_total: t.grand
                    };

                    const res = await $.ajax({
                        url: "{{ route('store-panel.pos.hold') }}",
                        type: "POST",
                        data: payload
                    });

                    if (res.ok) {
                        toast(res.message || "Held");
                        clearCart();
                        clearCustomer();
                        $("#saleNote").val("");
                    }
                }

                async function loadHolds() {
                    if (!session) {
                        $("#holdsList").html(
                            `<div class="px-4 py-10 text-center text-gray-500">Open register first.</div>`
                        );
                        return;
                    }

                    $("#holdsList").html(`<div class="px-4 py-10 text-center text-gray-500">Loading...</div>`);
                    const res = await $.get("{{ route('store-panel.pos.holds') }}", {
                        session_id: session.id
                    });
                    if (!res.ok) return;

                    const items = res.items || [];
                    if (!items.length) {
                        $("#holdsList").html(`<div class="px-4 py-10 text-center text-gray-500">No holds</div>`);
                        return;
                    }

                    $("#holdsList").html(items.map(h => `
                <div class="pos-border bg-white p-4 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-extrabold">${esc(h.hold_no)}</div>
                        <div class="text-xs text-gray-500">${esc(h.note || "")}</div>
                        <div class="text-xs text-gray-500 mono mt-1">Total: @storeCurrency() ${money(h.grand_total)} • ${esc(h.created_at)}</div>
                    </div>
                    <div class="flex gap-2">
                        <button class="h-11 px-4 pos-border bg-white hover:bg-gray-50 font-black" data-resume="${h.id}">Resume</button>
                        <button class="h-11 px-4 pos-border bg-white hover:bg-red-50 font-black text-red-600" data-delhold="${h.id}">Delete</button>
                    </div>
                </div>
            `).join(""));
                }

                async function saveSale() {
                    if (saving) return;
                    if (!session) return toast("Open register first.", "error");
                    if (!cart.length) return toast("Cart is empty.", "error");

                    const saleType = isCreditSale() ? "credit" : "cash";

                    // customer required
                    if (!customer?.id) {
                        const def = window.__DEFAULT_CUSTOMER__ || null;

                        if (def?.id) {
                            setCustomer({
                                id: def.id,
                                name: def.name,
                                mobile: def.phone || def.mobile || null
                            });
                        } else {
                            openModal("payModal");
                            toast("Customer is required.", "error");
                            $("#customerSearch").focus();
                            return;
                        }
                    }

                    // cash sale: make sure payment exists and account selected
                    if (saleType === "cash") {
                        let bad = false;
                        let hasPositivePayment = false;

                        $("#payRows .pm-account").removeClass("border-red-400 bg-red-50");

                        $("#payRows .pm-row").each(function() {
                            const $row = $(this);
                            const amount = Number($row.find(".pm-amount").val() || 0);
                            const accountId = $row.find(".pm-account").val();

                            if (amount > 0) {
                                hasPositivePayment = true;
                            }

                            if (amount > 0 && !accountId) {
                                bad = true;
                                $row.find(".pm-account").addClass("border-red-400 bg-red-50");
                            }
                        });

                        if (!hasPositivePayment) {
                            openModal("payModal");
                            autoFillCashPaymentRows();
                            toast("Payment amount auto-filled. Please confirm.", "error");
                            return;
                        }

                        if (bad) {
                            openModal("payModal");
                            toast("Cash sale requires selecting an Account.", "error");
                            return;
                        }
                    }

                    const payload = {
                        session_id: session.id,
                        sale_type: saleType,
                        customer_id: customer?.id || null,

                        affects_stock: $("#affectsStock").is(":checked") ? 1 : 0,
                        allow_out_of_stock: $("#allowOOS").is(":checked") ? 1 : 0,

                        cart: cart.map(r => ({
                            product_id: r.product_id,
                            variant_id: null,
                            qty: num(r.qty),
                            price: num(r.price),
                            product_unit_id: null
                        })),

                        discount: num($("#discount").val()),
                        vat: num($("#vat").val()),
                        notes: ($("#saleNote").val() || "").trim() || null,

                        payments: getPaymentsPayload(),
                        auto_print: $("#autoPrint").is(":checked") ? 1 : 0
                    };

                    saving = true;

                    try {
                        const res = await $.ajax({
                            url: "{{ route('store-panel.pos.sale.store') }}",
                            type: "POST",
                            data: payload
                        });

                        if (!res.ok) {
                            toast(res.message || "Save failed", "error");
                            return;
                        }

                        toast(res.message || "Saved");

                        if ($("#autoPrint").is(":checked") && res.receipt_url) {
                            window.open(res.receipt_url, "_blank");
                        }

                        // close payment modal
                        closeModal("payModal");

                        // full reset for next sale
                        cart = [];
                        customer = null;
                        lastSearchRes = [];
                        activeIndex = -1;
                        pickedSale = null;
                        $activeAmount = null;

                        $("#saleNote").val("");
                        $("#discount").val("0");
                        $("#vat").val("0");
                        $("#payRows").html("");
                        $("#searchInput").val("");
                        $("#invoiceSearch").val("");

                        $("#customerPicked").addClass("hidden");
                        $("#customerName").text("Customer");
                        $("#customerMobile").text("");
                        $("#customerSearch").prop("disabled", false).val("");
                        $("#customerSuggest").addClass("hidden").html("");

                        $("#creditToggle").prop("checked", false);

                        $("#btnInvPrint").prop("disabled", true);
                        $("#btnInvVoid").prop("disabled", true);

                        $("#productList").html(
                            `<div class="px-4 py-10 text-center text-gray-500">Start typing to search products…</div>`
                        );

                        renderCart();
                        syncPaySummary();

                        // fresh default payment row for next cash sale
                        const pa = window.__PRIMARY_ACCOUNT__ || null;
                        addPayRow(pa?.payment_method_id || null, pa?.id || null);
                        applyCreditUi();
                        autoFillCashPaymentRows();

                        focusSearch();
                    } catch (xhr) {
                        toast(xhr?.responseJSON?.message || "Request failed", "error");
                    } finally {
                        saving = false;
                    }
                }


                function focusSearch() {
                    $("#searchInput").focus().select();
                }

                let calc = {
                    a: null,
                    op: null,
                    input: "0",
                    expr: "",
                    lastResult: null
                };

                function calcDisp(v) {
                    const n = Number(v || 0);
                    if (!Number.isFinite(n)) return "0";
                    return n.toFixed(2);
                }

                function calcNum() {
                    const n = Number(calc.input);
                    return Number.isFinite(n) ? n : 0;
                }

                function calcSetInput(v) {
                    calc.input = String(v ?? "0");
                    $("#calcDisp").text(calcDisp(calcNum()));
                }

                function calcRender() {
                    $("#calcExpr").text(calc.expr || " ");
                    $("#calcDisp").text(calcDisp(calcNum()));
                }

                function calcReset(all = true) {
                    calc.a = null;
                    calc.op = null;
                    calc.input = "0";
                    if (all) {
                        calc.expr = "";
                        calc.lastResult = null;
                    }
                    $("#calcExpr").text(" ");
                    $("#calcDisp").text("0.00");
                }

                function calcApplyOp(a, op, b) {
                    if (op === "+") return a + b;
                    if (op === "-") return a - b;
                    if (op === "*") return a * b;
                    if (op === "/") return b === 0 ? NaN : a / b;
                    return b;
                }

                function calcPressNum(ch) {
                    if (ch === ".") {
                        if (calc.input.includes(".")) return;
                        calc.input = (calc.input === "" ? "0." : calc.input + ".");
                    } else {
                        if (calc.input === "0") calc.input = String(ch);
                        else calc.input = calc.input + String(ch);
                    }
                    calcRender();
                }

                function calcPressOp(op) {
                    const b = calcNum();

                    if (calc.a === null) calc.a = b;
                    else if (calc.op) calc.a = calcApplyOp(calc.a, calc.op, b);

                    calc.op = op;
                    calc.input = "0";
                    calc.expr = `${calcDisp(calc.a)} ${op}`;
                    calcRender();
                }

                function calcEq() {
                    const b = calcNum();
                    if (calc.a === null || !calc.op) return;

                    const r = calcApplyOp(calc.a, calc.op, b);
                    calc.lastResult = r;

                    calc.expr = `${calcDisp(calc.a)} ${calc.op} ${calcDisp(b)} =`;
                    calc.a = null;
                    calc.op = null;
                    calcSetInput(r);
                    calcRender();
                }

                function calcBack() {
                    if (!calc.input || calc.input === "0") return;
                    calc.input = calc.input.slice(0, -1);
                    if (calc.input === "" || calc.input === "-") calc.input = "0";
                    calcRender();
                }

                function calcPct() {
                    const n = calcNum();
                    calcSetInput(n / 100);
                    calcRender();
                }

                function calcAdd(delta) {
                    const n = calcNum();
                    calcSetInput(n + Number(delta || 0));
                    calcRender();
                }

                function calcUseToPayment() {
                    if (isCreditSale()) return;

                    const v = calcDisp(calcNum());
                    const $t = ($activeAmount && $activeAmount.length) ? $activeAmount : getFallbackAmountEl();

                    if (!$t || !$t.length) {
                        addPayRow();
                        setTimeout(() => {
                            const $tt = getFallbackAmountEl();
                            if ($tt && $tt.length) {
                                $tt.val(v).trigger("input").focus();
                                syncPaySummary();
                                updateTotalsOnly();
                            }
                        }, 30);
                        return;
                    }

                    $t.val(v).trigger("input").focus();
                    syncPaySummary();
                    updateTotalsOnly();
                }

                function calcFillFrom(type) {
                    const t = totals();
                    const paid = currentPaidSum();
                    const due = Math.max(0, t.grand - paid);

                    let val = 0;
                    if (type === "grand") val = t.grand;
                    if (type === "paid") val = paid;
                    if (type === "due") val = due;

                    calc.a = null;
                    calc.op = null;
                    calc.expr = "";
                    calcSetInput(val);
                    calcRender();
                }

                function roundUpTo(x, step) {
                    step = Number(step || 1);
                    x = Number(x || 0);
                    if (step <= 0) return x;
                    return Math.ceil(x / step) * step;
                }

                function calcRound(step) {
                    const t = totals();
                    const paid = currentPaidSum();
                    const due = Math.max(0, t.grand - paid);
                    const r = roundUpTo(due, step);
                    calcSetInput(r);
                    calc.expr = `Round due to ${step}`;
                    calcRender();
                }

                $(document).on("click", "[data-close]", function() {
                    closeModal($(this).attr("data-close"));
                });

                $("#payModal,#openRegModal,#closeRegModal,#holdsModal").on("click", function(e) {
                    if (e.target === this) $(this).addClass("hidden");
                });

                $("#btnInvFind").on("click", async function() {
                    const q = ($("#invoiceSearch").val() || "").trim();
                    if (!q) return toast("Type invoice no", "error");

                    try {
                        const res = await $.get("{{ route('store-panel.pos.sale.find') }}", {
                            q
                        });
                        const items = res.items || [];
                        if (!items.length) {
                            pickedSale = null;
                            $("#btnInvPrint,#btnInvVoid").prop("disabled", true);
                            return toast("No sale found", "error");
                        }

                        pickedSale = items[0];
                        $("#invoiceSearch").val(pickedSale.invoice_no);
                        $("#btnInvPrint").prop("disabled", false);
                        $("#btnInvVoid").prop("disabled", pickedSale.status === "cancelled");
                        toast("Selected: " + pickedSale.invoice_no);
                    } catch (e) {
                        toast("Search failed", "error");
                    }
                });

                $("#btnInvPrint").on("click", function() {
                    if (!pickedSale?.id) return;
                    window.open("{{ url('pos/sale') }}/" + pickedSale.id + "/receipt", "_blank");
                });

                $("#btnInvVoid").on("click", async function() {
                    if (!pickedSale?.id) return;
                    if (!confirm("Void this sale?")) return;

                    try {
                        const res = await $.ajax({
                            url: "{{ url('pos/sale') }}/" + pickedSale.id + "/void",
                            type: "POST"
                        });

                        if (res.ok) {
                            toast(res.message || "Voided");
                            pickedSale.status = "cancelled";
                            $("#btnInvVoid").prop("disabled", true);
                        } else {
                            toast(res.message || "Void failed", "error");
                        }
                    } catch (xhr) {
                        toast(xhr?.responseJSON?.message || "Void failed", "error");
                    }
                });

                $("#btnFocus").on("click", focusSearch);

                $("#searchInput").on("input", function() {
                    clearTimeout(st);
                    const q = $(this).val();
                    st = setTimeout(() => searchProducts(q), 160);
                });

                $("#searchInput").on("keydown", function(e) {
                    if (e.key === "ArrowDown") {
                        if (!lastSearchRes.length) return;
                        e.preventDefault();
                        activeIndex = Math.min(lastSearchRes.length - 1, (activeIndex < 0 ? 0 : activeIndex + 1));
                        renderActiveProduct();
                        return;
                    }

                    if (e.key === "ArrowUp") {
                        if (!lastSearchRes.length) return;
                        e.preventDefault();
                        activeIndex = Math.max(0, (activeIndex < 0 ? 0 : activeIndex - 1));
                        renderActiveProduct();
                        return;
                    }

                    if (e.key === "Enter") {
                        e.preventDefault();
                        if (!$("#scanMode").is(":checked")) return;

                        const idx = activeIndex >= 0 ? activeIndex : 0;
                        const p = lastSearchRes?.[idx];
                        if (p) {
                            addToCart(p, 1);
                            $("#searchInput").val("");
                            $("#productList").html(
                                `<div class="px-4 py-10 text-center text-gray-500">Scan next item…</div>`
                            );
                            lastSearchRes = [];
                            activeIndex = -1;
                        }
                    }
                });

                $(document).on("click", "[data-add]", function() {
                    const id = Number($(this).attr("data-add"));
                    const p = (lastSearchRes || []).find(x => Number(x.id) === id);
                    if (!p) return;
                    addToCart(p, 1);
                    if ($("#scanMode").is(":checked")) {
                        $("#searchInput").val("");
                        focusSearch();
                    }
                });

                $(document).on("focus", "[data-qty],[data-price]", function() {
                    $(this).data("last", $(this).val());
                    this.select?.();
                });

                $(document).on("input", "[data-qty]", function() {
                    const $el = $(this);
                    const id = $el.attr("data-qty");
                    const n = parseDecimalLoose($el.val());

                    if (n === null) {
                        markInvalid($el, false);
                        return;
                    }
                    if (n <= 0) {
                        markInvalid($el, true);
                        return;
                    }

                    markInvalid($el, false);
                    const idx = cart.findIndex(x => Number(x.product_id) === Number(id));
                    if (idx >= 0) cart[idx].qty = n;

                    updateTotalsOnly();
                });

                $(document).on("input", "[data-price]", function() {
                    const $el = $(this);
                    const id = $el.attr("data-price");
                    const n = parseDecimalLoose($el.val());

                    if (n === null) {
                        markInvalid($el, false);
                        return;
                    }
                    if (n < 0) {
                        markInvalid($el, true);
                        return;
                    }

                    markInvalid($el, false);
                    const idx = cart.findIndex(x => Number(x.product_id) === Number(id));
                    if (idx >= 0) cart[idx].price = n;

                    updateTotalsOnly();
                });

                $(document).on("blur change", "[data-qty]", function() {
                    const $el = $(this);
                    const id = $el.attr("data-qty");
                    const n = parseDecimalLoose($el.val());

                    const idx = cart.findIndex(x => Number(x.product_id) === Number(id));
                    if (idx < 0) return;

                    if (n === null || n <= 0) {
                        $el.val($el.data("last") ?? cart[idx].qty ?? 1);
                        markInvalid($el, false);
                        return;
                    }

                    cart[idx].qty = Math.max(0.001, n);
                    $el.val(Number(cart[idx].qty).toFixed(3));
                    $el.data("last", $el.val());
                    renderCart();
                });

                $(document).on("blur change", "[data-price]", function() {
                    const $el = $(this);
                    const id = $el.attr("data-price");
                    const n = parseDecimalLoose($el.val());

                    const idx = cart.findIndex(x => Number(x.product_id) === Number(id));
                    if (idx < 0) return;

                    if (n === null || n < 0) {
                        $el.val($el.data("last") ?? cart[idx].price ?? 0);
                        markInvalid($el, false);
                        return;
                    }

                    cart[idx].price = Math.max(0, n);
                    $el.val(Number(cart[idx].price).toFixed(2));
                    $el.data("last", $el.val());
                    renderCart();
                });

                $(document).on("click", "[data-remove]", function() {
                    removeFromCart($(this).attr("data-remove"));
                });

                $("#discount,#vat").on("input", function() {
                    renderCart();
                    if (!isCreditSale()) {
                        autoFillCashPaymentRows();
                    }
                });

                $("#btnClear").on("click", clearCart);

                $("#btnPay").on("click", async function() {
                    await preparePaymentModal();
                });

                $("#btnSave").on("click", async function() {
                    await preparePaymentModal();
                });

                $("#btnAddPayRow").on("click", () => {
                    addPayRow();
                    if (!isCreditSale()) {
                        setTimeout(() => autoFillCashPaymentRows(), 30);
                    }
                });

                $("#btnConfirmPay").on("click", saveSale);

                $("#creditToggle").on("change", function() {
                    if ($(this).is(":checked")) {
                        toast("Credit sale ON: payment entries disabled, customer required.");
                        openModal("payModal");
                        applyCreditUi();
                        $("#customerSearch").focus();
                    } else {
                        applyCreditUi();
                        autoFillCashPaymentRows();
                        toast("Cash sale ON: payment auto-filled.");
                    }
                });

                $("#customerSearch").on("input", function() {
                    clearTimeout(ct);
                    ct = setTimeout(() => searchCustomers($(this).val()), 200);
                });

                $(document).on("click", "#customerSuggest button", function() {
                    const c = $(this).data("cust");
                    if (c?.id) setCustomer(c);
                });

                $("#btnClearCustomer").on("click", clearCustomer);

                $("#btnHold").on("click", holdCart);

                $("#btnHolds").on("click", async function() {
                    openModal("holdsModal");
                    await loadHolds();
                });

                $(document).on("click", "[data-resume]", async function() {
                    const id = $(this).attr("data-resume");
                    const res = await $.ajax({
                        url: "{{ url('pos/hold') }}/" + id + "/resume",
                        type: "POST"
                    });

                    if (res.ok) {
                        const c = res.cart || [];
                        cart = c.map(r => ({
                            product_id: r.product_id,
                            name: r.name || "Item",
                            price: num(r.price),
                            qty: num(r.qty),
                            stock: num(r.stock || 0),
                            profit: num(r.profit || 0),
                            margin: num(r.margin || 0),
                            sku: r.sku || null,
                            barcode: r.barcode || null,
                            product_code: r.product_code || null,
                            image_url: r.image_url || null,
                            unit_short: r.unit_short || null
                        }));
                        renderCart();
                        if (!isCreditSale()) {
                            autoFillCashPaymentRows();
                        }
                        toast("Resumed: " + (res.hold_no || ""));
                        closeModal("holdsModal");
                    }
                });

                $(document).on("click", "[data-delhold]", async function() {
                    const id = $(this).attr("data-delhold");
                    if (!confirm("Delete hold?")) return;
                    const res = await $.ajax({
                        url: "{{ url('pos/hold') }}/" + id,
                        type: "DELETE"
                    });
                    if (res.ok) {
                        toast(res.message || "Deleted");
                        loadHolds();
                    }
                });

                $("#btnOpenReg").on("click", () => openModal("openRegModal"));

                $("#btnOpenRegConfirm").on("click", async function() {
                    try {
                        const res = await $.ajax({
                            url: "{{ route('store-panel.pos.register.open') }}",
                            type: "POST",
                            data: {
                                pos_register_id: $("#regSelect").val(),
                                opening_cash: $("#openingCash").val()
                            }
                        });

                        if (res.ok) {
                            toast(res.message || "Opened");
                            closeModal("openRegModal");
                            await loadRegisterStatus();
                        }
                    } catch (xhr) {
                        toast(xhr?.responseJSON?.message || "Failed", "error");
                    }
                });

                $("#btnCloseReg").on("click", function() {
                    if (!session) return toast("No open session", "error");
                    $("#closeSessTxt").text("#" + session.id);
                    openModal("closeRegModal");
                });

                $("#btnCloseRegConfirm").on("click", async function() {
                    if (!session) return toast("No open session", "error");
                    try {
                        const res = await $.ajax({
                            url: "{{ route('store-panel.pos.register.close') }}",
                            type: "POST",
                            data: {
                                session_id: session.id,
                                closing_cash: $("#closingCash").val(),
                                declared_tenders: $("#declaredTenders").val().trim()
                                    ? JSON.parse($("#declaredTenders").val().trim())
                                    : {}
                            }
                        });

                        if (res.ok) {
                            toast(res.message || "Closed");
                            closeModal("closeRegModal");
                            session = null;
                            await loadRegisterStatus();
                        }
                    } catch (xhr) {
                        toast(xhr?.responseJSON?.message || "Failed", "error");
                    }
                });

                $(document).on("keydown", function(e) {
                    if (e.key === "F2") {
                        e.preventDefault();
                        focusSearch();
                    }
                    if (e.key === "F4") {
                        e.preventDefault();
                        if (!cart.length) return toast("Cart is empty.", "error");
                        $("#btnPay").click();
                    }
                    if (e.key === "F6") {
                        e.preventDefault();
                        holdCart();
                    }
                    if (e.key === "Escape") {
                        $(".fixed.z-\\[9999\\]").addClass("hidden");
                    }
                    if (e.ctrlKey && e.key === "Enter") {
                        e.preventDefault();
                        saveSale();
                    }
                });

                $(document).on("focus", ".pm-amount", function() {
                    setCalcTargetEl($(this));
                });

                $(document).on("blur", ".pm-amount", function() {
                    $("#calcTarget").text($activeAmount ? "Focused amount" : "Last amount");
                });

                $(document).on("click", "[data-num]", function() {
                    calcPressNum($(this).attr("data-num"));
                });

                $(document).on("click", "[data-op]", function() {
                    calcPressOp($(this).attr("data-op"));
                });

                $(document).on("click", "[data-act]", function() {
                    const act = $(this).attr("data-act");
                    if (act === "eq") return calcEq();
                    if (act === "back") return calcBack();
                    if (act === "clear") return calcReset(true);
                    if (act === "pct") return calcPct();
                    if (act === "use") return calcUseToPayment();
                });

                $(document).on("click", "[data-calc-add]", function() {
                    calcAdd($(this).attr("data-calc-add"));
                });

                $(document).on("click", "[data-q]", function() {
                    const q = $(this).attr("data-q");
                    if (q === "due" || q === "grand" || q === "paid") return calcFillFrom(q);
                    if (q === "round100") return calcRound(100);
                    if (q === "round500") return calcRound(500);
                    if (q === "round1000") return calcRound(1000);
                });

                $("#btnCalcUse").on("click", calcUseToPayment);
                $("#btnCalcClear").on("click", () => calcReset(true));

                $(document).on("keydown", function(e) {
                    if ($("#payModal").hasClass("hidden")) return;

                    const tag = (e.target?.tagName || "").toLowerCase();

                    if (e.key === "Enter" && e.ctrlKey) {
                        e.preventDefault();
                        calcUseToPayment();
                        return;
                    }

                    if (e.key === "Enter" && !e.shiftKey && !e.altKey && !e.ctrlKey) {
                        if (tag === "textarea") return;
                        e.preventDefault();
                        $("#btnConfirmPay").trigger("click");
                        return;
                    }

                    if (e.key === "Backspace") {
                        if (tag === "input" || tag === "textarea") return;
                        e.preventDefault();
                        return calcBack();
                    }

                    if (tag === "input" || tag === "select" || tag === "textarea") return;

                    if ("0123456789".includes(e.key)) return calcPressNum(e.key);
                    if (e.key === ".") return calcPressNum(".");
                    if (["+", "-", "*", "/"].includes(e.key)) return calcPressOp(e.key);
                    if (e.key === "=") return calcEq();
                });

                loadRegisterStatus();
                renderCart();

                if (defC?.id) {
                    setCustomer({
                        id: defC.id,
                        name: defC.name,
                        mobile: defC.phone || defC.mobile || null
                    });
                }

                focusSearch();
                calcReset(true);
            })();
        </script>
    </div>

    @include('store-panel::layouts.partials.footer')
</body>

</html>
