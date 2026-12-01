<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Opening Stock • <?php echo e(restaurant('name', 'My Shop')); ?></title>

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

    <link rel="stylesheet" href="<?php echo e(asset('store-panel/assets/standalone-theme.css')); ?>">
    <?php echo $__env->make('store-panel::layouts.partials.suggestion-readability', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <style id="opening-stock-pos-theme">
        :root {
            --os-primary: #107980;
            --os-dark: #0d665d;
            --os-border: #cfdcda;
            --os-soft: #f5f8f7;
            --os-ink: #0f172a;
            --os-muted: #526475;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body { background: var(--os-soft); color: var(--os-ink); font: 13px/1.4 Inter, Arial, sans-serif; }
        #app { height: 100vh; height: 100dvh; display: grid; grid-template-rows: auto minmax(0, 1fr) auto; padding: 8px; gap: 8px; overflow: hidden; }
        #app, #app .os-titlebar, #app .os-main, #app .os-panel, #app .os-box, #app .os-cart-scroll, #app .os-sidebar { border-radius: 0 !important; }
        #app .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace !important; font-variant-numeric: tabular-nums; }
        #app .os-titlebar { min-height: 54px; background: linear-gradient(135deg,#107980,#0d665d); color: #fff; border: 1px solid var(--os-dark); display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 12px; flex-wrap: wrap; }
        #app .os-brand { font-size: 17px !important; font-weight: 800; line-height: 1.25; margin: 0; }
        #app .os-subtitle { font-size: 11px !important; color: #e1f3f2; margin: 2px 0 0; }
        #app .os-title-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        #app .os-date { display: flex; align-items: center; gap: 8px; font-weight: 700; }
        #app .os-main { display: grid; grid-template-columns: minmax(0, 1fr) 320px; min-height: 0; gap: 8px; }
        #app .os-panel { background: #fff; border: 1px solid var(--os-border); display: flex; flex-direction: column; min-width: 0; min-height: 0; }
        #app .os-panel-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; padding: 9px 10px; border-bottom: 1px solid var(--os-border); background: #fcfffe; }
        #app .os-heading { margin: 0; font-size: 14px !important; font-weight: 800; line-height: 1.3; }
        #app .os-description { margin: 3px 0 0; font-size: 11px !important; color: var(--os-muted); }
        #app .os-summary { display: flex; gap: 6px; }
        #app .os-stat { min-width: 76px; border: 1px solid var(--os-border); padding: 4px 9px; background: #f5f9f8; border-radius: 3px !important; }
        #app .os-stat-label { display: block; color: var(--os-muted); font-size: 10px !important; text-transform: uppercase; font-weight: 700; }
        #app .os-stat-value { display: block; font-size: 17px !important; font-weight: 800; color: var(--os-dark); line-height: 1.25; }
        #app .os-search-area { padding: 9px 8px 6px; flex: 0 0 auto; }
        #app .quick-row { display: grid; grid-template-columns: minmax(0,1fr) 116px 90px; gap: 6px; align-items: end; }
        #app .os-field { min-width: 0; }
        #app .os-label { display: block; color: #334155; font-weight: 700; font-size: 11px !important; margin: 0 0 4px; }
        #app .pos-search-wrap { position: relative; min-width: 0; }
        /* Explicit styles override the generic Store Panel controls, including !important rules. */
        #app input.os-input, #app textarea.os-input {
            display: block; width: 100%; background: #fff !important; color: #0f172a !important;
            -webkit-text-fill-color: #0f172a; opacity: 1 !important; border: 1px solid #9fafb5 !important;
            border-radius: 3px !important; outline: none; box-shadow: none !important;
            font-size: 14px !important; font-weight: 600; padding: 5px 9px !important;
            height: 36px !important; min-height: 36px !important; max-height: 36px !important;
            line-height: 24px !important; caret-color: #0f172a;
        }
        #app input.os-input::placeholder, #app textarea.os-input::placeholder { color: #657587 !important; -webkit-text-fill-color: #657587; opacity: 1 !important; font-weight: 400; }
        #app input.os-input:focus, #app textarea.os-input:focus { border-color: var(--os-primary) !important; outline: 2px solid rgba(16,121,128,.2) !important; outline-offset: 0; background: #fff !important; }
        #app #productSearch { padding: 5px 10px !important; text-indent: 0 !important; }
        #app #quickQty { text-align: center; font-size: 16px !important; font-weight: 800; font-variant-numeric: tabular-nums; }
        #app #opDate { width: 155px; height: 34px !important; min-height: 34px !important; max-height: 34px !important; font-size: 13px !important; color-scheme: light; }
        #app textarea#note { height: 80px !important; min-height: 80px !important; max-height: 220px !important; line-height: 1.5 !important; resize: vertical; font-size: 13px !important; font-weight: 400; }
        #app input[type=file].os-input { padding: 3px !important; font-size: 12px !important; font-weight: 500; }
        #app input[type=file]::file-selector-button { border: 0; border-right: 1px solid var(--os-border); background: #edf5f4; color: var(--os-dark); font-weight: 700; padding: 5px 8px; margin-right: 7px; cursor: pointer; }
        #app button.os-btn { height: 36px !important; min-height: 36px !important; max-height: 36px !important; border: 1px solid var(--os-primary) !important; border-radius: 3px !important; background: var(--os-primary) !important; color: #fff !important; padding: 4px 10px !important; font-size: 13px !important; font-weight: 800; line-height: 1.3 !important; display: inline-flex !important; align-items: center; justify-content: center; gap: 6px; white-space: nowrap; cursor: pointer; }
        #app button.os-btn:hover { background: var(--os-dark) !important; }
        #app button.os-btn:focus-visible { outline: 2px solid var(--os-primary); outline-offset: 2px; }
        #app #btnSave { background: #fff !important; color: var(--os-dark) !important; border-color: #fff !important; min-width: 136px; }
        #app #btnSave:hover { background: #e4f4f2 !important; }
        #app #btnFocus { height: 26px !important; min-height: 26px !important; max-height: 26px !important; background: #fff !important; color: var(--os-dark) !important; border-color: #b6ccca !important; font-size: 11px !important; }
        #app .os-help { margin-top: 6px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 5px; color: var(--os-muted); font-size: 11px !important; }
        #app .kbd { display: inline-block; padding: 1px 5px; background: #e8efee; color: #254745; font: 700 11px/1.4 ui-monospace, monospace !important; border-radius: 3px !important; }
        #app .os-cart-area { flex: 1 1 auto; display: flex; min-height: 0; min-width: 0; padding: 0 8px 8px; }
        #app .os-cart-scroll { flex: 1 1 auto; min-height: 0; min-width: 0; overflow: auto; border: 1px solid var(--os-border); background: #fff; }
        #app .opening-cart-table { width: 100%; min-width: 670px; margin: 0; border-collapse: separate !important; border-spacing: 0; table-layout: fixed; border: 0 !important; }
        #app .opening-cart-table th, #app .opening-cart-table td { border: 0 !important; border-right: 1px solid #d6e1df !important; border-bottom: 1px solid #d6e1df !important; padding: 7px 8px !important; vertical-align: middle; }
        #app .opening-cart-table th:last-child, #app .opening-cart-table td:last-child { border-right: 0 !important; }
        #app .opening-cart-table thead th { position: sticky; top: 0; z-index: 2; background: #e8f2f1 !important; color: #164744 !important; font-size: 12px !important; font-weight: 800; white-space: nowrap; text-align: left; }
        #app .opening-cart-table tbody td { height: 44px; background: #fff; color: #172033; font-size: 13px !important; }
        #app .opening-cart-table tbody tr:nth-child(even) td { background: #f7faf9; }
        #app .opening-cart-table tbody tr:focus-within td, #app .opening-cart-table tbody tr:hover td { background: #edf8f6; }
        #app .opening-cart-table .text-center { text-align: center; }
        #app .opening-cart-table .text-right { text-align: right; }
        #app .opening-product-title { font-size: 13px !important; font-weight: 800; line-height: 1.3; overflow-wrap: anywhere; }
        #app .opening-product-meta { font-size: 11px !important; color: var(--os-muted); line-height: 1.4; overflow-wrap: anywhere; margin-top: 2px; }
        #app .opening-cart-table .opening-qty-cell { padding: 4px 6px !important; }
        #app input[aria-invalid="true"] { border-color: #b91c1c !important; }
        #app input.opening-qty-input { font-size: 15px !important; font-weight: 800; text-align: center; height: 34px !important; min-height: 34px !important; max-height: 34px !important; background: #fff !important; }
        #app [data-new-stock] { color: var(--os-dark) !important; font-weight: 800; }
        #app button.opening-cart-action { width: 30px !important; min-width: 30px !important; max-width: 30px !important; height: 30px !important; min-height: 30px !important; max-height: 30px !important; padding: 0 !important; background: #fff !important; color: #b91c1c !important; border-color: #e7b9b9 !important; }
        #app button.opening-cart-action:hover { background: #fef2f2 !important; }
        #app .opening-cart-empty { padding: 32px 10px !important; text-align: center; color: var(--os-muted) !important; }
        #app .os-sidebar { display: flex; flex-direction: column; gap: 8px; min-height: 0; min-width: 0; overflow: auto; }
        #app .os-box { background: #fff; border: 1px solid var(--os-border); }
        #app .os-box-head { background: #f5f9f8; border-bottom: 1px solid var(--os-border); display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 8px 10px; border-radius: 0 !important; }
        #app .os-box-body { padding: 10px; }
        #app .os-tag { color: var(--os-dark); background: #e5f3ee; border: 1px solid #c5e2d5; font-size: 10px !important; font-weight: 800; padding: 2px 6px; white-space: nowrap; border-radius: 3px !important; }
        #app .os-box-body p { margin: 0 0 10px; color: var(--os-muted); font-size: 12px !important; }
        #app .os-box-body p:last-child { margin: 8px 0 0; }
        #app .os-import-form { display: grid; gap: 7px; }
        #app .os-tips { padding: 0 0 0 15px; margin: 0; list-style: disc; color: #526475; font-size: 12px; }
        #app .os-tips li + li { margin-top: 5px; }
        #app #productSuggest { position: absolute; z-index: 2100; top: calc(100% + 2px); left: 0; right: 0; background: #fff; max-height: 300px; overflow: auto; border: 1px solid #9fafb5; border-radius: 3px !important; box-shadow: 0 6px 16px #0f172a1a; }
        #app #productSuggest.hidden { display: none !important; }
        #app #productSuggest button { width: 100% !important; display: block !important; text-align: left; white-space: normal; border: 0; border-bottom: 1px solid #dfe7e5; border-radius: 0 !important; padding: 8px 10px !important; height: auto !important; min-height: 36px !important; max-height: none !important; line-height: 1.4 !important; background: #fff !important; color: #0f172a !important; cursor: pointer; }
        #app #productSuggest button.active, #app #productSuggest button:hover { background: #e4f3f1 !important; }
        #app #productSuggest button > div:first-child { font-size: 13px !important; font-weight: 800; }
        #app .toast { background: #fff; border: 1px solid var(--os-border); padding: 10px 12px; font-size: 13px; }
        #app .toast.ok { background: #ecfdf5; color: #166534; }
        #app .toast.err { background: #fef2f2; color: #991b1b; }
        #app .sp-global-footer { min-height: 28px !important; padding: 4px 8px !important; border: 1px solid var(--os-border); }
        @media (max-width: 900px) {
            #app { height: auto; min-height: 100vh; min-height: 100dvh; overflow: visible; grid-template-rows: auto auto auto; }
            #app .os-main { grid-template-columns: minmax(0,1fr); }
            #app .os-panel { min-height: 360px; }
            #app .os-cart-scroll { max-height: 55vh; }
            #app .os-sidebar { overflow: visible; }
        }
        @media (max-width: 480px) {
            #app { padding: 5px; gap: 5px; }
            #app .os-title-actions { width: 100%; justify-content: space-between; }
            #app .os-date { flex: 1 1 auto; }
            #app #opDate { width: 100%; min-width: 115px; }
            #app #btnSave { min-width: 110px; }
            #app .quick-row { grid-template-columns: minmax(0,1fr) 90px; }
            #app .os-search-field { grid-column: 1 / -1; }
            #app .os-help { align-items: flex-start; }
        }
    </style>
</head>

<body>
    <div id="app">
        <header class="os-titlebar">
            <div>
                <h1 class="os-brand">Opening Stock</h1>
                <p class="os-subtitle"><?php echo e(restaurant('name', 'My Shop')); ?> • Fast stock entry</p>
            </div>
            <div class="os-title-actions">
                <label class="os-date" for="opDate">Date
                    <input id="opDate" type="date" class="os-input" value="<?php echo e(now()->toDateString()); ?>">
                </label>
                <button id="btnSave" type="button" class="os-btn">Save Stock <span class="kbd">F4</span></button>
            </div>
        </header>

        <main class="os-main">
            <section class="os-panel">
                <div class="os-panel-head">
                    <div>
                        <h2 class="os-heading">Opening Stock Cart</h2>
                        <p class="os-description">Search or scan products, enter quantities and save opening stock.</p>
                    </div>
                    <div class="os-summary">
                        <div class="os-stat"><span class="os-stat-label">Items</span><strong id="cartCount" class="os-stat-value mono">0</strong></div>
                        <div class="os-stat"><span class="os-stat-label">Total Qty</span><strong id="cartQtyTotal" class="os-stat-value mono">0</strong></div>
                    </div>
                </div>
                <div class="os-search-area">
                    <div class="quick-row">
                        <div class="os-field os-search-field">
                            <label class="os-label" for="productSearch">Product / Barcode</label>
                            <div class="pos-search-wrap">
                                <input id="productSearch" type="text" class="os-input" placeholder="Search product name / barcode / SKU / item code" autocomplete="off">
                                <div id="productSuggest" class="suggest hidden"></div>
                            </div>
                        </div>
                        <div class="os-field">
                            <label class="os-label" for="quickQty">Quantity</label>
                            <input id="quickQty" type="text" inputmode="decimal" autocomplete="off" spellcheck="false" class="os-input mono" value="1" aria-label="Quantity to add">
                        </div>
                        <button id="btnQuickAdd" type="button" class="os-btn" title="Add selected product">+ Add</button>
                    </div>
                    <div class="os-help">
                        <div><span class="kbd">F2</span> Search · <span class="kbd">↑ / ↓</span> Select · <span class="kbd">Enter</span> Pick / Add · <span class="kbd">F4</span> Save</div>
                        <button id="btnFocus" type="button" class="os-btn">F2 Search</button>
                    </div>
                </div>
                <div class="os-cart-area">
                    <div class="os-cart-scroll">
                        <table id="openingStockCartTable" class="opening-cart-table">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width:48px">SL</th>
                                    <th>Product</th>
                                    <th class="text-right" style="width:112px">Current Stock</th>
                                    <th class="text-center" style="width:124px">Add Qty</th>
                                    <th class="text-right" style="width:112px">New Stock</th>
                                    <th class="text-center" style="width:60px">Action</th>
                                </tr>
                            </thead>
                            <tbody id="cartTbody">
                                <tr><td colspan="6" class="opening-cart-empty">No items in cart. Search or scan a product to add opening stock.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <aside class="os-sidebar">
                <section class="os-box">
                    <div class="os-box-head"><h2 class="os-heading">Opening Stock</h2><span class="os-tag">Stock In</span></div>
                    <div class="os-box-body">
                        <p>Add starting quantities to the default warehouse.</p>
                        <label for="note" class="os-label">Note</label>
                        <textarea id="note" rows="3" class="os-input" placeholder="Optional opening stock note"></textarea>
                        <p>Existing stock will be increased by the entered quantity. Decimal quantities are supported for KG, litre and similar units.</p>
                    </div>
                </section>
                <section class="os-box">
                    <div class="os-box-head"><h2 class="os-heading">Excel Import</h2><span class="os-tag">Bulk</span></div>
                    <div class="os-box-body">
                        <p>Required: qty + product_code / SKU / barcode</p>
                        <form action="<?php echo e(route('store-panel.opening.stock.import.upload')); ?>" method="POST" enctype="multipart/form-data" class="os-import-form">
                            <?php echo csrf_field(); ?>
                            <label for="openingStockFile" class="os-label">Select Excel file</label>
                            <input id="openingStockFile" type="file" name="file" class="os-input" required>
                            <button type="submit" class="os-btn">Upload &amp; Preview</button>
                        </form>
                        <?php if($errors->any()): ?>
                            <div class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-[12px] text-red-700 font-semibold">
                                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div>• <?php echo e($e); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                        <?php if(session('success')): ?>
                            <div class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-[12px] text-emerald-700 font-black"><?php echo e(session('success')); ?></div>
                        <?php endif; ?>
                    </div>
                </section>
                <section class="os-box">
                    <div class="os-box-head"><h2 class="os-heading">Quick Tips</h2></div>
                    <div class="os-box-body">
                        <ul class="os-tips">
                            <li>Search by name, SKU, barcode or item code.</li>
                            <li>Variant products appear as separate suggestions.</li>
                            <li>Quantity accepts decimal values, e.g. 1.5 or 0.25.</li>
                            <li>Press F4 to save the opening stock entry.</li>
                        </ul>
                    </div>
                </section>
            </aside>
        </main>
        <?php echo $__env->make('store-panel::layouts.partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div id="toastContainer" class="fixed top-3 right-3 z-[9999] grid gap-2 max-w-[calc(100vw-1.5rem)]"></div>
    </div>

    <script>
        (function() {
            $.ajaxSetup({
                headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") }
            });

            const num = (value) => {
                const parsed = Number(String(value ?? '').replace(/,/g, '').trim());
                return Number.isFinite(parsed) ? parsed : 0;
            };
            const parseQty = (value) => {
                const raw = String(value ?? '').replace(/,/g, '').trim();
                if (!raw || !/^\d+(\.\d*)?$|^\.\d+$/.test(raw)) return null;
                const parsed = Number(raw);
                return Number.isFinite(parsed) && parsed > 0 ? parsed : null;
            };
            const formatQty = (value) => Number(value || 0).toLocaleString('en-US', {
                minimumFractionDigits: 0, maximumFractionDigits: 6
            });
            const money = (value) => Number(value || 0).toLocaleString('en-BD', {
                minimumFractionDigits: 0, maximumFractionDigits: 2
            });
            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[c]));
            const cartKey = (row) => `${Number(row.product_id)}:${Number(row.product_variant_id || 0)}`;

            const emptyCartHtml = `
                <tr><td colspan="6" class="opening-cart-empty">
                    <div class="text-2xl">📦</div>
                    <div class="mt-1 font-black text-slate-700">No items</div>
                    <div class="text-[12px] text-muted">Search or scan a product to add opening stock.</div>
                </td></tr>`;

            const toast = (message, type = 'success') => {
                const $container = $('#toastContainer');
                const $toast = $(`<div class="toast ${type === 'error' ? 'err' : 'ok'} flex items-start justify-between gap-3 min-w-[240px] max-w-[360px]">
                    <div class="font-bold"></div><button type="button" class="text-slate-500 font-black">✕</button>
                </div>`);
                $toast.find('div').text(message);
                $toast.find('button').on('click', () => $toast.remove());
                $container.append($toast);
                setTimeout(() => $toast.fadeOut(180, () => $toast.remove()), 2600);
            };

            let cart = [];
            let lastProducts = [];
            let activeIndex = -1;
            let pickedProduct = null;
            let prodTimer = null;
            let prodReq = null;

            function renderCart() {
                $('#cartCount').text(cart.length);
                $('#cartQtyTotal').text(formatQty(cart.reduce((sum, row) => sum + num(row.qty), 0)));

                if (!cart.length) {
                    $('#cartTbody').html(emptyCartHtml);
                    return;
                }

                const rows = cart.map((row, index) => {
                    const current = num(row.current_stock);
                    const add = num(row.qty);
                    const key = cartKey(row);
                    const title = row.variant_name ? `${row.name} - ${row.variant_name}` : row.name;
                    const meta = [row.sku || null, row.barcode || null, row.product_code || null].filter(Boolean).join(' • ') || '-';
                    return `
                        <tr>
                            <td class="text-center mono text-slate-500">${index + 1}</td>
                            <td>
                                <div class="opening-product-title">${esc(title)}</div>
                                <div class="opening-product-meta mono">${esc(meta)}</div>
                            </td>
                            <td class="text-right mono">${formatQty(current)}</td>
                            <td class="opening-qty-cell">
                                <input class="os-input opening-qty-input" type="text" inputmode="decimal" autocomplete="off" spellcheck="false"
                                    value="${esc(String(add))}" data-qty="${key}" aria-label="Add quantity for ${esc(title)}">
                            </td>
                            <td class="text-right mono font-bold text-emerald-700" data-new-stock="${key}">${formatQty(current + add)}</td>
                            <td class="text-center">
                                <button type="button" class="os-btn opening-cart-action" data-del="${key}" title="Remove item" aria-label="Remove ${esc(title)}">✕</button>
                            </td>
                        </tr>`;
                }).join('');

                $('#cartTbody').html(rows);
            }

            function addToCart(product, quantity) {
                const productId = Number(product.product_id || product.id || 0);
                const variantId = Number(product.product_variant_id || 0) || null;
                if (!productId) return toast('Invalid product selection', 'error');

                const key = `${productId}:${variantId || 0}`;
                const index = cart.findIndex(row => cartKey(row) === key);
                if (index >= 0) {
                    cart[index].qty = num(cart[index].qty) + quantity;
                    toast('Quantity updated');
                } else {
                    cart.push({
                        product_id: productId,
                        product_variant_id: variantId,
                        name: product.name,
                        variant_name: product.variant_name || null,
                        sku: product.sku,
                        barcode: product.barcode,
                        product_code: product.product_code,
                        current_stock: num(product.stock),
                        qty: quantity
                    });
                    toast('Product added');
                }
                renderCart();
            }

            function showSuggest(items) {
                if (!items.length) {
                    $('#productSuggest').removeClass('hidden').html('<div class="px-3 py-3 text-sm text-gray-500">No products found</div>');
                    return;
                }

                $('#productSuggest').removeClass('hidden').html(items.map((product, index) => {
                    const displayName = product.display_name || (product.variant_name ? `${product.name} - ${product.variant_name}` : product.name);
                    return `
                        <button type="button" data-idx="${index}" class="${index === activeIndex ? 'active' : ''}">
                            <div class="font-extrabold text-gray-900">${esc(product.name)}</div>
                            ${product.variant_name ? `<div class="text-xs font-semibold text-teal-700">Variation: ${esc(product.variant_name)}</div>` : ''}
                            <div class="text-xs text-gray-500 mono mt-0.5">${esc(product.sku || '-')} ${product.barcode ? ` • ${esc(product.barcode)}` : ''} ${product.product_code ? ` • ${esc(product.product_code)}` : ''}</div>
                            <div class="text-xs text-gray-500 mt-1">Stock: ${esc(formatQty(product.stock ?? 0))} • Buy: <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?> ${money(product.buy_price)} • Sell: <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?> ${money(product.sell_price)}</div>
                        </button>`;
                }).join(''));
            }

            async function searchProducts(query) {
                const q = String(query || '').trim();
                if (!q) {
                    if (prodReq) prodReq.abort();
                    lastProducts = [];
                    activeIndex = -1;
                    $('#productSuggest').addClass('hidden').html('');
                    return;
                }

                if (prodReq) prodReq.abort();
                prodReq = $.get("<?php echo e(route('store-panel.opening.stock.products.search')); ?>", { q });
                try {
                    const response = await prodReq;
                    if (!response.ok) throw new Error('Search failed');
                    lastProducts = response.items || [];
                    activeIndex = lastProducts.length ? 0 : -1;
                    showSuggest(lastProducts);
                } catch (error) {
                    if (error.statusText === 'abort') return;
                    $('#productSuggest').removeClass('hidden').html('<div class="px-3 py-3 text-sm text-red-600">Unable to search products. Please try again.</div>');
                }
            }

            function pickAt(index) {
                const product = lastProducts[index];
                if (!product) return;
                pickedProduct = product;
                const displayName = product.display_name || (product.variant_name ? `${product.name} - ${product.variant_name}` : product.name);
                $('#productSearch').val(displayName);
                $('#productSuggest').addClass('hidden').html('');
                $('#quickQty').focus().select();
            }

            function addPickedProduct() {
                if (!pickedProduct) {
                    if (lastProducts.length) {
                        pickAt(activeIndex >= 0 ? activeIndex : 0);
                        return;
                    }
                    return toast('Select a product first', 'error');
                }
                const quantity = parseQty($('#quickQty').val());
                if (quantity === null) {
                    $('#quickQty').focus().select();
                    return toast('Enter a valid quantity greater than zero', 'error');
                }

                addToCart(pickedProduct, quantity);
                pickedProduct = null;
                lastProducts = [];
                activeIndex = -1;
                $('#productSearch').val('').focus();
                $('#quickQty').val('1');
                $('#productSuggest').addClass('hidden').html('');
            }

            $('#productSearch').on('input', function() {
                pickedProduct = null;
                clearTimeout(prodTimer);
                const query = $(this).val();
                prodTimer = setTimeout(() => searchProducts(query), 160);
            });

            $('#productSearch').on('focus', function() {
                const query = $(this).val();
                if (query && !pickedProduct) searchProducts(query);
            });

            $('#productSearch').on('keydown', function(event) {
                if (event.key === 'ArrowDown') {
                    if (!lastProducts.length) return;
                    event.preventDefault();
                    activeIndex = Math.min(lastProducts.length - 1, activeIndex < 0 ? 0 : activeIndex + 1);
                    showSuggest(lastProducts);
                } else if (event.key === 'ArrowUp') {
                    if (!lastProducts.length) return;
                    event.preventDefault();
                    activeIndex = Math.max(0, activeIndex < 0 ? 0 : activeIndex - 1);
                    showSuggest(lastProducts);
                } else if (event.key === 'Enter') {
                    event.preventDefault();
                    if (pickedProduct) {
                        $('#quickQty').focus().select();
                    } else if (lastProducts.length) {
                        pickAt(activeIndex >= 0 ? activeIndex : 0);
                    }
                } else if (event.key === 'Escape') {
                    $('#productSuggest').addClass('hidden').html('');
                }
            });

            $(document).on('click', '#productSuggest button', function() {
                pickAt(Number($(this).data('idx')));
            });

            $('#quickQty').on('keydown', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    addPickedProduct();
                }
            });
            $('#btnQuickAdd').on('click', addPickedProduct);
            $('#btnFocus').on('click', () => $('#productSearch').focus().select());

            // Quantity fields stay as text inputs (no browser number spinners), but accept
            // digits and one decimal point only. This also sanitizes pasted content.
            const sanitizeNumericText = (value) => {
                let clean = String(value ?? '').replace(/,/g, '').replace(/[^0-9.]/g, '');
                const dot = clean.indexOf('.');
                if (dot !== -1) clean = clean.slice(0, dot + 1) + clean.slice(dot + 1).replace(/\./g, '');
                return clean;
            };

            $(document).on('keydown', '#quickQty, [data-qty]', function(event) {
                const allowedKeys = ['Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
                if (allowedKeys.includes(event.key) || event.ctrlKey || event.metaKey || /^\d$/.test(event.key)) return;
                if (event.key === '.' && !(this.value.slice(0, this.selectionStart) + this.value.slice(this.selectionEnd)).includes('.')) return;
                event.preventDefault();
            });

            $(document).on('input', '#quickQty, [data-qty]', function() {
                const original = String(this.value ?? '');
                const cursor = this.selectionStart;
                const clean = sanitizeNumericText(original);
                if (original !== clean) {
                    const beforeCursor = sanitizeNumericText(original.slice(0, cursor ?? original.length)).length;
                    this.value = clean;
                    if (typeof this.setSelectionRange === 'function') this.setSelectionRange(beforeCursor, beforeCursor);
                }
            });

            // Keep the text input stable while typing; validate and render only after editing ends.
            $(document).on('input', '[data-qty]', function() {
                const key = String($(this).attr('data-qty'));
                const row = cart.find(item => cartKey(item) === key);
                if (!row) return;
                const quantity = parseQty($(this).val());
                if (quantity !== null) {
                    row.qty = quantity;
                    $(`[data-new-stock="${key}"]`).text(formatQty(num(row.current_stock) + quantity));
                    $('#cartQtyTotal').text(formatQty(cart.reduce((sum, item) => sum + num(item.qty), 0)));
                    this.removeAttribute('aria-invalid');
                } else {
                    this.setAttribute('aria-invalid', 'true');
                }
            });

            $(document).on('change', '[data-qty]', function() {
                const key = String($(this).attr('data-qty'));
                const index = cart.findIndex(item => cartKey(item) === key);
                if (index < 0) return;
                const quantity = parseQty($(this).val());
                if (quantity === null) {
                    toast('Quantity must be a number greater than zero', 'error');
                    this.value = String(cart[index].qty);
                    this.removeAttribute('aria-invalid');
                    return;
                }
                cart[index].qty = quantity;
                this.value = String(quantity);
                this.removeAttribute('aria-invalid');
            });

            $(document).on('keydown', '[data-qty]', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    $(this).blur();
                }
            });

            $(document).on('click', '[data-del]', function() {
                const key = String($(this).attr('data-del'));
                cart = cart.filter(row => cartKey(row) !== key);
                renderCart();
                toast('Item removed');
            });

            $(document).on('click', function(event) {
                if ($(event.target).closest('#productSearch, #productSuggest').length) return;
                $('#productSuggest').addClass('hidden');
            });

            async function saveOpening() {
                if (!cart.length) return toast('Cart is empty', 'error');

                const invalid = cart.some(row => parseQty(row.qty) === null) || $('[data-qty]').toArray().some(input => parseQty(input.value) === null);
                if (invalid) return toast('Check all item quantities before saving', 'error');

                const payload = {
                    date: $('#opDate').val(),
                    note: ($('#note').val() || '').trim() || null,
                    items: cart.map(row => ({
                        product_id: row.product_id,
                        product_variant_id: row.product_variant_id || null,
                        qty: num(row.qty)
                    }))
                };

                try {
                    const response = await $.ajax({
                        url: "<?php echo e(route('store-panel.opening.stock.store')); ?>",
                        type: 'POST',
                        data: payload
                    });
                    if (response.ok) {
                        toast(response.message || 'Opening stock saved');
                        cart = [];
                        renderCart();
                        $('#note').val('');
                        $('#productSearch').focus();
                    }
                } catch (xhr) {
                    const message = xhr?.responseJSON?.message || Object.values(xhr?.responseJSON?.errors || {}).flat()[0] || 'Save failed';
                    toast(message, 'error');
                }
            }

            $('#btnSave').on('click', saveOpening);
            $(document).on('keydown', function(event) {
                if (event.key === 'F2') {
                    event.preventDefault();
                    $('#productSearch').focus().select();
                }
                if (event.key === 'F4') {
                    event.preventDefault();
                    saveOpening();
                }
            });

            renderCart();
            $('#productSearch').trigger('focus');
        })();
    </script>

</body>

</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/opening_stock/pos_fullscreen.blade.php ENDPATH**/ ?>