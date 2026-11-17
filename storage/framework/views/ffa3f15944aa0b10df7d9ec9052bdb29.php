
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Purchase POS • <?php echo e(restaurant('name', 'My Shop')); ?></title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <style>
        :root {
            --primary: #107980;
            --primary-dark: #0d665d;
            --primary-soft: rgba(0, 134, 143, .10);
            --soft: #f5f8f7;
            --border: #dfe7e5;
            --border-soft: #edf3f2;
            --text: #0f172a;
            --muted: #64748b;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #d97706;
            --ring: rgba(0, 134, 143, .14);
            --gradient: linear-gradient(135deg, #107980 0%, #0d665d 100%);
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
        .title-input,
        .title-select {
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
            outline: none;
        }

        .title-input {
            width: 160px;
            color: #0f172a;
            background: #fff;
            border-color: rgba(255,255,255,.45);
        }

        .title-select {
            color: #0f172a;
            background: #fff;
            border-color: rgba(255,255,255,.45);
        }

        .title-btn:hover {
            color: #fff;
            background: rgba(255, 255, 255, .16);
        }

        .pos-app {
            min-height: 0;
            height: 100%;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 380px;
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

        .center-top {
            padding: 8px 8px 0;
            flex: 0 0 auto;
        }

        .quick-row {
            display: grid;
            grid-template-columns: minmax(320px, 1fr) 130px 112px 96px 78px;
            gap: 6px;
            align-items: start;
        }

        .pos-search-wrap,
        .supplier-wrap,
        .po-wrap {
            position: relative;
        }

        .in,
        .form-control,
        .form-select,
        .input-sm {
            width: 100%;
            max-width: 100%;
            border-radius: 0 !important;
            min-height: 28px !important;
            height: 28px !important;
            padding: 2px 6px !important;
            font-size: 12px !important;
            box-shadow: none !important;
            border: 1px solid var(--border);
            background: #fff;
            outline: none;
        }

        .search-input {
            height: 30px !important;
            min-height: 30px !important;
            font-size: 13px !important;
            padding-left: 9px !important;
        }

        .in:focus,
        .form-control:focus,
        .form-select:focus,
        .search-input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 .12rem var(--ring) !important;
            outline: none !important;
        }

        .btn {
            border-radius: 0 !important;
            min-height: 28px !important;
            height: 28px !important;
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

        .suggest {
            position: absolute;
            top: calc(100% + 2px);
            left: 0;
            right: 0;
            z-index: 2100;
            background: #fff;
            border: 1px solid var(--border);
            box-shadow: 0 10px 20px rgba(15, 23, 42, .08);
            max-height: 260px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .suggest.hidden {
            display: none;
        }

        .suggest button {
            width: 100%;
            text-align: left;
            padding: 7px 8px;
            cursor: pointer;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12px;
            background: #fff;
        }

        .suggest button:hover,
        .suggest button.active {
            background: var(--primary-soft);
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
            min-width: 850px;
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
        }

        #cartTbody tr {
            border-bottom: 1px solid #f1f5f9;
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

        .summary-box,
        .info-box {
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
            color: var(--muted);
            font-size: 12px;
        }

        .mini-value,
        .value {
            font-weight: 900;
            font-variant-numeric: tabular-nums;
        }

        .summary-lines .row-line {
            min-height: 30px;
        }

        .summary-lines input,
        .summary-lines select {
            width: 100%;
            min-width: 0;
        }

        .summary-split {
            display: grid;
            grid-template-columns: 74px minmax(0, 1fr);
            gap: 5px;
            width: 190px;
            max-width: 190px;
        }

        .summary-number {
            width: 190px !important;
            max-width: 190px !important;
        }

        .summary-lines .form-control,
        .summary-lines .form-select {
            height: 30px !important;
            min-height: 30px !important;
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

        .actions-sticky {
            margin-top: auto;
            display: grid;
            gap: 6px;
            position: sticky;
            bottom: 0;
            background: #fff;
            padding-top: 6px;
        }

        .toast {
            background: #fff;
            border: 1px solid var(--border);
            box-shadow: 0 12px 24px rgba(15, 23, 42, .12);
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

        .disabled-ui {
            opacity: .6;
            pointer-events: none;
        }

        .hide-input-text {
            color: transparent !important;
            caret-color: transparent !important;
            text-shadow: none !important;
        }


        .supplier-wrap .form-control {
            height: 32px !important;
            min-height: 32px !important;
            font-size: 12px !important;
            padding-left: 8px !important;
        }

        .cart-table .sl-col {
            width: 44px;
            text-align: center;
        }

        .pos-empty {
            text-align: center;
            color: #6b7280;
            padding: 28px 10px !important;
            font-size: 12px;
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
            .quick-row {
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
    </style>

<style id="store-panel-unified-controls">
body,button,input,select,textarea{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif!important}
button:not(.search-select-toggle),.btn:not(.search-select-toggle),a.btn,a[role="button"],input[type="button"],input[type="submit"]{height:30px!important;min-height:30px!important;max-height:30px!important;padding:3px 9px!important;background:#107980!important;border-color:#107980!important;color:#fff!important;border-radius:3px!important;box-shadow:none!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;line-height:22px!important}
button:not(.search-select-toggle):hover,.btn:not(.search-select-toggle):hover,a.btn:hover,a[role="button"]:hover,input[type="button"]:hover,input[type="submit"]:hover{background:#0d665d!important;border-color:#0d665d!important;color:#fff!important}
input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),select,.form-control:not(textarea),.form-select,.search-input{height:30px!important;min-height:30px!important;max-height:30px!important;border-radius:3px!important}
table th,table td{padding-top:4px!important;padding-bottom:4px!important}
</style>
    <link rel="stylesheet" href="<?php echo e(asset('store-panel/assets/standalone-theme.css')); ?>">
    <?php echo $__env->make('store-panel::layouts.partials.suggestion-readability', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body>
    <div class="page-wrap" id="app">
        <div class="pos-shell">

            
            <header class="pos-titlebar">
                <div>
                    <div class="brand"><?php echo e(restaurant('name', 'My Shop')); ?> • Purchase POS</div>
                    <div class="subtitle">
                        Scan/Search product • Supplier purchase • Receive stock • <span class="mono">F2</span> search • <span class="mono">F4</span> save
                    </div>
                </div>

                <div class="title-actions">
                    <span class="title-pill">User: <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'User'); ?></span>

                    <span class="title-pill">Loaded: <span id="poTxt" class="mono">NEW</span></span>

                    <div class="po-wrap flex items-center gap-1">
                        <input id="poInputTop" class="title-input mono" placeholder="PO-2026-000001" autocomplete="off">
                        <button id="btnLoadPO" class="title-btn" type="button">Load</button>
                    </div>

                    <select id="statusSelect" class="title-select">
                        <option value="draft">Draft</option>
                        <option value="ordered" <?php if(!empty($grnEnabled)): echo 'selected'; endif; ?>>Ordered</option>
                        <?php if(empty($grnEnabled)): ?>
                            <option value="received" selected>Received</option>
                        <?php endif; ?>
                        <option value="cancelled">Cancelled</option>
                    </select>

                    <span id="statusPill" class="title-pill">DRAFT</span>

                    <button id="btnPrint" class="title-btn" type="button">Print</button>
                </div>
            </header>

            <main class="pos-app">

                
                <section class="pos-panel">
                    <div class="panel-head">
                        <div class="panel-title">Purchase Cart</div>
                        <div class="panel-subtitle">Search suggestion dropdown; select item to auto-input cart. Use cost and quantity before adding.</div>
                    </div>

                    <div class="center-top">
                        <div class="quick-row">
                            <div class="pos-search-wrap">
                                <input id="quickProduct" class="form-control search-input mono"
                                    placeholder="Search product name / barcode / SKU / item code" autocomplete="off">
                                <div id="prodSuggest" class="suggest hidden"></div>
                            </div>

                            <select id="quickUnit" class="form-select search-input font-bold">
                                <?php $__currentLoopData = $units ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($u->id); ?>">
                                        <?php echo e($u->short_name ? $u->name . ' (' . $u->short_name . ')' : $u->name); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>

                            <input id="quickCost" type="number" step="0.01" min="0"
                                class="form-control search-input mono text-right font-extrabold" value="0"
                                title="Cost">

                            <input id="quickQty" type="number" step="0.001" min="0.001"
                                class="form-control search-input mono text-right font-extrabold" value="1"
                                title="Quantity">

                            <button id="btnQuickAdd" type="button" class="btn btn-pos"
                                title="Add selected product to purchase cart">+ Add</button>
                        </div>

                        <div class="flex justify-between items-center mt-2 flex-wrap gap-1 text-gray-500 text-[11px]">
                            <div><span class="mono">Enter</span> pick/add • Or select a product and click <b>+ Add</b></div>
                            <div>Items: <b id="cartCount" class="mono">0</b></div>
                        </div>
                    </div>

                    <div class="cart-area">
                        <div id="cartArea" class="cart-scroll">
                            <table class="cart-table">
                                <thead>
                                    <tr>
                                        <th class="sl-col">SL</th>
                                        <th class="text-left">Product</th>
                                        <th class="text-left" style="width:150px">Unit</th>
                                        <th class="text-right" style="width:130px">Cost</th>
                                        <th class="text-right" style="width:115px">Qty</th>
                                        <th class="text-right" style="width:130px">Total</th>
                                        <th class="text-right" style="width:54px">×</th>
                                    </tr>
                                </thead>

                                <tbody id="cartTbody">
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
                        <div class="box-title">Supplier</div>

                        <div class="supplier-wrap">
                            <input id="supplierSearch" class="form-control" placeholder="Search supplier name / phone / code" autocomplete="off">
                            <div id="supplierSuggest" class="suggest hidden"></div>
                        </div>

                        <div class="mt-2 border border-gray-200 bg-gray-50 p-2">
                            <div class="text-[11px] text-gray-500 font-bold uppercase">Selected</div>
                            <div id="supplierBox" class="font-black mt-1">Not selected</div>
                            <div id="supplierPhone" class="text-xs text-gray-500 mono mt-0.5"></div>
                        </div>
                    </div>

                    <div class="info-box">
                        <div class="box-title">Warehouse</div>
                        <select id="warehouseSelect" class="form-control">
                            <option value="">Select warehouse</option>
                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <p id="warehouseError" class="text-xs text-red-600 hidden mt-1">Please select a warehouse.</p>
                    </div>

                    <div class="summary-box">
                        <div class="box-title">Purchase Summary</div>

                        <div class="summary-lines">
                            <div class="row-line">
                                <span class="label">Subtotal</span>
                                <span id="subTotal" class="value mono">0.00</span>
                            </div>

                            <div class="row-line">
                                <span class="label">Discount</span>
                                <div class="summary-split">
                                    <select id="discountType" class="form-select">
                                        <option value="fixed">Fixed</option>
                                        <option value="percent">%</option>
                                    </select>

                                    <input id="discountVal" class="form-control mono text-right" type="number" min="0" step="0.01" value="0">
                                </div>
                            </div>

                            <div class="row-line">
                                <span class="label">VAT</span>
                                <div class="summary-split">
                                    <select id="vatType" class="form-select">
                                        <option value="fixed">Fixed</option>
                                        <option value="percent">%</option>
                                    </select>

                                    <input id="vatVal" class="form-control mono text-right" type="number" min="0" step="0.01" value="0">
                                </div>
                            </div>

                            <div class="row-line">
                                <span class="label">Shipping</span>
                                <input id="shipCost" class="form-control mono text-right summary-number" type="number" min="0" step="0.01" value="0">
                            </div>

                            <div class="row-line">
                                <span class="label">Other Cost</span>
                                <input id="otherCost" class="form-control mono text-right summary-number" type="number" min="0" step="0.01" value="0">
                            </div>
                        </div>
                    </div>

                    <div class="grand-card">
                        <div class="mini-line">
                            <span class="mini-label">Grand Total</span>
                            <span id="grandTotal" class="mini-value mono">0.00</span>
                        </div>
                    </div>

                    <div class="info-box">
                        <div class="box-title">Purchase Note</div>
                        <input id="notes" class="form-control" placeholder="Optional note">
                    </div>

                    <div class="actions-sticky">
                        <button id="btnSave" type="button" class="btn btn-pos" style="height:30px!important;min-height:30px!important">
                            Save Purchase <span class="kbd ml-1">F4</span>
                        </button>

                        <div class="grid grid-cols-2 gap-1">
                            <button type="button" class="btn btn-soft" onclick="document.getElementById('quickProduct').focus()">Search F2</button>
                            <button type="button" class="btn btn-soft" onclick="document.getElementById('cartTbody').scrollIntoView()">Cart</button>
                        </div>
                    </div>
                </aside>
            </main>
        </div>

        <div id="toastContainer" class="fixed top-3 right-3 z-[9999] grid gap-2"></div>
    </div>

    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            const money = (n) => (Number(n || 0)).toFixed(2);
            const num = (n) => Number(n || 0);

            function esc(s) {
                return (s ?? "").toString()
                    .replaceAll("&", "&amp;").replaceAll("<", "&lt;")
                    .replaceAll(">", "&gt;").replaceAll('"', "&quot;")
                    .replaceAll("'", "&#039;");
            }

            // ✅ loose typing support
            function parseDecimalLoose(v) {
                v = (v ?? "").toString().trim();
                if (v === "" || v === "." || v === "-") return null;
                const n = Number(v);
                return Number.isFinite(n) ? n : null;
            }

            // ✅ invalid UI
            function markInvalid($el, bad) {
                $el.toggleClass("border-red-400", !!bad);
                $el.toggleClass("bg-red-50", !!bad);
            }

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const $t = $(`<div class="toast ${type==='error'?'err':'ok'} flex items-start justify-between gap-3 min-w-[260px]">
            <div>${msg}</div><button class="text-gray-600 hover:text-gray-900 font-black">✕</button>
        </div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            // ---- state ----
            let purchaseId = null;
            let poNumber = null;
            let status = "draft";
            let supplier = null;
            let warehouseId = null;
            let cart = [];
            let editable = true;
            let isSaving = false;

            const units = <?php echo json_encode($units ?? [], 15, 512) ?>;
            const warehouses = <?php echo json_encode($warehouses ?? [], 15, 512) ?>;
            const purchasePrintUrlTemplate = <?php echo json_encode(route('store-panel.purchases.print', ['purchase' => '__PURCHASE_ID__']), 512) ?>;

            function purchasePrintUrl(id, autoPrint = false) {
                const base = purchasePrintUrlTemplate.replace('__PURCHASE_ID__', encodeURIComponent(String(id)));
                return autoPrint ? `${base}?autoprint=1` : base;
            }

            function reservePurchasePrintPopup() {
                const width = Math.min(1180, Math.max(860, window.screen.availWidth - 120));
                const height = Math.min(900, Math.max(650, window.screen.availHeight - 100));
                const left = Math.max(0, Math.round((window.screen.availWidth - width) / 2));
                const top = Math.max(0, Math.round((window.screen.availHeight - height) / 2));
                const popup = window.open(
                    '',
                    `purchase_invoice_${Date.now()}`,
                    `popup=yes,width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
                );

                if (popup) {
                    popup.document.open();
                    popup.document.write(`<!doctype html><html><head><title>Preparing purchase invoice…</title>
                        <style>body{font-family:Inter,"Segoe UI",Arial,sans-serif;display:grid;place-items:center;min-height:95vh;margin:0;color:#374151} .box{text-align:center} .spin{width:34px;height:34px;border:4px solid #e5e7eb;border-top-color:#111827;border-radius:50%;animation:s 1s linear infinite;margin:0 auto 14px}@keyframes s{to{transform:rotate(360deg)}}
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
                        </head><body><div class="box"><div class="spin"></div><strong>Preparing purchase invoice…</strong></div></body></html>`);
                    popup.document.close();
                }

                return popup;
            }

            function unitOptions(selectedId = null) {
                return units.map(u => {
                    const t = u.short_name ? `${u.name} (${u.short_name})` : u.name;
                    const sel = (String(u.id) === String(selectedId)) ? "selected" : "";
                    return `<option value="${esc(u.id)}" ${sel}>${esc(t)}</option>`;
                }).join("");
            }

            function setStatusPill(s) {
                const up = (s || "draft").toUpperCase();
                $("#statusPill").text(up).removeClass("bg-gray-50 bg-yellow-50 bg-emerald-50 bg-red-50");
                if (s === "draft") $("#statusPill").addClass("bg-gray-50");
                if (s === "ordered") $("#statusPill").addClass("bg-yellow-50");
                if (s === "received") $("#statusPill").addClass("bg-emerald-50");
                if (s === "cancelled") $("#statusPill").addClass("bg-red-50");
            }

            function setHeader() {
                $("#poTxt").text(poNumber ? poNumber : "NEW");
                $("#statusSelect").val(status || "draft");
                setStatusPill(status || "draft");

                const lockSel =
                    "#cartArea, #supplierSearch, #quickProduct, #quickUnit, #quickCost, #quickQty, #btnQuickAdd, #btnSave, #statusSelect, #discountType, #discountVal, #vatType, #vatVal, #shipCost, #otherCost, #notes, #btnLoadPO, #warehouseSelect";
                if (!editable) $(lockSel).addClass("disabled-ui");
                else $(lockSel).removeClass("disabled-ui");
            }

            function setWarehouse(id) {
                warehouseId = id ? Number(id) : null;
                if (!warehouseId) {
                    $("#warehouseError").removeClass("hidden").text("Please select a warehouse.");
                } else {
                    $("#warehouseError").addClass("hidden").text("");
                }
            }

            $("#statusSelect").on("change", function() {
                if (!editable) return;
                status = $(this).val() || "draft";
                setStatusPill(status);
            });

            function setSupplier(s) {
                supplier = s;
                $("#supplierBox").text(s?.name ? s.name : "Not selected");
                $("#supplierPhone").text(s?.phone ? s.phone : "");
                $("#supplierSuggest").addClass("hidden").html("");
                $("#supplierSearch").val("");
            }

            function resetPurchasePos() {
                purchaseId = null;
                poNumber = null;
                status = "draft";
                supplier = null;
                cart = [];
                editable = true;
                pickedProduct = null;
                lastProducts = [];
                activeIndex = -1;

                $("#poInputTop").val("");
                $("#notes").val("");
                $("#discountType").val("fixed");
                $("#discountVal").val(0);
                $("#vatType").val("fixed");
                $("#vatVal").val(0);
                $("#shipCost").val(0);
                $("#otherCost").val(0);
                $("#quickProduct").val("").removeClass("hide-input-text");
                $("#quickCost").val(0);
                $("#quickQty").val(1);
                if (units.length) {
                    $("#quickUnit").val(String(units[0].id));
                }

                $("#prodSuggest,#supplierSuggest").addClass("hidden").html("");
                setSupplier(null);
                setHeader();
                renderCart();
                setTimeout(() => $("#quickProduct").focus().select(), 50);
            }

            function subtotal() {
                return cart.reduce((s, r) => s + (num(r.qty) * num(r.unit_cost)), 0);
            }

            function calcDiscount(sub) {
                const type = $("#discountType").val();
                const v = Math.max(0, num($("#discountVal").val()));
                return (type === "percent") ? Math.max(0, sub * (v / 100)) : v;
            }

            function calcVat(afterDiscount) {
                const type = $("#vatType").val();
                const v = Math.max(0, num($("#vatVal").val()));
                return (type === "percent") ? Math.max(0, afterDiscount * (v / 100)) : v;
            }

            function totals() {
                const sub = subtotal();
                const discount = Math.min(sub, calcDiscount(sub));
                const afterDisc = Math.max(0, sub - discount);
                const vat = calcVat(afterDisc);
                const ship = Math.max(0, num($("#shipCost").val()));
                const other = Math.max(0, num($("#otherCost").val()));
                const grand = Math.max(0, afterDisc + vat + ship + other);
                return {
                    sub,
                    discount,
                    vat,
                    ship,
                    other,
                    grand
                };
            }

            // ✅ update totals only (no table rebuild)
            function updateTotalsOnly() {
                const t = totals();
                $("#cartCount").text(cart.length);
                $("#subTotal").text(money(t.sub));
                $("#grandTotal").text(money(t.grand));
            }

            function purchaseLineKey(row) {
                return `${Number(row.product_id)}:${Number(row.product_variant_id || 0)}`;
            }

            function renderCart() {
                updateTotalsOnly();

                if (!cart.length) {
                    $("#cartTbody").html(
                        `<tr><td colspan="7" class="pos-empty">No items in cart.</td></tr>`);
                    return;
                }

                const rows = cart.map((r, i) => {
                    const line = num(r.qty) * num(r.unit_cost);
                    return `
            <tr>
                <td class="sl-col mono font-bold text-gray-500">${i + 1}</td>

                <td>
                    <div class="font-extrabold">${esc(r.name)}</div>
                    ${r.variant_name?`<div class="text-xs font-semibold text-teal-700">Variation: ${esc(r.variant_name)}</div>`:''}
                    <div class="text-[11px] text-gray-500 mono mt-0.5">
                        ${esc(r.sku||'-')}
                        ${r.barcode?` • ${esc(r.barcode)}`:''}
                        ${r.product_code?` • ${esc(r.product_code)}`:''}
                    </div>
                </td>

                <td>
                    <select class="form-select font-bold" data-unit="${esc(purchaseLineKey(r))}">
                        ${unitOptions(r.unit_id)}
                    </select>
                </td>

                <td class="text-right">
                    <input class="form-control text-right mono font-extrabold" type="number" step="0.01" min="0"
                        value="${money(r.unit_cost)}" data-cost="${esc(purchaseLineKey(r))}">
                </td>

                <td class="text-right">
                    <input class="form-control text-right mono font-extrabold" type="number" step="0.001" min="0.001"
                        value="${Number(r.qty).toFixed(3)}" data-qty="${esc(purchaseLineKey(r))}">
                </td>

                <td class="text-right mono font-extrabold">${money(line)}</td>

                <td class="text-right">
                    <button class="btn btn-danger-soft" data-del="${esc(purchaseLineKey(r))}">×</button>
                </td>
            </tr>`;
                }).join("");

                $("#cartTbody").html(rows);
            }

            // ----- Quick Add flow -----
            let prodTimer = null,
                prodReq = null;
            let lastProducts = [];
            let activeIndex = -1;
            let pickedProduct = null;

            function showSuggest(items) {
                if (!items.length) {
                    $("#prodSuggest").removeClass("hidden").html(
                        `<div class="px-3 py-3 text-sm text-gray-500">No products found</div>`);
                    return;
                }

                $("#prodSuggest").removeClass("hidden").html(items.map((p, idx) => `
            <button type="button" data-idx="${idx}" class="${idx===activeIndex?'active':''}">
                <div class="font-extrabold text-gray-900">${esc(p.name)}</div>
                ${p.variant_name?`<div class="text-xs font-semibold text-teal-700">Variation: ${esc(p.variant_name)}</div>`:''}
                <div class="text-xs text-gray-500 mono mt-0.5">
                    ${esc(p.sku||'-')}
                    ${p.barcode?` • ${esc(p.barcode)}`:''}
                    ${p.product_code?` • ${esc(p.product_code)}`:''}
                </div>
                <div class="text-xs text-gray-500 mt-1">
                    Stock: ${esc(p.stock ?? '-')} • Buy: <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?> ${money(p.buy_price)} • Sell: <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?> ${money(p.sell_price)}
                </div>
            </button>
        `).join(""));
            }

            async function searchProducts(q) {
                q = (q || "").trim();
                if (!q) {
                    lastProducts = [];
                    activeIndex = -1;
                    $("#prodSuggest").addClass("hidden").html("");
                    return;
                }

                if (prodReq) prodReq.abort();
                prodReq = $.get("<?php echo e(route('store-panel.purchase.products.search')); ?>", {
                    q,
                    warehouse_id: warehouseId || ""
                });

                try {
                    const res = await prodReq;
                    if (!res.ok) return;
                    lastProducts = res.items || [];
                    activeIndex = lastProducts.length ? 0 : -1;
                    showSuggest(lastProducts);
                } catch (e) {}
            }

            function pickAt(index) {
                const p = lastProducts[index];
                if (!p) return;

                pickedProduct = p;
                $("#quickCost").val(money(p.buy_price || 0));
                if (p.unit_id || p.product_unit_id) {
                    $("#quickUnit").val(String(p.unit_id || p.product_unit_id));
                }

                $("#prodSuggest").addClass("hidden").html("");
                $("#quickProduct").removeClass("hide-input-text");
                $("#quickProduct").val(p.variant_name ? `${p.name} - ${p.variant_name}` : p.name);

                setTimeout(() => $("#quickQty").focus().select(), 30);
            }

            $("#quickProduct").on("input", function() {
                if (!editable) return;
                pickedProduct = null;
                clearTimeout(prodTimer);
                prodTimer = setTimeout(() => searchProducts($(this).val()), 160);
            });

            $("#quickProduct").on("focus", function() {
                if (!editable || !warehouseId) return;
                searchProducts($(this).val());
            });

            $("#quickProduct").on("keydown", function(e) {
                if (!editable) return;

                if (e.key === "ArrowDown") {
                    if (!lastProducts.length) return;
                    e.preventDefault();
                    activeIndex = Math.min(lastProducts.length - 1, (activeIndex < 0 ? 0 : activeIndex + 1));
                    showSuggest(lastProducts);
                }

                if (e.key === "ArrowUp") {
                    if (!lastProducts.length) return;
                    e.preventDefault();
                    activeIndex = Math.max(0, (activeIndex < 0 ? 0 : activeIndex - 1));
                    showSuggest(lastProducts);
                }

                if (e.key === "Enter") {
                    e.preventDefault();
                    if (lastProducts.length) pickAt(activeIndex >= 0 ? activeIndex : 0);
                }
            });

            $(document).on("click", "#prodSuggest button", function() {
                if (!editable) return;
                pickAt(Number($(this).data("idx")));
            });

            $("#quickCost").on("keydown", function(e) {
                if (e.key === "Enter") {
                    e.preventDefault();
                    $("#quickQty").focus().select();
                }
            });

            $("#quickQty").on("keydown", function(e) {
                if (e.key === "Enter") {
                    e.preventDefault();
                    addPickedToCart();
                }
            });

            $("#btnQuickAdd").on("click", function() {
                addPickedToCart();
            });

            function addPickedToCart() {
                if (!editable) return;
                if (!pickedProduct?.id) return toast("Select product first", "error");

                const unit_id = Number($("#quickUnit").val() || pickedProduct.unit_id || pickedProduct.product_unit_id || 0) || null;
                const qty = Math.max(0.001, num($("#quickQty").val()));
                const cost = Math.max(0, num($("#quickCost").val()));

                const id = Number(pickedProduct.product_id || pickedProduct.id);
                const variantId = Number(pickedProduct.product_variant_id || 0) || null;
                const lineKey = `${id}:${variantId || 0}`;
                const idx = cart.findIndex(x => purchaseLineKey(x) === lineKey);

                if (idx >= 0) {
                    cart[idx].qty = num(cart[idx].qty) + qty;
                    cart[idx].unit_cost = cost;
                    cart[idx].unit_id = unit_id;
                } else {
                    cart.push({
                        product_id: id,
                        product_variant_id: variantId,
                        variant_name: pickedProduct.variant_name || null,
                        name: pickedProduct.name,
                        sku: pickedProduct.sku,
                        barcode: pickedProduct.barcode,
                        product_code: pickedProduct.product_code,
                        unit_id,
                        qty,
                        unit_cost: cost,
                    });
                }

                renderCart();

                pickedProduct = null;
                $("#quickProduct").val("").focus();
                $("#quickProduct").removeClass("hide-input-text");
                $("#quickQty").val(1);
                $("#quickCost").val(0);
                lastProducts = [];
                activeIndex = -1;
                $("#prodSuggest").addClass("hidden").html("");
            }

            $(document).on("click", function(e) {
                const $box = $("#prodSuggest");
                if ($box.hasClass("hidden")) return;
                if ($(e.target).closest("#quickProduct").length) return;
                if ($(e.target).closest("#prodSuggest").length) return;
                $box.addClass("hidden").html("");
                $("#quickProduct").removeClass("hide-input-text");
            });

            // ----- Supplier search -----
            let supTimer = null,
                supReq = null;

            $("#supplierSearch").on("input", function() {
                if (!editable) return;
                clearTimeout(supTimer);
                const q = $(this).val();

                supTimer = setTimeout(async () => {
                    if (!q.trim()) {
                        $("#supplierSuggest").addClass("hidden").html("");
                        return;
                    }
                    if (supReq) supReq.abort();

                    supReq = $.get("<?php echo e(route('store-panel.purchase.suppliers.search')); ?>", {
                        q
                    });

                    try {
                        const res = await supReq;
                        if (!res.ok) return;

                        const items = res.items || [];
                        if (!items.length) {
                            $("#supplierSuggest").removeClass("hidden").html(
                                `<div class="px-3 py-3 text-sm text-gray-500">No supplier found</div>`
                            );
                            return;
                        }

                        $("#supplierSuggest").removeClass("hidden").html(items.map(s => `
                    <button type="button" class="w-full text-left px-3 py-3 hover:bg-gray-50 border-b border-gray-100"
                        data-supplier="${esc(JSON.stringify(s))}">
                        <div class="font-extrabold">${esc(s.name)}</div>
                        <div class="text-xs text-gray-500 mono">${esc(s.phone||'')} ${s.code?` • ${esc(s.code)}`:''}</div>
                    </button>
                `).join(""));
                    } catch (e) {}
                }, 160);
            });

            // ✅ FIX: reliable parse supplier JSON
            $(document).on("click", "#supplierSuggest button", function() {
                if (!editable) return;
                const raw = $(this).attr("data-supplier") || "";
                try {
                    const s = JSON.parse(raw);
                    if (s?.id) setSupplier(s);
                } catch (e) {
                    toast("Supplier parse failed", "error");
                }
            });

            // ----- table edits (smooth typing) -----
            $(document).on("focus", "[data-qty],[data-cost]", function() {
                $(this).data("last", $(this).val());
                this.select?.();
            });

            // ✅ LIVE typing: update cart + totals only
            $(document).on("input", "[data-qty]", function() {
                if (!editable) return;
                const $el = $(this);
                const key = String($el.attr("data-qty") || "");
                const idx = cart.findIndex(x => purchaseLineKey(x) === key);
                if (idx < 0) return;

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
                cart[idx].qty = n;
                updateTotalsOnly();
            });

            $(document).on("input", "[data-cost]", function() {
                if (!editable) return;
                const $el = $(this);
                const key = String($el.attr("data-cost") || "");
                const idx = cart.findIndex(x => purchaseLineKey(x) === key);
                if (idx < 0) return;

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
                cart[idx].unit_cost = n;
                updateTotalsOnly();
            });

            // ✅ commit on blur/change: revert invalid + format + rerender
            $(document).on("blur change", "[data-qty]", function() {
                if (!editable) return;
                const $el = $(this);
                const key = String($el.attr("data-qty") || "");
                const idx = cart.findIndex(x => purchaseLineKey(x) === key);
                if (idx < 0) return;

                const n = parseDecimalLoose($el.val());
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

            $(document).on("blur change", "[data-cost]", function() {
                if (!editable) return;
                const $el = $(this);
                const key = String($el.attr("data-cost") || "");
                const idx = cart.findIndex(x => purchaseLineKey(x) === key);
                if (idx < 0) return;

                const n = parseDecimalLoose($el.val());
                if (n === null || n < 0) {
                    $el.val($el.data("last") ?? cart[idx].unit_cost ?? 0);
                    markInvalid($el, false);
                    return;
                }
                cart[idx].unit_cost = Math.max(0, n);
                $el.val(Number(cart[idx].unit_cost).toFixed(2));
                $el.data("last", $el.val());
                renderCart();
            });

            $(document).on("change", "[data-unit]", function() {
                if (!editable) return;
                const key = String($(this).attr("data-unit") || "");
                const idx = cart.findIndex(x => purchaseLineKey(x) === key);
                if (idx < 0) return;
                cart[idx].unit_id = Number($(this).val());
            });

            $(document).on("click", "[data-del]", function() {
                if (!editable) return;
                const key = String($(this).attr("data-del") || "");
                cart = cart.filter(x => purchaseLineKey(x) !== key);
                renderCart();
            });

            $("#discountType,#discountVal,#vatType,#vatVal,#shipCost,#otherCost").on("input change", updateTotalsOnly);
            $("#warehouseSelect").on("change", function() {
                setWarehouse($(this).val());
                pickedProduct = null;
                lastProducts = [];
                activeIndex = -1;
                $("#prodSuggest").addClass("hidden").html("");
                if (editable && warehouseId && $("#quickProduct").is(":focus")) {
                    searchProducts($("#quickProduct").val());
                }
            });

            if (warehouses.length === 1) {
                setWarehouse(warehouses[0].id);
                $("#warehouseSelect").val(String(warehouses[0].id));
            }

            // ----- SAVE + STORE-PANEL PRINT POPUP -----
            async function savePurchase() {
                if (isSaving) return;
                if (!supplier?.id) return toast("Select supplier first", "error");
                if (!warehouseId) return toast("Select warehouse first", "error");
                if (!cart.length) return toast("No items", "error");
                for (const r of cart) {
                    if (!r.unit_id) return toast("Select unit for all items", "error");
                }

                const selected = $("#statusSelect").val() || "draft";
                const t = totals();

                const payload = {
                    purchase_id: purchaseId,
                    supplier_id: supplier.id,
                    purchase_date: new Date().toISOString().slice(0, 10),
                    notes: ($("#notes").val() || "").trim() || null,

                    status: selected,

                    subtotal: t.sub,
                    discount_type: $("#discountType").val(),
                    discount_percent: $("#discountType").val() === "percent" ? Math.max(0, num($("#discountVal")
                        .val())) : 0,
                    discount: t.discount,

                    vat_type: $("#vatType").val(),
                    vat_percent: $("#vatType").val() === "percent" ? Math.max(0, num($("#vatVal").val())) : 0,
                    vat: t.vat,

                    shipping_cost: Math.max(0, num($("#shipCost").val())),
                    other_cost: Math.max(0, num($("#otherCost").val())),
                    total: t.grand,

                    warehouse_id: warehouseId,
                    items: cart.map(r => ({
                        product_id: r.product_id,
                        product_variant_id: r.product_variant_id || null,
                        unit_id: r.unit_id,
                        qty: num(r.qty),
                        unit_cost: num(r.unit_cost),
                    })),
                };

                // Open synchronously so browsers do not block the invoice popup
                // after the asynchronous save request finishes.
                const printPopup = reservePurchasePrintPopup();

                isSaving = true;
                const $saveButton = $("#btnSave");
                const originalSaveHtml = $saveButton.html();
                $saveButton.prop("disabled", true).html("Saving…");

                try {
                    const res = await $.ajax({
                        url: "<?php echo e(route('store-panel.purchase.store')); ?>",
                        type: "POST",
                        data: payload
                    });

                    if (!res.ok) {
                        if (printPopup && !printPopup.closed) printPopup.close();
                        return toast(res.message || "Save failed", "error");
                    }

                    const savedPurchaseId = res.purchase_id;
                    const savedPoNumber = res.po_number;

                    if (printPopup && !printPopup.closed) {
                        printPopup.location.replace(`${res.print_url || purchasePrintUrl(savedPurchaseId, false)}?autoprint=1`);
                        printPopup.focus();
                    } else {
                        // Fallback for strict popup blockers.
                        window.open(`${res.print_url || purchasePrintUrl(savedPurchaseId, false)}?autoprint=1`, "_blank");
                        toast("Invoice popup was blocked. Allow popups for this site.", "error");
                    }

                    // Return the Purchase POS to a clean, new-purchase state immediately.
                    if (res.grn_url) {
                        toast(res.message || "Purchase saved. Complete the GRN to add stock.");
                        window.location.href = res.grn_url;
                        return;
                    }

                    resetPurchasePos();
                    toast(`${savedPoNumber || "Purchase"} saved successfully`);
                } catch (xhr) {
                    if (printPopup && !printPopup.closed) printPopup.close();
                    toast(xhr?.responseJSON?.message || "Save failed", "error");
                } finally {
                    isSaving = false;
                    $saveButton.prop("disabled", false).html(originalSaveHtml);
                }
            }

            $("#btnSave").on("click", savePurchase);

            // ----- LOAD PO -----
            async function loadPO(po) {
                po = (po || "").trim();
                if (!po) return;

                try {
                    const res = await $.get("<?php echo e(route('store-panel.purchase.find')); ?>", {
                        po_number: po
                    });
                    if (!res.ok) return toast(res.message || "Purchase not found", "error");

                    const p = res.purchase;

                    purchaseId = p.id;
                    poNumber = p.po_number;
                    status = p.status || "draft";

                    editable = (p.status === "draft" || p.status === "ordered");

                    setSupplier(p.supplier);

                    $("#notes").val(p.notes || "");
                    $("#discountType").val(p.discount_type || "fixed");
                    $("#discountVal").val((p.discount_type === "percent") ? (p.discount_percent || 0) : (p
                        .discount || 0));

                    $("#vatType").val(p.vat_type || "fixed");
                    $("#vatVal").val((p.vat_type === "percent") ? (p.vat_percent || 0) : (p.vat || 0));

                    $("#shipCost").val(p.shipping_cost || 0);
                    $("#otherCost").val(p.other_cost || 0);

                    cart = (p.items || []).map(it => ({
                        product_id: it.product_id,
                        product_variant_id: it.product_variant_id || null,
                        variant_name: it.variant_name || null,
                        name: it.name,
                        sku: it.sku,
                        barcode: it.barcode,
                        product_code: it.product_code,
                        unit_id: it.unit_id || (units[0]?.id || null),
                        qty: num(it.qty),
                        unit_cost: num(it.unit_cost),
                    }));

                    renderCart();
                    setHeader();
                    toast("Loaded " + p.po_number);

                    $("#quickProduct").focus().select();

                } catch (e) {
                    toast("Load failed", "error");
                }
            }

            $("#btnLoadPO").on("click", function() {
                const po = ($("#poInputTop").val() || "").trim();
                if (!po) return toast("Type PO number", "error");
                loadPO(po);
            });

            let poTimer = null;
            $("#poInputTop").on("input", function() {
                clearTimeout(poTimer);
                const v = $(this).val();
                poTimer = setTimeout(() => {
                    const po = (v || "").trim();
                    if (po.length >= 8) loadPO(po);
                }, 400);
            });

            $("#btnPrint").on("click", function() {
                if (!purchaseId) return toast("Save first", "error");

                const popup = reservePurchasePrintPopup();
                if (popup) {
                    popup.location.replace(purchasePrintUrl(purchaseId, false));
                    popup.focus();
                } else {
                    window.open(purchasePrintUrl(purchaseId, false), "_blank");
                    toast("Invoice popup was blocked. Allow popups for this site.", "error");
                }
            });

            $(document).on("keydown", function(e) {
                if (e.key === "F2") {
                    e.preventDefault();
                    $("#quickProduct").focus().select();
                }
                if (e.key === "F4") {
                    e.preventDefault();
                    savePurchase();
                }
            });

            // init
            setHeader();
            renderCart();
            const initialPoNumber = <?php echo json_encode($initialPoNumber ?? '', 15, 512) ?>;
            if (initialPoNumber) {
                $("#poInputTop").val(initialPoNumber);
                loadPO(initialPoNumber);
            } else {
                $("#quickProduct").focus();
            }

        })();
    </script>


    <?php echo $__env->make('store-panel::layouts.partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchases/pos_fullscreen.blade.php ENDPATH**/ ?>