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
            align-items: center;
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

        /* Desktop POS product suggestions use a compact inventory-style table. */
        #productSuggest {
            max-height: 390px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .product-suggest-desktop {
            display: block;
            width: 100%;
        }

        .product-suggest-mobile {
            display: none;
        }

        .product-suggest-table {
            width: 100%;
            min-width: 700px;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 11px;
            background: #fff;
        }

        .product-suggest-table th {
            position: sticky;
            top: 0;
            z-index: 2;
            padding: 8px 7px;
            background: #edf3f6;
            color: #28465d;
            border: 1px solid #cbd5df;
            border-top: 0;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: .025em;
            text-transform: uppercase;
            white-space: nowrap;
            text-align: left;
        }

        .product-suggest-table th:first-child,
        .product-suggest-table td:first-child {
            text-align: center;
        }

        .product-suggest-table th.text-end {
            text-align: right;
        }

        .product-suggest-table td {
            padding: 8px 7px;
            border-right: 1px solid #d5dee7;
            border-bottom: 1px solid #d5dee7;
            color: #172033;
            background: #fff;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .product-suggest-table td:first-child {
            border-left: 1px solid #d5dee7;
            color: #475569;
            font-size: 10px;
        }

        .product-suggest-table tbody tr {
            cursor: pointer;
        }

        .product-suggest-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .product-suggest-table tbody tr:hover td,
        .product-suggest-table tbody tr.active td {
            background: var(--pos-primary-soft);
        }

        .product-suggest-table .ps-code,
        .product-suggest-table .ps-barcode,
        .product-suggest-table .ps-number {
            white-space: nowrap;
        }

        .product-suggest-table .ps-number {
            text-align: right;
            font-weight: 400;
            font-variant-numeric: tabular-nums;
        }

        .product-suggest-table .ps-name {
            font-weight: 400;
            line-height: 1.25;
        }

        .product-suggest-table .ps-variant {
            display: block;
            margin-top: 2px;
            color: #64748b;
            font-size: 10px;
            font-weight: 400;
        }

        .product-suggest-table .ps-bundle {
            display: inline-block;
            margin-right: 4px;
            padding: 1px 4px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 9px;
            font-weight: 900;
        }

        @media (max-width: 700px) {
            #productSuggest {
                max-height: 260px;
            }

            .product-suggest-desktop {
                display: none;
            }

            .product-suggest-mobile {
                display: block;
            }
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
            min-width: 860px;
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

        .cart-table td.sheet-cell {
            padding: 2px !important;
        }

        .cart-table .sheet-input {
            width: 100% !important;
            height: 30px !important;
            min-height: 30px !important;
            max-height: 30px !important;
            margin: 0 !important;
            padding: 2px 8px !important;
            border: 1px solid transparent !important;
            border-radius: 3px !important;
            background: transparent !important;
            box-shadow: none !important;
            color: #111827 !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            line-height: 24px !important;
            text-align: right !important;
            font-variant-numeric: tabular-nums;
        }

        .cart-table .sheet-input:hover {
            border-color: #cbd5e1 !important;
            background: #fff !important;
        }

        .cart-table .point-edit-input {
            border-color: #cbd5e1 !important;
            background: #f8fbff !important;
            color: #0f766e !important;
        }

        .cart-table .sheet-input:focus {
            border-color: #107980 !important;
            background: #fff !important;
            outline: 2px solid #107980 !important;
            outline-offset: -2px;
        }

        .cart-table tr.is-active td {
            background: #f3fbfa;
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

        #addonSelectionModal .modal-dialog { max-width: 560px !important; }
        #addonSelectionRows .addon-choice { display:grid; grid-template-columns:minmax(0,1fr) 100px 110px; gap:10px; align-items:center; padding:10px 12px; border:1px solid #dbe3ea; border-radius:9px; background:#fff; }
        #addonSelectionRows .addon-choice label { display:flex; gap:8px; align-items:center; min-width:0; margin:0; }
        #addonSelectionRows .addon-choice .addon-name { overflow-wrap:anywhere; }
        #addonSelectionRows .addon-choice .addon-price { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
        #addonSelectionRows .addon-choice input[type=number] { width:100%; min-width:0; }
        @media (max-width: 575.98px) {
            #addonSelectionRows .addon-choice { grid-template-columns:minmax(0,1fr) 78px; }
            #addonSelectionRows .addon-choice .addon-price { grid-column:1; grid-row:2; text-align:left; padding-left:26px; }
            #addonSelectionRows .addon-choice input[type=number] { grid-column:2; grid-row:1 / span 2; }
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

        .delivery-fields { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
        .delivery-fields .full { grid-column:1 / -1; }
        .delivery-required { color:#dc2626; font-weight:800; }
        #deliveryInfoBox textarea.form-control { min-height:58px; resize:vertical; }
        .order-mode-badge { font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; }

        @media (max-width: 575.98px) {
            .delivery-fields { grid-template-columns:1fr; }
            .delivery-fields .full { grid-column:auto; }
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
                                    placeholder="Search product or bundle name, barcode, code" autocomplete="off">
                                <div id="productSuggest" class="suggest"></div>
                            </div>
                            <input id="quickQty" class="form-control search-input mono text-end" type="number"
                                min="0.001" step="0.001" value="1" title="Quantity">
                            <button id="btnAddFirst" type="button" class="btn btn-pos"
                                style="height:30px!important;min-height:30px!important;max-height:30px!important">Add</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-1 text-muted"
                            style="font-size:11px">
                            <div><span class="mono">F2</span> search • <span class="mono">Enter</span> add selected
                                • <span class="mono">Tab / arrows</span> edit cart • <span class="mono">F4</span> payment</div>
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
                                        <th class="text-end" style="width:130px">Earn Points</th>
                                        <th class="text-end" style="width:120px">Line Total</th>
                                        <th class="text-end" style="width:48px">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="cartBody">
                                    <tr>
                                        <td colspan="7" class="pos-empty">No items in cart.</td>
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
                        <div class="box-title">Order Type</div>
                        <select id="orderTypeSelect" class="form-select">
                            @if (($deliveryOptions['takeaway'] ?? true))
                                <option value="takeaway">Take Away</option>
                            @endif
                            @if (($deliveryOptions['home_delivery'] ?? false))
                                <option value="home_delivery">Home Delivery</option>
                            @endif
                            @if (($deliveryOptions['online_delivery'] ?? false))
                                <option value="online_delivery">Online / E-commerce Delivery</option>
                            @endif
                        </select>
                        <div id="orderTypeHint" class="small text-muted mt-2">Walk-in order collected from store.</div>
                    </div>

                    @if (($deliveryOptions['online_delivery'] ?? false))
                        <div class="info-box">
                            <div class="box-title">Online Orders</div>
                            <div id="activeOnlineOrderBox" class="small text-muted mb-2">No online order loaded.</div>
                            <button id="btnOnlineOrders" type="button" class="btn btn-soft w-100">Open Online Orders</button>
                        </div>
                    @else
                        <div id="activeOnlineOrderBox" class="d-none">No online order loaded.</div>
                        <button id="btnOnlineOrders" type="button" class="d-none"></button>
                    @endif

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
                                <div class="mini-line"><span class="mini-label">Available Points</span><span
                                        class="mini-value mono" id="customerPoint">0.000</span></div>
                                <div class="mini-line"><span class="mini-label">Point Value</span><span
                                        class="mini-value mono" id="customerPointValue">0.00</span></div>
                                <div class="mini-line"><span class="mini-label">Wallet Balance</span><span
                                        class="mini-value mono" id="customerWallet">0.00</span></div>
                            </div>
                        </div>
                    </div>
                    <div id="deliveryInfoBox" class="info-box d-none">
                        <div class="box-title d-flex justify-content-between align-items-center">
                            <span>Delivery Information</span>
                            <span id="deliveryModeBadge" class="order-mode-badge">Delivery</span>
                        </div>
                        <div class="delivery-fields">
                            <div>
                                <label class="mini-label">Customer Name <span class="delivery-required">*</span></label>
                                <input id="deliveryCustomerName" class="form-control" maxlength="150" placeholder="Delivery customer name">
                            </div>
                            <div>
                                <label class="mini-label">Phone <span class="delivery-required">*</span></label>
                                <input id="deliveryPhone" class="form-control" maxlength="30" placeholder="Mobile number">
                            </div>
                            <div class="full">
                                <label class="mini-label">Delivery Address <span class="delivery-required">*</span></label>
                                <textarea id="deliveryAddress" class="form-control" maxlength="1000" placeholder="House / road / area / landmark"></textarea>
                            </div>
                            <div>
                                <label class="mini-label">Area / Zone</label>
                                <input id="deliveryArea" class="form-control" maxlength="150" placeholder="Area or zone">
                            </div>
                            <div>
                                <label class="mini-label">Delivery Charge</label>
                                <input id="deliveryCharge" class="form-control mono text-end" type="number" min="0" step="0.01" value="0">
                            </div>
                            <div class="full">
                                <label class="mini-label">Delivery Note</label>
                                <input id="deliveryNote" class="form-control" maxlength="500" placeholder="Floor, landmark, calling instruction...">
                            </div>
                            @if (($storeSettings?->self_delivery_system ?? false) && (($deliveryOptions['home_delivery'] ?? false) || ($deliveryOptions['online_delivery'] ?? false)))
                                <div class="full">
                                    <label class="mini-label">Delivery Man</label>
                                    <select id="deliveryManSelect" class="form-select">
                                        <option value="">Assign later / No Delivery Man</option>
                                        @foreach ($deliveryMen ?? [] as $dm)
                                            @php $dmName = trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? '')); @endphp
                                            <option value="{{ $dm->id }}">{{ $dmName ?: 'Delivery Man #' . $dm->id }}{{ $dm->phone ? ' - ' . $dm->phone : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <input type="hidden" id="deliveryManSelect" value="">
                            @endif
                        </div>
                    </div>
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
                            <div class="row-line" id="addOnSummaryRow" style="display:none"><span class="label">Add-ons</span><span class="value mono" id="addOnTotal">0.00</span></div>
                            <div class="row-line"><span class="label">VAT <small>(<span id="vatRateLabel">{{ number_format((float) ($vatProfile['vat_rate'] ?? 0), 3) }}% · {{ ucfirst($vatProfile['vat_price_mode'] ?? 'exclusive') }}</span>)</small></span><input id="vat"
                                    class="form-control mono text-end" type="number" min="0" step="0.01"
                                    value="0" style="width:120px" readonly aria-readonly="true" title="VAT is calculated from the published Country and Store VAT policy"></div>
                            <div class="row-line"><span class="label">Delivery / Shipping Charge</span><span class="value mono" id="shippingCharge">0.00</span></div>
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
                        <div class="mini-line" id="dueShowRow"><span class="mini-label">Due</span><span class="mini-value mono"
                                id="dueShow">0.00</span></div>
                        <div class="mini-line" id="changeShowRow" style="display:none"><span class="mini-label">Change</span><span class="mini-value mono"
                                id="changeShow">0.00</span></div>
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

    <div class="modal fade modal-modern" id="addonSelectionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Select Product Add-ons</h5>
                        <div class="modal-title-sub" id="addonSelectionProduct">Choose optional add-ons for this product</div>
                    </div>
                    <button type="button" class="pos-modal-close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="addonSelectionRows" class="d-grid gap-2"></div>
                    <div class="d-flex justify-content-between align-items-center border-top mt-3 pt-3 fw-bold">
                        <span>Selected add-ons total</span>
                        <span class="mono" id="addonSelectionTotal">0.00</span>
                    </div>
                    <div class="small text-muted mt-1" id="addonSelectionHint">Add-on quantities are per product unit.</div>
                </div>
                <div class="modal-footer d-flex gap-2">
                    <button type="button" class="btn btn-soft" id="btnAddonSkip">Add Without Add-ons</button>
                    <button type="button" class="btn btn-pos" id="btnAddonConfirm">Add Selected Add-ons</button>
                </div>
            </div>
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
                                <div class="mini-line" id="payAddOnSummaryRow" style="display:none"><span class="mini-label">Add-ons</span><span class="mini-value mono" id="payAddOnTotal">0.00</span></div>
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
                                <div class="mini-line" id="payDueRow"><span class="mini-label">Due</span><span
                                        class="mini-value mono text-danger" id="payDue">0.00</span></div>
                                <div class="mini-line" id="payChangeRow" style="display:none"><span class="mini-label">Change</span><span
                                        class="mini-value mono text-success" id="payChange">0.00</span></div>
                            </div>

                            <div class="pay-point-box mt-3">
                                <label class="d-flex align-items-center gap-2 fw-bold mb-2">
                                    <input id="usePointWallet" type="checkbox" disabled> Use customer points
                                </label>
                                <div class="mini-line"><span class="mini-label">Available Points</span><span
                                        class="mini-value mono" id="payAvailablePoint">0.000</span></div>
                                <div class="mini-line"><span class="mini-label">Point Value</span><span
                                        class="mini-value mono" id="payAvailablePointValue">0.00</span></div>
                                <div class="row g-2 mt-1">
                                    <div class="col-6">
                                        <label class="mini-label">Points to Use</label>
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
                                    disabled>Use Maximum Points</button>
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
                    <label class="mini-label">Counted Closing Cash</label>
                    <input id="closingCash" class="form-control mono text-end mb-3" type="number" min="0" step="0.01" value="0" required>
                    <label class="mini-label">Optional Tender Totals (JSON)</label>
                    <input id="declaredTenders" class="form-control mono mb-3" type="text" placeholder='{"cash":0,"card":0}'>
                    <div class="form-text mb-3">Enter only the amounts counted by the cashier. System expected totals and variance are hidden until independent Finance review.</div>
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

        const DELIVERY_OPTIONS = @json($deliveryOptions ?? ['takeaway' => true, 'home_delivery' => false, 'online_delivery' => false]);

        const PRIMARY_ACCOUNT_ID = @json(optional($primaryAccount)->id);
        const POINT_CONFIG = Object.assign({
            enabled: true,
            redeem_enabled: true,
            exchange_rate: 100,
            minimum_point: 0
        }, @json($pointConfig ?? []));
        const STORE_VAT_PROFILE = Object.assign({
            vat_enabled: false,
            vat_rate: 0,
            vat_price_mode: 'exclusive',
            vat_rounding: 2
        }, @json($vatProfile ?? []));
        const STORE_MINIMUM_ORDER = Number(@json((float) ($storeSettings?->minimum_order ?? 0)) || 0);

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
        let activeOnlineOrderVatAmount = null;
        let activeOnlineOrderTaxStatus = 'excluded';
        let paymentModal = null;
        let addonSelectionModal = null;
        let pendingAddonProduct = null;
        let pendingAddonQty = 1;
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
            return Math.round(Math.max(0, Number(amount || 0)) * pointRate() * 1000) / 1000;
        }

        function maxPointsForAmount(amount) {
            return Math.floor(Math.max(0, Number(amount || 0)) * pointRate() * 1000) / 1000;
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

        function productTableRow(p) {
            const itemCode = p.product_code || p.sku || '-';
            const costPrice = Number(p.buy_price ?? 0);
            const salePrice = Number(p.price ?? p.sell_price ?? 0);
            const name = escapeHtml(p.name || 'Product');
            const variant = p.variant_name ? escapeHtml(p.variant_name) : '';
            return `
                <tr class="${p._i === selectedProductIndex ? 'active' : ''}" data-product-index="${p._i}">
                    <td>${p._i + 1}</td>
                    <td class="ps-code mono">${escapeHtml(itemCode)}</td>
                    <td class="ps-barcode mono">${escapeHtml(p.barcode || '-')}</td>
                    <td class="ps-name">
                        ${p.is_bundle ? '<span class="ps-bundle">BUNDLE</span>' : ''}${name}
                        ${variant ? `<span class="ps-variant">${variant}</span>` : ''}
                    </td>
                    <td class="ps-number">${money(costPrice)}</td>
                    <td class="ps-number">${money(salePrice)}</td>
                    <td class="ps-number">${qtyFmt(p.stock ?? 0)}</td>
                </tr>`;
        }

        // Keep the familiar compact suggestion cards on phones; desktop uses
        // the table above so cashiers can compare codes, prices and stock.
        function productMobileRow(p) {
            return `
            <div class="suggest-item ${p._i === selectedProductIndex ? 'active' : ''}" data-product-index="${p._i}">
                <div class="suggest-title">
                    <span>${p.is_bundle ? '<span class="badge bg-primary me-1">Bundle</span>' : ''}${escapeHtml(p.name || 'Product')}${p.variant_name ? ` — ${escapeHtml(p.variant_name)}` : ''}</span>
                    <span class="suggest-price">${money(p.price ?? p.sell_price ?? 0)}</span>
                </div>
                <div class="suggest-meta">
                    <span>Code: <b>${escapeHtml(p.product_code || '-')}</b></span>
                    ${p.variant_name ? `<span>Variant: <b>${escapeHtml(p.variant_name)}</b></span>` : ''}
                    <span>SKU: <b>${escapeHtml(p.sku || '-')}</b></span>
                    <span>Barcode: <b>${escapeHtml(p.barcode || '-')}</b></span>
                    <span>${p.is_bundle ? 'Bundles available' : 'Stock'}: <b>${qtyFmt(p.stock || 0)}</b></span>
                    ${p.is_bundle ? `<span>Contains: ${escapeHtml((p.components || []).map(c => `${c.name} × ${qtyFmt(c.qty)}`).join(', '))}</span>` : ''}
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
            box.innerHTML = `
                <div class="product-suggest-desktop">
                    <table class="product-suggest-table">
                        <colgroup>
                            <col style="width:4%">
                            <col style="width:9%">
                            <col style="width:10%">
                            <col style="width:39%">
                            <col style="width:11%">
                            <col style="width:11%">
                            <col style="width:16%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th>Item Code</th>
                                <th>Barcode</th>
                                <th>Name / Variant</th>
                                <th class="text-end">Cost Price</th>
                                <th class="text-end">Sale Price</th>
                                <th class="text-end">Current Stock</th>
                            </tr>
                        </thead>
                        <tbody>${productResults.map(productTableRow).join('')}</tbody>
                    </table>
                </div>
                <div class="product-suggest-mobile">${productResults.map(productMobileRow).join('')}</div>`;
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
            if (!pendingAddonProduct) $('productSearch').focus();
        }

        function addonUnitTotal(item) {
            return (Array.isArray(item?.add_ons) ? item.add_ons : []).reduce((sum, addon) => {
                return sum + Math.max(0, Number(addon.price || 0)) * Math.max(0, Number(addon.quantity || 1));
            }, 0);
        }

        function addonLineTotal(item) {
            return Number((addonUnitTotal(item) * Math.max(0, Number(item?.qty || 0))).toFixed(2));
        }

        function cartLineTotal(item) {
            return (Number(item?.price || 0) * Number(item?.qty || 0)) + addonLineTotal(item);
        }

        function addonSignature(addons) {
            return (Array.isArray(addons) ? addons : [])
                .map(addon => `${Number(addon.id)}:${Number(addon.quantity || 1).toFixed(3)}`)
                .sort()
                .join('|');
        }

        function selectedAddonRows() {
            if (!$('addonSelectionRows')) return [];
            return Array.from($('addonSelectionRows').querySelectorAll('[data-addon-toggle]:checked')).map(check => {
                const row = check.closest('[data-addon-row]');
                const quantityInput = row?.querySelector('[data-addon-qty]');
                const quantity = Math.max(0.001, Number(quantityInput?.value || 1));
                return {
                    id: Number(check.value),
                    name: check.dataset.name || '',
                    price: Math.max(0, Number(check.dataset.price || 0)),
                    quantity
                };
            }).filter(addon => addon.id > 0);
        }

        function updateAddonSelectionPreview() {
            const unitTotal = selectedAddonRows().reduce((sum, addon) => sum + addon.price * addon.quantity, 0);
            $('addonSelectionTotal').textContent = money(unitTotal * Math.max(0, pendingAddonQty));
            $('addonSelectionHint').textContent = `For ${qtyFmt(pendingAddonQty)} product unit(s) · Add-on quantities are per product unit.`;
        }

        function openAddonSelection(product, qty) {
            pendingAddonProduct = product;
            pendingAddonQty = Math.max(0.001, Number(qty || 1));
            $('addonSelectionProduct').textContent = `${product.name || 'Product'}${product.variant_name ? ' — ' + product.variant_name : ''} · Qty ${qtyFmt(pendingAddonQty)}`;
            const options = Array.isArray(product.add_ons) ? product.add_ons : [];
            $('addonSelectionRows').innerHTML = options.map(addon => `
                <div class="addon-choice" data-addon-row>
                    <label>
                        <input type="checkbox" data-addon-toggle value="${Number(addon.id)}" data-name="${escapeHtml(addon.name || 'Add-on')}" data-price="${Number(addon.price || 0)}">
                        <span class="addon-name">${escapeHtml(addon.name || 'Add-on')}</span>
                    </label>
                    <span class="addon-price">${money(addon.price || 0)}</span>
                    <input class="form-control form-control-sm mono text-end" type="number" min="0.001" step="0.001" value="1" data-addon-qty disabled aria-label="Add-on quantity">
                </div>`).join('');

            $('addonSelectionRows').querySelectorAll('[data-addon-toggle]').forEach(check => {
                check.addEventListener('change', () => {
                    const quantityInput = check.closest('[data-addon-row]')?.querySelector('[data-addon-qty]');
                    if (quantityInput) quantityInput.disabled = !check.checked;
                    updateAddonSelectionPreview();
                });
            });
            $('addonSelectionRows').querySelectorAll('[data-addon-qty]').forEach(input => {
                input.addEventListener('input', updateAddonSelectionPreview);
                input.addEventListener('change', updateAddonSelectionPreview);
            });
            updateAddonSelectionPreview();
            addonSelectionModal.show();
        }

        function finishAddonSelection(includeSelected = true) {
            if (!pendingAddonProduct) return;
            const product = pendingAddonProduct;
            const qty = pendingAddonQty;
            const selected = includeSelected ? selectedAddonRows() : [];
            pendingAddonProduct = null;
            pendingAddonQty = 1;
            addonSelectionModal.hide();
            addToCart(product, qty, selected);
        }

        function addToCart(product, qty = 1, selectedAddOns) {
            qty = Math.max(0.001, Number(qty || 1));
            const isBundle = !!product.bundle_id || !!product.is_bundle;
            if (!isBundle && selectedAddOns === undefined && Array.isArray(product.add_ons) && product.add_ons.length) {
                openAddonSelection(product, qty);
                return;
            }
            if (isBundle) {
                if (qty !== Math.floor(qty)) return toast('Bundle quantity must be a whole number.', 'err');
                const bundleId = Number(product.bundle_id);
                const found = cart.find(x => Number(x.bundle_id) === bundleId && bundleId > 0);
                if (found) found.qty = Number(found.qty) + qty;
                else cart.push({
                    bundle_id: bundleId,
                    product_id: null,
                    variant_id: null,
                    is_bundle: true,
                    name: product.name || 'Bundle',
                    sku: product.sku || null,
                    barcode: product.barcode || null,
                    product_code: product.product_code || null,
                    price: Number(product.price ?? product.sell_price ?? 0),
                    qty: qty,
                    stock: Number(product.stock || 0),
                    unit_short: 'bundle',
                    point: Number(product.point ?? product.coin ?? 0),
                    components: product.components || []
                });
                renderCart();
                return toast('Bundle added to cart.');
            }
            const id = Number(product.product_id || product.id);
            const variantId = Number(product.variant_id || 0) || null;
            const addons = (Array.isArray(selectedAddOns) ? selectedAddOns : []).map(addon => ({
                id: Number(addon.id),
                name: String(addon.name || ''),
                price: Math.max(0, Number(addon.price || 0)),
                quantity: Math.max(0.001, Number(addon.quantity || 1))
            })).filter(addon => addon.id > 0);
            const signature = addonSignature(addons);
            const found = cart.find(x => Number(x.product_id) === id
                && Number(x.variant_id || 0) === Number(variantId || 0)
                && !x.bundle_id
                && addonSignature(x.add_ons || []) === signature);
            if (found) found.qty = Number(found.qty) + qty;
            else cart.push({
                product_id: id,
                variant_id: variantId,
                variant_name: product.variant_name || null,
                name: product.name || 'Product',
                sku: product.sku || null,
                barcode: product.barcode || null,
                product_code: product.product_code || null,
                price: Number(product.price || product.sell_price || 0),
                qty: qty,
                stock: Number(product.stock || 0),
                unit_short: product.unit_short || product.unit_name || 'pc',
                product_unit_id: product.product_unit_id || product.unit_id || null,
                point: Number(product.point ?? product.coin ?? 0),
                earned_point: Number(product.point ?? product.coin ?? 0) * qty,
                add_ons: addons
            });
            renderCart();
            toast('Item added to cart.');
        }

        const cartFields = ['qty', 'price', 'point_line'];

        function sheetNumber(raw) {
            const text = String(raw ?? '').replace(/,/g, '').trim();
            if (text === '' || text === '.' || text === '-' || text === '-.') return null;
            const n = Number(text);
            return Number.isFinite(n) ? n : null;
        }

        function cartCell(index, field) {
            return $('cartBody').querySelector(`[data-index="${index}"][data-field="${field}"]`);
        }

        function paintCartLine(index) {
            const item = cart[index];
            const line = $('cartBody').querySelector(`[data-line="${index}"]`);
            if (item && line) line.textContent = money(cartLineTotal(item));
        }

        function applyCartValue(index, field, raw, format) {
            const item = cart[index];
            const input = cartCell(index, field);
            if (!item) return false;
            const n = sheetNumber(raw);
            if (field === 'qty') {
                if (n === null || n <= 0 || (item.bundle_id && !Number.isInteger(n))) {
                    if (format && input) input.value = qtyFmt(item.qty);
                    return false;
                }
                item.qty = n;
                item.earned_point = Number(item.point || 0) * n;
                if (format && input) input.value = qtyFmt(item.qty);
                const earnedInput = cartCell(index, 'point_line');
                if (earnedInput) earnedInput.value = pointFmt(item.earned_point);
            } else if (field === 'price') {
                if (n === null || n < 0) {
                    if (format && input) input.value = money(item.price);
                    return false;
                }
                item.price = n;
                if (format && input) input.value = money(item.price);
            } else if (field === 'point_line') {
                // The cashier edits the total points for this product row.
                // Store the equivalent per-unit rate for the existing backend contract.
                if (n === null || n < 0 || n > 999999) {
                    if (format && input) input.value = pointFmt(Number(item.point || 0) * Number(item.qty || 0));
                    return false;
                }
                item.earned_point = n;
                item.point = Number(item.qty || 0) > 0 ? n / Number(item.qty) : 0;
                if (format && input) input.value = pointFmt(item.earned_point);
            }
            paintCartLine(index);
            recalc();
            return true;
        }

        function moveCartCell(from, deltaCol, deltaRow = 0) {
            let row = Number(from.dataset.index);
            let col = cartFields.indexOf(from.dataset.field);
            if (deltaRow) {
                row += deltaRow;
            } else {
                col += deltaCol;
                if (col >= cartFields.length) {
                    col = 0;
                    row += 1;
                } else if (col < 0) {
                    col = cartFields.length - 1;
                    row -= 1;
                }
            }
            if (row < 0) return;
            if (row >= cart.length) {
                $('productSearch').focus();
                return;
            }
            const next = cartCell(row, cartFields[col]);
            if (!next) return;
            next.focus();
            next.select();
        }

        function renderCart(focus) {
            const body = $('cartBody');
            if (!cart.length) {
                body.innerHTML = '<tr><td colspan="7" class="pos-empty">No items in cart.</td></tr>';
                recalc();
                return;
            }
            body.innerHTML = cart.map((it, i) => `
            <tr data-row="${i}">
                <td class="mono fw-bold">${i + 1}</td>
                <td>
                    <div class="cart-product-title">${it.bundle_id ? '<span class="badge bg-primary me-1">Bundle</span>' : ''}${escapeHtml(it.name)}${it.variant_name ? ` — ${escapeHtml(it.variant_name)}` : ''}</div>
                    <div class="cart-meta">Code: ${escapeHtml(it.product_code || '-')} • SKU: ${escapeHtml(it.sku || '-')} • Barcode: ${escapeHtml(it.barcode || '-')} • Unit: ${escapeHtml(it.unit_short || 'pc')}${it.bundle_id ? ` • ${escapeHtml((it.components || []).map(c => `${c.name} × ${qtyFmt(c.qty)}`).join(', '))}` : ''}${(it.add_ons || []).length ? ` • Add-ons: ${escapeHtml(it.add_ons.map(a => `${a.name || 'Add-on'} × ${qtyFmt(a.quantity || 1)}`).join(', '))} (+${money(addonUnitTotal(it))}/unit)` : ''}</div>
                </td>
                <td class="sheet-cell"><input data-index="${i}" data-field="qty" class="sheet-input mono" type="text" inputmode="decimal" autocomplete="off" value="${qtyFmt(it.qty)}"></td>
                <td class="sheet-cell"><input data-index="${i}" data-field="price" class="sheet-input mono" type="text" inputmode="decimal" autocomplete="off" value="${money(it.price)}"></td>
                <td class="sheet-cell"><input data-index="${i}" data-field="point_line" class="sheet-input mono point-edit-input" type="text" inputmode="decimal" autocomplete="off" aria-label="Total earn points for ${escapeHtml(it.name)}" title="Edit the total loyalty points earned by this product row" value="${pointFmt(Number(it.point || 0) * Number(it.qty || 0))}"></td>
                <td class="text-end mono fw-bold" data-line="${i}">${money(cartLineTotal(it))}</td>
                <td class="text-end"><button type="button" tabindex="-1" data-remove="${i}" class="btn btn-danger-soft">×</button></td>
            </tr>`).join('');
            recalc();
            if (!focus) return;
            const el = cartCell(focus.index, focus.field || 'qty');
            if (!el) return;
            el.focus();
            el.select();
        }

        function bindCartSheet() {
            const body = $('cartBody');
            if (!body || body.dataset.sheetBound === '1') return;
            body.dataset.sheetBound = '1';

            body.addEventListener('focusin', event => {
                const el = event.target;
                if (!el.matches('[data-field]')) return;
                el.dataset.prev = el.value;
                body.querySelectorAll('tr.is-active').forEach(row => row.classList.remove('is-active'));
                el.closest('tr')?.classList.add('is-active');
                el.select();
            });

            body.addEventListener('input', event => {
                const el = event.target;
                if (!el.matches('[data-field]')) return;
                applyCartValue(Number(el.dataset.index), el.dataset.field, el.value, false);
            });

            body.addEventListener('focusout', event => {
                const el = event.target;
                if (!el.matches('[data-field]')) return;
                const ok = applyCartValue(Number(el.dataset.index), el.dataset.field, el.value, true);
                if (!ok && el.dataset.prev != null) el.value = el.dataset.prev;
            });

            body.addEventListener('keydown', event => {
                const el = event.target;
                if (!el.matches('[data-field]')) return;
                if (event.key === 'Enter') {
                    event.preventDefault();
                    applyCartValue(Number(el.dataset.index), el.dataset.field, el.value, true);
                    moveCartCell(el, event.shiftKey ? -1 : 1);
                } else if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    applyCartValue(Number(el.dataset.index), el.dataset.field, el.value, true);
                    moveCartCell(el, 0, 1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    applyCartValue(Number(el.dataset.index), el.dataset.field, el.value, true);
                    moveCartCell(el, 0, -1);
                }
            });

            body.addEventListener('paste', event => {
                const el = event.target;
                if (!el.matches('[data-field]')) return;
                const text = event.clipboardData?.getData('text') || '';
                if (!/[\n\t]/.test(text)) return;
                event.preventDefault();
                const rows = text.replace(/\r/g, '').split('\n').filter(row => row.trim() !== '');
                const startRow = Number(el.dataset.index);
                const startCol = cartFields.indexOf(el.dataset.field);
                rows.forEach((row, rowOffset) => {
                    const index = startRow + rowOffset;
                    if (!cart[index]) return;
                    row.split('\t').forEach((cell, colOffset) => {
                        const field = cartFields[startCol + colOffset];
                        if (!field) return;
                        applyCartValue(index, field, cell, true);
                    });
                });
                renderCart({
                    index: startRow,
                    field: el.dataset.field
                });
            });

            body.addEventListener('click', event => {
                const btn = event.target.closest('[data-remove]');
                if (!btn) return;
                const index = Number(btn.dataset.remove);
                cart.splice(index, 1);
                const next = Math.min(index, cart.length - 1);
                renderCart(cart.length ? { index: next, field: 'qty' } : null);
            });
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
            if (isDeliveryOrder()) {
                if ($('deliveryCustomerName')) $('deliveryCustomerName').value = c.name || c.display_name || '';
                if ($('deliveryPhone')) $('deliveryPhone').value = c.phone || c.mobile || '';
            }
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
            const sub = Number(cart.reduce((s, it) => s + Number((Number(it.price || 0) * Number(it.qty || 0)).toFixed(2)), 0).toFixed(2));
            const addOnTotal = Number(cart.reduce((s, it) => s + addonLineTotal(it), 0).toFixed(2));
            const count = cart.reduce((s, it) => s + Number(it.qty || 0), 0);
            const discount = Math.max(0, Number($('discount').value || 0));
            const eligibleMerchandise = Math.max(0, sub + addOnTotal);
            const earnedFactor = eligibleMerchandise > 0
                ? Math.max(0, (eligibleMerchandise - Math.min(discount, eligibleMerchandise)) / eligibleMerchandise)
                : 0;
            const earned = Number(cart.reduce((sum, it) => sum + Number((Number(it.point || 0) * Number(it.qty || 0) * earnedFactor).toFixed(3)), 0).toFixed(3));
            const taxableBase = Math.max(0, sub + addOnTotal - discount);
            const vatRate = STORE_VAT_PROFILE.vat_enabled
                ? Math.max(0, Number(STORE_VAT_PROFILE.vat_rate || 0))
                : 0;
            const rawVat = STORE_VAT_PROFILE.vat_price_mode === 'inclusive'
                ? (taxableBase * vatRate / (100 + vatRate))
                : (taxableBase * vatRate / 100);
            const precision = Math.min(4, Math.max(0, Number(STORE_VAT_PROFILE.vat_rounding ?? 2)));
            const multiplier = Math.pow(10, precision);
            const policyVat = vatRate > 0
                ? Math.round((rawVat + Number.EPSILON) * multiplier) / multiplier
                : 0;
            const vat = activeOnlineOrderVatAmount !== null
                ? Math.max(0, Number(activeOnlineOrderVatAmount))
                : policyVat;
            const vatPriceMode = activeOnlineOrderVatAmount !== null
                ? activeOnlineOrderTaxStatus
                : STORE_VAT_PROFILE.vat_price_mode;
            const vatAddition = vatPriceMode === 'exclusive' ? vat : 0;

            // Display the historical source VAT for online orders; otherwise
            // show a policy preview. POSController recalculates new sales.
            $('vat').value = money(vat);
            return {
                sub,
                addOnTotal,
                count,
                earned,
                discount,
                vat,
                vatAddition
            };
        }

        function availablePoint() {
            return customerPointBalance(selectedCustomer);
        }

        function applyMaximumPointRedemption(showMessage = false) {
            const base = rawTotals();
            const gross = Math.max(0, base.sub + base.addOnTotal - base.discount + base.vatAddition + activeOnlineOrderShippingCharge);
            const maxPoint = Math.min(availablePoint(), maxPointsForAmount(gross));

            if (!(POINT_CONFIG.redeem_enabled ?? POINT_CONFIG.enabled)) {
                $('redeemPoint').value = pointFmt(0);
                $('redeemAmount').value = money(0);
                if (showMessage) toast('Point payment is disabled.', 'err');
                return false;
            }

            const minimumPoint = Math.max(0, Number(POINT_CONFIG.minimum_point || 0));
            if (maxPoint + 0.0001 < Math.max(minimumPoint, 0.001) || pointsToMoney(maxPoint) <= 0) {
                $('redeemPoint').value = pointFmt(0);
                $('redeemAmount').value = money(0);
                if (showMessage) toast('Customer has no usable point value for this sale.', 'err');
                return false;
            }

            $('redeemPoint').value = pointFmt(maxPoint);
            $('redeemAmount').value = money(pointsToMoney(maxPoint));
            return true;
        }

        function sanitizePointByAmount(source = 'point') {
            const base = rawTotals();
            const gross = Math.max(0, base.sub + base.addOnTotal - base.discount + base.vatAddition + activeOnlineOrderShippingCharge);
            let points = Number($('redeemPoint').value || 0);
            let amount = Number($('redeemAmount').value || 0);
            const maxPoint = Math.min(availablePoint(), maxPointsForAmount(gross));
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
            const minimumPoint = Math.max(0, Number(POINT_CONFIG.minimum_point || 0));
            if (points > 0 && points + 0.0001 < minimumPoint) {
                points = 0;
                amount = 0;
            }
            if (points > 0 && amount <= 0) points = 0;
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
            const grand = Math.max(0, t.sub + t.addOnTotal - t.discount + t.vatAddition + activeOnlineOrderShippingCharge - point.amount);
            const prepaidPaid = Math.max(0, Number(activeOnlineOrderPrepaidAmount || 0));
            const maxTendered = Math.max(0, grand - prepaidPaid);
            // Keep the full tendered amount for change calculation. The server
            // records only the amount applied to the sale and stores the excess
            // separately as change_amount.
            const tenderedPaid = Math.max(0, Number($('paidAmount').value || 0));
            const appliedCash = Math.min(maxTendered, tenderedPaid);
            const paid = Math.min(grand, appliedCash + prepaidPaid);
            const due = Math.max(0, grand - paid);
            const change = Math.max(0, tenderedPaid - maxTendered);

            $('cartCount').textContent = cart.length;
            $('sumItems').textContent = qtyFmt(t.count);
            $('subTotal').textContent = money(t.sub);
            $('addOnSummaryRow').style.display = t.addOnTotal > 0.00001 ? 'flex' : 'none';
            $('addOnTotal').textContent = money(t.addOnTotal);
            $('shippingCharge').textContent = money(activeOnlineOrderShippingCharge);
            $('pointEarned').textContent = pointFmt(t.earned);
            $('pointUsedShow').textContent = pointFmt(point.points);
            $('pointDiscount').textContent = money(point.amount);
            $('grandTotal').textContent = money(grand);
            $('paidShow').textContent = money(paid);
            $('dueShow').textContent = money(due);
            $('dueShowRow').style.display = change > 0.0001 ? 'none' : 'flex';
            $('changeShowRow').style.display = change > 0.0001 ? 'flex' : 'none';
            $('changeShow').textContent = money(change);

            $('paySubTotal').textContent = money(t.sub);
            $('payDiscount').textContent = money(t.discount);
            $('payAddOnSummaryRow').style.display = t.addOnTotal > 0.00001 ? 'flex' : 'none';
            $('payAddOnTotal').textContent = money(t.addOnTotal);
            $('payVat').textContent = money(t.vat);
            $('payShipping').textContent = money(activeOnlineOrderShippingCharge);
            $('payPointDiscount').textContent = money(point.amount);
            $('payGrand').textContent = money(grand);
            $('payPaid').textContent = money(paid);
            $('payDue').textContent = money(due);
            $('payDueRow').style.display = change > 0.0001 ? 'none' : 'flex';
            $('payChangeRow').style.display = change > 0.0001 ? 'flex' : 'none';
            $('payChange').textContent = money(change);
            $('payAvailablePoint').textContent = pointFmt(availablePoint());
            $('payAvailablePointValue').textContent = money(pointsToMoney(availablePoint()));

            return {
                subtotal: t.sub,
                addOnTotal: t.addOnTotal,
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
                due,
                change
            };
        }

        function togglePointInputs() {
            const wantsPointPayment = $('usePointWallet').checked;
            const hasCustomer = !!selectedCustomer;
            const minimumPoint = Math.max(0, Number(POINT_CONFIG.minimum_point || 0));
            const base = rawTotals();
            const gross = Math.max(0, base.sub - base.discount + base.vatAddition + activeOnlineOrderShippingCharge);
            const maxPossible = Math.min(availablePoint(), maxPointsForAmount(gross));
            const hasPoints = hasCustomer
                && maxPossible + 0.0001 >= Math.max(minimumPoint, 0.001)
                && pointsToMoney(maxPossible) > 0;
            const redeemEnabled = !!(POINT_CONFIG.redeem_enabled ?? POINT_CONFIG.enabled);
            const canUsePoints = redeemEnabled && hasCustomer && hasPoints;

            $('usePointWallet').disabled = !canUsePoints;

            if (wantsPointPayment && !hasCustomer) {
                toast('Select a registered customer before using points.', 'err');
            } else if (wantsPointPayment && !redeemEnabled) {
                toast('Point redemption is disabled for this store.', 'err');
            } else if (wantsPointPayment && !hasPoints) {
                toast(minimumPoint > 0 && availablePoint() < minimumPoint
                    ? `Customer must have at least ${pointFmt(minimumPoint)} points to redeem.`
                    : 'This customer has no usable point value for this sale.', 'err');
            }

            if (!canUsePoints) {
                $('usePointWallet').checked = false;
            }

            const enabled = $('usePointWallet').checked && canUsePoints;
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
            let declaredTenders = {};
            const tenderText = $('declaredTenders')?.value.trim() || '';
            if (tenderText) {
                try {
                    declaredTenders = JSON.parse(tenderText);
                    if (!declaredTenders || Array.isArray(declaredTenders) || typeof declaredTenders !== 'object') {
                        throw new Error('Tender totals must be a JSON object with tender codes and amounts.');
                    }
                } catch (error) {
                    return toast(error.message || 'Tender totals JSON is invalid.', 'err');
                }
            }
            const reportTab = window.open('', '_blank');
            $('btnConfirmSubmitRegister').disabled = true;
            try {
                const data = await api(POS_ROUTES.registerClose, {
                    method: 'POST',
                    body: JSON.stringify({
                        session_id: openSession.id,
                        closing_cash: closingCash,
                        declared_tenders: declaredTenders,
                        closing_note: $('closingNote').value.trim() || null
                    })
                });
                openSession = null;
                refreshRegisterUi();
                toast(data.message || 'Cash count submitted for Finance review.');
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
            box.textContent = 'Loading safe session summary…';
            try {
                const data = await api(POS_ROUTES.registerPreview, {method: 'GET'});
                const x = data.summary || {};
                box.innerHTML = `<div class="row g-2"><div class="col-6 text-secondary">Transactions</div><div class="col-6 text-end fw-bold">${x.transaction_count || 0}</div><div class="col-6 text-secondary">Total Sales</div><div class="col-6 text-end fw-bold">${money(x.sales_total)}</div><div class="col-12 mt-2 text-warning-emphasis">Count the drawer independently. Expected cash, tender totals and variance are not shown to the cashier.</div></div>`;
                $('closingCash').value = '';
            } catch (error) {
                box.className = 'alert alert-danger mt-3 mb-0 small';
                box.textContent = error.message;
            }
        }

        function currentOrderType() {
            return $('orderTypeSelect')?.value || 'takeaway';
        }

        function isDeliveryOrder() {
            return ['home_delivery', 'online_delivery'].includes(currentOrderType());
        }

        function validateDeliveryInfo() {
            if (!isDeliveryOrder()) return true;
            if (!$('deliveryCustomerName').value.trim()) return toast('Customer name is required for delivery.', 'err'), false;
            if (!$('deliveryPhone').value.trim()) return toast('Customer phone is required for delivery.', 'err'), false;
            if (!$('deliveryAddress').value.trim()) return toast('Delivery address is required.', 'err'), false;
            return true;
        }

        function syncDeliveryUI() {
            const type = currentOrderType();
            const delivery = ['home_delivery', 'online_delivery'].includes(type);
            $('deliveryInfoBox')?.classList.toggle('d-none', !delivery);
            if ($('deliveryModeBadge')) $('deliveryModeBadge').textContent = type === 'online_delivery' ? 'Online Delivery' : 'Home Delivery';
            if ($('orderTypeHint')) $('orderTypeHint').textContent = type === 'takeaway'
                ? 'Walk-in order collected from store.'
                : (type === 'home_delivery' ? 'Store staff will deliver this POS order.' : 'E-commerce / online delivery order.');
            if (!delivery) {
                activeOnlineOrderShippingCharge = 0;
                if ($('deliveryCharge')) $('deliveryCharge').value = '0';
                if ($('deliveryManSelect')) $('deliveryManSelect').value = '';
            } else {
                activeOnlineOrderShippingCharge = Math.max(0, Number($('deliveryCharge')?.value || 0));
                if (selectedCustomer) {
                    if (!$('deliveryCustomerName').value.trim()) $('deliveryCustomerName').value = selectedCustomer.name || selectedCustomer.display_name || '';
                    if (!$('deliveryPhone').value.trim()) $('deliveryPhone').value = selectedCustomer.phone || selectedCustomer.mobile || '';
                }
            }
            recalc();
        }

        function resetDeliveryForm() {
            const select = $('orderTypeSelect');
            if (select) {
                const preferred = DELIVERY_OPTIONS.takeaway ? 'takeaway' : (DELIVERY_OPTIONS.home_delivery ? 'home_delivery' : 'online_delivery');
                select.value = preferred;
                select.disabled = false;
            }
            ['deliveryCustomerName','deliveryPhone','deliveryAddress','deliveryArea','deliveryNote'].forEach(id => { if ($(id)) $(id).value = ''; });
            if ($('deliveryCharge')) $('deliveryCharge').value = '0';
            if ($('deliveryManSelect')) $('deliveryManSelect').value = '';
            syncDeliveryUI();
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
                if ($('orderTypeSelect')) { $('orderTypeSelect').value = 'online_delivery'; $('orderTypeSelect').disabled = true; }
                if ($('deliveryCharge')) $('deliveryCharge').value = activeOnlineOrderShippingCharge.toFixed(2);
                if ($('deliveryAddress')) $('deliveryAddress').value = o.delivery_address || '';
                $('discount').value = Number(o.discount || 0).toFixed(2);
                activeOnlineOrderVatAmount = Number(o.total_tax_amount ?? o.vat ?? 0);
                activeOnlineOrderTaxStatus = (o.tax_status === 'included' || o.vat_type === 'included') ? 'included' : 'excluded';
                $('vat').value = Number(activeOnlineOrderVatAmount || 0).toFixed(2);
                if ($('vatRateLabel')) {
                    $('vatRateLabel').textContent = Number(o.tax_percentage ?? o.vat_percent ?? 0).toFixed(3) + '% · ' + activeOnlineOrderTaxStatus;
                }
                $('saleNote').value = o.note || ('Online order #' + o.id);
                $('affectsStock').checked = false;
                $('affectsStock').disabled = true;
                if (o.customer) selectCustomer(o.customer); else clearCustomer();
                if ($('deliveryCustomerName') && o.customer) $('deliveryCustomerName').value = o.customer.name || o.customer.display_name || '';
                if ($('deliveryPhone') && o.customer) $('deliveryPhone').value = o.customer.phone || o.customer.mobile || '';
                syncDeliveryUI();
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
            if (!validateDeliveryInfo()) return;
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
            if (!validateDeliveryInfo()) return;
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
                order_type: currentOrderType(),
                delivery_customer_name: isDeliveryOrder() ? $('deliveryCustomerName').value.trim() : null,
                delivery_phone: isDeliveryOrder() ? $('deliveryPhone').value.trim() : null,
                delivery_address: isDeliveryOrder() ? $('deliveryAddress').value.trim() : null,
                delivery_area: isDeliveryOrder() ? $('deliveryArea').value.trim() || null : null,
                delivery_note: isDeliveryOrder() ? $('deliveryNote').value.trim() || null : null,
                affects_stock: $('affectsStock').checked ? 1 : 0,
                allow_out_of_stock: $('allowOOS').checked ? 1 : 0,
                cart: cart.map(it => ({
                    product_id: it.bundle_id ? null : it.product_id,
                    bundle_id: it.bundle_id || null,
                    variant_id: it.bundle_id ? null : (it.variant_id || null),
                    qty: Number(it.qty),
                    price: Number(it.price),
                    product_unit_id: it.product_unit_id || null,
                    point_per_unit: Number(it.point || 0),
                    add_ons: (it.add_ons || []).map(addon => ({
                        id: Number(addon.id),
                        quantity: Number(addon.quantity || 1)
                    }))
                })),
                discount: Number($('discount').value || 0),
                vat: Number($('vat').value || 0),
                shipping_charge: isDeliveryOrder() ? Number($('deliveryCharge')?.value || activeOnlineOrderShippingCharge || 0) : 0,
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
            clearCustomer();
            $('discount').value = 0;
            $('vat').value = 0;
            $('saleNote').value = '';
            activeOnlineOrderId = null;
            activeOnlineOrderPrepaidAmount = 0;
            activeOnlineOrderShippingCharge = 0;
            activeOnlineOrderVatAmount = null;
            activeOnlineOrderTaxStatus = 'excluded';
            $('activeOnlineOrderBox').textContent = 'No online order loaded.';
            if ($('vatRateLabel')) {
                $('vatRateLabel').textContent = Number(STORE_VAT_PROFILE.vat_rate || 0).toFixed(3) + '% · ' + String(STORE_VAT_PROFILE.vat_price_mode || 'exclusive');
            }
            resetDeliveryForm();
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
            addonSelectionModal = new bootstrap.Modal($('addonSelectionModal'));
            $('addonSelectionModal').addEventListener('hidden.bs.modal', () => {
                pendingAddonProduct = null;
                pendingAddonQty = 1;
            });
            registerSubmitModal = new bootstrap.Modal($('registerSubmitModal'));
            onlineOrdersModal = new bootstrap.Modal($('onlineOrdersModal'));
            $('orderTypeSelect')?.addEventListener('change', syncDeliveryUI);
            $('deliveryCharge')?.addEventListener('input', () => {
                activeOnlineOrderShippingCharge = Math.max(0, Number($('deliveryCharge').value || 0));
                recalc();
            });
            syncDeliveryUI();
            $('productSearch').addEventListener('input', debounce(searchProducts, 180));
            const debouncedCustomerSearch = debounce(searchCustomers, 200);
            $('customerSearch').addEventListener('input', e => {
                const typed = e.target.value.trim();
                const selectedName = String(selectedCustomer?.name || '').trim();
                if (selectedCustomer && typed !== selectedName) {
                    selectedCustomer = null;
                    $('customerCard').style.display = 'none';
                    $('usePointWallet').checked = false;
                    $('redeemPoint').value = 0;
                    $('redeemAmount').value = 0;
                    togglePointInputs();
                }
                debouncedCustomerSearch();
            });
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
            $('btnAddonConfirm').addEventListener('click', () => finishAddonSelection(true));
            $('btnAddonSkip').addEventListener('click', () => finishAddonSelection(false));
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
            // VAT is preview-only; final amounts are calculated server-side.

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
            bindCartSheet();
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
