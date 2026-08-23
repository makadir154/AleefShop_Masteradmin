{{-- resources/views/pos_returns/fullscreen.blade.php --}}
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>POS Return • {{ restaurant('name', 'My Shop') }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <style>
        :root {
            --primary: #107980;
            --primary-dark: #0d665d;
            --primary-soft: rgba(0, 134, 143, .10);
            --return: #dc2626;
            --return-dark: #b91c1c;
            --soft: #f5f8f7;
            --border: #dfe7e5;
            --border-soft: #edf3f2;
            --text: #0f172a;
            --muted: #64748b;
            --ring: rgba(0, 134, 143, .14);
            --gradient: linear-gradient(135deg, #107980 0%, #0d665d 100%);
        }

        * { box-sizing: border-box; }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        body {
            min-height: 100dvh;
            background: var(--soft);
            color: var(--text);
            font-family: Inter, Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.35;
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        .page-wrap {
            height: 100dvh;
            padding: 8px;
            overflow: hidden;
        }

        .pos-shell {
            height: calc(100dvh - 16px);
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            gap: 8px;
            overflow: hidden;
        }

        .pos-titlebar {
            background: var(--gradient);
            color: #fff;
            border: 1px solid var(--primary-dark);
            min-height: 54px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 10px;
            gap: 8px;
            flex-wrap: wrap;
        }

        .brand {
            font-weight: 900;
            font-size: 15px;
            letter-spacing: .2px;
        }

        .subtitle {
            font-size: 11px;
            opacity: .92;
            margin-top: 1px;
        }

        .title-actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            justify-content: flex-end;
            align-items: center;
        }

        .title-pill,
        .title-btn,
        .title-select {
            min-height: 28px;
            height: 28px;
            padding: 2px 9px;
            border: 1px solid rgba(255, 255, 255, .20);
            background: rgba(255, 255, 255, .10);
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 800;
            border-radius: 0;
            outline: none;
        }

        .title-select {
            color: #0f172a;
            background: #fff;
            border-color: rgba(255,255,255,.50);
            min-width: 120px;
        }

        .title-btn:hover {
            color: #fff;
            background: rgba(255,255,255,.16);
        }

        .pos-app {
            min-height: 0;
            height: 100%;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 420px;
            gap: 8px;
            overflow: hidden;
        }

        .pos-panel {
            background: #fff;
            border: 1px solid var(--border);
            min-height: 0;
            height: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .panel-head {
            padding: 8px 10px;
            border-bottom: 1px solid var(--border);
            background: #fcfffe;
            flex: 0 0 auto;
        }

        .panel-title {
            font-weight: 900;
            font-size: 13px;
            margin: 0;
        }

        .panel-subtitle {
            font-size: 11px;
            color: var(--muted);
            margin-top: 1px;
        }

        .form-control,
        .form-select,
        .in {
            width: 100%;
            max-width: 100%;
            border-radius: 0 !important;
            min-height: 30px !important;
            height: 30px !important;
            padding: 2px 7px !important;
            font-size: 12px !important;
            box-shadow: none !important;
            border: 1px solid var(--border);
            background: #fff;
            outline: none;
        }

        .search-input {
            height: 36px !important;
            min-height: 36px !important;
            font-size: 13px !important;
            padding-left: 9px !important;
        }

        .form-control:focus,
        .form-select:focus,
        .in:focus,
        .search-input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 .12rem var(--ring) !important;
            outline: none !important;
        }

        .btn {
            border-radius: 0 !important;
            min-height: 30px !important;
            height: 30px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            border: 1px solid var(--border);
            background: #fff;
            color: #334155;
            font-weight: 800;
        }

        .btn:hover {
            background: #f8fafc;
        }

        .btn-pos {
            background: var(--primary) !important;
            border-color: var(--primary) !important;
            color: #fff !important;
            font-weight: 900 !important;
        }

        .btn-pos:hover {
            background: var(--primary-dark) !important;
            border-color: var(--primary-dark) !important;
        }

        .btn-return {
            background: var(--return) !important;
            border-color: var(--return) !important;
            color: #fff !important;
            font-weight: 900 !important;
        }

        .btn-return:hover {
            background: var(--return-dark) !important;
            border-color: var(--return-dark) !important;
        }

        .btn-soft {
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            color: #334155 !important;
            font-weight: 800 !important;
        }

        .btn-danger-soft {
            background: #fff !important;
            border: 1px solid #fecaca !important;
            color: #dc2626 !important;
            font-weight: 800 !important;
        }

        .kbd {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 20px;
            padding: 2px 7px;
            border: 1px solid #dbe2ea;
            background: #fff;
            font-size: 11px;
            font-weight: 900;
            color: #334155;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        .right-wrap {
            height: 100%;
            min-height: 0;
            padding: 8px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            overflow-y: auto;
            overflow-x: hidden;
            background: #fff;
            border: 1px solid var(--border);
        }

        .info-box,
        .summary-box {
            border: 1px solid var(--border);
            background: #fff;
            padding: 8px;
            flex: 0 0 auto;
        }

        .box-title {
            font-weight: 900;
            font-size: 13px;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .box-subtitle {
            font-size: 11px;
            color: var(--muted);
            margin-top: -2px;
            margin-bottom: 6px;
        }

        .cart-area {
            flex: 1 1 auto;
            min-height: 0;
            padding: 8px;
            overflow: hidden;
            display: flex;
        }

        .cart-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow: auto;
            border: 1px solid var(--border);
            background: #fff;
        }

        .cart-table {
            margin-bottom: 0;
            min-width: 820px;
            width: 100%;
            border-collapse: collapse;
        }

        .cart-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
            padding: 6px 7px !important;
            font-size: 11px;
            font-weight: 900;
            color: #334155;
        }

        .cart-table td {
            padding: 5px 7px !important;
            font-size: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .cart-table .sl-col {
            width: 44px;
            text-align: center;
            color: #64748b;
        }

        .cart-product-title {
            font-weight: 900;
            line-height: 1.2;
        }

        .cart-meta {
            color: var(--muted);
            font-size: 10.5px;
            margin-top: 1px;
        }

        .pos-empty {
            text-align: center;
            color: #6b7280;
            padding: 28px 10px !important;
            font-size: 12px;
        }

        .row-line,
        .mini-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin: 4px 0;
        }

        .label,
        .mini-label {
            color: var(--muted);
            font-size: 12px;
        }

        .value,
        .mini-value {
            font-weight: 900;
            font-variant-numeric: tabular-nums;
        }

        .summary-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
        }

        .grand-card {
            background: var(--return);
            color: #fff;
            padding: 10px;
            border: 1px solid var(--return-dark);
        }

        .grand-card .mini-label {
            color: rgba(255,255,255,.82);
        }

        .grand-card .mini-value {
            font-size: 24px;
        }

        .actions-sticky {
            margin-top: auto;
            display: grid;
            gap: 6px;
            position: sticky;
            bottom: 0;
            background: #fff;
            padding-top: 6px;
        }

        .suggest-box {
            border: 1px solid var(--border);
            background: #fff;
            max-height: 240px;
            overflow: auto;
        }

        .pos-border {
            border: 1px solid var(--border) !important;
        }

        .pos-shadow {
            box-shadow: none !important;
        }

        .scroll-slim::-webkit-scrollbar,
        .cart-scroll::-webkit-scrollbar,
        .right-wrap::-webkit-scrollbar,
        .modal-body::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .scroll-slim::-webkit-scrollbar-thumb,
        .cart-scroll::-webkit-scrollbar-thumb,
        .right-wrap::-webkit-scrollbar-thumb,
        .modal-body::-webkit-scrollbar-thumb {
            background: #cbd5e1;
        }

        .scroll-slim::-webkit-scrollbar-track,
        .cart-scroll::-webkit-scrollbar-track,
        .right-wrap::-webkit-scrollbar-track,
        .modal-body::-webkit-scrollbar-track {
            background: #f8fafc;
        }

        .toast {
            background: #fff;
            border: 1px solid var(--border);
            box-shadow: 0 12px 24px rgba(15,23,42,.12);
            padding: 9px 11px;
            min-width: 240px;
            font-weight: 800;
            font-size: 12px;
        }

        .toast.ok {
            border-color: #bbf7d0;
            color: #166534;
        }

        .toast.err {
            border-color: #fecaca;
            color: #991b1b;
        }

        .modal-body {
            max-height: calc(100dvh - 130px);
            overflow: auto;
        }

        input[type=number]::-webkit-outer-spin-button,
        input[type=number]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            -moz-appearance: textfield;
        }

        @media (max-width: 1180px) {
            html,
            body {
                overflow: auto;
            }

            .page-wrap {
                height: auto;
                min-height: 100dvh;
            }

            .pos-shell {
                height: auto;
                min-height: calc(100dvh - 16px);
            }

            .pos-app {
                grid-template-columns: 1fr;
            }

            .right-wrap {
                height: auto;
                overflow: visible;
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

<body>
    <div id="app" class="page-wrap">
        <div class="pos-shell">

            {{-- TITLE BAR --}}
            <header class="pos-titlebar">
                <div>
                    <div class="brand">{{ restaurant('name', 'My Shop') }} • Sale Return POS</div>
                    <div class="subtitle">
                        Refund • Exchange • Adjustment • Thermal Slip • <span class="mono">F2</span> invoice • <span class="mono">F4</span> settle
                    </div>
                </div>

                <div class="title-actions">
                    <select id="mode" class="title-select">
                        <option value="refund">Refund</option>
                        <option value="exchange">Exchange</option>
                        <option value="adjustment">Adjustment</option>
                    </select>

                    <button id="btnFocusInv" class="title-btn" type="button">Invoice F2</button>
                    <button id="btnPay" class="title-btn" type="button">Settle F4</button>

                    <a href="{{ url('/') }}" class="title-btn">Back</a>
                </div>
            </header>

            <main class="pos-app">

                {{-- LEFT CART AREA --}}
                <section class="pos-panel">
                    <div class="panel-head flex items-center justify-between gap-3">
                        <div>
                            <div class="panel-title">Return Cart</div>
                            <div class="panel-subtitle">
                                Invoice return auto-checks available qty. Direct return can be added from product search.
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="text-xs text-gray-600">Lines: <b id="cartCount" class="mono">0</b></div>
                            <button id="btnClear" class="btn btn-soft" type="button">Clear</button>
                        </div>
                    </div>

                    <div class="cart-area">
                        <div class="cart-scroll">
                            <table class="cart-table">
                                <thead>
                                    <tr>
                                        <th class="sl-col">SL</th>
                                        <th class="text-left">Product</th>
                                        <th class="text-right" style="width:130px">Price</th>
                                        <th class="text-right" style="width:115px">Qty</th>
                                        <th class="text-right" style="width:130px">Total</th>
                                        <th class="text-right" style="width:54px">×</th>
                                    </tr>
                                </thead>

                                <tbody id="cartTbody">
                                    <tr>
                                        <td colspan="6" class="pos-empty">No return items</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- RIGHT WORK AREA --}}
                <aside class="right-wrap">

                    {{-- Invoice --}}
                    <div class="info-box">
                        <div class="box-title">Invoice Return</div>
                        <div class="box-subtitle">Load invoice and add sold items to return cart.</div>

                        <div class="grid grid-cols-[minmax(0,1fr)_78px] gap-2">
                            <input id="invoiceInput" class="form-control search-input mono"
                                placeholder="Invoice No e.g. INV-2025-000001" autocomplete="off">
                            <button id="btnLoadInvoice" class="btn btn-soft" type="button" style="height:36px!important;min-height:36px!important">Load</button>
                        </div>

                        <div class="mt-2 text-xs text-gray-600">
                            Invoice: <b class="mono" id="invTxt">-</b>
                            <span class="mx-1">•</span>
                            Customer: <b class="mono" id="custTxt">-</b>
                        </div>
                    </div>

                    {{-- Invoice items --}}
                    <div class="info-box flex-1 min-h-[180px] overflow-hidden flex flex-col">
                        <div class="box-title">Invoice Items</div>
                        <div class="box-subtitle">Available qty = Sold - Returned</div>

                        <div id="invoiceItems" class="grid gap-2 overflow-auto scroll-slim pr-1">
                            <div class="pos-empty">Load an invoice to start…</div>
                        </div>
                    </div>

                    {{-- Direct search --}}
                    <div class="info-box">
                        <div class="box-title">Direct Return</div>
                        <div class="box-subtitle">Use only when no invoice is available.</div>

                        <input id="productSearch" class="form-control search-input"
                            placeholder="Search product name / sku / barcode / code" autocomplete="off">

                        <div id="productSuggest" class="mt-2 suggest-box hidden"></div>
                    </div>

                    {{-- Summary --}}
                    <div class="summary-box">
                        <div class="box-title">Return Summary</div>

                        <div class="row-line">
                            <span class="label">Subtotal</span>
                            <span id="subTotal" class="value mono">0.00</span>
                        </div>

                        <div class="summary-split mt-2">
                            <div>
                                <div class="label mb-1">Discount</div>
                                <input id="discount" type="number" step="0.01" min="0" value="0"
                                    class="form-control text-end mono fw-bold">
                            </div>

                            <div>
                                <div class="label mb-1">VAT</div>
                                <input id="vat" type="number" step="0.01" min="0" value="0"
                                    class="form-control text-end mono fw-bold">
                            </div>
                        </div>
                    </div>

                    <div class="grand-card">
                        <div class="mini-line">
                            <span class="mini-label">Return Total</span>
                            <span id="grandTotal" class="mini-value mono">0.00</span>
                        </div>
                    </div>

                    <div class="info-box">
                        <div class="grid grid-cols-1 gap-2">
                            <div>
                                <div class="label mb-1">Reason</div>
                                <input id="reason" class="form-control" placeholder="Damaged / Expired / Wrong item">
                            </div>

                            <div>
                                <div class="label mb-1">Note</div>
                                <input id="note" class="form-control" placeholder="Optional note">
                            </div>
                        </div>
                    </div>

                    <div class="actions-sticky">
                        <button id="btnSettle" class="btn btn-pos" type="button" style="height:36px!important;min-height:36px!important">
                            Settle / Save <span class="kbd ml-1">F4</span>
                        </button>
                    </div>
                </aside>
            </main>
        </div>

        {{-- TOAST --}}
        <div id="toastContainer" class="fixed top-3 right-3 z-[9999] grid gap-2"></div>

        {{-- SETTLE MODAL --}}
        <div id="settleModal" class="fixed inset-0 z-[9999] hidden">
            <div class="absolute inset-0 bg-black/50"></div>

            <div class="relative mx-auto mt-3 w-[98vw] max-w-[1320px] bg-white border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-lg font-black">Settle Return</div>
                        <div class="text-xs text-gray-500">Refund / Exchange / Adjustment</div>
                    </div>

                    <button class="btn btn-soft" data-close="settleModal" type="button">×</button>
                </div>

                <div class="p-4 modal-body grid grid-cols-12 gap-3">

                    {{-- LEFT SUMMARY --}}
                    <div class="col-span-12 lg:col-span-4 grid gap-3">
                        <div class="summary-box">
                            <div class="row-line">
                                <span class="label">Return Total</span>
                                <span class="mono text-2xl font-black" id="mReturnTotal">0.00</span>
                            </div>

                            <div id="exchangeBox" class="mt-3 hidden">
                                <div class="row-line">
                                    <span class="label">Exchange Sale Total</span>
                                    <span class="mono font-black" id="mExchangeTotal">0.00</span>
                                </div>

                                <div class="row-line">
                                    <span class="label">Difference</span>
                                    <span class="mono font-black" id="mDiff">0.00</span>
                                </div>

                                <div class="text-xs text-gray-500 mt-1">
                                    Diff > 0: customer pays. Diff < 0: refund/adjust.
                                </div>
                            </div>

                            <div id="adjustBox" class="mt-3 hidden">
                                <div class="text-xs text-gray-500">
                                    Adjustment mode: refund cash না দিয়ে customer credit/store balance এ যাবে।
                                </div>
                            </div>
                        </div>

                        <div class="info-box">
                            <div class="label mb-1">Register</div>
                            <select id="regSelect" class="form-select">
                                <option value="">-- None --</option>
                                @foreach ($registers as $rg)
                                    <option value="{{ $rg->id }}">
                                        {{ $rg->name }}{{ $rg->location ? " - {$rg->location}" : '' }}
                                    </option>
                                @endforeach
                            </select>

                            <div class="text-xs text-gray-500 mt-1">
                                Session can be resolved automatically in service/controller.
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT SETTLEMENT --}}
                    <div class="col-span-12 lg:col-span-8 grid gap-3">

                        <div id="exchangePanel" class="info-box hidden">
                            <div class="box-title">Exchange Sale Items</div>
                            <div class="box-subtitle">Add new products given in exchange.</div>

                            <input id="exchangeSearch" class="form-control search-input"
                                placeholder="Search product to add for exchange">

                            <div id="exchangeSuggest" class="mt-2 suggest-box hidden"></div>

                            <div class="mt-3 border border-gray-200 bg-gray-50 p-3">
                                <div class="box-title">Exchange Cart</div>
                                <div id="exchangeCart" class="mt-2 grid gap-2"></div>
                            </div>
                        </div>

                        <div id="refundPanel" class="info-box">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="box-title !mb-0" id="payTitle">Refund / Settlement Payments</div>
                                    <div class="box-subtitle !mb-0" id="payHint">Refund হলে multi-account possible</div>
                                </div>

                                <button id="btnAddRefundRow" class="btn btn-soft" type="button">+ Add</button>
                            </div>

                            <div class="mt-3 border border-gray-200 bg-gray-50 p-3 hidden" id="payNeedBox">
                                <div class="row-line">
                                    <span class="label font-bold" id="payNeedLabel">Need</span>
                                    <span class="mono font-black text-sm" id="payNeedAmount">@storeCurrency() 0.00</span>
                                </div>

                                <div class="text-xs text-gray-500 mt-1" id="payNeedNote">Auto match করতে amount ঠিক করুন</div>
                                <div class="text-xs text-gray-500 mt-1">
                                    Paid/Entered: <b class="mono" id="payEntered">@storeCurrency() 0.00</b>
                                </div>
                            </div>

                            <div id="refundRows" class="mt-4 grid gap-2"></div>

                            <div class="mt-4 flex justify-end gap-2">
                                <button class="btn btn-soft" data-close="settleModal" type="button" style="height:36px!important;min-height:36px!important">Cancel</button>
                                <button id="btnConfirmSave" class="btn btn-pos" type="button" style="height:36px!important;min-height:36px!important">
                                    Confirm & Save
                                </button>
                            </div>

                            <div class="text-xs text-gray-500 mt-2" id="payFooter">
                                Refund total auto-match করতে amount adjust করুন।
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- payment transaction accounts only --}}
        <script>
            window.__ACCOUNTS__ = @json(($accounts ?? collect())->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'account_no' => $a->account_no,
                'provider' => $a->provider,
            ])->values());
        </script>

        <script>

            (function() {
                $.ajaxSetup({
                    headers: {
                        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                    }
                });

                const money = n => (Number(n || 0)).toFixed(2);
                const num = n => Number(n || 0);

                function esc(s) {
                    return (s ?? "").toString()
                        .replaceAll("&", "&amp;").replaceAll("<", "&lt;")
                        .replaceAll(">", "&gt;").replaceAll('"', "&quot;")
                        .replaceAll("'", "&#039;");
                }

                function toast(msg, type = "success") {
                    const $c = $("#toastContainer");
                    const $t = $(`
                        <div class="toast ${type==='error'?'err':'ok'} flex items-start justify-between gap-3 min-w-[260px]">
                            <div>${msg}</div>
                            <button class="text-gray-600 hover:text-gray-900 font-black">✕</button>
                        </div>
                    `);
                    $t.find("button").on("click", () => $t.remove());
                    $c.append($t);
                    setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
                }

                function openModal(id) {
                    $("#" + id).removeClass("hidden");
                }

                function closeModal(id) {
                    $("#" + id).addClass("hidden");
                }
                $(document).on("click", "[data-close]", function() {
                    closeModal($(this).attr("data-close"));
                });

                $("#settleModal").on("click", function(e) {
                    if (e.target === this) closeModal("settleModal");
                });

                // ----------------- state -----------------
                let sale = null;
                let invoiceItems = [];
                let cart = [];
                let exchangeCart = [];
                let suggestReq = null;
                let exReq = null;
                let saving = false;

                // ----------------- totals -----------------
                function round2(n) {
                    return Math.round((Number(n || 0) + Number.EPSILON) * 100) / 100;
                }

                function totalsReturn() {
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

                function totalsExchange() {
                    const total = exchangeCart.reduce((s, r) => s + (num(r.qty) * num(r.price)), 0);
                    return {
                        total
                    };
                }

                function diffAmount() {
                    const rt = totalsReturn().grand;
                    const et = totalsExchange().total;
                    return round2(et - rt); // exchange - return
                }

                function refundSum() {
                    let s = 0;
                    $("#refundRows .rf-amount").each(function() {
                        s += num($(this).val());
                    });
                    return round2(s);
                }

                function clearRefundRows() {
                    $("#refundRows").html("");
                }

                function setFirstRefundAmount(val) {
                    const $first = $("#refundRows .rf-row:first .rf-amount");
                    if ($first.length) $first.val(money(val));
                }

                function ensureOneRefundRow() {
                    if ($("#refundRows .rf-row").length === 0) addRefundRow();
                }

                // ----------------- UI label logic -----------------
                function updatePaymentUI() {
                    const mode = $("#mode").val();
                    const rt = totalsReturn().grand;
                    const et = totalsExchange().total;
                    const diff = diffAmount();

                    $("#exchangePanel").toggleClass("hidden", mode !== "exchange");
                    $("#exchangeBox").toggleClass("hidden", mode !== "exchange");
                    $("#adjustBox").toggleClass("hidden", mode !== "adjustment");

                    if (mode === "exchange") {
                        $("#mExchangeTotal").text(money(et));
                        $("#mDiff").text(money(diff));
                    }

                    if (mode === "adjustment") {
                        $("#refundPanel").addClass("hidden");
                        $("#payNeedBox").addClass("hidden");
                        clearRefundRows();
                        return;
                    }

                    $("#refundPanel").removeClass("hidden");

                    // entered sum
                    $("#payEntered").text("@storeCurrency() " + money(refundSum()));

                    if (mode === "refund") {
                        $("#payTitle").text("Refund Payments");
                        $("#payHint").text("Refund হলে multi-account possible");
                        $("#payNeedLabel").text("Refund Amount");
                        $("#payNeedAmount").text("@storeCurrency() " + money(rt));
                        $("#payNeedNote").text("Total refund amount = Return Total");
                        $("#payFooter").text("Refund total auto-match করতে “amount” adjust করুন।");
                        $("#payNeedBox").removeClass("hidden");

                        ensureOneRefundRow();
                        setFirstRefundAmount(rt);
                        $("#payEntered").text("@storeCurrency() " + money(refundSum()));
                        return;
                    }

                    // exchange
                    const need = Math.abs(diff);

                    if (need <= 0.0001) {
                        $("#payTitle").text("No Settlement Needed");
                        $("#payHint").text("Difference = 0, so no payment required");
                        $("#payNeedBox").addClass("hidden");
                        clearRefundRows();
                        return;
                    }

                    $("#payNeedBox").removeClass("hidden");

                    if (diff > 0) {
                        $("#payTitle").text("Customer Payment (Extra)");
                        $("#payHint").text("Customer pays the difference (Exchange > Return)");
                        $("#payNeedLabel").text("Customer Pays");
                        $("#payNeedAmount").text("@storeCurrency() " + money(need));
                        $("#payNeedNote").text("Receive this amount from customer");
                        $("#payFooter").text("Customer pay auto-match করতে “amount” adjust করুন।");
                    } else {
                        $("#payTitle").text("Refund Payments (Difference)");
                        $("#payHint").text("Refund the difference (Return > Exchange)");
                        $("#payNeedLabel").text("Refund Amount");
                        $("#payNeedAmount").text("@storeCurrency() " + money(need));
                        $("#payNeedNote").text("Pay this amount to customer");
                        $("#payFooter").text("Refund difference auto-match করতে “amount” adjust করুন।");
                    }

                    ensureOneRefundRow();
                    setFirstRefundAmount(need);
                    $("#payEntered").text("@storeCurrency() " + money(refundSum()));
                }

                // ----------------- render cart -----------------
                function renderCart() {
                    $("#cartCount").text(cart.length);

                    if (!cart.length) {
                        $("#cartTbody").html(
                            `<tr><td colspan="6" class="pos-empty">No return items</td></tr>`
                        );
                    } else {
                        const rows = cart.map((r, i) => {
                            const line = num(r.qty) * num(r.price);
                            const invMeta = r.sale_item_id ?
                                `<div class="cart-meta">INV Line #${r.sale_item_id} • Avail: ${money(r.available_qty)}</div>` :
                                `<div class="cart-meta">Direct Return</div>`;
                            const codes =
                                `<div class="cart-meta">${esc(r.sku||'-')}${r.barcode?` • ${esc(r.barcode)}`:''}${r.product_code?` • ${esc(r.product_code)}`:''}</div>`;

                            return `
                                <tr>
                                    <td class="sl-col mono font-bold">${i + 1}</td>

                                    <td>
                                        <div class="cart-product-title">${esc(r.name)}</div>
                                        ${codes}
                                        ${invMeta}
                                    </td>

                                    <td>
                                        <input class="form-control text-end mono fw-bold"
                                            type="number" step="0.01" min="0" value="${money(r.price)}" data-price="${r.key}">
                                    </td>

                                    <td>
                                        <input class="form-control text-end mono fw-bold"
                                            type="number" step="0.001" min="0.001" value="${Number(r.qty).toFixed(3)}" data-qty="${r.key}">
                                    </td>

                                    <td class="text-end mono fw-bold">${money(line)}</td>

                                    <td class="text-end">
                                        <button type="button" class="btn btn-danger-soft"
                                            data-remove="${r.key}">×</button>
                                    </td>
                                </tr>
                            `;
                        }).join("");
                        $("#cartTbody").html(rows);
                    }

                    const t = totalsReturn();
                    $("#subTotal").text(money(t.sub));
                    $("#grandTotal").text(money(t.grand));
                    $("#mReturnTotal").text(money(t.grand));

                    updatePaymentUI();
                }

                function renderExchangeCart() {
                    if (!exchangeCart.length) {
                        $("#exchangeCart").html(`<div class="text-sm text-gray-500">No exchange items</div>`);
                    } else {
                        $("#exchangeCart").html(exchangeCart.map(r => {
                            const line = num(r.qty) * num(r.price);
                            return `
                                <div class="pos-border bg-white p-2 flex items-center gap-2">
                                    <div class="flex-1 min-w-0">
                                        <div class="font-extrabold truncate">${esc(r.name)}</div>
                                        <div class="text-xs text-gray-500 mono truncate">${esc(r.sku||'-')}</div>
                                    </div>

                                    <input class="in !h-10 w-[110px] text-right mono font-extrabold ex-qty"
                                        data-ex-qty="${r.key}" type="number" step="0.001" min="0.001" value="${Number(r.qty).toFixed(3)}">

                                    <input class="in !h-10 w-[140px] text-right mono font-extrabold ex-price"
                                        data-ex-price="${r.key}" type="number" step="0.01" min="0" value="${money(r.price)}">

                                    <div class="w-[130px] text-right mono font-black">@storeCurrency() ${money(line)}</div>

                                    <button class="h-10 w-10 pos-border bg-white hover:bg-red-50 font-black text-red-600 ex-del"
                                        data-ex-del="${r.key}" type="button">✕</button>
                                </div>
                            `;
                        }).join(""));
                    }

                    updatePaymentUI();
                }

                // ----------------- cart ops -----------------
                function makeKey(type, id) {
                    return `${type}:${id}`;
                }

                function addReturnItem(item) {
                    const idx = cart.findIndex(x => Number(x.product_id) === Number(item.product_id) &&
                        Number(x.sale_item_id || 0) === Number(item.sale_item_id || 0));
                    if (idx >= 0) {
                        cart[idx].qty = num(cart[idx].qty) + num(item.qty || 1);
                    } else {
                        cart.push(item);
                    }
                    renderCart();
                }

                function removeReturnItem(key) {
                    cart = cart.filter(x => x.key !== key);
                    renderCart();
                }

                function setReturnQty(key, qty) {
                    const idx = cart.findIndex(x => x.key === key);
                    if (idx < 0) return;
                    qty = Math.max(0.001, num(qty));

                    if (cart[idx].sale_item_id && qty > num(cart[idx].available_qty)) {
                        qty = num(cart[idx].available_qty);
                        toast("Qty limited by invoice available qty.", "error");
                    }

                    cart[idx].qty = qty;
                    renderCart();
                }

                function setReturnPrice(key, price) {
                    const idx = cart.findIndex(x => x.key === key);
                    if (idx < 0) return;
                    cart[idx].price = Math.max(0, num(price));
                    renderCart();
                }

                function clearAll() {
                    cart = [];
                    exchangeCart = [];
                    sale = null;
                    invoiceItems = [];

                    $("#invTxt").text("-");
                    $("#custTxt").text("-");

                    $("#invoiceItems").html(
                        `<div class="px-4 py-10 text-center text-gray-500">Load an invoice to start…</div>`
                    );
                    $("#invoiceInput").val("");

                    $("#productSearch").val("");
                    $("#productSuggest").addClass("hidden").html("");

                    $("#discount").val("0");
                    $("#vat").val("0");
                    $("#reason").val("");
                    $("#note").val("");

                    clearRefundRows();
                    addRefundRow();

                    renderCart();
                    renderExchangeCart();
                    updatePaymentUI();
                }

                // ----------------- invoice load -----------------
                async function loadInvoice() {
                    const inv = ($("#invoiceInput").val() || "").trim();
                    if (!inv) return toast("Enter invoice no.", "error");

                    $("#invoiceItems").html(`<div class="px-4 py-10 text-center text-gray-500">Loading invoice…</div>`);

                    try {
                        const res = await $.get("{{ route('store-panel.pos_return.invoice.find') }}", {
                            invoice_no: inv
                        });

                        if (!res.ok) {
                            $("#invoiceItems").html(
                                `<div class="px-4 py-10 text-center text-gray-500">${esc(res.message||'Not found')}</div>`
                            );
                            sale = null;
                            invoiceItems = [];
                            $("#invTxt").text("-");
                            $("#custTxt").text("-");
                            return;
                        }

                        sale = res.sale;
                        invoiceItems = res.items || [];

                        $("#invTxt").text(sale.invoice_no || inv);

                        if (sale.customer && (sale.customer.name || sale.customer.phone)) {
                            $("#custTxt").text(`${sale.customer.name || '-'}${sale.customer.phone ? ' • ' + sale.customer.phone : ''}`);
                        } else {
                            $("#custTxt").text(sale.customer_id ? ("#" + sale.customer_id) : "-");
                        }

                        if (!invoiceItems.length) {
                            $("#invoiceItems").html(`<div class="px-4 py-10 text-center text-gray-500">No items</div>`);
                            return;
                        }

                        $("#invoiceItems").html(invoiceItems.map(it => {
                            const avail = num(it.available_qty);
                            const disabled = avail <= 0 ? "opacity-50 pointer-events-none" : "";
                            const badge = avail <= 0 ?
                                `<span class="text-xs font-black text-red-600">No Qty</span>` :
                                `<span class="text-xs text-gray-500">Avail: <b class="mono">${money(avail)}</b></span>`;

                            return `
                                <div class="pos-border p-3 hover:bg-gray-50 ${disabled}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="font-extrabold text-gray-900 truncate">${esc(it.name)}</div>
                                            <div class="text-xs text-gray-500 mono mt-0.5">${esc(it.sku||'-')}${it.barcode?` • ${esc(it.barcode)}`:''}</div>
                                            <div class="text-xs text-gray-500 mt-1">
                                                Sold: <b class="mono">${money(it.sold_qty)}</b> •
                                                Returned: <b class="mono">${money(it.returned_qty)}</b> • ${badge}
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-lg font-black">@storeCurrency() ${money(it.unit_price)}</div>
                                            <div class="mt-2 flex items-center gap-2 justify-end">
                                                <input class="in !h-10 w-[110px] text-right mono font-extrabold inv-qty"
                                                    type="number" step="0.001" min="0.001"
                                                    value="${avail>0? "1.000":"0.000"}"
                                                    data-inv-qty="${it.sale_item_id}" ${avail<=0?'disabled':''}>
                                                <button class="h-10 px-3 pos-border bg-white hover:bg-gray-50 font-black"
                                                    data-add-inv="${it.sale_item_id}" ${avail<=0?'disabled':''}>
                                                    Add
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join(""));

                    } catch (e) {
                        $("#invoiceItems").html(`<div class="px-4 py-10 text-center text-gray-500">Failed</div>`);
                    }
                }

                // ----------------- product search -----------------
                async function searchProducts(q, target = "productSuggest") {
                    q = (q || "").trim();
                    if (!q) {
                        $("#" + target).addClass("hidden").html("");
                        return;
                    }

                    if (target === "productSuggest") {
                        if (suggestReq) suggestReq.abort();
                        suggestReq = $.get("{{ route('store-panel.pos_return.products.search') }}", {
                            q
                        });
                    } else {
                        if (exReq) exReq.abort();
                        exReq = $.get("{{ route('store-panel.pos_return.products.search') }}", {
                            q
                        });
                    }

                    try {
                        const res = await (target === "productSuggest" ? suggestReq : exReq);
                        if (!res.ok) return;

                        const items = res.items || [];
                        if (!items.length) {
                            $("#" + target).removeClass("hidden").html(
                                `<div class="px-3 py-3 text-sm text-gray-500">No product found</div>`
                            );
                            return;
                        }

                        const html = items.map(p => `
                            <button type="button"
                                class="w-full text-left px-3 py-3 hover:bg-gray-50 border-b border-gray-100"
                                data-p='${JSON.stringify(p).replaceAll("'","&#039;")}'>
                                <div class="font-extrabold text-gray-900">${esc(p.name)}</div>
                                <div class="text-xs text-gray-500 mono">${esc(p.sku||'-')}${p.barcode?` • ${esc(p.barcode)}`:''}${p.product_code?` • ${esc(p.product_code)}`:''}</div>
                                <div class="text-xs text-gray-500 mt-1">
                                    Price: <b class="mono">@storeCurrency() ${money(p.sell_price)}</b>
                                    • Stock: <b class="mono">${num(p.stock||0)}</b>
                                </div>
                            </button>
                        `).join("");

                        $("#" + target).removeClass("hidden").html(html);
                    } catch (e) {}
                }

                // ----------------- refund rows (account only) -----------------
                function accountOptions() {
                    return (window.__ACCOUNTS__ || []).map(a => {
                        const label = [a.name, a.account_no, a.provider].filter(Boolean).join(' • ');
                        return `<option value="${a.id}">${esc(label)}</option>`;
                    }).join("");
                }

                function addRefundRow(accountId = "", amount = "", reference = "") {
                    const acc = accountOptions();

                    const $row = $(`
                        <div class="grid grid-cols-12 gap-2 items-center rf-row">
                            <select class="rf-account in col-span-12 md:col-span-6 bg-white">
                                <option value="">-- Select Payment Account --</option>
                                ${acc}
                            </select>

                            <input class="rf-amount in col-span-6 md:col-span-3 text-right mono font-extrabold"
                                type="number" step="0.01" min="0" placeholder="0.00">

                            <input class="rf-ref in col-span-5 md:col-span-2" type="text"
                                placeholder="Reference (optional)">

                            <button class="rf-del h-11 w-11 pos-border bg-white hover:bg-red-50 font-black text-red-600 col-span-1"
                                type="button">✕</button>
                        </div>
                    `);

                    if (accountId) $row.find(".rf-account").val(accountId);
                    $row.find(".rf-amount").val(amount);
                    $row.find(".rf-ref").val(reference);

                    $row.find(".rf-del").on("click", () => {
                        $row.remove();
                        updatePaymentUI();
                    });

                    $row.find(".rf-amount,.rf-account").on("input change", updatePaymentUI);
                    $("#refundRows").append($row);
                }

                function refundPayload() {
                    const pays = [];
                    $("#refundRows .rf-row").each(function() {
                        const accountId = $(this).find(".rf-account").val() || null;
                        const amount = num($(this).find(".rf-amount").val());
                        const reference = ($(this).find(".rf-ref").val() || "").trim();

                        if (amount <= 0) return;

                        pays.push({
                            account_id: accountId,
                            amount,
                            reference: reference || null
                        });
                    });
                    return pays;
                }

                // ----------------- exchange cart ops -----------------
                function addExchangeItem(p) {
                    const key = makeKey("ex", p.id);
                    const idx = exchangeCart.findIndex(x => x.key === key);
                    if (idx >= 0) {
                        exchangeCart[idx].qty = num(exchangeCart[idx].qty) + 1;
                    } else {
                        exchangeCart.push({
                            key,
                            product_id: p.id,
                            name: p.name,
                            sku: p.sku,
                            barcode: p.barcode,
                            product_code: p.product_code,
                            qty: 1,
                            price: num(p.sell_price || 0)
                        });
                    }
                    renderExchangeCart();
                }

                // ----------------- save -----------------
                async function saveReturn() {
                    if (saving) return;
                    if (!cart.length) return toast("Return cart empty.", "error");

                    const mode = $("#mode").val();
                    const rt = totalsReturn().grand;
                    const diff = diffAmount();
                    const need = round2(mode === 'refund' ? rt : Math.abs(diff));
                    const paySum = refundSum();

                    if (mode === "exchange" && exchangeCart.length === 0) {
                        toast("Exchange mode: add exchange items.", "error");
                        return;
                    }

                    if (mode === "refund") {
                        if (need > 0 && Math.abs(paySum - need) > 0.01) {
                            toast(`Refund payments must equal Return Total (@storeCurrency() ${money(need)})`, "error");
                            return;
                        }
                    } else if (mode === "exchange") {
                        if (need > 0.0001 && Math.abs(paySum - need) > 0.01) {
                            toast(`Settlement payments must equal Difference (@storeCurrency() ${money(need)})`, "error");
                            return;
                        }
                    }

                    // if there are payments, account selection recommended
                    const pays = refundPayload();
                    const needAccount = pays.some(p => !p.account_id);
                    if ((mode === "refund" || mode === "exchange") && pays.length && needAccount) {
                        toast("Please select Account for each payment row.", "error");
                        return;
                    }

                    const payload = {
                        mode: mode,
                        sale_id: sale?.id || null,
                        customer_id: sale?.customer_id || null,
                        pos_register_id: $("#regSelect").val() || null,
                        pos_register_session_id: null,

                        return_items: cart.map(r => ({
                            product_id: r.product_id,
                            sale_item_id: r.sale_item_id || null,
                            qty: num(r.qty),
                            price: num(r.price),
                        })),

                        exchange_items: (mode === "exchange") ? exchangeCart.map(r => ({
                            product_id: r.product_id,
                            qty: num(r.qty),
                            price: num(r.price),
                        })) : [],

                        refund_payments: (mode === "refund" || mode === "exchange") ? pays : [],

                        reason: ($("#reason").val() || "").trim() || null,
                        note: ($("#note").val() || "").trim() || null,

                        discount: num($("#discount").val()),
                        vat: num($("#vat").val()),
                    };

                    saving = true;
                    try {
                        const res = await $.ajax({
                            url: "{{ route('store-panel.pos_return.store') }}",
                            type: "POST",
                            data: payload
                        });

                        if (!res?.ok) {
                            toast(res?.message || "Save failed", "error");
                            saving = false;
                            return;
                        }

                        toast(res.message || "Return saved");

                        closeModal("settleModal");

                        if (res.print_url) {
                            window.open(res.print_url, "_blank");
                        }

                        clearAll();

                    } catch (xhr) {
                        toast(xhr?.responseJSON?.message || "Request failed", "error");
                    } finally {
                        saving = false;
                    }
                }

                // ----------------- events -----------------
                $("#btnFocusInv").on("click", () => $("#invoiceInput").focus().select());
                $("#btnLoadInvoice").on("click", loadInvoice);
                $("#invoiceInput").on("keydown", function(e) {
                    if (e.key === "Enter") {
                        e.preventDefault();
                        loadInvoice();
                    }
                });

                // add invoice item
                $(document).on("click", "[data-add-inv]", function() {
                    const saleItemId = Number($(this).attr("data-add-inv"));
                    const it = invoiceItems.find(x => Number(x.sale_item_id) === saleItemId);
                    if (!it) return;

                    const qtyInput = $(`[data-inv-qty="${saleItemId}"]`).val();
                    let qty = Math.max(0.001, num(qtyInput));

                    if (qty > num(it.available_qty)) {
                        qty = num(it.available_qty);
                        toast("Qty limited by available qty.", "error");
                    }

                    const key = makeKey("inv", saleItemId);

                    addReturnItem({
                        key,
                        sale_item_id: it.sale_item_id,
                        product_id: it.product_id,
                        name: it.name,
                        sku: it.sku,
                        barcode: it.barcode,
                        product_code: it.product_code,
                        available_qty: num(it.available_qty),
                        qty: qty,
                        price: num(it.unit_price || 0)
                    });
                });

                // direct search
                let st = null;
                $("#productSearch").on("input", function() {
                    clearTimeout(st);
                    st = setTimeout(() => searchProducts($(this).val(), "productSuggest"), 180);
                });

                $(document).on("click", "#productSuggest button", function() {
                    const p = $(this).data("p");
                    if (!p?.id) return;

                    const key = makeKey("dir", p.id);

                    addReturnItem({
                        key,
                        sale_item_id: null,
                        product_id: p.id,
                        name: p.name,
                        sku: p.sku,
                        barcode: p.barcode,
                        product_code: p.product_code,
                        available_qty: null,
                        qty: 1,
                        price: num(p.sell_price || 0)
                    });

                    $("#productSuggest").addClass("hidden").html("");
                    $("#productSearch").val("").focus();
                });

                // exchange search inside modal
                let et = null;
                $("#exchangeSearch").on("input", function() {
                    clearTimeout(et);
                    et = setTimeout(() => searchProducts($(this).val(), "exchangeSuggest"), 180);
                });

                $(document).on("click", "#exchangeSuggest button", function() {
                    const p = $(this).data("p");
                    if (!p?.id) return;
                    addExchangeItem(p);
                    $("#exchangeSuggest").addClass("hidden").html("");
                    $("#exchangeSearch").val("").focus();
                });

                // cart edits
                $(document).on("input", "[data-qty]", function() {
                    setReturnQty($(this).attr("data-qty"), $(this).val());
                });
                $(document).on("input", "[data-price]", function() {
                    setReturnPrice($(this).attr("data-price"), $(this).val());
                });
                $(document).on("click", "[data-remove]", function() {
                    removeReturnItem($(this).attr("data-remove"));
                });

                // exchange edits
                $(document).on("input", ".ex-qty", function() {
                    const key = $(this).attr("data-ex-qty");
                    const idx = exchangeCart.findIndex(x => x.key === key);
                    if (idx < 0) return;
                    exchangeCart[idx].qty = Math.max(0.001, num($(this).val()));
                    renderExchangeCart();
                });
                $(document).on("input", ".ex-price", function() {
                    const key = $(this).attr("data-ex-price");
                    const idx = exchangeCart.findIndex(x => x.key === key);
                    if (idx < 0) return;
                    exchangeCart[idx].price = Math.max(0, num($(this).val()));
                    renderExchangeCart();
                });
                $(document).on("click", ".ex-del", function() {
                    const key = $(this).attr("data-ex-del");
                    exchangeCart = exchangeCart.filter(x => x.key !== key);
                    renderExchangeCart();
                });

                $("#discount,#vat").on("input", renderCart);

                $("#btnClear").on("click", clearAll);

                // mode change
                $("#mode").on("change", function() {
                    const mode = $(this).val();

                    if (mode === "adjustment") {
                        toast("Adjustment: refund cash না, store credit হবে");
                        clearRefundRows();
                    } else {
                        if ($("#refundRows .rf-row").length === 0) addRefundRow();
                    }

                    updatePaymentUI();
                });

                // settle modal open
                function openSettle() {
                    if (!cart.length) return toast("Return cart empty.", "error");

                    const mode = $("#mode").val();
                    if (mode !== "adjustment" && $("#refundRows .rf-row").length === 0) addRefundRow();

                    $("#mReturnTotal").text(money(totalsReturn().grand));
                    $("#mExchangeTotal").text(money(totalsExchange().total));
                    $("#mDiff").text(money(diffAmount()));

                    updatePaymentUI();
                    openModal("settleModal");
                }

                $("#btnSettle,#btnPay").on("click", openSettle);
                $("#btnConfirmSave").on("click", saveReturn);
                $("#btnAddRefundRow").on("click", () => addRefundRow());

                // shortcuts
                $(document).on("keydown", function(e) {
                    if (e.key === "F2") {
                        e.preventDefault();
                        $("#invoiceInput").focus().select();
                    }
                    if (e.key === "F4") {
                        e.preventDefault();
                        openSettle();
                    }
                    if (e.key === "Escape") {
                        $("#settleModal").addClass("hidden");
                    }
                    if (e.ctrlKey && e.key === "Enter") {
                        e.preventDefault();
                        saveReturn();
                    }
                });

                // init
                addRefundRow();
                renderCart();
                renderExchangeCart();
                updatePaymentUI();

            })();
        
        </script>
    </div>

    @include('store-panel::layouts.partials.footer')
</body>

</html>
