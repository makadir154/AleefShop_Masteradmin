<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Create E-commerce Order</title>

    <style>
        :root {
            --primary: #107980;
            --primary-dark: #0d665d;
            --primary-soft: rgba(0, 134, 143, .08);
            --primary-border: rgba(0, 134, 143, .22);
            --bg: #f4f7fb;
            --card: #ffffff;
            --line: #e2e8f0;
            --line-dark: #cbd5e1;
            --text: #0f172a;
            --muted: #64748b;
            --danger: #dc2626;
            --success: #059669;
            --warning: #d97706;
            --shadow: 0 10px 26px rgba(15, 23, 42, .07);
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
            background: var(--bg);
            color: var(--text);
            font-family: Inter, Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.35;
        }

        a { color: inherit; text-decoration: none; }

        button,
        input,
        select,
        textarea { font-family: inherit; }

        button { cursor: pointer; }

        .page {
            height: 100dvh;
            padding: 8px;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            gap: 8px;
            overflow: hidden;
        }

        .topbar {
            min-height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: 1px solid var(--primary-dark);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 10px;
            box-shadow: var(--shadow);
        }

        .brand-title {
            font-weight: 950;
            font-size: 16px;
            letter-spacing: -.02em;
        }

        .brand-sub {
            opacity: .85;
            font-size: 11px;
            margin-top: 1px;
        }

        .top-actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }

        .btn {
            height: 30px;
            min-height: 30px;
            border: 1px solid var(--line-dark);
            background: #fff;
            color: #334155;
            padding: 0 10px;
            font-size: 12px;
            font-weight: 850;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            border-radius: 0;
            transition: .12s;
            white-space: nowrap;
        }

        .btn:hover { background: #f8fafc; }
        .btn-primary { background: var(--primary); border-color: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-dark); color: #fff; }
        .btn-danger { background: #fff1f2; border-color: #fecdd3; color: #be123c; }
        .btn-danger:hover { background: #ffe4e6; }
        .btn-dark { background: rgba(255,255,255,.1); border-color: rgba(255,255,255,.18); color: #fff; }
        .btn-dark:hover { background: rgba(255,255,255,.18); }
        .btn-full { width: 100%; }
        .btn-lg { height: 36px; min-height: 36px; font-size: 13px; }

        .app {
            min-height: 0;
            display: grid;
            grid-template-columns: 210px minmax(0, 1fr) 370px;
            gap: 8px;
            overflow: hidden;
        }

        .panel {
            min-height: 0;
            background: var(--card);
            border: 1px solid var(--line);
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .panel-head {
            padding: 8px 10px;
            border-bottom: 1px solid var(--line);
            background: #fbfdff;
            flex: 0 0 auto;
        }

        .panel-title { font-weight: 950; font-size: 13px; }
        .panel-sub { color: var(--muted); font-size: 11px; margin-top: 1px; }
        .panel-body { padding: 8px; min-height: 0; overflow: auto; }
        .panel-body.no-scroll { overflow: hidden; }
        .panel-body.product-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .input,
        .select,
        .textarea {
            width: 100%;
            min-height: 30px;
            height: 30px;
            border: 1px solid var(--line-dark);
            border-radius: 0;
            background: #fff;
            padding: 3px 7px;
            font-size: 12px;
            font-weight: 700;
            outline: none;
            color: var(--text);
        }

        .textarea {
            height: auto;
            min-height: 52px;
            padding: 6px 7px;
            resize: vertical;
        }

        .input:focus,
        .select:focus,
        .textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-soft);
        }

        .label {
            display: block;
            color: #475569;
            font-size: 11px;
            font-weight: 850;
            margin-bottom: 3px;
        }

        .field { margin-bottom: 6px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 6px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 6px; }

        .cat-list { display: grid; gap: 5px; }
        .cat-btn {
            width: 100%;
            border: 1px solid var(--line);
            background: #fff;
            padding: 7px 8px;
            text-align: left;
            font-size: 12px;
            font-weight: 900;
            color: #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            border-radius: 0;
        }

        .cat-btn:hover,
        .cat-btn.active {
            background: var(--primary-soft);
            border-color: var(--primary-border);
            color: var(--primary);
        }

        .center {
            min-height: 0;
            display: grid;
            grid-template-rows: auto minmax(0, 46%) minmax(0, 54%);
            gap: 8px;
            overflow: hidden;
        }

        .searchbar {
            background: var(--card);
            border: 1px solid var(--line);
            box-shadow: var(--shadow);
            padding: 8px;
        }

        .search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 88px 84px;
            gap: 6px;
            align-items: end;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            min-height: 22px;
            padding: 2px 7px;
            border: 1px solid var(--line);
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 900;
            border-radius: 0;
        }

        .badge-green { background: #ecfdf5; color: #047857; border-color: #bbf7d0; }
        .badge-warn { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .badge-red { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
        .badge-primary { background: var(--primary-soft); color: var(--primary); border-color: var(--primary-border); }

        .product-grid {
            height: 100%;
            max-height: 100%;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
            gap: 7px;
            align-content: start;
            padding-right: 4px;
            scrollbar-gutter: stable;
        }

        .product-grid::-webkit-scrollbar,
        .cart-scroll::-webkit-scrollbar,
        .right-scroll::-webkit-scrollbar,
        .panel-body::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .product-grid::-webkit-scrollbar-thumb,
        .cart-scroll::-webkit-scrollbar-thumb,
        .right-scroll::-webkit-scrollbar-thumb,
        .panel-body::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
            border: 2px solid #f8fafc;
        }

        .product-panel {
            min-height: 0;
            overflow: hidden;
        }

        .product-card {
            border: 1px solid var(--line);
            background: #fff;
            min-height: 112px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .product-card:hover { border-color: var(--primary-border); box-shadow: 0 8px 18px rgba(15,23,42,.07); }

        .product-image {
            height: 48px;
            background: linear-gradient(135deg, #dbeafe, #dcfce7, #fef3c7);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #64748b;
            font-weight: 950;
            overflow: hidden;
        }

        .product-image img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .product-info { padding: 7px; display: flex; flex-direction: column; gap: 4px; flex: 1; }
        .product-name { font-size: 12px; font-weight: 950; line-height: 1.2; min-height: 28px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .product-meta { font-size: 10.5px; color: var(--muted); font-weight: 750; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .product-bottom { display: flex; align-items: center; justify-content: space-between; gap: 5px; margin-top: auto; }
        .price { font-weight: 950; color: var(--primary); font-size: 13px; font-variant-numeric: tabular-nums; }

        .cart-wrap {
            min-height: 0;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            overflow: hidden;
        }

        .cart-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 8px;
            border-bottom: 1px solid var(--line);
            background: #fbfdff;
        }

        .cart-scroll { min-height: 0; overflow: auto; padding: 8px; }
        .cart-empty { text-align: center; color: var(--muted); font-weight: 800; padding: 34px 10px; }
        .cart-list { display: grid; gap: 6px; }
        .cart-item { border: 1px solid var(--line); background: #fff; padding: 8px; }
        .cart-head { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; align-items: start; }
        .cart-title { font-weight: 950; font-size: 12.5px; line-height: 1.2; }
        .cart-meta { color: var(--muted); font-size: 10.5px; margin-top: 2px; }
        .cart-line { display: grid; grid-template-columns: 96px 90px 90px minmax(70px, auto); gap: 6px; align-items: end; margin-top: 7px; }
        .qtybox { display: grid; grid-template-columns: 28px 40px 28px; border: 1px solid var(--line-dark); height: 28px; }
        .qtybox button { border: 0; background: #f8fafc; font-weight: 950; }
        .qtybox input { border: 0; outline: 0; text-align: center; font-weight: 950; width: 100%; font-size: 12px; }
        .line-total { text-align: right; font-weight: 950; font-size: 13px; color: var(--primary); font-variant-numeric: tabular-nums; }

        .right-panel { min-height: 0; display: grid; grid-template-rows: minmax(0, 1fr) auto; overflow: hidden; }
        .right-scroll { min-height: 0; overflow: auto; padding: 8px; display: grid; gap: 8px; align-content: start; }
        .mini-card { border: 1px solid var(--line); background: #fff; padding: 8px; }
        .mini-title { font-weight: 950; font-size: 13px; margin-bottom: 2px; }
        .mini-sub { color: var(--muted); font-size: 11px; font-weight: 750; margin-bottom: 7px; }

        .customer-search { position: relative; }
        .dropdown {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 2px);
            z-index: 3000;
            background: #fff;
            border: 1px solid var(--line-dark);
            box-shadow: 0 18px 36px rgba(15,23,42,.14);
            max-height: 240px;
            overflow: auto;
            display: none;
        }

        .dropdown.show { display: block; }
        .dd-item { padding: 7px 8px; border-bottom: 1px solid #eef2f7; cursor: pointer; }
        .dd-item:hover { background: var(--primary-soft); }
        .dd-title { font-weight: 950; font-size: 12px; }
        .dd-sub { color: var(--muted); font-size: 10.5px; margin-top: 1px; }

        .customer-box {
            border: 1px solid var(--primary-border);
            background: linear-gradient(180deg, #ffffff, #f8fffe);
            padding: 8px;
        }

        .stat-grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 6px; margin-top: 6px; }
        .stat { border: 1px solid var(--line); background: #fff; padding: 6px; }
        .stat-label { color: var(--muted); font-size: 10.5px; font-weight: 850; }
        .stat-value { font-weight: 950; color: var(--primary); font-variant-numeric: tabular-nums; }

        .summary-card {
            border: 1px solid var(--primary-border);
            background: #fff;
            padding: 8px;
        }

        .summary-line { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 5px; color: #475569; font-weight: 800; }
        .summary-line b { color: var(--text); font-variant-numeric: tabular-nums; }
        .summary-line.danger b { color: var(--danger); }
        .summary-total { margin-top: 7px; padding: 10px; background: var(--primary); color: #fff; display: flex; justify-content: space-between; align-items: center; font-weight: 950; font-size: 17px; }
        .summary-total span:last-child { font-variant-numeric: tabular-nums; }

        .payment-box { border: 1px dashed var(--primary-border); background: var(--primary-soft); padding: 8px; }
        .point-row { display: grid; grid-template-columns: minmax(0, 1fr) 74px; gap: 6px; align-items: end; margin-top: 6px; }
        input[type="checkbox"] { accent-color: var(--primary); }

        .bottom-actions {
            padding: 8px;
            border-top: 1px solid var(--line);
            background: #fff;
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 6px;
        }

        .toast-wrap { position: fixed; top: 10px; right: 10px; z-index: 99999; display: grid; gap: 6px; }
        .toast { background: var(--primary); color: #fff; padding: 10px 12px; min-width: 260px; box-shadow: 0 14px 34px rgba(15,23,42,.2); font-weight: 850; }
        .toast.error { background: #dc2626; }
        .toast.warn { background: #d97706; }

        @media (max-width: 1280px) {
            html, body { overflow: auto; height: auto; }
            .page { height: auto; min-height: 100dvh; overflow: visible; }
            .app { grid-template-columns: 1fr; overflow: visible; }
            .center { grid-template-rows: auto auto auto; overflow: visible; }
            .panel, .right-panel, .cart-scroll, .right-scroll { overflow: visible; max-height: none; }
            .product-panel { min-height: 420px; }
            .product-grid { height: 420px; max-height: 420px; overflow-y: auto; }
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
</head>

<body>
    <div class="page">
        <header class="topbar">
            <div>
                <div class="brand-title">Create E-commerce Order</div>
                <div class="brand-sub">POS-style order screen · customer points · delivery details · fast cart</div>
            </div>
            <div class="top-actions">
                <a href="<?php echo e(route('store-panel.ecommerce.orders.index')); ?>" class="btn btn-dark">← Orders</a>
                <button type="button" id="btnFocusSearch" class="btn btn-dark">F2 Search</button>
                <button type="button" id="btnClearAll" class="btn btn-dark">Clear</button>
                <button type="button" id="btnSaveTop" class="btn btn-dark">Save & Print</button>
            </div>
        </header>

        <main class="app">
            <aside class="panel">
                <div class="panel-head">
                    <div class="panel-title">Categories</div>
                    <div class="panel-sub">Filter products like POS</div>
                </div>
                <div class="panel-body">
                    <div class="cat-list">
                        <button type="button" class="cat-btn active" data-cat="">
                            <span>All Products</span><span>›</span>
                        </button>
                        <?php $__currentLoopData = $categories ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <button type="button" class="cat-btn" data-cat="<?php echo e($cat->id); ?>">
                                <span><?php echo e($cat->name); ?></span><span>›</span>
                            </button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </aside>

            <section class="center">
                <div class="searchbar">
                    <div class="search-row">
                        <div>
                            <label class="label">Product Search</label>
                            <input id="productSearch" class="input" placeholder="Search / scan product name, barcode, SKU, item code" autocomplete="off" autofocus>
                        </div>
                        <button type="button" id="btnLoadProducts" class="btn btn-primary btn-lg">Search</button>
                        <span class="badge badge-warn" id="productCountBadge">0 found</span>
                    </div>
                </div>

                <div class="panel product-panel">
                    <div class="panel-head">
                        <div class="panel-title">Products</div>
                        <div class="panel-sub">Click Add to insert into cart · scroll inside this section</div>
                    </div>
                    <div class="panel-body product-body">
                        <div id="productResults" class="product-grid">
                            <div style="grid-column:1/-1;text-align:center;color:#64748b;font-weight:850;padding:34px 10px;">Loading products...</div>
                        </div>
                    </div>
                </div>

                <div class="panel cart-wrap">
                    <div class="cart-toolbar">
                        <div>
                            <div class="panel-title">Cart</div>
                            <div class="panel-sub"><span id="cartCount">0</span> item(s) · editable qty, price and discount</div>
                        </div>
                        <button type="button" id="btnClearCart" class="btn btn-danger">Clear Cart</button>
                    </div>
                    <div class="cart-scroll">
                        <div id="cartRows" class="cart-list">
                            <div class="cart-empty">No item added. Select product from above.</div>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="panel right-panel">
                <div class="right-scroll">
                    <div class="mini-card">
                        <div class="mini-title">Customer</div>
                        <div class="mini-sub">Search from users table or type new details</div>
                        <input type="hidden" id="customer_id" name="customer_id">
                        <div class="customer-search field">
                            <input id="customerSearch" class="input" placeholder="Search user by phone / name / email / code" autocomplete="off">
                            <div id="customerResults" class="dropdown"></div>
                        </div>

                        <div class="customer-box">
                            <div id="selectedCustomerName" style="font-weight:950;">Walk-in / New Customer</div>
                            <div id="selectedCustomerPhone" style="color:#64748b;font-size:11px;font-weight:750;margin-top:1px;">No user selected</div>
                            <div class="stat-grid">
                                <div class="stat">
                                    <div class="stat-label">Points</div>
                                    <div class="stat-value" id="customerPoints">0</div>
                                </div>
                                <div class="stat">
                                    <div class="stat-label">Value</div>
                                    <div class="stat-value" id="customerPointValue"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</div>
                                </div>
                            </div>
                            <div style="font-size:10.5px;color:#64748b;font-weight:750;margin-top:5px;">100 points = <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>1</div>
                        </div>
                    </div>

                    <div class="mini-card">
                        <div class="mini-title">Customer Details <span style="color:var(--danger);font-size:11px;">(Required)</span></div>
                        <div class="mini-sub">Customer details will be used for delivery and invoice.</div>
                        <div class="grid-2">
                            <div class="field">
                                <label class="label">Name *</label>
                                <input name="customer_name" id="customer_name" class="input" required>
                            </div>
                            <div class="field">
                                <label class="label">Phone *</label>
                                <input name="customer_phone" id="customer_phone" class="input" required>
                            </div>
                        </div>
                        <div class="field">
                            <label class="label">Email</label>
                            <input name="customer_email" id="customer_email" class="input">
                        </div>
                        <div class="field">
                            <label class="label">Delivery Address *</label>
                            <textarea name="shipping_address" id="shipping_address" class="textarea" required></textarea>
                        </div>
                        <div class="grid-2">
                            <div class="field">
                                <label class="label">City</label>
                                <input name="shipping_city" id="shipping_city" class="input">
                            </div>
                            <div class="field">
                                <label class="label">Area</label>
                                <input name="shipping_area" id="shipping_area" class="input">
                            </div>
                        </div>
                    </div>

                                        <div class="summary-card">
                        <div class="mini-title">Summary</div>
                        <div class="grid-3" style="margin:6px 0 8px;">
                            <div>
                                <label class="label">Discount</label>
                                <input id="discount" type="number" step="0.01" value="0" class="input" style="text-align:right;">
                            </div>
                            <div>
                                <label class="label">VAT</label>
                                <input id="vat" type="number" step="0.01" value="0" class="input" style="text-align:right;">
                            </div>
                            <div>
                                <label class="label">Shipping</label>
                                <input id="shipping" type="number" step="0.01" value="0" class="input" style="text-align:right;">
                            </div>
                        </div>
                        <div class="summary-line"><span>Subtotal</span><b id="subTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b></div>
                        <div class="summary-line"><span>Order Discount</span><b id="discTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b></div>
                        <div class="summary-line"><span>VAT</span><b id="vatTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b></div>
                        <div class="summary-line"><span>Shipping</span><b id="shipTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b></div>
                        <div class="summary-line"><span>Point Wallet</span><b id="pointWalletTxt" style="color:var(--primary);">-<?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b></div>
                        <div class="summary-total"><span>Payable</span><span id="totalTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</span></div>
                    </div>

                    <div class="payment-box">
                        <div class="mini-title">Payment</div>
                        <div class="grid-2" style="margin-top:7px;margin-bottom:7px;">
                            <div>
                                <label class="label">Payment Method</label>
                                <select name="payment_method" id="payment_method" class="select">
                                    <option value="cod">COD</option>
                                    <option value="cash">Cash</option>
                                    <option value="bkash">bKash</option>
                                    <option value="nagad">Nagad</option>
                                    <option value="card">Card</option>
                                    <option value="bank">Bank</option>
                                </select>
                            </div>
                            <div>
                                <label class="label">Reference No</label>
                                <input name="transaction_no" id="transaction_no" class="input" placeholder="Txn/ref optional">
                            </div>
                        </div>
                        <div class="field" style="margin-bottom:7px;">
                            <label class="label">Admin Note / Delivery Instruction</label>
                            <textarea name="admin_note" id="admin_note" class="textarea" placeholder="Optional note"></textarea>
                        </div>
                        <label style="display:flex;align-items:center;gap:6px;font-weight:950;color:var(--primary);margin-bottom:6px;">
                            <input type="checkbox" id="usePoints"> Use User Point Wallet
                        </label>
                        <div class="point-row">
                            <div>
                                <label class="label">Redeem Points</label>
                                <input id="redeemPoints" type="number" min="0" step="1" value="0" class="input" style="text-align:right;" disabled>
                            </div>
                            <button type="button" id="btnMaxPoints" class="btn" disabled>Max</button>
                        </div>
                        <div class="summary-line" style="margin-top:7px;"><span>Point Discount</span><b id="pointDiscountTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b></div>
                        <div class="grid-2" style="margin-top:7px;">
                            <div>
                                <label class="label">Cash/Online Paid</label>
                                <input id="paid" type="number" step="0.01" value="0" class="input" style="text-align:right;">
                            </div>
                            <div>
                                <label class="label">Due</label>
                                <div class="input" id="dueTxt" style="display:flex;align-items:center;justify-content:flex-end;color:var(--danger);font-weight:950;"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bottom-actions">
                    <button type="button" id="btnFillPaid" class="btn">Full Paid</button>
                    <button type="button" id="btnCod" class="btn">COD / Due</button>
                    <button type="button" id="btnDraft" class="btn">Save Draft</button>
                    <button type="button" id="btnSaveOrder" class="btn btn-primary">Save & Print</button>
                </div>
            </aside>
        </main>
    </div>

    <div class="toast-wrap" id="toastWrap"></div>

    <script>
        const EC = {
            routes: {
                productSearch: "<?php echo e(route('store-panel.ecommerce.orders.search_products')); ?>",
                customerSearch: "<?php echo e(route('store-panel.ecommerce.orders.search_customers')); ?>",
                store: "<?php echo e(route('store-panel.ecommerce.orders.store')); ?>"
            },
            currency: '<?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>',
            pointRate: Number('<?php echo e($pointRate ?? 100); ?>')
        };

        let cart = [];
        let selectedCat = '';
        let selectedCustomer = null;
        let productTimer = null;
        let customerTimer = null;

        const $ = id => document.getElementById(id);
        const money = n => EC.currency + Number(n || 0).toFixed(2);
        const esc = s => String(s ?? '').replace(/[&<>'"]/g, m => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;'
        } [m]));

        function toast(message, type = 'info') {
            const div = document.createElement('div');
            div.className = 'toast ' + (type === 'error' ? 'error' : type === 'warn' ? 'warn' : '');
            div.textContent = message;
            $('toastWrap').appendChild(div);
            setTimeout(() => div.remove(), 3000);
        }

        function totals() {
            const sub = cart.reduce((s, i) => s + (Number(i.qty || 0) * Number(i.unit_price || 0) - Number(i.discount || 0)), 0);
            const dis = Number($('discount').value || 0);
            const vat = Number($('vat').value || 0);
            const ship = Number($('shipping').value || 0);
            const before = Math.max(0, sub - dis + vat + ship);
            let pts = 0;
            let pdisc = 0;

            if (selectedCustomer && $('usePoints').checked) {
                pts = Math.min(
                    Math.floor(Number($('redeemPoints').value || 0)),
                    Math.floor(Number(selectedCustomer.point_balance || 0)),
                    Math.floor(before * EC.pointRate)
                );
                pdisc = +(pts / EC.pointRate).toFixed(2);
            }

            const total = before;
            const paidRaw = Math.max(0, Number($('paid').value || 0));
            const cashPaid = Math.min(paidRaw, total);
            const paid = Math.min(total, cashPaid + pdisc);
            const due = Math.max(0, total - paid);
            const change = Math.max(0, paidRaw - Math.max(0, total - pdisc));

            return { sub, dis, vat, ship, before, pts, pdisc, total, cashPaid, paid, due, change };
        }

        function renderTotals() {
            const t = totals();
            $('subTxt').textContent = money(t.sub);
            $('discTxt').textContent = money(t.dis);
            $('vatTxt').textContent = money(t.vat);
            $('shipTxt').textContent = money(t.ship);
            $('pointDiscountTxt').textContent = money(t.pdisc);
            $('pointWalletTxt').textContent = '-' + money(t.pdisc);
            $('totalTxt').textContent = money(t.total);
            $('dueTxt').textContent = money(t.due);
            $('cartCount').textContent = cart.length;
        }

        function renderCart() {
            if (!cart.length) {
                $('cartRows').innerHTML = '<div class="cart-empty">No item added. Select product from above.</div>';
                renderTotals();
                return;
            }

            $('cartRows').innerHTML = cart.map((i, idx) => {
                const line = Number(i.qty || 0) * Number(i.unit_price || 0) - Number(i.discount || 0);
                return `<div class="cart-item">
                    <div class="cart-head">
                        <div>
                            <div class="cart-title">${esc(i.product_name)}</div>
                            <div class="cart-meta">${esc(i.sku || i.product_code || 'No code')} · Stock: ${Number(i.stock || 0).toFixed(2)}</div>
                        </div>
                        <button type="button" class="btn btn-danger" onclick="removeCart(${idx})" style="height:26px;min-height:26px;padding:0 7px;">×</button>
                    </div>
                    <div class="cart-line">
                        <div>
                            <label class="label">Qty</label>
                            <div class="qtybox">
                                <button type="button" onclick="decQty(${idx})">-</button>
                                <input value="${Number(i.qty || 1)}" onchange="setQty(${idx}, this.value)">
                                <button type="button" onclick="incQty(${idx})">+</button>
                            </div>
                        </div>
                        <div>
                            <label class="label">Price</label>
                            <input class="input" type="number" step="0.01" value="${Number(i.unit_price || 0).toFixed(2)}" onchange="setPrice(${idx}, this.value)" style="text-align:right;">
                        </div>
                        <div>
                            <label class="label">Disc.</label>
                            <input class="input" type="number" step="0.01" value="${Number(i.discount || 0).toFixed(2)}" onchange="setDiscount(${idx}, this.value)" style="text-align:right;">
                        </div>
                        <div>
                            <label class="label" style="text-align:right;">Total</label>
                            <div class="line-total">${money(line)}</div>
                        </div>
                    </div>
                </div>`;
            }).join('');

            renderTotals();
        }

        function removeCart(idx) { cart.splice(idx, 1); renderCart(); }
        function incQty(idx) { cart[idx].qty = Number(cart[idx].qty || 1) + 1; renderCart(); }
        function decQty(idx) { cart[idx].qty = Math.max(1, Number(cart[idx].qty || 1) - 1); renderCart(); }
        function setQty(idx, val) { cart[idx].qty = Math.max(1, Number(val || 1)); renderCart(); }
        function setPrice(idx, val) { cart[idx].unit_price = Math.max(0, Number(val || 0)); renderCart(); }
        function setDiscount(idx, val) { cart[idx].discount = Math.max(0, Number(val || 0)); renderCart(); }

        function addProduct(p) {
            const found = cart.find(x => x.product_id == p.id);
            if (found) {
                found.qty = Number(found.qty || 1) + 1;
            } else {
                cart.push({
                    product_id: p.id,
                    product_name: p.name,
                    sku: p.sku,
                    product_code: p.product_code,
                    stock: p.stock,
                    qty: 1,
                    unit_price: Number(p.price || 0),
                    discount: 0
                });
            }
            renderCart();
        }

        async function loadProducts() {
            $('productResults').innerHTML = '<div style="grid-column:1/-1;text-align:center;color:#64748b;font-weight:850;padding:30px 10px;">Loading products...</div>';
            try {
                const res = await fetch(EC.routes.productSearch + '?q=' + encodeURIComponent($('productSearch').value) + '&category_id=' + encodeURIComponent(selectedCat), {
                    headers: { Accept: 'application/json' }
                }).then(r => r.json());

                const items = res.items || [];
                $('productCountBadge').textContent = items.length + ' found';
                if (!items.length) {
                    $('productResults').innerHTML = '<div style="grid-column:1/-1;text-align:center;color:#64748b;font-weight:850;padding:34px 10px;">No product found.</div>';
                    return;
                }

                $('productResults').innerHTML = '';
                items.forEach(p => {
                    const card = document.createElement('div');
                    card.className = 'product-card';
                    const img = p.image_url ? `<img src="${esc(p.image_url)}" alt="">` : '🛒';
                    card.innerHTML = `<div class="product-image">${img}</div>
                        <div class="product-info">
                            <div class="product-name">${esc(p.name)}</div>
                            <div class="product-meta">${esc(p.sku || p.product_code || 'No code')} · Stock: ${Number(p.stock || 0).toFixed(2)}</div>
                            <div class="product-bottom">
                                <div class="price">${money(p.price)}</div>
                                <button type="button" class="btn btn-primary" style="height:26px;min-height:26px;padding:0 8px;">Add</button>
                            </div>
                        </div>`;
                    card.querySelector('button').onclick = () => addProduct(p);
                    $('productResults').appendChild(card);
                });
            } catch (e) {
                $('productResults').innerHTML = '<div style="grid-column:1/-1;text-align:center;color:#dc2626;font-weight:850;padding:34px 10px;">Failed to load products.</div>';
            }
        }

        async function searchCustomers(q) {
            const box = $('customerResults');
            if (!q) { box.classList.remove('show'); box.innerHTML = ''; return; }
            try {
                const res = await fetch(EC.routes.customerSearch + '?q=' + encodeURIComponent(q), {
                    headers: { Accept: 'application/json' }
                }).then(r => r.json());

                const items = res.items || [];
                box.innerHTML = '';
                if (!items.length) { box.classList.remove('show'); return; }

                items.forEach(c => {
                    const item = document.createElement('div');
                    item.className = 'dd-item';
                    item.innerHTML = `<div class="dd-title">${esc(c.display_name || c.name)}</div>
                        <div class="dd-sub">${esc(c.phone || 'No phone')} · Points: ${Number(c.point_balance || 0).toFixed(3)} · Value: ${money(c.point_value || 0)}</div>`;
                    item.onclick = () => selectCustomer(c);
                    box.appendChild(item);
                });
                box.classList.add('show');
            } catch (e) {
                box.classList.remove('show');
            }
        }

        function selectCustomer(c) {
            selectedCustomer = c;

            const name = c.name || c.display_name || [c.f_name, c.l_name].filter(Boolean).join(' ') || '';
            const phone = c.phone || c.contact_person_number || '';
            const email = c.email || '';
            const address = c.address || [c.house, c.road, c.floor, c.area, c.city].filter(Boolean).join(', ');

            $('customer_id').value = c.id || '';
            $('customer_name').value = name;
            $('customer_phone').value = phone;
            $('customer_email').value = email;
            $('shipping_address').value = address || '';
            $('shipping_city').value = c.city || '';
            $('shipping_area').value = c.area || '';

            $('customerSearch').value = name;
            $('selectedCustomerName').textContent = name || 'Customer';
            $('selectedCustomerPhone').textContent = [phone, email].filter(Boolean).join(' · ') || 'No contact';

            $('customerPoints').textContent = Number(c.point_balance || 0).toFixed(3);
            $('customerPointValue').textContent = money(c.point_value || 0);

            $('customerResults').classList.remove('show');
            renderTotals();
        }

        function maxPoints() {
            const t = totals();
            return Math.min(
                Math.floor(Number(selectedCustomer?.point_balance || 0)),
                Math.floor(t.before * EC.pointRate)
            );
        }

        async function saveOrder(print = true) {
            if (!cart.length) return toast('Please add products first.', 'warn');
            const customerName = $('customer_name').value.trim() || selectedCustomer?.display_name || selectedCustomer?.name || '';
            const customerPhone = $('customer_phone').value.trim() || selectedCustomer?.phone || '';
            const customerAddress = $('shipping_address').value.trim() || selectedCustomer?.address || [selectedCustomer?.house, selectedCustomer?.road, selectedCustomer?.floor, selectedCustomer?.area, selectedCustomer?.city].filter(Boolean).join(', ');

            $('customer_name').value = customerName;
            $('customer_phone').value = customerPhone;
            $('shipping_address').value = customerAddress;

            if (!customerName) return toast('Customer name is required.', 'warn');
            if (!customerPhone) return toast('Customer phone is required.', 'warn');
            if (!customerAddress) return toast('Delivery address is required.', 'warn');

            const t = totals();
            const payload = {
                customer_id: $('customer_id').value || null,
                customer_name: $('customer_name').value,
                customer_phone: $('customer_phone').value,
                customer_email: $('customer_email').value,
                shipping_address: $('shipping_address').value,
                shipping_city: $('shipping_city').value,
                shipping_area: $('shipping_area').value,
                discount: Number($('discount').value || 0),
                vat: Number($('vat').value || 0),
                shipping_charge: Number($('shipping').value || 0),
                payment_method: $('payment_method').value,
                paid_amount: t.cashPaid,
                point_redeemed: t.pts,
                point_discount_amount: t.pdisc,
                transaction_no: $('transaction_no').value,
                admin_note: $('admin_note').value,
                order_channel: 'admin',
                items: cart.map(i => ({
                    product_id: i.product_id,
                    qty: i.qty,
                    unit_price: i.unit_price,
                    discount: i.discount || 0
                }))
            };

            const btn = $('btnSaveOrder');
            btn.disabled = true;
            btn.textContent = 'Saving...';

            try {
                const r = await fetch(EC.routes.store, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await r.json();
                if (!r.ok) throw data;
                toast(data.message || 'Order saved successfully.');
                if (print && data.print_url) window.open(data.print_url, '_blank');
                setTimeout(() => location.href = '<?php echo e(route('store-panel.ecommerce.orders.index')); ?>', 600);
            } catch (e) {
                toast(e.message || Object.values(e.errors || {})?.[0]?.[0] || 'Save failed.', 'error');
                btn.disabled = false;
                btn.textContent = 'Save & Print';
            }
        }

        $('btnLoadProducts').onclick = loadProducts;
        $('productSearch').addEventListener('input', () => {
            clearTimeout(productTimer);
            productTimer = setTimeout(loadProducts, 220);
        });
        $('customerSearch').addEventListener('input', e => {
            clearTimeout(customerTimer);
            customerTimer = setTimeout(() => searchCustomers(e.target.value.trim()), 220);
        });
        document.addEventListener('click', e => {
            if (!e.target.closest('.customer-search')) $('customerResults').classList.remove('show');
        });
        document.querySelectorAll('[data-cat]').forEach(btn => {
            btn.onclick = () => {
                document.querySelectorAll('[data-cat]').forEach(x => x.classList.remove('active'));
                btn.classList.add('active');
                selectedCat = btn.dataset.cat || '';
                loadProducts();
            };
        });
        ['discount', 'vat', 'shipping', 'paid', 'redeemPoints'].forEach(id => $(id).addEventListener('input', renderTotals));
        $('usePoints').addEventListener('change', () => {
            const enabled = $('usePoints').checked;
            if (enabled && !selectedCustomer) {
                $('usePoints').checked = false;
                return toast('Select a user before using points.', 'warn');
            }
            $('redeemPoints').disabled = !enabled;
            $('btnMaxPoints').disabled = !enabled;
            renderTotals();
        });
        $('btnMaxPoints').onclick = () => { $('redeemPoints').value = maxPoints(); renderTotals(); };
        $('btnFillPaid').onclick = () => { const t = totals(); $('paid').value = t.total.toFixed(2); renderTotals(); };
        $('btnCod').onclick = () => { $('paid').value = '0'; $('payment_method').value = 'cod'; renderTotals(); };
        $('btnClearCart').onclick = () => { cart = []; renderCart(); };
        $('btnClearAll').onclick = () => location.reload();
        $('btnSaveOrder').onclick = () => saveOrder(true);
        $('btnSaveTop').onclick = () => saveOrder(true);
        $('btnDraft').onclick = () => { $('paid').value = '0'; $('payment_method').value = 'cod'; saveOrder(false); };
        $('btnFocusSearch').onclick = () => $('productSearch').focus();
        document.addEventListener('keydown', e => {
            if (e.key === 'F2') { e.preventDefault(); $('productSearch').focus(); $('productSearch').select(); }
            if (e.key === 'F9') { e.preventDefault(); saveOrder(true); }
        });

        renderCart();
        loadProducts();
    </script>

    <?php echo $__env->make('store-panel::layouts.partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/ecommerce/orders/create.blade.php ENDPATH**/ ?>