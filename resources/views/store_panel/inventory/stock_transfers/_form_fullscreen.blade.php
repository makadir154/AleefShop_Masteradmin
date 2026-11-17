@php
    $isEdit = $stockTransfer->exists;
    $destinationType = $stockTransfer->to_location_type ?: 'warehouse';
    $initialTransfer = [
        'id' => $stockTransfer->id,
        'transfer_no' => $stockTransfer->transfer_no,
        'status' => $stockTransfer->status ?: 'pending',
        'transfer_date' => optional($stockTransfer->transfer_date)->format('Y-m-d') ?: now()->toDateString(),
        'from_warehouse_id' => $stockTransfer->from_warehouse_id,
        'destination_type' => $destinationType,
        'to_warehouse_id' => $destinationType === 'warehouse' ? $stockTransfer->to_warehouse_id : null,
        'to_store_id' => $stockTransfer->to_store_id ?: (\App\StorePanel\Helpers\storeConfigHelper::storeId()),
        'note' => $stockTransfer->note,
        'items' => $isEdit ? $stockTransfer->items->map(function ($item) {
            $product = $item->product;
            $variant = $item->variant;
            return [
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'name' => $product?->name,
                'variant_name' => $variant?->name,
                'display_name' => trim(($product?->name ?? '') . ($variant?->name ? ' — ' . $variant->name : '')),
                'sku' => $variant?->sku ?: $product?->sku,
                'barcode' => $variant?->barcode ?: $product?->barcode,
                'product_code' => $product?->product_code,
                'unit_id' => $item->unit_id ?: $product?->unit_id,
                'unit' => optional($item->unit ?: $product?->unit)->unit,
                'qty' => (float) $item->qty,
                'cost' => (float) $item->cost,
                'stock' => null,
            ];
        })->values() : [],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $isEdit ? 'Edit' : 'Create' }} Stock Transfer • {{ restaurant('name', 'My Shop') }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <style>
        :root{--primary:#107980;--primary-dark:#0d665d;--primary-soft:rgba(16,121,128,.10);--soft:#f5f8f7;--border:#dfe7e5;--text:#0f172a;--muted:#64748b;--danger:#dc2626;--ring:rgba(16,121,128,.14);--gradient:linear-gradient(135deg,#107980 0%,#0d665d 100%)}
        *{box-sizing:border-box} html,body{height:100%;margin:0;padding:0;overflow:hidden} body{min-height:100dvh;background:var(--soft);color:var(--text);font-family:Inter,Arial,Helvetica,sans-serif;font-size:13px;line-height:1.35} button,input,select,textarea{font:inherit}.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}.page-wrap{height:100dvh;padding:8px;overflow:hidden}.pos-shell{height:calc(100dvh - 16px);display:grid;grid-template-rows:auto minmax(0,1fr);gap:8px;overflow:hidden}.pos-titlebar{background:var(--gradient);color:#fff;border:1px solid var(--primary-dark);min-height:54px;display:flex;align-items:center;justify-content:space-between;padding:8px 10px;gap:8px;flex-wrap:wrap}.brand{font-weight:900;font-size:15px;letter-spacing:.2px}.subtitle{font-size:11px;opacity:.92;margin-top:1px}.title-actions{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;align-items:center}.title-pill,.title-btn,.title-input,.title-select{min-height:28px;height:28px;padding:2px 9px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.10);color:#fff;display:inline-flex;align-items:center;gap:5px;text-decoration:none;font-size:12px;font-weight:800;border-radius:0;outline:none}.title-input,.title-select{color:#0f172a;background:#fff;border-color:rgba(255,255,255,.45)}.title-btn:hover{color:#fff;background:rgba(255,255,255,.16)}.pos-app{min-height:0;height:100%;display:grid;grid-template-columns:minmax(0,1fr)390px;gap:8px;overflow:hidden}.pos-panel{background:#fff;border:1px solid var(--border);min-height:0;height:100%;overflow:hidden;display:flex;flex-direction:column}.panel-head{padding:8px 10px;border-bottom:1px solid var(--border);background:#fcfffe;flex:0 0 auto}.panel-title{font-weight:900;font-size:13px;margin:0}.panel-subtitle{font-size:11px;color:var(--muted);margin-top:1px}.center-top{padding:8px 8px 0;flex:0 0 auto}.quick-row{display:grid;grid-template-columns:minmax(360px,1fr)130px 112px 96px 76px;gap:6px;align-items:start}.pos-search-wrap{position:relative}.in,.form-control,.form-select{width:100%;max-width:100%;border-radius:0!important;min-height:28px!important;height:28px!important;padding:2px 6px!important;font-size:12px!important;box-shadow:none!important;border:1px solid var(--border);background:#fff;outline:none}.search-input{height:30px!important;min-height:30px!important;font-size:13px!important;padding-left:9px!important}.form-control:focus,.form-select:focus,.search-input:focus{border-color:var(--primary)!important;box-shadow:0 0 0 .12rem var(--ring)!important;outline:none!important}.btn{border-radius:0!important;min-height:28px!important;height:28px!important;padding:2px 8px!important;font-size:12px!important;border:1px solid var(--border);background:#fff;color:#334155;font-weight:800}.btn:hover{background:#f8fafc}.btn-pos{background:var(--primary)!important;border-color:var(--primary)!important;color:#fff!important;font-weight:900!important}.btn-pos:hover{background:var(--primary-dark)!important;border-color:var(--primary-dark)!important}.btn-soft{background:#f8fafc!important;border:1px solid #e2e8f0!important;color:#334155!important;font-weight:800!important}.btn-danger-soft{background:#fff!important;border:1px solid #fecaca!important;color:#dc2626!important;font-weight:800!important}.kbd{display:inline-flex;align-items:center;justify-content:center;min-height:20px;padding:2px 7px;border:1px solid #dbe2ea;background:#fff;font-size:11px;font-weight:900;color:#334155;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}.suggest{position:absolute;top:calc(100% + 2px);left:0;right:0;z-index:2100;background:#fff;border:1px solid var(--border);box-shadow:0 10px 20px rgba(15,23,42,.08);max-height:260px;overflow-y:auto;overflow-x:hidden}.suggest.hidden{display:none}.suggest-item{display:grid;grid-template-columns:minmax(0,1fr)68px;align-items:stretch;border-bottom:1px solid #f1f5f9;background:#fff}.suggest-item.active,.suggest-item:hover{background:var(--primary-soft)}.suggest-pick{width:100%;text-align:left;padding:7px 8px;cursor:pointer;border:0!important;background:transparent!important;color:inherit!important;height:auto!important;max-height:none!important;min-height:48px!important;display:block!important;border-radius:0!important}.suggest-add{width:68px!important;min-width:68px!important;height:auto!important;max-height:none!important;min-height:48px!important;border:0!important;border-left:1px solid #e2e8f0!important;border-radius:0!important;background:#107980!important;color:#fff!important;font-weight:900!important;cursor:pointer}.suggest-add:hover{background:#0d665d!important}.cart-area{flex:1 1 auto;min-height:0;padding:8px;overflow:hidden;display:flex}.cart-scroll{flex:1 1 auto;min-height:0;overflow:auto;border:1px solid var(--border);background:#fff}.cart-table{margin-bottom:0;min-width:920px;width:100%;border-collapse:collapse}.cart-table thead th{position:sticky;top:0;z-index:2;background:#f8fafc;border-bottom:1px solid var(--border);white-space:nowrap;padding:6px 7px!important;font-size:11px;font-weight:900;color:#334155}.cart-table td{padding:5px 7px!important;font-size:12px;vertical-align:middle}#cartTbody tr{border-bottom:1px solid #f1f5f9}.right-wrap{height:100%;min-height:0;padding:8px;display:flex;flex-direction:column;gap:8px;overflow-y:auto;overflow-x:hidden;background:#fff;border:1px solid var(--border)}.summary-box,.info-box{border:1px solid var(--border);background:#fff;padding:8px;flex:0 0 auto}.box-title{font-weight:900;font-size:13px;margin-bottom:6px;display:flex;justify-content:space-between;align-items:center}.mini-line,.row-line{display:flex;justify-content:space-between;align-items:center;gap:8px;margin:4px 0}.mini-label,.label{color:var(--muted);font-size:12px}.mini-value,.value{font-weight:900;font-variant-numeric:tabular-nums}.grand-card{background:var(--primary);color:#fff;padding:10px;border:1px solid var(--primary-dark)}.grand-card .mini-label{color:rgba(255,255,255,.78)}.grand-card .mini-value{font-size:24px}.actions-sticky{margin-top:auto;display:grid;gap:6px;position:sticky;bottom:0;background:#fff;padding-top:6px}.toast{background:#fff;border:1px solid var(--border);box-shadow:0 12px 24px rgba(15,23,42,.12);padding:9px 11px;min-width:240px;font-weight:800;font-size:12px}.toast.ok{border-color:#bbf7d0;color:#166534}.toast.err{border-color:#fecaca;color:#991b1b}.disabled-ui{opacity:.6;pointer-events:none}.hide-input-text{color:transparent!important;caret-color:transparent!important;text-shadow:none!important}.sl-col{width:44px;text-align:center}.pos-empty{text-align:center;color:#6b7280;padding:28px 10px!important;font-size:12px}@media(max-width:1100px){html,body{overflow:auto}.page-wrap{height:auto;min-height:100dvh}.pos-shell{height:auto;min-height:calc(100dvh - 16px)}.pos-app{grid-template-columns:1fr}.right-wrap{height:auto;overflow:visible}}@media(max-width:700px){.quick-row{grid-template-columns:1fr}.pos-titlebar{align-items:flex-start;flex-direction:column}.title-actions{justify-content:flex-start}}
    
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
<div class="page-wrap" id="app">
    <div class="pos-shell">
        <header class="pos-titlebar">
            <div>
                <div class="brand">{{ restaurant('name', 'My Shop') }} • {{ $isEdit ? 'Edit' : 'New' }} Stock Transfer</div>
                <div class="subtitle">Search product • warehouse to warehouse/store • stock movement • <span class="mono">F2</span> search • <span class="mono">F4</span> save</div>
            </div>

            <div class="title-actions">
                <span class="title-pill">User: {{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'User' }}</span>
                <span class="title-pill">Transfer: <span id="transferNoTxt" class="mono">{{ $stockTransfer->transfer_no ?: 'NEW' }}</span></span>
                <select id="statusSelect" class="title-select">
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="shipped">Shipped</option>
                    <option value="received">Received</option>
                </select>
                <span id="statusPill" class="title-pill">PENDING</span>
                <a href="{{ route('store-panel.inventory.stock-transfers.index') }}" class="title-btn">List</a>
                <button id="btnPrint" class="title-btn" type="button">Print</button>
            </div>
        </header>

        <main class="pos-app">
            <section class="pos-panel">
                <div class="panel-head">
                    <div class="panel-title">Transfer Cart</div>
                    <div class="panel-subtitle">Select source warehouse first, then search products. Cost and amount are stored for valuation.</div>
                </div>

                <div class="center-top">
                    <div class="quick-row">
                        <div class="pos-search-wrap">
                            <input id="quickProduct" class="form-control search-input mono" placeholder="Search product name / barcode / SKU / item code" autocomplete="off">
                            <div id="prodSuggest" class="suggest hidden"></div>
                        </div>

                        <select id="quickUnit" class="form-select search-input font-bold">
                            @foreach ($units ?? [] as $u)
                                <option value="{{ $u->id }}">{{ $u->unit }}</option>
                            @endforeach
                        </select>

                        <input id="quickCost" type="number" step="0.01" min="0" class="form-control search-input mono text-right font-extrabold" value="0" title="Cost">
                        <input id="quickQty" type="number" step="0.001" min="0.001" class="form-control search-input mono text-right font-extrabold" value="1" title="Quantity">
                        <button id="btnAddProduct" type="button" class="btn btn-pos" title="Add selected product to transfer cart">+ Add</button>
                    </div>

                    <div class="flex justify-between items-center mt-2 flex-wrap gap-1 text-gray-500 text-[11px]">
                        <div><span class="mono">Enter</span> select • <b>+ Add</b> or Qty Enter adds to cart • variant SKU/barcode supported</div>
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
                                    <th class="text-left" style="width:140px">Unit</th>
                                    <th class="text-right" style="width:110px">Source Stock</th>
                                    <th class="text-right" style="width:125px">Cost</th>
                                    <th class="text-right" style="width:115px">Qty</th>
                                    <th class="text-right" style="width:130px">Amount</th>
                                    <th class="text-right" style="width:54px">×</th>
                                </tr>
                            </thead>
                            <tbody id="cartTbody"><tr><td colspan="8" class="pos-empty">No items in transfer cart.</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <aside class="right-wrap">
                <div class="info-box">
                    <div class="box-title">Transfer Route</div>
                    <div class="grid gap-2">
                        <label class="text-[11px] font-bold text-gray-500 uppercase">From warehouse</label>
                        <select id="fromWarehouse" class="form-control">
                            <option value="">Select source warehouse</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}{{ $warehouse->code ? ' • '.$warehouse->code : '' }}</option>
                            @endforeach
                        </select>

                        <label class="text-[11px] font-bold text-gray-500 uppercase">Destination type</label>
                        <select id="destinationType" class="form-control">
                            <option value="warehouse">Warehouse</option>
                            <option value="store">Store</option>
                        </select>

                        <div id="toWarehouseWrap">
                            <label class="text-[11px] font-bold text-gray-500 uppercase">To warehouse</label>
                            <select id="toWarehouse" class="form-control mt-1">
                                <option value="">Select destination warehouse</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}{{ $warehouse->code ? ' • '.$warehouse->code : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="toStoreWrap" class="hidden">
                            <label class="text-[11px] font-bold text-gray-500 uppercase">To store</label>
                            <select id="toStore" class="form-control mt-1">
                                @foreach ($stores as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-gray-500 mt-1">A default “Store Floor” warehouse is used for stock movement.</p>
                        </div>
                    </div>
                </div>

                <div class="info-box">
                    <div class="box-title">Transfer Info</div>
                    <label class="text-[11px] font-bold text-gray-500 uppercase">Transfer date</label>
                    <input id="transferDate" type="date" class="form-control mt-1" value="{{ now()->toDateString() }}">
                    <label class="text-[11px] font-bold text-gray-500 uppercase mt-2 block">Note</label>
                    <textarea id="notes" class="form-control mt-1" style="height:58px!important;min-height:58px!important" placeholder="Optional note"></textarea>
                </div>

                <div class="summary-box">
                    <div class="box-title">Transfer Summary</div>
                    <div class="row-line"><span class="label">Total Items</span><span id="summaryItems" class="value mono">0</span></div>
                    <div class="row-line"><span class="label">Total Qty</span><span id="summaryQty" class="value mono">0.000</span></div>
                    <div class="row-line"><span class="label">Stock Amount</span><span id="summaryAmount" class="value mono">0.00</span></div>
                </div>

                <div class="grand-card">
                    <div class="mini-line"><span class="mini-label">Transfer Amount</span><span id="grandTotal" class="mini-value mono">0.00</span></div>
                </div>

                <div class="info-box">
                    <div class="box-title">Flow Rules</div>
                    <div class="text-xs text-gray-600 space-y-1">
                        <div>Pending/Approved transfers are editable.</div>
                        <div>Ship creates source warehouse <b>transfer out</b>.</div>
                        <div>Receive creates destination <b>transfer in</b>.</div>
                    </div>
                </div>

                <div class="actions-sticky">
                    <button id="btnSave" type="button" class="btn btn-pos" style="height:30px!important;min-height:30px!important">Save Transfer <span class="kbd ml-1">F4</span></button>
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
(function () {
    $.ajaxSetup({ headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") } });

    const initial = @json($initialTransfer);
    const units = @json($units ?? []);
    const storeUrl = "{{ route('store-panel.inventory.stock-transfers.store') }}";
    const updateUrl = initial.id ? "{{ $isEdit ? route('store-panel.inventory.stock-transfers.update', $stockTransfer) : '' }}" : "";
    const searchUrl = "{{ route('store-panel.inventory.stock-transfers.products.search') }}";
    const listUrl = "{{ route('store-panel.inventory.stock-transfers.index') }}";
    const printBase = "{{ url('inventory/stock-transfers') }}";

    const money = n => Number(n || 0).toFixed(2);
    const qtyFmt = n => Number(n || 0).toFixed(3);
    const num = n => Number(n || 0);
    function esc(s){return (s??"").toString().replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;").replaceAll("'","&#039;");}
    function parseDecimalLoose(v){v=(v??"").toString().trim(); if(v===""||v==="."||v==="-") return null; const n=Number(v); return Number.isFinite(n)?n:null;}
    function markInvalid($el,bad){$el.toggleClass("border-red-400",!!bad).toggleClass("bg-red-50",!!bad);}
    function toast(msg,type="success"){
        const $t = $(`<div class="toast ${type==='error'?'err':'ok'} flex items-start justify-between gap-3 min-w-[260px]"><div>${msg}</div><button class="text-gray-600 hover:text-gray-900 font-black">✕</button></div>`);
        $t.find("button").on("click",()=> $t.remove()); $("#toastContainer").append($t); setTimeout(()=> $t.fadeOut(200,()=> $t.remove()),2600);
    }

    let transferId = initial.id || null;
    let transferNo = initial.transfer_no || null;
    let status = initial.status || "pending";
    let cart = (initial.items || []).map(r => ({
        ...r,
        product_id:Number(r.product_id),
        product_variant_id:r.product_variant_id ? Number(r.product_variant_id) : null,
        qty:num(r.qty),
        cost:num(r.cost)
    }));
    let pickedProduct = null, lastProducts = [], activeIndex = -1, prodTimer = null, prodReq = null, searchSeq = 0;

    function rowKey(r){ return `${Number(r.product_id || r.id)}:${Number(r.product_variant_id || 0)}`; }

    function unitOptions(selectedId=null){return units.map(u=>`<option value="${esc(u.id)}" ${String(u.id)===String(selectedId)?'selected':''}>${esc(u.unit || u.name || '')}</option>`).join('');}
    function setHeader(){
        $("#transferNoTxt").text(transferNo || "NEW");
        $("#statusSelect").val(status || "pending");
        $("#statusPill").text((status || "pending").toUpperCase());
    }
    function setDestinationVisibility(){
        const type = $("#destinationType").val() || "warehouse";
        $("#toWarehouseWrap").toggleClass("hidden", type !== "warehouse");
        $("#toStoreWrap").toggleClass("hidden", type !== "store");
    }
    function totals(){
        const totalQty = cart.reduce((s,r)=>s+num(r.qty),0);
        const amount = cart.reduce((s,r)=>s+(num(r.qty)*num(r.cost)),0);
        return {items: cart.length, totalQty, amount};
    }
    function updateTotalsOnly(){
        const t = totals();
        $("#cartCount,#summaryItems").text(t.items);
        $("#summaryQty").text(qtyFmt(t.totalQty));
        $("#summaryAmount,#grandTotal").text(money(t.amount));
    }
    function renderCart(){
        updateTotalsOnly();
        if(!cart.length){$("#cartTbody").html(`<tr><td colspan="8" class="pos-empty">No items in transfer cart.</td></tr>`); return;}
        $("#cartTbody").html(cart.map((r,i)=>{
            const line = num(r.qty)*num(r.cost);
            const key = rowKey(r);
            const displayName = r.display_name || (r.variant_name ? `${r.name} — ${r.variant_name}` : r.name);
            return `<tr>
                <td class="sl-col mono font-bold text-gray-500">${i+1}</td>
                <td><div class="font-extrabold">${esc(displayName)}</div><div class="text-[11px] text-gray-500 mono mt-0.5">${esc(r.sku||'-')}${r.barcode?` • ${esc(r.barcode)}`:''}${r.product_code?` • ${esc(r.product_code)}`:''}</div></td>
                <td><select class="form-select font-bold" data-unit="${esc(key)}">${unitOptions(r.unit_id)}</select></td>
                <td class="text-right mono font-extrabold">${r.stock === null || r.stock === undefined ? '-' : qtyFmt(r.stock)}</td>
                <td class="text-right"><input class="form-control text-right mono font-extrabold" type="number" step="0.01" min="0" value="${money(r.cost)}" data-cost="${esc(key)}"></td>
                <td class="text-right"><input class="form-control text-right mono font-extrabold" type="number" step="0.001" min="0.001" value="${qtyFmt(r.qty)}" data-qty="${esc(key)}"></td>
                <td class="text-right mono font-extrabold">${money(line)}</td>
                <td class="text-right"><button class="btn btn-danger-soft" data-del="${esc(key)}">×</button></td>
            </tr>`;
        }).join(''));
    }

    function showSuggest(items){
        if(!items.length){
            $("#prodSuggest").removeClass("hidden").html(`<div class="px-3 py-3 text-sm text-gray-500">No matching products found in this store.</div>`);
            return;
        }
        $("#prodSuggest").removeClass("hidden").html(items.map((p,idx)=>`<div class="suggest-item ${idx===activeIndex?'active':''}" data-row-idx="${idx}">
            <button type="button" class="suggest-pick search-select-toggle" data-pick-idx="${idx}">
                <div class="font-extrabold text-gray-900">${esc(p.display_name || p.name)}</div>
                <div class="text-xs text-gray-500 mono mt-0.5">${esc(p.sku||'-')}${p.barcode?` • ${esc(p.barcode)}`:''}${p.product_code?` • ${esc(p.product_code)}`:''}</div>
                <div class="text-xs text-gray-500 mt-1">Available: ${qtyFmt(p.available_qty ?? p.stock ?? 0)} • Cost: ${money(p.buy_price || 0)}${p.unit_name?` • ${esc(p.unit_name)}`:''}</div>
            </button>
            <button type="button" class="suggest-add search-select-toggle" data-add-idx="${idx}">+ Add</button>
        </div>`).join(''));
    }
    async function searchProducts(q){
        q=(q||"").trim();
        const sourceWarehouse = $("#fromWarehouse").val();
        pickedProduct = null;
        if(!q){
            lastProducts=[]; activeIndex=-1;
            $("#prodSuggest").addClass("hidden").html("");
            return;
        }
        if(!sourceWarehouse){
            lastProducts=[]; activeIndex=-1;
            $("#prodSuggest").removeClass("hidden").html(`<div class="px-3 py-3 text-sm text-amber-700 bg-amber-50">Select source warehouse first.</div>`);
            return;
        }
        const seq = ++searchSeq;
        if(prodReq) prodReq.abort();
        $("#prodSuggest").removeClass("hidden").html(`<div class="px-3 py-3 text-sm text-gray-500">Searching...</div>`);
        prodReq = $.get(searchUrl, {q, warehouse_id: sourceWarehouse});
        try{
            const res = await prodReq;
            if(seq !== searchSeq) return;
            if(!res.ok){
                lastProducts=[]; activeIndex=-1;
                $("#prodSuggest").removeClass("hidden").html(`<div class="px-3 py-3 text-sm text-red-600">${esc(res.message || 'Search failed')}</div>`);
                return;
            }
            lastProducts = res.items || [];
            activeIndex = lastProducts.length ? 0 : -1;
            showSuggest(lastProducts);
        }catch(xhr){
            if(xhr?.statusText === 'abort') return;
            if(seq !== searchSeq) return;
            lastProducts=[]; activeIndex=-1;
            const msg = xhr?.responseJSON?.message || 'Product search failed';
            $("#prodSuggest").removeClass("hidden").html(`<div class="px-3 py-3 text-sm text-red-600">${esc(msg)}</div>`);
        }
    }
    function pickAt(index, focusQty=true){
        const p = lastProducts[index]; if(!p) return false;
        pickedProduct = p;
        $("#quickCost").val(money(p.buy_price || 0));
        if(p.unit_id) $("#quickUnit").val(String(p.unit_id));
        $("#quickProduct").val(p.display_name || p.name);
        $("#prodSuggest").addClass("hidden").html("");
        if(focusQty) setTimeout(()=> $("#quickQty").focus().select(), 30);
        return true;
    }
    function addPickedToCart(){
        if(!pickedProduct?.id){
            if(lastProducts.length === 1) pickAt(0, false);
            else return toast("Select a product from search first", "error");
        }
        const unit_id = Number($("#quickUnit").val() || 0) || (units[0]?.id || null);
        const qtyInput = parseDecimalLoose($("#quickQty").val());
        const costInput = parseDecimalLoose($("#quickCost").val());
        if(qtyInput === null || qtyInput <= 0) return toast("Quantity must be greater than 0", "error");
        if(costInput === null || costInput < 0) return toast("Cost cannot be negative", "error");

        const qty = Number(qtyInput);
        const cost = Number(costInput);
        const key = rowKey(pickedProduct);
        const idx = cart.findIndex(x => rowKey(x) === key);
        const existingQty = idx >= 0 ? num(cart[idx].qty) : 0;
        const available = num(pickedProduct.available_qty ?? pickedProduct.stock ?? 0);
        if(existingQty + qty > available){
            return toast(`Only ${qtyFmt(available)} available in source warehouse`, "error");
        }

        const row = {
            product_id:Number(pickedProduct.product_id || pickedProduct.id),
            product_variant_id:pickedProduct.product_variant_id ? Number(pickedProduct.product_variant_id) : null,
            name:pickedProduct.name,
            display_name:pickedProduct.display_name || pickedProduct.name,
            variant_name:pickedProduct.variant_name || null,
            sku:pickedProduct.sku,
            barcode:pickedProduct.barcode,
            product_code:pickedProduct.product_code,
            unit_id,
            qty,
            cost,
            stock:available
        };
        if(idx >= 0){
            cart[idx].qty = existingQty + qty;
            cart[idx].cost = cost;
            cart[idx].unit_id = unit_id;
            cart[idx].stock = available;
        } else {
            cart.push(row);
        }
        renderCart();
        pickedProduct=null; lastProducts=[]; activeIndex=-1;
        $("#quickProduct").val("").focus();
        $("#quickQty").val(1); $("#quickCost").val(0);
        $("#prodSuggest").addClass("hidden").html("");
    }

    $("#quickProduct").on("input", function(){
        clearTimeout(prodTimer);
        const q = $(this).val();
        prodTimer=setTimeout(()=>searchProducts(q),180);
    });
    $("#quickProduct").on("keydown", function(e){
        if(e.key === "ArrowDown"){
            if(!lastProducts.length) return;
            e.preventDefault(); activeIndex=Math.min(lastProducts.length-1,(activeIndex<0?0:activeIndex+1)); showSuggest(lastProducts);
        }
        if(e.key === "ArrowUp"){
            if(!lastProducts.length) return;
            e.preventDefault(); activeIndex=Math.max(0,(activeIndex<0?0:activeIndex-1)); showSuggest(lastProducts);
        }
        if(e.key === "Enter"){
            e.preventDefault();
            if(lastProducts.length) pickAt(activeIndex>=0?activeIndex:0);
        }
    });
    $(document).on("click", "[data-pick-idx]", function(){ pickAt(Number($(this).attr("data-pick-idx"))); });
    $(document).on("click", "[data-add-idx]", function(){
        const idx = Number($(this).attr("data-add-idx"));
        if(pickAt(idx, false)) addPickedToCart();
    });
    $("#btnAddProduct").on("click", addPickedToCart);
    $("#quickCost").on("keydown", e => { if(e.key === "Enter"){e.preventDefault(); $("#quickQty").focus().select();} });
    $("#quickQty").on("keydown", e => { if(e.key === "Enter"){e.preventDefault(); addPickedToCart();} });

    $(document).on("click", function(e){
        if($("#prodSuggest").hasClass("hidden")) return;
        if($(e.target).closest("#quickProduct,#prodSuggest").length) return;
        $("#prodSuggest").addClass("hidden").html("");
    });
    $(document).on("focus", "[data-qty],[data-cost]", function(){ $(this).data("last", $(this).val()); this.select?.(); });
    $(document).on("input", "[data-qty]", function(){ const $el=$(this), key=String($el.attr("data-qty")), idx=cart.findIndex(x=>rowKey(x)===key); if(idx<0) return; const n=parseDecimalLoose($el.val()); if(n===null){markInvalid($el,false);return;} if(n<=0 || (cart[idx].stock!==null && cart[idx].stock!==undefined && n>num(cart[idx].stock))){markInvalid($el,true);return;} markInvalid($el,false); cart[idx].qty=n; updateTotalsOnly(); });
    $(document).on("input", "[data-cost]", function(){ const $el=$(this), key=String($el.attr("data-cost")), idx=cart.findIndex(x=>rowKey(x)===key); if(idx<0) return; const n=parseDecimalLoose($el.val()); if(n===null){markInvalid($el,false);return;} if(n<0){markInvalid($el,true);return;} markInvalid($el,false); cart[idx].cost=n; updateTotalsOnly(); });
    $(document).on("blur change", "[data-qty]", function(){ const $el=$(this), key=String($el.attr("data-qty")), idx=cart.findIndex(x=>rowKey(x)===key); if(idx<0) return; const n=parseDecimalLoose($el.val()); const stock=cart[idx].stock; if(n===null||n<=0||(stock!==null&&stock!==undefined&&n>num(stock))){$el.val(qtyFmt(cart[idx].qty || 1)); markInvalid($el,false); if(stock!==null&&stock!==undefined&&n>num(stock)) toast(`Only ${qtyFmt(stock)} available in source warehouse`, "error"); return;} cart[idx].qty=n; $el.val(qtyFmt(cart[idx].qty)); renderCart(); });
    $(document).on("blur change", "[data-cost]", function(){ const $el=$(this), key=String($el.attr("data-cost")), idx=cart.findIndex(x=>rowKey(x)===key); if(idx<0) return; const n=parseDecimalLoose($el.val()); if(n===null||n<0){$el.val(money(cart[idx].cost || 0)); markInvalid($el,false); return;} cart[idx].cost=n; $el.val(money(cart[idx].cost)); renderCart(); });
    $(document).on("change", "[data-unit]", function(){ const key=String($(this).attr("data-unit")), idx=cart.findIndex(x=>rowKey(x)===key); if(idx>=0) cart[idx].unit_id=Number($(this).val()); });
    $(document).on("click", "[data-del]", function(){ const key=String($(this).attr("data-del")); cart=cart.filter(x=>rowKey(x)!==key); renderCart(); });
    $("#fromWarehouse").on("change", function(){
        searchSeq++;
        if(prodReq) prodReq.abort();
        pickedProduct=null; lastProducts=[]; activeIndex=-1;
        $("#quickProduct").val("");
        $("#prodSuggest").addClass("hidden").html("");
        if(cart.length){
            cart = cart.map(r => ({...r, stock:null}));
            renderCart();
        }
    });
    $("#destinationType").on("change", setDestinationVisibility);
    $("#statusSelect").on("change", function(){ status = $(this).val() || "pending"; setHeader(); });

    async function saveTransfer(){
        const fromWarehouse = $("#fromWarehouse").val();
        const destType = $("#destinationType").val() || "warehouse";
        const toWarehouse = $("#toWarehouse").val();
        const toStore = $("#toStore").val();
        if(!fromWarehouse) return toast("Select source warehouse", "error");
        if(destType === "warehouse" && !toWarehouse) return toast("Select destination warehouse", "error");
        if(destType === "warehouse" && String(fromWarehouse) === String(toWarehouse)) return toast("From and to warehouse must be different", "error");
        if(!cart.length) return toast("No items", "error");
        for(const r of cart){ if(!r.unit_id) return toast("Select unit for all items", "error"); if(num(r.qty)<=0) return toast("Quantity must be positive", "error"); }
        const payload = {
            from_warehouse_id: fromWarehouse,
            destination_type: destType,
            to_warehouse_id: destType === "warehouse" ? toWarehouse : null,
            to_store_id: destType === "store" ? toStore : null,
            transfer_date: $("#transferDate").val(),
            status: $("#statusSelect").val() || "pending",
            note: ($("#notes").val() || "").trim() || null,
            items: cart.map(r => ({ product_id:r.product_id, product_variant_id:r.product_variant_id || null, unit_id:r.unit_id, qty:num(r.qty), cost:num(r.cost) }))
        };
        try{
            const res = await $.ajax({url: transferId ? updateUrl : storeUrl, type: transferId ? "PUT" : "POST", data: payload});
            if(res.ok){
                toast(res.message || "Saved");
                transferId = res.stock_transfer_id; transferNo = res.transfer_no; status = res.status || payload.status; setHeader();
                if(res.print_url) window.open(res.print_url + "?autoprint=1", "_blank");
                if(!initial.id && transferId) setTimeout(()=> window.location.href = listUrl, 700);
            } else toast(res.message || "Save failed", "error");
        } catch(xhr){ toast(xhr?.responseJSON?.message || "Save failed", "error"); }
    }
    $("#btnSave").on("click", saveTransfer);
    $("#btnPrint").on("click", function(){ if(!transferId) return toast("Save first", "error"); window.open(printBase + "/" + transferId + "/print", "_blank"); });
    $(document).on("keydown", function(e){ if(e.key === "F2"){e.preventDefault(); $("#quickProduct").focus().select();} if(e.key === "F4"){e.preventDefault(); saveTransfer();} });

    // init
    $("#fromWarehouse").val(initial.from_warehouse_id ? String(initial.from_warehouse_id) : "");
    $("#destinationType").val(initial.destination_type || "warehouse");
    $("#toWarehouse").val(initial.to_warehouse_id ? String(initial.to_warehouse_id) : "");
    $("#toStore").val(initial.to_store_id ? String(initial.to_store_id) : "");
    $("#transferDate").val(initial.transfer_date || new Date().toISOString().slice(0,10));
    $("#notes").val(initial.note || "");
    status = initial.status || "pending";
    setDestinationVisibility(); setHeader(); renderCart(); $("#quickProduct").focus();
})();
</script>

    @include('store-panel::layouts.partials.footer')
</body>
</html>
