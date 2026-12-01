
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Purchase Return POS • <?php echo e(restaurant('name', 'My Shop')); ?></title>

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
        .title-input,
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

        .title-input {
            width: 178px;
            color: #0f172a;
            background: #fff;
            border-color: rgba(255,255,255,.50);
        }

        .title-select {
            color: #0f172a;
            background: #fff;
            border-color: rgba(255,255,255,.50);
            min-width: 118px;
        }

        .title-btn:hover {
            color: #fff;
            background: rgba(255,255,255,.16);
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
            grid-template-columns: minmax(360px, 1fr) 130px 112px 96px;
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
            min-width: 950px;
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

        .grand-card {
            background: var(--return);
            color: #fff;
            padding: 10px;
            border: 1px solid var(--return-dark);
        }

        .grand-card .mini-label {
            color: rgba(255,255,255,.80);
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

        .supplier-wrap .form-control {
            height: 32px !important;
            min-height: 32px !important;
            font-size: 12px !important;
            padding-left: 8px !important;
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

        .disabled-ui {
            opacity: .6;
            pointer-events: none;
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
    <link rel="stylesheet" href="<?php echo e(asset('store-panel/assets/standalone-theme.css')); ?>">
    <?php echo $__env->make('store-panel::layouts.partials.suggestion-readability', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body>
    <div class="page-wrap" id="app">
        <div class="pos-shell">

            
            <header class="pos-titlebar">
                <div>
                    <div class="brand"><?php echo e(restaurant('name', 'My Shop')); ?> • Purchase Return POS</div>
                    <div class="subtitle">
                        Return by purchase or direct return • <span class="mono">F2</span> product / PO • <span class="mono">F4</span> save
                    </div>
                </div>

                <div class="title-actions">
                    <span class="title-pill">User: <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'User'); ?></span>

                    <select id="returnType" class="title-select">
                        <option value="by_purchase">By Purchase</option>
                        <option value="direct">Direct</option>
                    </select>

                    <div id="poBox" class="po-wrap flex items-center gap-1">
                        <input id="poInputTop" class="title-input mono" placeholder="PO-2026-000001" autocomplete="off">
                        <button id="btnLoadPO" class="title-btn" type="button">Load</button>
                    </div>

                    <span class="title-pill">Return: <span id="returnNoTxt" class="mono">NEW</span></span>

                    <select id="statusSelect" class="title-select">
                        <option value="draft">Draft</option>
                        <option value="returned">Returned</option>
                        <option value="cancelled">Cancelled</option>
                    </select>

                    <span id="statusPill" class="title-pill">DRAFT</span>

                    <button id="btnPrint" class="title-btn" type="button">Print</button>
                </div>
            </header>

            <main class="pos-app">

                
                <section class="pos-panel">
                    <div class="panel-head">
                        <div class="panel-title">Return Cart</div>
                        <div class="panel-subtitle">Search product for direct return or load purchase by PO. Return qty cannot exceed available qty.</div>
                    </div>

                    
                    <div id="quickAddBox" class="center-top border-b border-[var(--border)] pb-2">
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
                        </div>

                        <div class="flex justify-between items-center mt-2 flex-wrap gap-1 text-gray-500 text-[11px]">
                            <div><span class="mono">Enter</span> pick/add • Direct return flow: search → qty → add</div>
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
                                        <th class="text-right" style="width:120px">Available</th>
                                        <th class="text-left" style="width:150px">Unit</th>
                                        <th class="text-right" style="width:120px">Cost</th>
                                        <th class="text-right" style="width:120px">Return Qty</th>
                                        <th class="text-right" style="width:120px">Total</th>
                                        <th class="text-right" style="width:54px">×</th>
                                    </tr>
                                </thead>

                                <tbody id="cartTbody">
                                    <tr>
                                        <td colspan="8" class="pos-empty">No items</td>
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

                    <div class="summary-box">
                        <div class="box-title">Return Summary</div>

                        <div class="summary-lines">
                            <div class="row-line">
                                <span class="label">Subtotal</span>
                                <span id="subTotal" class="value mono">0.00</span>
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
                        <div class="box-title">Return Note</div>
                        <input id="notes" class="form-control" placeholder="Optional note">
                    </div>

                    <div class="actions-sticky">
                        <button id="btnSave" type="button" class="btn btn-pos" style="height:30px!important;min-height:30px!important">
                            Save Return <span class="kbd ml-1">F4</span>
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

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const $t = $(`<div class="toast ${type==='error'?'err':'ok'} flex items-start justify-between gap-3 min-w-[260px]">
            <div>${msg}</div><button class="text-gray-600 hover:text-gray-900 font-black">✕</button>
        </div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            const units = <?php echo json_encode($units ?? [], 15, 512) ?>;

            // ---- state ----
            let returnId = null;
            let returnNo = null;

            let returnType = "by_purchase"; // by_purchase | direct
            let linkedPurchaseId = null;

            let status = "draft";
            let supplier = null;
            let cart = [];
            let editable = true;

            // quick add state (direct)
            let prodTimer = null,
                prodReq = null;
            let lastProducts = [];
            let activeIndex = -1;
            let pickedProduct = null;

            function unitOptions(selectedId = null) {
                return units.map(u => {
                    const t = u.short_name ? `${u.name} (${u.short_name})` : u.name;
                    const sel = (String(u.id) === String(selectedId)) ? "selected" : "";
                    return `<option value="${u.id}" ${sel}>${t}</option>`;
                }).join("");
            }

            function setStatusPill(s) {
                const up = (s || "draft").toUpperCase();
                $("#statusPill").text(up).removeClass("bg-gray-50 bg-yellow-50 bg-emerald-50 bg-red-50");
                if (s === "draft") $("#statusPill").addClass("bg-gray-50");
                if (s === "returned") $("#statusPill").addClass("bg-emerald-50");
                if (s === "cancelled") $("#statusPill").addClass("bg-red-50");
            }

            function setHeader() {
                $("#returnNoTxt").text(returnNo ? returnNo : "NEW");
                $("#statusSelect").val(status || "draft");
                setStatusPill(status || "draft");

                // lock if not editable
                const lockSel =
                    "#cartArea, #supplierSearch, #quickAddBox :input, #poBox :input, #btnSave, #statusSelect, #notes";
                if (!editable) $(lockSel).addClass("disabled-ui");
                else $(lockSel).removeClass("disabled-ui");
            }

            function setSupplier(s) {
                supplier = s;
                $("#supplierBox").text(s.name);
                $("#supplierPhone").text(s.phone ? s.phone : "");
                $("#supplierSuggest").addClass("hidden").html("");
                $("#supplierSearch").val("");
            }

            function subtotal() {
                return cart.reduce((s, r) => s + (num(r.qty) * num(r.unit_cost)), 0);
            }

            function totals() {
                const sub = subtotal();
                const grand = Math.max(0, sub);
                return {
                    sub,
                    grand
                };
            }

            function renderCart() {
                $("#cartCount").text(cart.length);
                const t = totals();
                $("#subTotal").text(money(t.sub));
                $("#grandTotal").text(money(t.grand));

                if (!cart.length) {
                    $("#cartTbody").html(
                        `<tr><td colspan="8" class="pos-empty">No items</td></tr>`);
                    return;
                }

                const rows = cart.map((r, i) => {
                    const line = num(r.qty) * num(r.unit_cost);
                    const avail = (r.available_qty === null || r.available_qty === undefined) ? "—" : Number(r
                        .available_qty).toFixed(3);

                    return `
            <tr>
                <td class="sl-col mono font-bold">${i + 1}</td>

                <td>
                    <div class="cart-product-title">${r.name}</div>
                    <div class="cart-meta">
                        ${r.sku||'-'} ${r.barcode?` • ${r.barcode}`:''} ${r.product_code?` • ${r.product_code}`:''}
                    </div>
                    ${r.purchase_item_id ? `<div class="cart-meta">From PO item #${r.purchase_item_id}</div>` : ``}
                </td>

                <td class="text-end mono fw-bold">${avail}</td>

                <td>
                    <select class="form-select fw-bold" data-unit="${r.key}">
                        ${unitOptions(r.unit_id)}
                    </select>
                </td>

                <td>
                    <input class="form-control text-end mono fw-bold" type="number" step="0.01" min="0"
                        value="${money(r.unit_cost)}" data-cost="${r.key}">
                </td>

                <td>
                    <input class="form-control text-end mono fw-bold" type="number" step="0.001" min="0.001"
                        value="${Number(r.qty).toFixed(3)}" data-qty="${r.key}">
                </td>

                <td class="text-end mono fw-bold">${money(line)}</td>

                <td class="text-end">
                    <button type="button" class="btn btn-danger-soft" data-del="${r.key}">×</button>
                </td>
            </tr>`;
                }).join("");

                $("#cartTbody").html(rows);
            }

            // ---- Return type toggle ----
            function applyReturnTypeUI() {
                if (returnType === "by_purchase") {
                    $("#poBox").removeClass("hidden");
                    $("#quickAddBox").addClass("hidden");
                } else {
                    $("#poBox").addClass("hidden");
                    $("#quickAddBox").removeClass("hidden");
                }
            }

            $("#returnType").on("change", function() {
                if (!editable) return;
                returnType = $(this).val();

                // reset session for safety
                linkedPurchaseId = null;
                cart = [];
                renderCart();

                applyReturnTypeUI();

                if (returnType === "direct") {
                    setTimeout(() => $("#quickProduct").focus().select(), 50);
                } else {
                    setTimeout(() => $("#poInputTop").focus().select(), 50);
                }
            });

            $("#statusSelect").on("change", function() {
                if (!editable) return;
                status = $(this).val() || "draft";
                setStatusPill(status);
            });

            // ---- Supplier search ----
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
                    supReq = $.get("<?php echo e(route('store-panel.purchase_returns.suppliers.search')); ?>", {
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
                        data-supplier='${JSON.stringify(s).replaceAll("'","&#039;")}'>
                        <div class="font-extrabold">${s.name}</div>
                        <div class="text-xs text-gray-500 mono">${s.phone||''} ${s.code?` • ${s.code}`:''}</div>
                    </button>
                `).join(""));
                    } catch (e) {}
                }, 160);
            });

            $(document).on("click", "#supplierSuggest button", function() {
                if (!editable) return;
                const s = $(this).data("supplier");
                if (s?.id) setSupplier(s);
            });

            // ---- Direct quick add: product search ----
            function showSuggest(items) {
                if (!items.length) {
                    $("#prodSuggest").removeClass("hidden").html(
                        `<div class="px-3 py-3 text-sm text-gray-500">No products found</div>`);
                    return;
                }

                $("#prodSuggest").removeClass("hidden").html(items.map((p, idx) => `
            <button type="button" data-idx="${idx}" class="${idx===activeIndex?'active':''}">
                <div class="font-extrabold text-gray-900">${p.name}</div>
                <div class="text-xs text-gray-500 mono mt-0.5">
                    ${p.sku||'-'} ${p.barcode?` • ${p.barcode}`:''} ${p.product_code?` • ${p.product_code}`:''}
                </div>
                <div class="text-xs text-gray-500 mt-1">
                    Stock: ${p.stock ?? '-'} • Buy: <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?> ${money(p.buy_price)}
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
                prodReq = $.get("<?php echo e(route('store-panel.purchase_returns.products.search')); ?>", {
                    q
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
                $("#quickProduct").val(p.name);
                $("#quickCost").val(money(p.buy_price || 0));
                $("#prodSuggest").addClass("hidden").html("");

                setTimeout(() => $("#quickQty").focus().select(), 20);
            }

            $("#quickProduct").on("input", function() {
                if (!editable || returnType !== "direct") return;
                clearTimeout(prodTimer);
                prodTimer = setTimeout(() => searchProducts($(this).val()), 120);
            });

            $("#quickProduct").on("keydown", function(e) {
                if (!editable || returnType !== "direct") return;

                if (e.key === "ArrowDown") {
                    if (!lastProducts.length) return;
                    e.preventDefault();
                    activeIndex = Math.min(lastProducts.length - 1, activeIndex + 1);
                    showSuggest(lastProducts);
                }
                if (e.key === "ArrowUp") {
                    if (!lastProducts.length) return;
                    e.preventDefault();
                    activeIndex = Math.max(0, activeIndex - 1);
                    showSuggest(lastProducts);
                }
                if (e.key === "Enter") {
                    e.preventDefault();
                    if (lastProducts.length) pickAt(activeIndex >= 0 ? activeIndex : 0);
                }
            });

            $(document).on("click", "#prodSuggest button", function() {
                if (!editable || returnType !== "direct") return;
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

            function addPickedToCart() {
                if (!editable || returnType !== "direct") return;
                if (!pickedProduct?.id) return toast("Select product first", "error");

                const unit_id = Number($("#quickUnit").val() || 0) || (units[0]?.id || null);
                const qty = Math.max(0.001, num($("#quickQty").val()));
                const cost = Math.max(0, num($("#quickCost").val()));
                if (!unit_id) return toast("Select unit", "error");

                const id = Number(pickedProduct.id);

                // key for unique row (direct uses product_id)
                const key = `P${id}`;

                const idx = cart.findIndex(x => x.key === key);
                if (idx >= 0) {
                    cart[idx].qty = num(cart[idx].qty) + qty;
                    cart[idx].unit_cost = cost;
                    cart[idx].unit_id = unit_id;
                } else {
                    cart.push({
                        key,
                        purchase_item_id: null,
                        available_qty: null,
                        product_id: id,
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
                $("#quickQty").val(1);
                $("#quickCost").val(0);
                lastProducts = [];
                activeIndex = -1;
                $("#prodSuggest").addClass("hidden").html("");
            }

            // click outside hide suggestion
            $(document).on("click", function(e) {
                const $box = $("#prodSuggest");
                if ($box.hasClass("hidden")) return;
                if ($(e.target).closest("#quickProduct").length) return;
                if ($(e.target).closest("#prodSuggest").length) return;
                $box.addClass("hidden").html("");
            });

            // ---- By purchase: load PO ----
            async function loadPO(po) {
                po = (po || "").trim();
                if (!po) return;

                try {
                    const res = await $.get("<?php echo e(route('store-panel.purchase_returns.purchase.find')); ?>", {
                        po_number: po
                    });
                    if (!res.ok) return toast(res.message || "Purchase not found", "error");

                    linkedPurchaseId = res.purchase.id;

                    // supplier forced from purchase
                    setSupplier(res.purchase.supplier);

                    // create cart from purchase items where available > 0 (default qty = 0)
                    cart = (res.purchase.items || [])
                        .filter(it => Number(it.available_qty) > 0)
                        .map(it => ({
                            key: `I${it.purchase_item_id}`,
                            purchase_item_id: it.purchase_item_id,
                            available_qty: Number(it.available_qty),
                            product_id: it.product_id,
                            name: it.name,
                            sku: it.sku,
                            barcode: it.barcode,
                            product_code: it.product_code,
                            unit_id: it.unit_id,
                            qty: 0.000, // user will enter return qty
                            unit_cost: Number(it.unit_cost || 0),
                        }));

                    renderCart();
                    toast("Loaded PO " + res.purchase.po_number);

                } catch (e) {
                    toast("Load failed", "error");
                }
            }

            $("#btnLoadPO").on("click", function() {
                if (!editable) return;
                if (returnType !== "by_purchase") return;
                const po = ($("#poInputTop").val() || "").trim();
                if (!po) return toast("Type PO number", "error");
                loadPO(po);
            });

            // ---- Table edits ----
            $(document).on("input", "[data-qty]", function() {
                if (!editable) return;
                const key = $(this).attr("data-qty");
                const idx = cart.findIndex(x => x.key === key);
                if (idx < 0) return;

                let v = Math.max(0, num($(this).val()));
                if (returnType === "by_purchase") {
                    const maxAvail = Number(cart[idx].available_qty || 0);
                    if (v > maxAvail) v = maxAvail;
                } else {
                    v = Math.max(0.001, v);
                }

                cart[idx].qty = v;
                renderCart();
            });

            $(document).on("input", "[data-cost]", function() {
                if (!editable) return;
                const key = $(this).attr("data-cost");
                const idx = cart.findIndex(x => x.key === key);
                if (idx < 0) return;
                cart[idx].unit_cost = Math.max(0, num($(this).val()));
                renderCart();
            });

            $(document).on("change", "[data-unit]", function() {
                if (!editable) return;
                const key = $(this).attr("data-unit");
                const idx = cart.findIndex(x => x.key === key);
                if (idx < 0) return;
                cart[idx].unit_id = Number($(this).val());
            });

            $(document).on("click", "[data-del]", function() {
                if (!editable) return;
                const key = $(this).attr("data-del");
                cart = cart.filter(x => x.key !== key);
                renderCart();
            });

            // ---- Save ----
            async function saveReturn() {
                if (!supplier?.id) return toast("Select supplier first", "error");

                // by_purchase: qty can be 0 in many rows, so filter qty>0
                const itemsToSend = cart.filter(r => num(r.qty) > 0);

                if (!itemsToSend.length) return toast("No return qty selected", "error");
                for (const r of itemsToSend) {
                    if (!r.unit_id) return toast("Select unit for all items", "error");
                }

                const t = totals();

                const payload = {
                    purchase_return_id: returnId,
                    return_type: returnType,
                    purchase_id: returnType === "by_purchase" ? linkedPurchaseId : null,

                    supplier_id: supplier.id,
                    return_date: new Date().toISOString().slice(0, 10),
                    notes: ($("#notes").val() || "").trim() || null,

                    status: $("#statusSelect").val() || "draft",

                    subtotal: t.sub,
                    total: t.grand,

                    items: itemsToSend.map(r => ({
                        product_id: r.product_id,
                        unit_id: r.unit_id,
                        qty: num(r.qty),
                        unit_cost: num(r.unit_cost),
                        purchase_item_id: r.purchase_item_id || null,
                    })),
                };

                // extra safety: by_purchase requires purchase loaded
                if (returnType === "by_purchase" && !payload.purchase_id) {
                    return toast("Load purchase by PO first", "error");
                }

                try {
                    const res = await $.ajax({
                        url: "<?php echo e(route('store-panel.purchase_returns.store')); ?>",
                        type: "POST",
                        data: payload
                    });

                    if (res.ok) {
                        toast(res.message || "Saved");
                        returnId = res.purchase_return_id;
                        returnNo = res.return_no;
                        status = res.status || payload.status;
                        editable = !!res.editable;
                        setHeader();

                        // auto print after save
                        window.open("<?php echo e(url('purchase-returns')); ?>/" + returnId + "/print?autoprint=1", "_blank");
                    }
                } catch (xhr) {
                    toast(xhr?.responseJSON?.message || "Save failed", "error");
                }
            }

            $("#btnSave").on("click", saveReturn);

            $("#btnPrint").on("click", function() {
                if (!returnId) return toast("Save first", "error");
                window.open("<?php echo e(url('purchase-returns')); ?>/" + returnId + "/print", "_blank");
            });

            // shortcuts
            $(document).on("keydown", function(e) {
                if (e.key === "F2") {
                    e.preventDefault();
                    if (returnType === "direct") $("#quickProduct").focus().select();
                    else $("#poInputTop").focus().select();
                }
                if (e.key === "F4") {
                    e.preventDefault();
                    saveReturn();
                }
            });

            // init
            applyReturnTypeUI();
            setHeader();
            renderCart();
            $("#poInputTop").focus();

        })();
    </script>


    <?php echo $__env->make('store-panel::layouts.partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchase_returns/pos_fullscreen.blade.php ENDPATH**/ ?>