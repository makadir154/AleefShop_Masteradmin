@extends('store-panel::layouts.app')

@push('style')
<style>
    /* -----------------------------
       Sale Create - Pro UI (No Tailwind required)
       ----------------------------- */
    :root{
        --paper:#ffffff; --ink:#111827; --muted:#6b7280; --line:#e5e7eb; --soft:#f3f4f6; --soft2:#f9fafb;
        --brand:#111827; --brand2:#0b1220;
        --ok:#16a34a; --warn:#d97706; --err:#dc2626;
        --radius:14px; --radius2:18px;
        --shadow:0 10px 30px rgba(17,24,39,.08);
        --shadow2:0 8px 20px rgba(17,24,39,.10);
    }

    .sale-page{ padding:18px; }
    @media (min-width:1024px){ .sale-page{ padding:28px; } }

    .sale-wrap{ margin:0 auto; display:flex; flex-direction:column; gap:18px; }

    .sale-header{
        display:flex; align-items:center; gap:14px;
        padding:14px;
        border:1px solid var(--line);
        background:linear-gradient(180deg,#fff,#fbfbfc);
        border-radius:var(--radius2);
        box-shadow:var(--shadow);
    }
    .sale-back{
        height:42px; width:42px;
        display:inline-flex; align-items:center; justify-content:center;
        border:1px solid var(--line);
        border-radius:12px; background:#fff;
        transition:.15s ease; text-decoration:none; color:var(--ink);
    }
    .sale-back:hover{ transform:translateY(-1px); box-shadow:0 8px 18px rgba(17,24,39,.08); }

    .sale-title h1{ margin:0; font-size:22px; font-weight:800; color:var(--ink); letter-spacing:-.02em; }
    .sale-title p{ margin:2px 0 0; color:var(--muted); font-size:13px; }

    .sale-actions{ margin-left:auto; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
    .kbd-hint{
        font-size:12px; color:var(--muted);
        background:var(--soft2);
        border:1px dashed var(--line);
        padding:8px 10px;
        border-radius:12px;
    }
    .kbd-hint kbd{
        font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,"Liberation Mono","Courier New",monospace;
        font-size:11px; padding:2px 6px;
        border:1px solid var(--line); border-bottom-width:2px;
        border-radius:8px; background:#fff; color:var(--ink);
    }

    .sale-grid{ display:grid; gap:18px; }
    @media (min-width:1024px){ .sale-grid{ grid-template-columns:2fr 1fr; align-items:start; } }

    .card{
        background:var(--paper);
        border:1px solid var(--line);
        border-radius:var(--radius2);
        box-shadow:var(--shadow);
        overflow:hidden;
    }
    .card-head{
        padding:16px 18px;
        border-bottom:1px solid var(--line);
        display:flex; align-items:center; gap:10px;
    }
    .card-head h3{ margin:0; font-size:16px; font-weight:800; color:var(--ink); letter-spacing:-.01em; }
    .card-head small{ color:var(--muted); margin-left:auto; }
    .card-body{ padding:16px 18px; }

    .table-wrap{
        border:1px solid var(--line);
        border-radius:14px;
        overflow:auto;
        background:#fff;
    }
    table.sale-table{
        width:100%;
        border-collapse:separate;
        border-spacing:0;
        min-width:820px;
        font-size:13px;
    }
    .sale-table thead th{
        text-align:left;
        padding:12px;
        background:var(--soft2);
        border-bottom:1px solid var(--line);
        color:#374151;
        font-weight:700;
        position:sticky;
        top:0; z-index:5;
    }
    .sale-table tbody td{
        padding:10px 12px;
        border-bottom:1px solid var(--line);
        vertical-align:top;
        background:#fff;
    }
    .sale-table tbody tr:last-child td{ border-bottom:0; }

    .ctrl{
        width:100%; height:42px;
        border:1px solid var(--line);
        border-radius:12px;
        padding:0 12px;
        outline:none;
        background:#fff;
        transition:.12s ease;
        color:var(--ink);
    }
    .ctrl:focus{ border-color:#111827; box-shadow:0 0 0 3px rgba(17,24,39,.10); }
    .ctrl-sm{ height:40px; }
    .ctrl.err{
        border-color:rgba(220,38,38,.65)!important;
        box-shadow:0 0 0 3px rgba(220,38,38,.12)!important;
        background:#fff7f7;
    }

    .mono{
        font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,"Liberation Mono","Courier New",monospace;
    }

    .row-help{ margin-top:6px; color:var(--muted); font-size:12px; display:flex; gap:10px; flex-wrap:wrap; }
    .badge{
        display:inline-flex; gap:6px; align-items:center;
        padding:4px 8px; border-radius:999px;
        border:1px solid var(--line);
        background:var(--soft2);
        color:#374151; font-size:12px;
    }
    .badge i{ font-style:normal; opacity:.85; }

    .btn{
        display:inline-flex; align-items:center; justify-content:center; gap:8px;
        height:44px; padding:0 14px;
        border-radius:12px;
        border:1px solid var(--line);
        background:#fff; color:var(--ink);
        font-weight:700;
        transition:.15s ease;
        cursor:pointer;
        user-select:none;
        text-decoration:none;
    }
    .btn:hover{ transform:translateY(-1px); box-shadow:var(--shadow2); }
    .btn:active{ transform:translateY(0); box-shadow:none; }

    .btn-primary{
        background:linear-gradient(180deg,var(--brand),var(--brand2));
        border-color:rgba(17,24,39,.9);
        color:#fff;
    }
    .btn-primary:hover{ filter:brightness(1.03); }

    .btn-ghost{ background:var(--soft2); }

    .btn-danger{
        border-color:rgba(220,38,38,.25);
        background:rgba(220,38,38,.06);
        color:var(--err);
    }
    .btn-danger:hover{
        border-color:rgba(220,38,38,.35);
        background:rgba(220,38,38,.09);
    }

    .btn-add{
        width:100%; height:44px;
        border:1px dashed #cbd5e1;
        border-radius:14px;
        background:linear-gradient(180deg,#ffffff,#fafafa);
        color:#475569;
        font-weight:800;
    }
    .btn-add:hover{ background:#f8fafc; }

    .btn:disabled,.btn[disabled]{ opacity:.6; cursor:not-allowed; transform:none!important; box-shadow:none!important; }

    .sticky{ position:sticky; top:16px; }

    .field{ display:flex; flex-direction:column; gap:7px; }
    .label{ font-size:13px; font-weight:800; color:#111827; }
    .hint{ font-size:12px; color:var(--muted); }

    .err-text{ font-size:12px; color:var(--err); margin-top:-2px; display:none; }
    .err-text.show{ display:block; }

    .info-panel{
        margin-top:10px;
        border:1px solid var(--line);
        background:var(--soft2);
        border-radius:14px;
        padding:10px 12px;
        font-size:12px;
        color:#374151;
        display:none;
    }
    .info-panel.show{ display:block; }
    .info-grid{ display:grid; gap:6px; }
    .info-grid b{ color:#111827; }

    .totals{
        margin-top:14px;
        border-top:1px solid var(--line);
        padding-top:14px;
        display:grid;
        gap:10px;
    }
    .totals .row{ display:flex; justify-content:space-between; align-items:center; color:#374151; font-size:13px; }
    .totals .row strong{ color:#111827; }

    .grand{ font-size:20px; font-weight:900; color:#111827; letter-spacing:-.02em; }

    #toastContainer{
        position:fixed; top:14px; right:14px;
        z-index:9999;
        display:grid; gap:10px;
    }
    .toast{
        width:min(360px, calc(100vw - 28px));
        border-radius:14px;
        border:1px solid var(--line);
        background:#fff;
        box-shadow:var(--shadow2);
        padding:12px;
        display:flex; gap:10px;
        align-items:flex-start;
    }
    .toast .icon{
        width:28px; height:28px;
        border-radius:10px;
        display:inline-flex; align-items:center; justify-content:center;
        font-weight:900; color:#fff;
        flex:0 0 auto;
    }
    .toast .body{ flex:1 1 auto; }
    .toast .body .t{ font-weight:900; color:#111827; font-size:13px; margin-bottom:2px; }
    .toast .body .d{ color:#4b5563; font-size:12px; line-height:1.25rem; }
    .toast .x{
        border:0; background:transparent; color:#6b7280;
        cursor:pointer; font-size:16px; line-height:1;
        padding:6px; margin:-6px -4px 0 0;
    }
    .toast.ok .icon{ background:var(--ok); }
    .toast.warn .icon{ background:var(--warn); }
    .toast.err .icon{ background:var(--err); }

    tr.row-invalid td{ background:#fff7f7!important; }
    .text-right{ text-align:right; }
</style>
@endpush

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div id="toastContainer"></div>

<div class="sale-page">
    <div class="sale-wrap">

        {{-- Header --}}
        <div class="sale-header">
            <a class="sale-back" href="{{ route('store-panel.sales.index') }}" title="Back">←</a>

            <div class="sale-title">
                <h1>New Sale</h1>
                <p>Create a sales invoice with smart defaults, unit support & live total.</p>
            </div>

            <div class="sale-actions">
                <div class="kbd-hint">
                    Shortcuts: <kbd>Ctrl</kbd> + <kbd>Enter</kbd> Save &nbsp;•&nbsp; <kbd>Enter</kbd> on Qty adds row
                </div>
            </div>
        </div>

        <form id="saleForm" autocomplete="off">
            <div class="sale-grid">

                {{-- Left: Items --}}
                <div class="card">
                    <div class="card-head">
                        <h3>Sale Items</h3>
                        <small class="mono" id="itemsMeta">0 item(s)</small>
                    </div>

                    <div class="card-body">
                        <div id="err_items" class="err-text" style="display:none; margin-bottom:10px;"></div>

                        <div class="table-wrap">
                            <table class="sale-table">
                                <thead>
                                    <tr>
                                        <th style="width:34%">Product</th>
                                        <th style="width:18%">Unit</th>
                                        <th style="width:14%">Unit Price</th>
                                        <th style="width:12%">Qty</th>
                                        <th style="width:12%" class="text-right">Total</th>
                                        <th style="width:10%"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTbody"></tbody>
                            </table>
                        </div>

                        <div style="margin-top:12px;">
                            <button type="button" id="btnAddItem" class="btn btn-add">＋ Add Item</button>
                        </div>

                        <div class="row-help">
                            <span class="badge"><i>💡</i> Select product → price auto-fills</span>
                            <span class="badge"><i>🧠</i> Duplicate item auto-merges qty</span>
                            <span class="badge"><i>🧾</i> Live total updates instantly</span>
                        </div>
                    </div>
                </div>

                {{-- Right: Details --}}
                <div class="card sticky">
                    <div class="card-head">
                        <h3>Sale Details</h3>
                        <small class="mono" id="draftState">Draft: On</small>
                    </div>

                    <div class="card-body" style="display:grid; gap:14px;">

                        <div class="field">
                            <div class="label">Customer</div>
                            <select name="customer_id" id="customerSelect" class="ctrl">
                                <option value="">Walk-in Customer</option>
                                @foreach ($customers as $c)
                                    <option value="{{ $c->id }}"
                                            data-phone="{{ e($c->phone) }}"
                                            data-email="{{ e($c->email) }}"
                                            data-address="{{ e($c->address) }}">
                                        {{ $c->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="err-text" data-err="customer_id"></div>

                            <div id="customerInfo" class="info-panel">
                                <div class="info-grid">
                                    <div><b>Phone:</b> <span data-ci="phone"></span></div>
                                    <div><b>Email:</b> <span data-ci="email"></span></div>
                                    <div><b>Address:</b> <span data-ci="address"></span></div>
                                </div>
                            </div>
                        </div>

                        <div class="field">
                            <div class="label">Date</div>
                            <input name="sale_date" type="date" value="{{ date('Y-m-d') }}" class="ctrl">
                            <div class="err-text" data-err="sale_date"></div>
                        </div>

                        <div class="field">
                            <div class="label">Payment Type</div>
                            <select name="payment_type" id="paymentType" class="ctrl">
                                <option value="cash" selected>Cash</option>
                                <option value="credit">Credit</option>
                            </select>
                            <div class="err-text" data-err="payment_type"></div>
                            <div class="hint">Credit requires selecting a customer.</div>
                        </div>

                        <div class="field">
                            <div class="label">Status</div>
                            <select name="status" class="ctrl">
                                <option value="confirmed" selected>Confirmed</option>
                            </select>
                            <div class="err-text" data-err="status"></div>
                        </div>

                        <div class="field">
                            <div class="label">Remark</div>
                            <input name="remark" type="text" placeholder="Optional remark..." class="ctrl">
                            <div class="err-text" data-err="remark"></div>
                        </div>

                        <div class="totals">
                            <div class="row">
                                <span>Items</span>
                                <strong class="mono" id="itemsCountText">0</strong>
                            </div>
                            <div class="row">
                                <span>Grand Total</span>
                                <span class="grand mono" id="grandTotalText">0.00</span>
                            </div>
                        </div>

                        <button id="btnSave" class="btn btn-primary" type="submit">
                            <span id="btnSaveText">Create Sale</span>
                        </button>

                        <button id="btnClearDraft" class="btn btn-ghost" type="button">
                            Clear Draft
                        </button>

                    </div>
                </div>

            </div>
        </form>

    </div>
</div>

<script id="productsJson" type="application/json">{{ Illuminate\Support\Js::from($products) }}</script>
<script id="unitsJson" type="application/json">{{ Illuminate\Support\Js::from($units) }}</script>
@endsection

@push('script')
<script>
(function () {
    // Requires jQuery
    $.ajaxSetup({
        headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") }
    });

    const products = JSON.parse(document.getElementById('productsJson').textContent || "[]");
    const units    = JSON.parse(document.getElementById('unitsJson').textContent || "[]");

    // ---- Config ----
    const AUTO_MERGE_DUPLICATE = true;
    const AUTO_SAVE_DRAFT      = true;
    const DRAFT_KEY            = "sale_create_draft_v2";

    const money2 = (n) => (Math.round((Number(n) || 0) * 100) / 100).toFixed(2);

    function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m]));
    }

    function toast(title, desc = "", type = "ok") {
        const $c = $("#toastContainer");
        const icon = type === "err" ? "!" : type === "warn" ? "⚠" : "✓";
        const $t = $(`
            <div class="toast ${type}">
                <div class="icon">${icon}</div>
                <div class="body">
                    <div class="t">${escapeHtml(title)}</div>
                    ${desc ? `<div class="d">${escapeHtml(desc)}</div>` : ``}
                </div>
                <button class="x" type="button">✕</button>
            </div>
        `);
        $t.find(".x").on("click", () => $t.remove());
        $c.append($t);
        setTimeout(() => $t.fadeOut(150, () => $t.remove()), 2800);
    }

    function clearErrors() {
        $("[data-err]").removeClass("show").text("");
        $("#err_items").hide().text("");
        $("#itemsTbody tr").removeClass("row-invalid");
        $("#customerSelect").removeClass("err");
    }

    function showErrors(errors) {
        clearErrors();
        if (errors?.items) $("#err_items").show().text(errors.items[0]);

        Object.keys(errors || {}).forEach(k => {
            const $el = $(`[data-err="${k}"]`);
            if ($el.length) $el.addClass("show").text(errors[k][0]);
        });
    }

    // ✅ FIX: no default selection; supports selectedId properly
    function productOptions(selectedId) {
        let html = `<option value="" ${!selectedId ? 'selected' : ''}>Select product</option>`;
        products.forEach(p => {
            const sku = p.sku ? ` (${escapeHtml(p.sku)})` : '';
            html += `<option value="${p.id}" ${String(p.id)===String(selectedId)?'selected':''}>${escapeHtml(p.name)}${sku}</option>`;
        });
        return html;
    }

    function unitOptions(selectedId, allowedUnitIds = null) {
        let html = `<option value="">Default</option>`;
        units.forEach(u => {
            if (u.status && u.status !== 'active') return;

            if (Array.isArray(allowedUnitIds) && allowedUnitIds.length) {
                if (!allowedUnitIds.map(String).includes(String(u.id))) return;
            }

            const label = u.short_name ? `${u.name} (${u.short_name})` : u.name;
            html += `<option value="${u.id}" ${String(u.id)===String(selectedId)?'selected':''}>${escapeHtml(label)}</option>`;
        });
        return html;
    }

    function getProduct(pid) {
        return products.find(x => String(x.id) === String(pid));
    }

    function getAllowedUnitsForProduct(pid) {
        const p = getProduct(pid);
        if (!p) return null;

        if (Array.isArray(p.unit_ids)) return p.unit_ids;
        if (Array.isArray(p.product_units)) return p.product_units.map(x => x.unit_id);

        return null;
    }

    // ✅ Add row: product empty by default, qty/price empty by default
    function addRow(item = null) {
        const pid = item?.product_id || "";
        const uid = item?.product_unit_id || "";

        const price = (item && item.unit_price != null) ? item.unit_price : "";
        const qty   = (item && item.qty != null) ? item.qty : "";

        const allowed = pid ? getAllowedUnitsForProduct(pid) : null;

        const $row = $(`
            <tr>
                <td>
                    <select class="ctrl ctrl-sm item-product">${productOptions(pid)}</select>
                </td>

                <td>
                    <select class="ctrl ctrl-sm item-unit-id">${unitOptions(uid, allowed)}</select>
                </td>

                <td>
                    <input type="number" step="0.01" placeholder="0.00"
                        class="ctrl ctrl-sm item-price mono" value="${escapeHtml(price)}">
                </td>

                <td>
                    <input type="number" step="0.001" min="0" placeholder="0"
                        class="ctrl ctrl-sm item-qty mono" value="${escapeHtml(qty)}">
                </td>

                <td class="text-right mono" style="font-weight:800;">
                    <span class="item-total">0.00</span>
                </td>

                <td style="text-align:center;">
                    <button type="button" class="btn btn-danger btn-remove" title="Remove" style="height:40px;">🗑</button>
                </td>
            </tr>
        `);

        // ✅ important: if loaded item has price, mark as manual so it won't change automatically
        if (item && item.unit_price != null && String(item.unit_price) !== "") {
            $row.find(".item-price").data("manual", true);
        }

        $("#itemsTbody").append($row);
        $row.find(".item-product").focus();
        recalc();
    }

    function validateRow($tr) {
        const pid      = $tr.find(".item-product").val();
        const priceVal = $tr.find(".item-price").val();
        const qtyVal   = $tr.find(".item-qty").val();

        const price = parseFloat(priceVal || 0);
        const qty   = parseFloat(qtyVal || 0);

        let ok = true;

        const $pid   = $tr.find(".item-product");
        const $price = $tr.find(".item-price");
        const $qty   = $tr.find(".item-qty");

        $pid.removeClass("err");
        $price.removeClass("err");
        $qty.removeClass("err");

        if (!pid) { ok = false; $pid.addClass("err"); }
        if (!(qty > 0)) { ok = false; $qty.addClass("err"); }
        if (!(price >= 0)) { ok = false; $price.addClass("err"); }

        $tr.toggleClass("row-invalid", !ok);
        return ok;
    }

    function findDuplicateRow(pid, uid, ignoreTr = null) {
        let found = null;
        $("#itemsTbody tr").each(function () {
            const $r = $(this);
            if (ignoreTr && $r.is(ignoreTr)) return;

            const rpid = $r.find(".item-product").val();
            const ruid = $r.find(".item-unit-id").val() || "";

            if (String(rpid) === String(pid) && String(ruid) === String(uid || "")) {
                found = $r;
                return false;
            }
        });
        return found;
    }

    function recalc() {
        let grand = 0;
        let count = 0;

        $("#itemsTbody tr").each(function () {
            const $tr = $(this);
            const pid = $tr.find(".item-product").val();

            if (!pid) {
                $tr.find(".item-total").text("0.00");
                return;
            }

            const price = parseFloat($tr.find(".item-price").val() || 0);
            const qty   = parseFloat($tr.find(".item-qty").val() || 0);

            const line = Math.round((price * qty) * 100) / 100;
            grand += line;
            count += 1;

            $tr.find(".item-total").text(money2(line));
        });

        $("#grandTotalText").text(money2(grand));
        $("#itemsCountText").text(String(count));
        $("#itemsMeta").text(`${count} item(s)`);

        if (AUTO_SAVE_DRAFT) saveDraft();
    }

    // ---- customer info panel ----
    function updateCustomerInfo() {
        const $opt = $("#customerSelect option:selected");
        const id = $("#customerSelect").val();

        if (!id) {
            $("#customerInfo").removeClass("show");
            return;
        }

        $("#customerInfo").addClass("show");
        $('[data-ci="phone"]').text($opt.data("phone") || "-");
        $('[data-ci="email"]').text($opt.data("email") || "-");
        $('[data-ci="address"]').text($opt.data("address") || "-");
    }
    $("#customerSelect").on("change", updateCustomerInfo);

    // ✅ FIX 1: mark manual price edits (prevents auto refill after delete/change)
    $(document).on("input", ".item-price", function () {
        $(this).data("manual", true);
    });

    // ---- row interactions ----
    $(document).on("input change", ".item-product,.item-unit-id,.item-price,.item-qty", function () {
        const $tr  = $(this).closest("tr");
        const pid  = $tr.find(".item-product").val();
        const uid  = $tr.find(".item-unit-id").val() || "";
        const $price = $tr.find(".item-price");

        // ✅ FIX 2: when product changes -> update unit list + update price ONLY if not manual
        if ($(this).hasClass("item-product")) {
            const p = getProduct(pid);
            const defaultUnitId = p?.product_unit_id ? String(p.product_unit_id) : "";
            const allowed = getAllowedUnitsForProduct(pid);

            const currentUnit = $tr.find(".item-unit-id").val() || "";
            const nextUnit = currentUnit ? String(currentUnit) : defaultUnitId;

            $tr.find(".item-unit-id").html(unitOptions(nextUnit, allowed));
            if (nextUnit) $tr.find(".item-unit-id").val(String(nextUnit));

            // ✅ update price on product change ONLY if user did not manually edit price
            if (!$price.data("manual")) {
                const d = (p?.sell_price ?? p?.price ?? 0);
                $price.val(Number(d) > 0 ? money2(d) : "");
            }
        }

        // ✅ (Optional) auto-fill price for first-time selection only when empty AND not manual
        if (pid && !$price.data("manual") && ($price.val() === "" || $price.val() === null)) {
            const p = getProduct(pid);
            const d = (p?.sell_price ?? p?.price ?? 0);
            $price.val(Number(d) > 0 ? money2(d) : "");
        }

        // Duplicate merge (same product + same unit)
        if (pid && AUTO_MERGE_DUPLICATE) {
            const dup = findDuplicateRow(pid, uid, $tr);
            if (dup) {
                const q1 = parseFloat(dup.find(".item-qty").val() || 0);
                const q2 = parseFloat($tr.find(".item-qty").val() || 0);
                dup.find(".item-qty").val(q1 + q2);
                $tr.remove();
                toast("Merged duplicate item", "Qty has been added automatically.", "warn");
            }
        }

        validateRow($tr);
        recalc();
    });

    // Enter on qty -> add row
    $(document).on("keydown", ".item-qty", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            addRow();
        }
    });

    $(document).on("click", ".btn-remove", function () {
        $(this).closest("tr").remove();
        if ($("#itemsTbody tr").length === 0) addRow();
        recalc();
    });

    $("#btnAddItem").on("click", () => addRow());

    // Credit requires customer
    $("#paymentType").on("change", function () {
        if ($(this).val() === "credit" && !$("#customerSelect").val()) {
            toast("Customer required", "Please select a customer for credit sale.", "err");
            $("#customerSelect").addClass("err").focus();
        }
    });

    // ---- draft ----
    function collectPayload() {
        const items = [];
        $("#itemsTbody tr").each(function () {
            const $tr = $(this);
            const product_id = $tr.find(".item-product").val();
            if (!product_id) return;

            items.push({
                product_id: product_id,
                product_unit_id: $tr.find(".item-unit-id").val(),
                unit_price: $tr.find(".item-price").val(),
                qty: $tr.find(".item-qty").val()
            });
        });

        return {
            customer_id: $('[name="customer_id"]').val(),
            sale_date: $('[name="sale_date"]').val(),
            payment_type: $('[name="payment_type"]').val(),
            status: $('[name="status"]').val(),
            remark: $('[name="remark"]').val(),
            items
        };
    }

    function saveDraft() {
        try {
            const payload = collectPayload();
            localStorage.setItem(DRAFT_KEY, JSON.stringify(payload));
        } catch (e) {}
    }

    function restoreDraft() {
        if (!AUTO_SAVE_DRAFT) return;

        try {
            const raw = localStorage.getItem(DRAFT_KEY);
            if (!raw) return;

            const data = JSON.parse(raw);

            if (data.customer_id) $('[name="customer_id"]').val(data.customer_id);
            if (data.sale_date) $('[name="sale_date"]').val(data.sale_date);
            if (data.payment_type) $('[name="payment_type"]').val(data.payment_type);
            if (data.status) $('[name="status"]').val(data.status);
            if (data.remark) $('[name="remark"]').val(data.remark);

            updateCustomerInfo();

            $("#itemsTbody").empty();
            if (Array.isArray(data.items) && data.items.length) {
                data.items.forEach(it => addRow(it));
            } else {
                addRow();
            }

            $("#draftState").text("Draft: Restored");
            recalc();
        } catch (e) {
            addRow();
        }
    }

    function clearDraft() {
        try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
        $("#draftState").text("Draft: Cleared");
    }

    $("#btnClearDraft").on("click", function () {
        clearDraft();
        $("#itemsTbody").empty();
        $('[name="customer_id"]').val("");
        updateCustomerInfo();
        $('[name="payment_type"]').val("cash");
        $('[name="status"]').val("confirmed");
        $('[name="remark"]').val("");
        addRow();
        recalc();
        toast("Draft cleared", "Form reset successfully.", "ok");
    });

    // ---- submit ----
    let submitting = false;

    $("#saleForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors();

        if (submitting) return;

        const payload = collectPayload();

        if (!payload.items.length) {
            $("#err_items").show().text("Please add at least 1 item.");
            toast("No items", "Please add at least one sale item.", "err");
            return;
        }

        let allOk = true;
        $("#itemsTbody tr").each(function () {
            const ok = validateRow($(this));
            if (!ok) allOk = false;
        });

        if (!allOk) {
            toast("Fix highlighted rows", "Some items are missing product/qty/price.", "err");
            return;
        }

        if (payload.payment_type === "credit" && !payload.customer_id) {
            showErrors({ customer_id: ["Customer is required for credit sales."] });
            toast("Customer required", "Select customer for credit sale.", "err");
            $("#customerSelect").addClass("err").focus();
            return;
        }

        submitting = true;
        $("#btnSave").prop("disabled", true);
        $("#btnSaveText").text("Saving...");

        $.ajax({
            url: "{{ route('store-panel.sales.store') }}",
            method: "POST",
            data: payload
        })
        .done(res => {
            if (!res?.ok) {
                toast("Failed", res?.message || "Something went wrong.", "err");
                return;
            }

            toast("Sale created", res.message || "Invoice saved successfully.", "ok");
            clearDraft();

            if (res.print_url) window.open(res.print_url, "_blank");
            window.location.href = res.redirect || "{{ route('store-panel.sales.index') }}";
        })
        .fail(xhr => {
            if (xhr.status === 422) {
                showErrors(xhr.responseJSON.errors);
                toast("Validation error", "Please correct the highlighted fields.", "err");
            } else {
                toast("Request failed", "Server error or network issue.", "err");
            }
        })
        .always(() => {
            submitting = false;
            $("#btnSave").prop("disabled", false);
            $("#btnSaveText").text("Create Sale");
        });
    });

    // Ctrl + Enter to submit
    $(document).on("keydown", function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === "Enter") {
            e.preventDefault();
            $("#saleForm").trigger("submit");
        }
    });

    // ---- init ----
    restoreDraft();
    if ($("#itemsTbody tr").length === 0) addRow();
    recalc();

})();
</script>
@endpush
