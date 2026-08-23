{{-- resources/views/pos/index.blade.php --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>POS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <style>
        :root {
            --primary: #107980;
            --primary-dark: #0d665d;
            --pos-primary: #107980;
            --pos-primary-dark: #0d665d;
            --pos-primary-soft: rgba(0, 134, 143, .10);
            --pos-soft: #f5f8f7;
            --pos-border: #dfe7e5;
            --pos-border-soft: #edf3f2;
            --pos-text: #0f172a;
            --pos-muted: #64748b;
            --pos-success: #16a34a;
            --pos-danger: #dc2626;
            --pos-warning: #d97706;
            --pos-ring: rgba(0, 134, 143, .14);
            --primary-gradient: linear-gradient(135deg, #107980 0%, #0d665d 100%);
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        body {
            min-height: 100dvh;
            background: var(--pos-soft);
            color: var(--pos-text);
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
            background: var(--primary-gradient);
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
        .title-btn {
            min-height: 28px;
            height: 28px;
            padding: 2px 9px;
            border: 1px solid rgba(255, 255, 255, .18);
            background: rgba(255, 255, 255, .10);
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 800;
            border-radius: 0;
        }

        .title-btn:hover {
            color: #fff;
            background: rgba(255, 255, 255, .16);
        }

        .pos-app {
            min-height: 0;
            height: 100%;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            gap: 8px;
            overflow: hidden;
        }

        .pos-panel {
            background: #fff;
            border: 1px solid var(--pos-border);
            min-height: 0;
            height: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .panel-head {
            padding: 8px 10px;
            border-bottom: 1px solid var(--pos-border);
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
            color: var(--pos-muted);
            margin-top: 1px;
        }

        .center-top {
            padding: 8px 8px 0;
            flex: 0 0 auto;
        }

        .flags {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            margin-bottom: 6px;
        }

        .flag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 24px;
            padding: 2px 8px;
            border: 1px solid var(--pos-border);
            background: #fff;
            font-size: 11px;
            font-weight: 700;
            color: #334155;
        }

        .flag input,
        input[type="checkbox"] {
            accent-color: var(--primary);
        }

        .product-search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 92px 82px;
            gap: 6px;
            align-items: start;
        }

        .pos-search-wrap,
        .customer-wrap {
            position: relative;
        }

        .form-control,
        .form-select,
        .btn,
        .input-sm {
            border-radius: 0 !important;
            min-height: 28px !important;
            height: 28px !important;
            padding: 2px 6px !important;
            font-size: 12px !important;
            box-shadow: none !important;
        }

        .search-input {
            height: 34px !important;
            min-height: 34px !important;
            font-size: 13px !important;
            padding-left: 9px !important;
        }

        .form-control:focus,
        .form-select:focus,
        .search-input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 .12rem var(--pos-ring) !important;
            outline: none !important;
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

        .suggest {
            position: absolute;
            top: calc(100% + 2px);
            left: 0;
            right: 0;
            z-index: 2100;
            display: none;
            background: #fff;
            border: 1px solid var(--pos-border);
            box-shadow: 0 10px 20px rgba(15, 23, 42, .08);
            max-height: 260px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .suggest-item {
            padding: 7px 8px;
            cursor: pointer;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12px;
        }

        .suggest-item:hover,
        .suggest-item.active {
            background: var(--pos-primary-soft);
        }

        .suggest-title {
            font-weight: 900;
            color: #0f172a;
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .suggest-meta {
            margin-top: 2px;
            color: #64748b;
            font-size: 11px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .suggest-price {
            color: var(--primary);
            font-weight: 900;
            white-space: nowrap;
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
            border: 1px solid var(--pos-border);
            background: #fff;
        }

        .cart-table {
            margin-bottom: 0;
            min-width: 760px;
        }

        .cart-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #f8fafc;
            border-bottom: 1px solid var(--pos-border);
            white-space: nowrap;
            padding: 5px 6px !important;
            font-size: 11px;
        }

        .cart-table td {
            padding: 4px 6px !important;
            font-size: 12px;
            vertical-align: middle;
        }

        .cart-product-title {
            font-weight: 800;
            line-height: 1.2;
        }

        .cart-meta {
            color: var(--pos-muted);
            font-size: 10.5px;
            margin-top: 1px;
        }

        .pos-empty {
            text-align: center;
            color: #6b7280;
            padding: 28px 10px !important;
            font-size: 12px;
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
            border: 1px solid var(--pos-border);
        }

        .summary-box,
        .info-box {
            border: 1px solid var(--pos-border);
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

        .mini-line,
        .row-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin: 4px 0;
        }

        .mini-label,
        .label {
            color: var(--pos-muted);
            font-size: 12px;
        }

        .mini-value,
        .value {
            font-weight: 900;
            font-variant-numeric: tabular-nums;
        }

        .row-line.total {
            margin-top: 7px;
            padding-top: 7px;
            border-top: 1px dashed var(--pos-border);
        }

        .row-line.total .value {
            font-size: 20px;
            color: var(--primary);
        }

        .customer-card {
            display: none;
            border: 1px solid var(--pos-border);
            background: #f8fafc;
            padding: 8px;
            margin-top: 6px;
        }

        .customer-name {
            font-weight: 900;
        }

        .point-note {
            background: var(--pos-primary-soft);
            border: 1px solid rgba(0, 134, 143, .16);
            color: #0d665d;
            padding: 6px 8px;
            font-size: 11px;
            font-weight: 800;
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

        .grand-card {
            background: var(--primary);
            color: #fff;
            padding: 10px;
            border: 1px solid var(--primary-dark);
        }

        .grand-card .mini-label {
            color: rgba(255, 255, 255, .78);
        }

        .grand-card .mini-value {
            font-size: 24px;
        }

        .modal {
            z-index: 3000 !important;
        }

        .modal-backdrop {
            z-index: 2990 !important;
        }

        .modal-content {
            border: 0;
            border-radius: 0;
        }

        .modal-header {
            background: var(--primary-gradient);
            color: #fff;
            border-radius: 0;
        }

        .modal-title-sub {
            font-size: 11px;
            color: rgba(255, 255, 255, .82);
        }

        .pay-summary-box {
            border: 1px solid var(--pos-border);
            background: #f8fafc;
            padding: 10px;
        }

        .pay-point-box {
            border: 1px solid rgba(0, 134, 143, .18);
            background: var(--pos-primary-soft);
            padding: 10px;
        }

        .toast-wrap {
            position: fixed;
            top: 12px;
            right: 12px;
            z-index: 4000;
            display: grid;
            gap: 8px;
        }

        .toast-msg {
            background: #fff;
            border: 1px solid var(--pos-border);
            box-shadow: 0 12px 24px rgba(15, 23, 42, .12);
            padding: 9px 11px;
            min-width: 240px;
            font-weight: 800;
        }

        .toast-msg.ok {
            border-color: #bbf7d0;
            color: #166534;
        }

        .toast-msg.err {
            border-color: #fecaca;
            color: #991b1b;
        }

        @media (max-width: 1100px) {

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

        @media (max-width: 700px) {
            .product-search-row {
                grid-template-columns: 1fr;
            }

            .pos-titlebar {
                align-items: flex-start;
                flex-direction: column;
            }

            .title-actions {
                justify-content: flex-start;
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
    <link rel="stylesheet" href="{{ asset('store-panel/assets/standalone-theme.css') }}">
    <style id="pos-modal-viewport-fix">
        /*
         * Keep every Bootstrap POS dialog independent from the standalone theme.
         * The theme contains generic modal/layout rules that can otherwise
         * constrain dialogs to the cart column and clip their right side.
         */
        .modal-modern.modal {
            position: fixed !important;
            inset: 0 !important;
            width: 100vw !important;
            max-width: none !important;
            height: 100vh !important;
            height: 100dvh !important;
            margin: 0 !important;
            padding: 16px !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
        }

        .modal-modern.modal.show {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .modal-modern .modal-dialog {
            width: 100% !important;
            max-width: calc(100vw - 32px) !important;
            min-height: 0 !important;
            margin: auto !important;
        }

        #paymentModal .modal-dialog {
            max-width: 900px !important;
        }

        #registerSubmitModal .modal-dialog {
            max-width: 720px !important;
        }

        #onlineOrdersModal .modal-dialog {
            max-width: 1200px !important;
        }

        .modal-modern .modal-content {
            width: 100% !important;
            min-width: 0 !important;
            max-height: calc(100vh - 32px) !important;
            max-height: calc(100dvh - 32px) !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }

        .modal-modern .modal-body {
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .modal-modern .modal-header,
        .modal-modern .modal-footer {
            flex: 0 0 auto;
        }

        .modal-modern .pos-modal-close {
            width: 32px !important;
            min-width: 32px !important;
            height: 32px !important;
            min-height: 32px !important;
            margin: 0 0 0 12px !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            color: #fff !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex: 0 0 32px;
            font-size: 28px !important;
            font-weight: 400;
            line-height: 1 !important;
            opacity: .9;
            cursor: pointer;
        }

        .modal-modern .pos-modal-close:hover,
        .modal-modern .pos-modal-close:focus-visible {
            color: #fff !important;
            opacity: 1;
            outline: 2px solid rgba(255, 255, 255, .75);
            outline-offset: 1px;
        }

        #onlineOrdersModal #onlineOrderList {
            width: 100%;
            max-width: 100%;
            overflow-x: auto !important;
            overflow-y: visible;
        }

        #onlineOrdersModal #onlineOrderList > table {
            width: 100%;
            min-width: 760px;
            margin-bottom: 0;
        }

        @media (max-width: 575.98px) {
            .modal-modern.modal {
                padding: 8px !important;
            }

            .modal-modern.modal.show {
                align-items: flex-start !important;
            }

            .modal-modern .modal-dialog {
                max-width: calc(100vw - 16px) !important;
            }

            .modal-modern .modal-content {
                max-height: calc(100vh - 16px) !important;
                max-height: calc(100dvh - 16px) !important;
            }
        }
    </style>
    @include('store-panel::layouts.partials.suggestion-readability')
</head>

<body>
    <div class="page-wrap">
        <div class="pos-shell">
            <header class="pos-titlebar">
                <div>
                    <div class="brand">POS</div>
                    <div class="subtitle">Search product name / barcode / item code • customer from users • payment
                        popup • {{ number_format((float) ($pointConfig['exchange_rate'] ?? 100), 3) }} points = 1 taka</div>
                </div>
                <div class="title-actions">
                    <span class="title-pill"><i class="fa fa-user"></i> {{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'User' }}</span>
                    <span class="title-pill"><i class="fa fa-clock"></i> <span id="clockTxt"
                            class="mono">--:--:--</span></span>
                    <span class="title-pill">Register: <span id="regTxt" class="mono">Checking...</span></span>
                </div>
            </header>

            <main class="pos-app">
                <section class="pos-panel">
                    <div class="panel-head">
                        <div class="panel-title">Cart Table</div>
                        <div class="panel-subtitle">Search suggestion dropdown; select item to auto input cart. Use
                            quantity before adding.</div>
                    </div>

                    <div class="center-top">
                        <div class="flags">
                            <label class="flag"><input id="scanMode" type="checkbox" checked> Scan Mode</label>
                            <label class="flag"><input id="creditToggle" type="checkbox"> Credit</label>
                            <label class="flag"><input id="affectsStock" type="checkbox" checked> Stock Out</label>
                            <label class="flag" title="Controlled from Store Configuration">
                                <input id="allowOOS" type="checkbox" disabled
                                    @checked(\App\StorePanel\Helpers\storeConfigHelper::allowNegativeStockSale())>
                                Negative Stock {{ \App\StorePanel\Helpers\storeConfigHelper::allowNegativeStockSale() ? 'Allowed' : 'Blocked' }}
                            </label>
                            <label class="flag"><input id="autoPrint" type="checkbox" checked> Auto Print</label>
                        </div>

                        <div class="product-search-row">
                            <div class="pos-search-wrap">
                                <input id="productSearch" class="form-control search-input"
                                    placeholder="Search product name, barcode, SKU, item code" autocomplete="off">
                                <div id="productSuggest" class="suggest"></div>
                            </div>
                            <input id="quickQty" class="form-control search-input mono text-end" type="number"
                                min="0.001" step="0.001" value="1" title="Quantity">
                            <button id="btnAddFirst" type="button" class="btn btn-pos"
                                style="height:34px!important;min-height:34px!important">Add</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-1 text-muted"
                            style="font-size:11px">
                            <div><span class="mono">F2</span> search • <span class="mono">Enter</span> add selected
                                • <span class="mono">F4</span> payment popup</div>
                            <div>Items: <b id="cartCount" class="mono">0</b></div>
                        </div>
                    </div>

                    <div class="cart-area">
                        <div class="cart-scroll">
                            <table class="table cart-table">
                                <thead>
                                    <tr>
                                        <th style="width:54px">SL</th>
                                        <th>Product</th>
                                        <th class="text-end" style="width:105px">Qty</th>
                                        <th class="text-end" style="width:105px">Price</th>
                                        <th class="text-end" style="width:120px">Line Total</th>
                                        <th class="text-end" style="width:48px">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="cartBody">
                                    <tr>
                                        <td colspan="6" class="pos-empty">No items in cart.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <aside class="right-wrap">
                    <div class="info-box">
                        <div class="box-title d-flex justify-content-between align-items-center">
                            <span>POS Register</span>
                            <span class="badge {{ $openSession ? 'bg-success' : 'bg-secondary' }}" id="autoRegisterBadge">{{ $openSession ? 'Open' : 'Closed' }}</span>
                        </div>
                        <select id="registerSelect" class="form-select mb-2" {{ $openSession ? 'disabled' : '' }}>
                            @foreach ($registers ?? [] as $register)
                                <option value="{{ $register->id }}" @selected((int) ($defaultRegisterId ?? 0) === (int) $register->id)>
                                    {{ $register->name }}
                                </option>
                            @endforeach
                        </select>
                        <div id="registerOpenControls" class="{{ $openSession ? 'd-none' : '' }}">
                            <label class="mini-label">Opening Cash</label>
                            <input id="openingCash" class="form-control mono text-end mb-2" type="number" min="0" step="0.01" value="0">
                            <button id="btnOpenRegister" type="button" class="btn btn-pos w-100">Open Register</button>
                        </div>
                        <div id="registerActiveControls" class="{{ $openSession ? '' : 'd-none' }}">
                            <div class="small text-muted mb-2">Session <b id="registerSessionNo">{{ $openSession ? '#'.$openSession->id : '-' }}</b> is tracking this cashier.</div>
                            <button id="btnSubmitRegister" type="button" class="btn btn-soft w-100">Submit / Close Register</button>
                        </div>
                    </div>

                    <div class="info-box">
                        <div class="box-title">Online Orders</div>
                        <div id="activeOnlineOrderBox" class="small text-muted mb-2">No online order loaded.</div>
                        <button id="btnOnlineOrders" type="button" class="btn btn-soft w-100">Open Online Orders</button>
                    </div>

                    <div class="info-box customer-card-box">
                        <div class="box-title">Customer / Point Wallet</div>
                        <div class="customer-wrap">
                            <input id="customerSearch" class="form-control"
                                placeholder="Search user name, phone, code, email" autocomplete="off">
                            <div id="customerSuggest" class="suggest"></div>
                        </div>

                        <div id="customerCard" class="customer-card">
                            <div class="d-flex justify-content-between gap-2 align-items-start">
                                <div>
                                    <div class="customer-name" id="customerName">Customer</div>
                                    <div class="text-muted mono" id="customerPhone" style="font-size:11px">-</div>
                                    <div class="text-muted" id="customerEmail" style="font-size:11px">-</div>
                                </div>
                                <button id="btnClearCustomer" type="button" class="btn btn-danger-soft">×</button>
                            </div>
                            <div class="mt-2">
                                <div class="mini-line"><span class="mini-label">Total Point</span><span
                                        class="mini-value mono" id="customerPoint">0.000</span></div>
                                <div class="mini-line"><span class="mini-label">Point Value</span><span
                                        class="mini-value mono" id="customerPointValue">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">Wallet Balance</span><span
                                        class="mini-value mono" id="customerWallet">0.00</span></div>
                            </div>
                        </div>
                    </div>
                    @if (($storeSettings?->delivery ?? false) && ($storeSettings?->self_delivery_system ?? false))
                        <div class="info-box">
                            <div class="box-title">Delivery Man</div>

                            <select id="deliveryManSelect" class="form-select">
                                <option value="">No Delivery Man</option>

                                @foreach ($deliveryMen ?? [] as $dm)
                                    @php
                                        $dmName = trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? ''));
                                    @endphp

                                    <option value="{{ $dm->id }}">
                                        {{ $dmName ?: 'Delivery Man #' . $dm->id }}
                                        @if ($dm->phone)
                                            - {{ $dm->phone }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" id="deliveryManSelect" value="">
                    @endif
                    <div class="summary-box">
                        <div class="box-title">Total Summary</div>
                        <div class="summary-lines">
                            <div class="row-line"><span class="label">Items Qty</span><span class="value mono"
                                    id="sumItems">0.000</span></div>
                            <div class="row-line"><span class="label">Sub Total</span><span class="value mono"
                                    id="subTotal">0.00</span></div>
                            <div class="row-line"><span class="label">Discount</span><input id="discount"
                                    class="form-control mono text-end" type="number" min="0" step="0.01"
                                    value="0" style="width:120px"></div>
                            <div class="row-line"><span class="label">VAT <small>({{ number_format((float) ($storeSettings?->tax ?? 0), 2) }}%)</small></span><input id="vat"
                                    class="form-control mono text-end" type="number" min="0" step="0.01"
                                    value="0" style="width:120px"></div>
                            <div class="row-line"><span class="label">Online / Shipping Charge</span><span class="value mono" id="shippingCharge">0.00</span></div>
                            <div class="row-line"><span class="label">Earn Point</span><span class="value mono"
                                    id="pointEarned">0.000</span></div>
                            <div class="row-line"><span class="label">Point Used</span><span class="value mono"
                                    id="pointUsedShow">0.000</span></div>
                            <div class="row-line"><span class="label">Point Discount</span><span class="value mono"
                                    id="pointDiscount">0.00</span></div>
                        </div>
                    </div>

                    <div class="grand-card">
                        <div class="mini-line"><span class="mini-label">Grand Total</span><span
                                class="mini-value mono" id="grandTotal">0.00</span></div>
                        <div class="mini-line"><span class="mini-label">Paid</span><span class="mini-value mono"
                                id="paidShow">0.00</span></div>
                        <div class="mini-line"><span class="mini-label">Due</span><span class="mini-value mono"
                                id="dueShow">0.00</span></div>
                    </div>

                    <div class="info-box">
                        <div class="box-title">Sale Note</div>
                        <textarea id="saleNote" class="form-control" rows="2" style="height:auto!important;min-height:54px!important"
                            placeholder="Optional note"></textarea>
                    </div>

                    <div class="actions-sticky">
                        <button id="btnPay" type="button" class="btn btn-pos"
                            style="height:34px!important;min-height:34px!important">Payment Popup (F4)</button>
                        <div class="d-grid grid-template-columns-2"
                            style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
                            <button id="btnClearCart" type="button" class="btn btn-soft">Clear</button>
                            <button id="btnFocusSearch" type="button" class="btn btn-soft">Search F2</button>
                        </div>
                    </div>
                </aside>
            </main>
        </div>
    </div>

    <div class="modal fade modal-modern" id="paymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Payment</h5>
                        <div class="modal-title-sub">Cash / account payment + optional point wallet payment</div>
                    </div>
                    <button type="button" class="pos-modal-close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-lg-5">
                            <div class="pay-summary-box">
                                <div class="mini-line"><span class="mini-label">Sub Total</span><span
                                        class="mini-value mono" id="paySubTotal">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">Discount</span><span
                                        class="mini-value mono" id="payDiscount">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">VAT</span><span
                                        class="mini-value mono" id="payVat">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">Online / Shipping Charge</span><span
                                        class="mini-value mono" id="payShipping">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">Point Discount</span><span
                                        class="mini-value mono" id="payPointDiscount">0.00</span></div>
                                <hr class="my-2">
                                <div class="mini-line"><span class="mini-label">Grand Total</span><span
                                        class="mini-value mono fs-5" id="payGrand">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">Paid</span><span
                                        class="mini-value mono" id="payPaid">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">Due</span><span
                                        class="mini-value mono text-danger" id="payDue">0.00</span></div>
                            </div>

                            <div class="pay-point-box mt-3">
                                <label class="d-flex align-items-center gap-2 fw-bold mb-2">
                                    <input id="usePointWallet" type="checkbox"> Use customer point wallet
                                </label>
                                <div class="mini-line"><span class="mini-label">Available</span><span
                                        class="mini-value mono" id="payAvailablePoint">0.000</span></div>
                                <div class="row g-2 mt-1">
                                    <div class="col-6">
                                        <label class="mini-label">Point</label>
                                        <input id="redeemPoint" class="form-control mono text-end" type="number"
                                            min="0" step="0.001" value="0" disabled>
                                    </div>
                                    <div class="col-6">
                                        <label class="mini-label">Currency Value</label>
                                        <input id="redeemAmount" class="form-control mono text-end" type="number"
                                            min="0" step="0.01" value="0" disabled>
                                    </div>
                                </div>
                                <button id="btnUseMaxPoint" type="button" class="btn btn-soft mt-2 w-100"
                                    disabled>Use Maximum Available Point</button>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="info-box p-3">
                                <div class="box-title">Payment Account</div>
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label class="mini-label">Account</label>
                                        <input id="paymentAccountSearch" class="form-control" list="paymentAccountOptions" autocomplete="off" placeholder="Type to search cash, bank or mobile account"
                                            value="{{ optional($primaryAccount)->name }}{{ optional($primaryAccount)->code ? ' • '.optional($primaryAccount)->code : '' }}{{ optional($primaryAccount)->account_no ? ' • '.optional($primaryAccount)->account_no : '' }}{{ optional($primaryAccount)->provider ? ' • '.optional($primaryAccount)->provider : '' }}">
                                        <input type="hidden" id="paymentAccount" value="{{ optional($primaryAccount)->id }}">
                                        <datalist id="paymentAccountOptions">
                                            @foreach ($accounts ?? [] as $account)
                                                <option data-id="{{ $account->id }}" value="{{ $account->name }}{{ $account->code ? ' • '.$account->code : '' }}{{ $account->account_no ? ' • '.$account->account_no : '' }}{{ $account->provider ? ' • '.$account->provider : '' }}"></option>
                                            @endforeach
                                        </datalist>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="mini-label">Cash / Other Paid Amount</label>
                                        <input id="paidAmount" class="form-control mono text-end" type="number"
                                            min="0" step="0.01" value="0">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="mini-label">Reference</label>
                                        <input id="paymentReference" class="form-control"
                                            placeholder="Transaction / reference no">
                                    </div>
                                </div>
                                <div class="alert alert-warning py-2 px-2 mt-3 mb-0" style="font-size:12px">
                                    For credit sale, select customer first. Point payment will reduce payable amount
                                    before cash payment.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Close</button>
                    <button id="btnConfirmPayment" type="button" class="btn btn-pos">Confirm & Save</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade modal-modern" id="registerSubmitModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div><h5 class="modal-title mb-0">Submit POS Register</h5><div class="modal-title-sub">Count cash, submit the session and lock further sales until a new register is opened.</div></div>
                    <button type="button" class="pos-modal-close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <label class="mini-label">Closing Cash</label>
                    <input id="closingCash" class="form-control mono text-end mb-3" type="number" min="0" step="0.01" value="0">
                    <label class="mini-label">Closing Note</label>
                    <textarea id="closingNote" class="form-control" rows="3" placeholder="Optional shift note"></textarea>
                    <div id="registerSubmitSummary" class="alert border border-success-subtle bg-success-subtle mt-3 mb-0 small">Loading current collection…</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
                    <button id="btnConfirmSubmitRegister" type="button" class="btn btn-pos">Submit Register</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade modal-modern" id="onlineOrdersModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div><h5 class="modal-title mb-0">Online Orders</h5><div class="modal-title-sub">Load a storefront order into this POS cart.</div></div>
                    <button type="button" class="pos-modal-close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="onlineOrderList" class="table-responsive"><div class="text-center text-muted py-4">Loading...</div></div>
                </div>
                <div class="modal-footer">
                    <a href="{{ route('store-panel.online-orders.index') }}" class="btn btn-soft">Full Online Order List</a>
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastWrap" class="toast-wrap"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const POS_ROUTES = {
            products: @json(
                \Illuminate\Support\Facades\Route::has('store-panel.pos.products.search')
                    ? route('store-panel.pos.products.search')
                    : url('/store-erp/pos/products/search')),
            customers: @json(
                \Illuminate\Support\Facades\Route::has('store-panel.pos.customers.search')
                    ? route('store-panel.pos.customers.search')
                    : url('/store-erp/pos/customers/search')),
            accountsByMethod: @json(
                \Illuminate\Support\Facades\Route::has('store-panel.pos.accounts.by_method')
                    ? route('store-panel.pos.accounts.by_method', ':id')
                    : url('/store-erp/pos/accounts/by-method/:id')),
            registerStatus: @json(
                \Illuminate\Support\Facades\Route::has('store-panel.pos.register.status')
                    ? route('store-panel.pos.register.status', ['session_id' => $openSession?->id])
                    : url('/store-erp/pos/register/status')),
            registerOpen: @json(route('store-panel.pos.register.open')),
            registerClose: @json(route('store-panel.pos.register.close')),
            registerPreview: @json(route('store-panel.pos-register-flow.preview', ['session_id' => $openSession?->id])),
            onlineOrdersRecent: @json(route('store-panel.online-orders.recent')),
            onlineOrderData: @json(route('store-panel.online-orders.pos-data', ':id')),
            saleStore: @json(\Illuminate\Support\Facades\Route::has('store-panel.pos.sale.store') ? route('store-panel.pos.sale.store') : url('/store-erp/pos/sales/store'))
        };

        const PRIMARY_ACCOUNT_ID = @json(optional($primaryAccount)->id);
        const POINT_CONFIG = Object.assign({
            exchange_rate: 100,
            minimum_point: 0
        }, @json($pointConfig ?? []));
        const STORE_TAX_PERCENT = Number(@json((float) ($storeSettings?->tax ?? 0)) || 0);
        const STORE_MINIMUM_ORDER = Number(@json((float) ($storeSettings?->minimum_order ?? 0)) || 0);
        let vatTouched = false;

        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const $ = id => document.getElementById(id);
        let cart = [];
        let productResults = [];
        let customerResults = [];
        let selectedProductIndex = -1;
        let selectedCustomerIndex = -1;
        let selectedCustomer = null;
        let openSession = @json($openSession ?? null);
        let activeOnlineOrderId = Number(@json($initialOnlineOrderId ?? 0)) || null;
        let activeOnlineOrderPrepaidAmount = 0;
        let activeOnlineOrderShippingCharge = 0;
        let paymentModal = null;
        let registerSubmitModal = null;
        let onlineOrdersModal = null;

        function money(v) {
            return Number(v || 0).toFixed(2);
        }

        function qtyFmt(v) {
            return Number(v || 0).toFixed(3);
        }

        function pointFmt(v) {
            return Number(v || 0).toFixed(3);
        }

        function escapeHtml(s) {
            return String(s ?? '').replace(/[&<>'"]/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            } [c]));
        }

        function debounce(fn, ms) {
            let t;
            return (...args) => {
                clearTimeout(t);
                t = setTimeout(() => fn(...args), ms);
            };
        }

        function pointRate() {
            return Math.max(0.000001, Number(POINT_CONFIG.exchange_rate || 100));
        }

        function pointsToMoney(points) {
            return Number(points || 0) / pointRate();
        }

        function moneyToPoints(amount) {
            return Math.ceil(Number(amount || 0) * pointRate());
        }

        function customerPointBalance(customer) {
            if (!customer) return 0;
            const balance = customer.total_point ?? customer.loyalty_point ?? 0;
            return Math.max(0, Number(balance || 0));
        }

        function customerPointValue(customer) {
            if (!customer) return 0;
            const suppliedValue = customer.point_value ?? customer.point_money;
            if (suppliedValue !== undefined && suppliedValue !== null && suppliedValue !== '') {
                return Math.max(0, Number(suppliedValue || 0));
            }
            return pointsToMoney(customerPointBalance(customer));
        }

        function toast(message, type = 'ok') {
            const el = document.createElement('div');
            el.className = 'toast-msg ' + type;
            el.textContent = message;
            $('toastWrap').appendChild(el);
            setTimeout(() => el.remove(), 3500);
        }

        async function api(url, options = {}) {
            const headers = Object.assign({
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            }, options.headers || {});
            if (options.body && !headers['Content-Type']) headers['Content-Type'] = 'application/json';
            const res = await fetch(url, Object.assign({}, options, {
                headers
            }));
            let data = {};
            try {
                data = await res.json();
            } catch (e) {}
            if (!res.ok || data.ok === false) throw new Error(data.message || 'Request failed.');
            return data;
        }

        function productRow(p) {
            return `
            <div class="suggest-item ${p._i === selectedProductIndex ? 'active' : ''}" data-product-index="${p._i}">
                <div class="suggest-title">
                    <span>${escapeHtml(p.name || 'Product')}</span>
                    <span class="suggest-price">${money(p.price || p.sell_price || 0)}</span>
                </div>
                <div class="suggest-meta">
                    <span>Code: <b>${escapeHtml(p.product_code || '-')}</b></span>
                    <span>SKU: <b>${escapeHtml(p.sku || '-')}</b></span>
                    <span>Barcode: <b>${escapeHtml(p.barcode || '-')}</b></span>
                    <span>Stock: <b>${qtyFmt(p.stock || 0)}</b></span>
                </div>
            </div>`;
        }

        async function searchProducts() {
            const q = $('productSearch').value.trim();
            if (!q) {
                productResults = [];
                renderProductSuggest();
                return;
            }
            try {
                const data = await api(POS_ROUTES.products + '?q=' + encodeURIComponent(q), {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });
                productResults = (data.items || []).map((p, i) => Object.assign({
                    _i: i
                }, p));
                selectedProductIndex = productResults.length ? 0 : -1;
                renderProductSuggest();
                if ($('scanMode').checked && productResults.length === 1) {
                    const only = productResults[0];
                    const exact = [only.barcode, only.product_code, only.sku].filter(Boolean).some(v => String(v)
                        .toLowerCase() === q.toLowerCase());
                    if (exact) {
                        addToCart(only, Number($('quickQty').value || 1));
                        clearProductSearch();
                    }
                }
            } catch (e) {
                toast(e.message, 'err');
            }
        }

        function renderProductSuggest() {
            const box = $('productSuggest');
            if (!productResults.length) {
                box.style.display = 'none';
                box.innerHTML = '';
                return;
            }
            box.innerHTML = productResults.map(productRow).join('');
            box.style.display = 'block';
            box.querySelectorAll('[data-product-index]').forEach(el => el.addEventListener('click', () => {
                addToCart(productResults[Number(el.dataset.productIndex)], Number($('quickQty').value || 1));
                clearProductSearch();
            }));
        }

        function clearProductSearch() {
            $('productSearch').value = '';
            productResults = [];
            selectedProductIndex = -1;
            renderProductSuggest();
            $('productSearch').focus();
        }

        function addToCart(product, qty = 1) {
            qty = Math.max(0.001, Number(qty || 1));
            const id = Number(product.id || product.product_id);
            const found = cart.find(x => Number(x.product_id) === id && !x.variant_id);
            if (found) found.qty = Number(found.qty) + qty;
            else cart.push({
                product_id: id,
                variant_id: product.variant_id || null,
                name: product.name || 'Product',
                sku: product.sku || null,
                barcode: product.barcode || null,
                product_code: product.product_code || null,
                price: Number(product.price || product.sell_price || 0),
                qty: qty,
                stock: Number(product.stock || 0),
                unit_short: product.unit_short || product.unit_name || 'pc',
                product_unit_id: product.product_unit_id || product.unit_id || null,
                coin: Number(product.coin || 0),
                earned_point: Number(product.coin || 0) * qty
            });
            renderCart();
            toast('Item added to cart.');
        }

        function renderCart() {
            const body = $('cartBody');
            if (!cart.length) {
                body.innerHTML = '<tr><td colspan="6" class="pos-empty">No items in cart.</td></tr>';
                recalc();
                return;
            }
            body.innerHTML = cart.map((it, i) => `
            <tr>
                <td class="mono fw-bold">${i + 1}</td>
                <td>
                    <div class="cart-product-title">${escapeHtml(it.name)}</div>
                    <div class="cart-meta">Code: ${escapeHtml(it.product_code || '-')} • SKU: ${escapeHtml(it.sku || '-')} • Barcode: ${escapeHtml(it.barcode || '-')} • Unit: ${escapeHtml(it.unit_short || 'pc')}</div>
                </td>
                <td><input data-qty="${i}" class="form-control mono text-end" type="number" min="0.001" step="0.001" value="${qtyFmt(it.qty)}"></td>
                <td><input data-price="${i}" class="form-control mono text-end" type="number" min="0" step="0.01" value="${money(it.price)}"></td>
                <td class="text-end mono fw-bold">${money(Number(it.price) * Number(it.qty))}</td>
                <td class="text-end"><button type="button" data-remove="${i}" class="btn btn-danger-soft">×</button></td>
            </tr>`).join('');
            body.querySelectorAll('[data-qty]').forEach(el => el.addEventListener('input', () => {
                cart[Number(el.dataset.qty)].qty = Math.max(0.001, Number(el.value || 0));
                renderCart();
            }));
            body.querySelectorAll('[data-price]').forEach(el => el.addEventListener('input', () => {
                cart[Number(el.dataset.price)].price = Math.max(0, Number(el.value || 0));
                renderCart();
            }));
            body.querySelectorAll('[data-remove]').forEach(el => el.addEventListener('click', () => {
                cart.splice(Number(el.dataset.remove), 1);
                renderCart();
            }));
            recalc();
        }

        function customerRow(c, i) {
            return `
            <div class="suggest-item ${i === selectedCustomerIndex ? 'active' : ''}" data-customer-index="${i}">
                <div class="suggest-title">
                    <span>${escapeHtml(c.name || 'Customer')}</span>
                    <span class="suggest-price">${pointFmt(customerPointBalance(c))} pt</span>
                </div>
                <div class="suggest-meta">
                    <span>${escapeHtml(c.phone || c.mobile || '-')}</span>
                    <span>${escapeHtml(c.email || '-')}</span>
                    <span>Value: <b>${money(customerPointValue(c))}</b></span>
                </div>
            </div>`;
        }

        async function searchCustomers() {
            const q = $('customerSearch').value.trim();
            if (!q) {
                customerResults = [];
                renderCustomerSuggest();
                return;
            }
            try {
                const data = await api(POS_ROUTES.customers + '?q=' + encodeURIComponent(q), {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });
                customerResults = data.items || [];
                selectedCustomerIndex = customerResults.length ? 0 : -1;
                renderCustomerSuggest();
            } catch (e) {
                toast(e.message, 'err');
            }
        }

        function renderCustomerSuggest() {
            const box = $('customerSuggest');
            if (!customerResults.length) {
                box.innerHTML = '';
                box.style.display = 'none';
                return;
            }
            box.innerHTML = customerResults.map(customerRow).join('');
            box.style.display = 'block';
            box.querySelectorAll('[data-customer-index]').forEach(el => el.addEventListener('click', () => selectCustomer(
                customerResults[Number(el.dataset.customerIndex)])));
        }

        function selectCustomer(c) {
            selectedCustomer = c;
            $('customerSearch').value = c.name || '';
            $('customerSuggest').style.display = 'none';
            $('customerCard').style.display = 'block';
            $('customerName').textContent = c.name || 'Customer';
            $('customerPhone').textContent = c.phone || c.mobile || '-';
            $('customerEmail').textContent = c.email || '-';
            $('customerPoint').textContent = pointFmt(customerPointBalance(c));
            $('customerPointValue').textContent = money(customerPointValue(c));
            $('customerWallet').textContent = money(c.wallet_balance || 0);
            togglePointInputs();
        }

        function clearCustomer() {
            selectedCustomer = null;
            $('customerSearch').value = '';
            $('customerCard').style.display = 'none';
            $('usePointWallet').checked = false;
            $('redeemPoint').value = 0;
            $('redeemAmount').value = 0;
            togglePointInputs();
            recalc();
        }

        function rawTotals() {
            const sub = cart.reduce((s, it) => s + Number(it.price || 0) * Number(it.qty || 0), 0);
            const count = cart.reduce((s, it) => s + Number(it.qty || 0), 0);
            const earned = cart.reduce((s, it) => s + Number(it.coin || 0) * Number(it.qty || 0), 0);
            const discount = Math.max(0, Number($('discount').value || 0));
            if (!vatTouched && STORE_TAX_PERCENT > 0) {
                $('vat').value = money(Math.max(0, sub - discount) * STORE_TAX_PERCENT / 100);
            }
            const vat = Math.max(0, Number($('vat').value || 0));
            return {
                sub,
                count,
                earned,
                discount,
                vat
            };
        }

        function availablePoint() {
            return customerPointBalance(selectedCustomer);
        }

        function applyMaximumPointRedemption(showMessage = false) {
            const base = rawTotals();
            const gross = Math.max(0, base.sub - base.discount + base.vat + activeOnlineOrderShippingCharge);
            const maxPoint = Math.min(availablePoint(), moneyToPoints(gross));
            const minimumPoint = Math.max(0, Number(POINT_CONFIG.minimum_point || 0));

            if (maxPoint <= 0) {
                $('redeemPoint').value = pointFmt(0);
                $('redeemAmount').value = money(0);
                if (showMessage) toast('Customer has no redeemable point balance.', 'err');
                return false;
            }

            if (minimumPoint > 0 && maxPoint < minimumPoint) {
                $('redeemPoint').value = pointFmt(0);
                $('redeemAmount').value = money(0);
                if (showMessage) toast('Minimum redeem point is ' + pointFmt(minimumPoint) + '.', 'err');
                return false;
            }

            $('redeemPoint').value = pointFmt(maxPoint);
            $('redeemAmount').value = money(pointsToMoney(maxPoint));
            return true;
        }

        function sanitizePointByAmount(source = 'point') {
            const base = rawTotals();
            const gross = Math.max(0, base.sub - base.discount + base.vat + activeOnlineOrderShippingCharge);
            let points = Number($('redeemPoint').value || 0);
            let amount = Number($('redeemAmount').value || 0);
            const maxPoint = Math.min(availablePoint(), moneyToPoints(gross));
            if (!$('usePointWallet').checked || !selectedCustomer) {
                points = 0;
                amount = 0;
            } else if (source === 'amount') {
                points = Math.min(maxPoint, moneyToPoints(amount));
                amount = pointsToMoney(points);
            } else {
                points = Math.min(maxPoint, Math.max(0, points));
                amount = pointsToMoney(points);
            }
            amount = Math.min(amount, gross);
            points = Math.min(points, moneyToPoints(amount));
            $('redeemPoint').value = pointFmt(points);
            $('redeemAmount').value = money(amount);
            return {
                points,
                amount
            };
        }

        function recalc() {
            const t = rawTotals();
            const point = sanitizePointByAmount();
            const grand = Math.max(0, t.sub - t.discount + t.vat + activeOnlineOrderShippingCharge - point.amount);
            const prepaidPaid = Math.max(0, Number(activeOnlineOrderPrepaidAmount || 0));
            const maxTendered = Math.max(0, grand - prepaidPaid);
            let tenderedPaid = Math.max(0, Number($('paidAmount').value || 0));
            if (point.amount > 0 && tenderedPaid > maxTendered) {
                tenderedPaid = maxTendered;
                $('paidAmount').value = money(maxTendered);
            }
            const paid = Math.min(grand, tenderedPaid + prepaidPaid);
            const due = Math.max(0, grand - paid);

            $('cartCount').textContent = cart.length;
            $('sumItems').textContent = qtyFmt(t.count);
            $('subTotal').textContent = money(t.sub);
            $('shippingCharge').textContent = money(activeOnlineOrderShippingCharge);
            $('pointEarned').textContent = pointFmt(t.earned);
            $('pointUsedShow').textContent = pointFmt(point.points);
            $('pointDiscount').textContent = money(point.amount);
            $('grandTotal').textContent = money(grand);
            $('paidShow').textContent = money(paid);
            $('dueShow').textContent = money(due);

            $('paySubTotal').textContent = money(t.sub);
            $('payDiscount').textContent = money(t.discount);
            $('payVat').textContent = money(t.vat);
            $('payShipping').textContent = money(activeOnlineOrderShippingCharge);
            $('payPointDiscount').textContent = money(point.amount);
            $('payGrand').textContent = money(grand);
            $('payPaid').textContent = money(paid);
            $('payDue').textContent = money(due);
            $('payAvailablePoint').textContent = pointFmt(availablePoint());

            return {
                subtotal: t.sub,
                discount: t.discount,
                vat: t.vat,
                shippingCharge: activeOnlineOrderShippingCharge,
                pointEarned: t.earned,
                pointRedeemPoints: point.points,
                pointRedeemAmount: point.amount,
                grand,
                paid,
                tenderedPaid,
                prepaidPaid,
                due
            };
        }

        function togglePointInputs() {
            const wantsPointPayment = $('usePointWallet').checked;

            if (wantsPointPayment && !selectedCustomer) {
                toast('Select a customer before using point payment.', 'err');
            }

            const enabled = $('usePointWallet').checked && !!selectedCustomer;
            $('redeemPoint').disabled = !enabled;
            $('redeemAmount').disabled = !enabled;
            $('btnUseMaxPoint').disabled = !enabled;

            if (enabled) {
                applyMaximumPointRedemption(true);
            } else {
                $('redeemPoint').value = 0;
                $('redeemAmount').value = 0;
            }
            recalc();
        }

        function syncPaymentAccount() {
            const typed = $('paymentAccountSearch').value.trim();
            const match = Array.from($('paymentAccountOptions').options).find(opt => opt.value === typed);
            $('paymentAccount').value = match ? match.dataset.id : '';
        }

        function refreshRegisterUi() {
            const isOpen = !!openSession;
            $('regTxt').textContent = isOpen ? ('Open #' + openSession.id) : 'Closed';
            $('autoRegisterBadge').textContent = isOpen ? 'Open' : 'Closed';
            $('autoRegisterBadge').className = isOpen ? 'badge bg-success' : 'badge bg-secondary';
            $('registerOpenControls').classList.toggle('d-none', isOpen);
            $('registerActiveControls').classList.toggle('d-none', !isOpen);
            $('registerSelect').disabled = isOpen;
            $('registerSessionNo').textContent = isOpen ? ('#' + openSession.id) : '-';
            if (isOpen) $('registerSelect').value = String(openSession.pos_register_id || '');
        }

        async function checkRegister() {
            try {
                const data = await api(POS_ROUTES.registerStatus, {
                    method: 'GET', headers: {'Content-Type': 'application/json'}
                });
                openSession = data.session || null;
                refreshRegisterUi();
            } catch (e) {
                openSession = null;
                refreshRegisterUi();
                $('regTxt').textContent = 'Unknown';
            }
        }

        async function openRegister() {
            const registerId = $('registerSelect').value;
            if (!registerId) return toast('Select register first.', 'err');
            try {
                const data = await api(POS_ROUTES.registerOpen, {
                    method: 'POST',
                    body: JSON.stringify({
                        pos_register_id: registerId,
                        opening_cash: Number($('openingCash').value || 0)
                    })
                });
                openSession = data.session || null;
                refreshRegisterUi();
                toast(data.message || 'Register opened.');
            } catch (e) {
                toast(e.message, 'err');
                checkRegister();
            }
        }

        async function submitRegister() {
            if (!openSession) return toast('No open register session.', 'err');
            const closingCash = Number($('closingCash').value || 0);
            const reportTab = window.open('', '_blank');
            $('btnConfirmSubmitRegister').disabled = true;
            try {
                const data = await api(POS_ROUTES.registerClose, {
                    method: 'POST',
                    body: JSON.stringify({
                        session_id: openSession.id,
                        closing_cash: closingCash,
                        closing_note: $('closingNote').value.trim() || null
                    })
                });
                openSession = null;
                refreshRegisterUi();
                toast(data.message || 'Register submitted.');
                if (reportTab) reportTab.location.href = data.report_url;
                else window.open(data.report_url, '_blank');
                window.location.assign("{{ route('store-panel.pos-register-flow.start') }}");
            } catch (e) {
                if (reportTab) reportTab.close();
                toast(e.message, 'err');
            } finally {
                $('btnConfirmSubmitRegister').disabled = false;
            }
        }

        async function loadRegisterClosePreview() {
            const box = $('registerSubmitSummary');
            box.className = 'alert border border-success-subtle bg-success-subtle mt-3 mb-0 small';
            box.textContent = 'Loading current collection…';
            try {
                const data = await api(POS_ROUTES.registerPreview, {method: 'GET'});
                const x = data.summary || {};
                box.innerHTML = `<div class="row g-2"><div class="col-6 text-secondary">Transactions</div><div class="col-6 text-end fw-bold">${x.transaction_count || 0}</div><div class="col-6 text-secondary">Total Sales</div><div class="col-6 text-end fw-bold">${money(x.sales_total)}</div><div class="col-6 fs-6 fw-bold text-success">Total Collection</div><div class="col-6 fs-6 text-end fw-bold text-success">${money(x.collection_total)}</div><div class="col-6 text-secondary">Cash Collection</div><div class="col-6 text-end fw-bold">${money(x.cash_sales_total)}</div><div class="col-6 text-secondary">Opening Cash</div><div class="col-6 text-end fw-bold">${money(x.opening_cash)}</div><div class="col-6 text-secondary">Expected Drawer Cash</div><div class="col-6 text-end fw-bold">${money(x.expected_cash)}</div></div>`;
                $('closingCash').value = money(x.expected_cash);
            } catch (error) {
                box.className = 'alert alert-danger mt-3 mb-0 small';
                box.textContent = error.message;
            }
        }

        async function loadOnlineOrder(orderId) {
            orderId = Number(orderId || 0);
            if (!orderId) return;
            try {
                const data = await api(POS_ROUTES.onlineOrderData.replace(':id', orderId), {
                    method: 'GET', headers: {'Content-Type': 'application/json'}
                });
                const o = data.order || {};
                cart = (o.cart || []).map(it => Object.assign({}, it, {
                    product_id: Number(it.product_id),
                    qty: Number(it.qty || 0),
                    price: Number(it.price || 0),
                    stock: Number(it.stock || 0)
                }));
                activeOnlineOrderId = Number(o.id);
                activeOnlineOrderPrepaidAmount = Math.max(0, Number(o.prepaid_amount || 0));
                activeOnlineOrderShippingCharge = Math.max(0, Number(o.shipping_charge || o.delivery_charge || 0));
                $('discount').value = Number(o.discount || 0).toFixed(2);
                vatTouched = true;
                $('vat').value = Number(o.vat || 0).toFixed(2);
                $('saleNote').value = o.note || ('Online order #' + o.id);
                $('affectsStock').checked = false;
                $('affectsStock').disabled = true;
                if (o.customer) selectCustomer(o.customer); else clearCustomer();
                $('paidAmount').value = 0;
                $('activeOnlineOrderBox').innerHTML = `<b>Order #${escapeHtml(o.id)}</b><br>${escapeHtml(o.status || '')} • ${escapeHtml(o.payment_status || '')} • Online total ${money(o.order_amount || 0)}${activeOnlineOrderPrepaidAmount > 0 ? ` • Prepaid ${money(activeOnlineOrderPrepaidAmount)}` : ''}`;
                renderCart();
                recalc();
                if (onlineOrdersModal) onlineOrdersModal.hide();
                toast('Online order #' + o.id + ' loaded into sale cart.');
            } catch (e) {
                toast(e.message, 'err');
            }
        }

        async function showOnlineOrders() {
            onlineOrdersModal.show();
            $('onlineOrderList').innerHTML = '<div class="text-center text-muted py-4">Loading...</div>';
            try {
                const data = await api(POS_ROUTES.onlineOrdersRecent, {method: 'GET', headers: {'Content-Type':'application/json'}});
                const items = data.items || [];
                if (!items.length) {
                    $('onlineOrderList').innerHTML = '<div class="text-center text-muted py-4">No unconverted online orders.</div>';
                    return;
                }
                $('onlineOrderList').innerHTML = `<table class="table align-middle mb-0"><thead><tr><th>SL</th><th>Order</th><th>Customer</th><th>Status</th><th>Payment</th><th class="text-end">Amount</th><th></th></tr></thead><tbody>${items.map((o, i) => `<tr><td class="mono fw-bold">${i + 1}</td><td><b>#${o.id}</b><div class="small text-muted">${escapeHtml(o.created_at || '')}</div></td><td>${escapeHtml(o.customer || 'Guest')}<div class="small text-muted">${escapeHtml(o.phone || '')}</div></td><td>${escapeHtml(o.status || '')}</td><td>${escapeHtml(o.payment_status || '')}</td><td class="text-end fw-bold">${money(o.amount)}</td><td class="text-end"><button class="btn btn-sm btn-pos" data-load-online="${o.id}">Load to Cart</button></td></tr>`).join('')}</tbody></table>`;
                $('onlineOrderList').querySelectorAll('[data-load-online]').forEach(btn => btn.addEventListener('click', () => loadOnlineOrder(btn.dataset.loadOnline)));
            } catch (e) {
                $('onlineOrderList').innerHTML = '<div class="text-center text-danger py-4">' + escapeHtml(e.message) + '</div>';
            }
        }

        function openPaymentPopup() {
            if (!openSession) return toast('Open POS register before payment.', 'err');
            if (!cart.length) return toast('Cart is empty.', 'err');
            if ($('creditToggle').checked && !selectedCustomer) return toast('Credit sale requires customer.', 'err');
            const t = recalc();
            if (STORE_MINIMUM_ORDER > 0 && Number(t.grand || 0) + 0.0001 < STORE_MINIMUM_ORDER) {
                return toast('Minimum order amount is ' + money(STORE_MINIMUM_ORDER) + '.', 'err');
            }
            if (!$('creditToggle').checked && Number($('paidAmount').value || 0) <= 0 && Number(t.due || 0) > 0) {
                $('paidAmount').value = money(t.due);
            }
            recalc();
            paymentModal.show();
            setTimeout(() => $('paidAmount').focus(), 150);
        }

        async function saveSale() {
            if (!cart.length) return toast('Cart is empty.', 'err');
            if (!openSession) await checkRegister();
            if (!openSession) return toast('Open register first.', 'err');
            const totals = recalc();
            if ($('creditToggle').checked && !selectedCustomer) return toast('Credit sale requires customer.', 'err');
            if ($('usePointWallet').checked && !selectedCustomer) return toast('Select customer to use point wallet.',
                'err');

            const payments = [];
            if (totals.tenderedPaid > 0) {
                const accountId = $('paymentAccount').value ? Number($('paymentAccount').value) : null;
                if (!accountId) return toast('Select payment account.', 'err');
                payments.push({
                    account_id: accountId,
                    amount: Number(totals.tenderedPaid),
                    reference: $('paymentReference').value.trim() || null
                });
            }

            const payload = {
                session_id: openSession.id,
                online_order_id: activeOnlineOrderId || null,
                sale_type: ($('creditToggle').checked || totals.due > 0) ? 'credit' : 'cash',
                customer_id: selectedCustomer ? selectedCustomer.id : null,
                affects_stock: $('affectsStock').checked ? 1 : 0,
                allow_out_of_stock: $('allowOOS').checked ? 1 : 0,
                cart: cart.map(it => ({
                    product_id: it.product_id,
                    variant_id: it.variant_id || null,
                    qty: Number(it.qty),
                    price: Number(it.price),
                    product_unit_id: it.product_unit_id || null
                })),
                discount: Number($('discount').value || 0),
                vat: Number($('vat').value || 0),
                shipping_charge: Number(activeOnlineOrderShippingCharge || 0),
                notes: $('saleNote').value.trim() || null,
                point_redeem_points: Number($('redeemPoint').value || 0),
                point_redeem_amount: totals.pointRedeemAmount,
                payments,
                auto_print: $('autoPrint').checked ? 1 : 0,
                delivery_man_id: $('deliveryManSelect') && $('deliveryManSelect').value ? Number($('deliveryManSelect').value) : null,
            };

            $('btnConfirmPayment').disabled = true;
            try {
                const data = await api(POS_ROUTES.saleStore, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                toast(data.message || 'Sale saved.');
                if ($('autoPrint').checked && data.receipt_url) window.open(data.receipt_url, '_blank');
                paymentModal.hide();
                clearAllAfterSale();
            } catch (e) {
                toast(e.message, 'err');
            } finally {
                $('btnConfirmPayment').disabled = false;
            }
        }

        function clearAllAfterSale() {
            cart = [];
            $('discount').value = 0;
            vatTouched = false;
            $('vat').value = 0;
            $('saleNote').value = '';
            activeOnlineOrderId = null;
            activeOnlineOrderPrepaidAmount = 0;
            activeOnlineOrderShippingCharge = 0;
            $('activeOnlineOrderBox').textContent = 'No online order loaded.';
            $('affectsStock').disabled = false;
            $('affectsStock').checked = true;
            $('paymentReference').value = '';
            $('paidAmount').value = 0;
            $('usePointWallet').checked = false;
            $('redeemPoint').value = 0;
            $('redeemAmount').value = 0;
            togglePointInputs();
            renderCart();
        }

        function bindEvents() {
            paymentModal = new bootstrap.Modal($('paymentModal'));
            registerSubmitModal = new bootstrap.Modal($('registerSubmitModal'));
            onlineOrdersModal = new bootstrap.Modal($('onlineOrdersModal'));
            $('productSearch').addEventListener('input', debounce(searchProducts, 180));
            $('customerSearch').addEventListener('input', debounce(searchCustomers, 200));
            $('btnFocusSearch').addEventListener('click', () => $('productSearch').focus());
            $('btnAddFirst').addEventListener('click', () => {
                const p = productResults[selectedProductIndex >= 0 ? selectedProductIndex : 0];
                if (p) {
                    addToCart(p, Number($('quickQty').value || 1));
                    clearProductSearch();
                } else searchProducts();
            });
            $('btnOpenRegister').addEventListener('click', openRegister);
            $('btnSubmitRegister').addEventListener('click', () => {
                $('closingCash').value = '0';
                $('closingNote').value = '';
                registerSubmitModal.show();
                loadRegisterClosePreview();
            });
            $('btnConfirmSubmitRegister').addEventListener('click', submitRegister);
            $('btnOnlineOrders').addEventListener('click', showOnlineOrders);
            $('btnPay').addEventListener('click', openPaymentPopup);
            $('btnConfirmPayment').addEventListener('click', saveSale);
            $('btnClearCart').addEventListener('click', clearAllAfterSale);
            $('btnClearCustomer').addEventListener('click', clearCustomer);
            $('paymentAccountSearch').addEventListener('input', syncPaymentAccount);
            $('usePointWallet').addEventListener('change', togglePointInputs);
            $('redeemPoint').addEventListener('input', () => {
                sanitizePointByAmount('point');
                recalc();
            });
            $('redeemAmount').addEventListener('input', () => {
                sanitizePointByAmount('amount');
                recalc();
            });
            $('btnUseMaxPoint').addEventListener('click', () => {
                applyMaximumPointRedemption(true);
                sanitizePointByAmount('point');
                recalc();
            });
            ['discount', 'paidAmount', 'creditToggle'].forEach(id => {
                $(id).addEventListener('input', recalc);
                $(id).addEventListener('change', recalc);
            });
            $('vat').addEventListener('input', () => { vatTouched = true; recalc(); });
            $('vat').addEventListener('change', () => { vatTouched = true; recalc(); });

            $('productSearch').addEventListener('keydown', e => {
                if (!productResults.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedProductIndex = Math.min(productResults.length - 1, selectedProductIndex + 1);
                    renderProductSuggest();
                }
                if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedProductIndex = Math.max(0, selectedProductIndex - 1);
                    renderProductSuggest();
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const p = productResults[selectedProductIndex >= 0 ? selectedProductIndex : 0];
                    if (p) {
                        addToCart(p, Number($('quickQty').value || 1));
                        clearProductSearch();
                    }
                }
            });
            $('customerSearch').addEventListener('keydown', e => {
                if (!customerResults.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedCustomerIndex = Math.min(customerResults.length - 1, selectedCustomerIndex + 1);
                    renderCustomerSuggest();
                }
                if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedCustomerIndex = Math.max(0, selectedCustomerIndex - 1);
                    renderCustomerSuggest();
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const c = customerResults[selectedCustomerIndex >= 0 ? selectedCustomerIndex : 0];
                    if (c) selectCustomer(c);
                }
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'F2') {
                    e.preventDefault();
                    $('productSearch').focus();
                }
                if (e.key === 'F4') {
                    e.preventDefault();
                    openPaymentPopup();
                }
                if (e.ctrlKey && e.key === 'Enter') {
                    e.preventDefault();
                    openPaymentPopup();
                }
            });
            document.addEventListener('click', e => {
                if (!e.target.closest('.pos-search-wrap')) $('productSuggest').style.display = 'none';
                if (!e.target.closest('.customer-wrap')) $('customerSuggest').style.display = 'none';
            });
        }

        function startClock() {
            const tick = () => $('clockTxt').textContent = new Date().toLocaleTimeString();
            tick();
            setInterval(tick, 1000);
        }

        document.addEventListener('DOMContentLoaded', async () => {
            bindEvents();
            startClock();
            renderCart();
            await checkRegister();
            if (activeOnlineOrderId) await loadOnlineOrder(activeOnlineOrderId);
            $('productSearch').focus();
        });
    </script>

    @include('store-panel::layouts.partials.footer')
</body>

</html>
