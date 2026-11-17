@extends('store-panel::layouts.app')

@push('style')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
    <style>
        .ts-wrapper.item-product { width: 100%; }
        .ts-wrapper.item-product .ts-control {
            min-height: 40px;
            border: 2px solid #e5e7eb;
            border-radius: 0;
            box-shadow: none;
            padding: 7px 10px;
        }
        .ts-wrapper.item-product.focus .ts-control { border-color: #111827; }
        .ts-dropdown { z-index: 80; }
    </style>
@endpush

@section('content')

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex items-center gap-4">
                <a href="{{ route('store-panel.purchases.index') }}"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50 transition-colors">←</a>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-gray-900">New Purchase Order</h1>
                    <p class="text-gray-500">Create a purchase order and track stock with units.</p>
                </div>
            </div>

            <form id="purchaseForm">
                <div class="grid gap-6 lg:grid-cols-3">

                    {{-- Left: Items --}}
                    <div class="lg:col-span-2 space-y-6">
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200 flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-bold">Order Items</h3>
                                    <p class="text-sm text-gray-500">Select product, unit, quantity and unit cost.</p>
                                    <p class="text-sm text-red-600 hidden mt-2" id="err_items"></p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button" id="btnAddItem"
                                        class="h-10 px-4 border-2 border-dashed border-gray-300 text-gray-700 hover:bg-gray-50 font-medium">
                                        + Add Row
                                    </button>

                                    <button type="button" id="btnClear"
                                        class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 font-medium">
                                        Clear
                                    </button>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="border-2 border-gray-200 overflow-x-auto">
                                    <table class="w-full text-sm text-left">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-3 w-[44px]">#</th>
                                                <th class="px-4 py-3 w-[36%]">Product</th>
                                                <th class="px-4 py-3 w-[18%]">Unit</th>
                                                <th class="px-4 py-3 w-[14%] text-right">Unit Cost</th>
                                                <th class="px-4 py-3 w-[14%] text-right">Qty</th>
                                                <th class="px-4 py-3 w-[14%] text-right">Line Total</th>
                                                <th class="px-4 py-3 w-[2%]"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="itemsTbody" class="divide-y divide-gray-200"></tbody>
                                    </table>
                                </div>

                                <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div class="text-sm text-gray-500">
                                        Tip: selecting a product will auto-fill default unit & buy price.
                                        Press <b>Enter</b> on Qty to add next row.
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        Rows: <span class="font-mono font-bold" id="rowCountText">0</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Details --}}
                    <div class="space-y-6">
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Order Details</h3>
                                <p class="text-sm text-gray-500">Supplier, date, status and notes.</p>
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Supplier</label>
                                    <select name="supplier_id"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <option value="" disabled selected>Select supplier</option>
                                        @foreach ($suppliers as $s)
                                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="supplier_id"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Warehouse</label>
                                    <select name="warehouse_id"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <option value="">Select warehouse</option>
                                        @foreach ($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="warehouse_id"></p>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Date</label>
                                        <input name="purchase_date" type="date" value="{{ date('Y-m-d') }}"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <p class="text-sm text-red-600 hidden" data-err="purchase_date"></p>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Status</label>
                                        <select name="status"
                                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                            @if (!empty($grnEnabled))
                                                <option value="ordered">Ordered — stock after GRN</option>
                                            @else
                                                <option value="received">Received</option>
                                            @endif
                                        </select>
                                        @if (!empty($grnEnabled))
                                            <p class="text-xs text-gray-500">Stock is added only after the GRN is completed.</p>
                                        @endif
                                        <p class="text-sm text-red-600 hidden" data-err="status"></p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Notes</label>
                                    <textarea name="notes" placeholder="Delivery instructions..."
                                        class="w-full min-h-[90px] border-2 border-gray-200 p-3 focus:outline-none focus:border-gray-900 resize-none"></textarea>
                                    <p class="text-sm text-red-600 hidden" data-err="notes"></p>
                                </div>

                                <div class="pt-4 border-t-2 border-gray-200 space-y-3">
                                    <div class="flex justify-between items-center text-sm text-gray-600">
                                        <span>Total Items</span>
                                        <span class="font-mono font-bold" id="totalItemsText">0</span>
                                    </div>
                                    <div class="flex justify-between items-center text-xl font-bold text-gray-900">
                                        <span>Grand Total</span>
                                        <span class="font-mono" id="grandTotalText">0.00</span>
                                    </div>
                                </div>

                                <div class="text-xs text-gray-500">
                                    Save button stays at the bottom bar (always visible).
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Sticky Save Bar --}}
                <div class="sticky bottom-0 left-0 right-0 z-40 mt-6">
                    <div class="mx-auto">
                        <div class="border-2 border-gray-200 bg-white p-3 flex items-center justify-between gap-3">
                            <div class="text-sm text-gray-600">
                                Rows: <span class="font-mono font-bold" id="stickyRows">0</span>
                                <span class="mx-2 text-gray-300">|</span>
                                Items: <span class="font-mono font-bold" id="stickyItems">0</span>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="text-sm text-gray-600">Grand Total</div>
                                <div class="font-mono font-bold text-lg" id="stickyGrand">0.00</div>

                                <button id="btnSave" type="submit"
                                    class="h-10 px-6 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                                    Save Purchase
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </form>

        </div>
    </div>

@endsection

@push('script')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
(function() {
    $.ajaxSetup({
        headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") }
    });

    const products = {{ Illuminate\Support\Js::from($products ?? []) }};
    const units    = {{ Illuminate\Support\Js::from($units ?? []) }};

    const money2 = (n) => (Math.round((Number(n) || 0) * 100) / 100).toFixed(2);

    function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({
            '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
        }[m]));
    }

    function toast(msg, type = "success") {
        const $c = $("#toastContainer");
        const base = "px-4 py-3 border-2 text-sm bg-white shadow";
        const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
        const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${escapeHtml(msg)}</div>
            <button class="text-gray-500 hover:text-gray-900">✕</button>
        </div>`);
        $t.find("button").on("click", () => $t.remove());
        $c.append($t);
        setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
    }

    function clearErrors() {
        $("[data-err]").addClass("hidden").text("");
        $("#err_items").addClass("hidden").text("");
        $("#itemsTbody [data-ierr]").addClass("hidden").text("");
    }

    function showErrors(errors) {
        clearErrors();

        if (errors?.items) $("#err_items").removeClass("hidden").text(errors.items[0]);

        Object.keys(errors || {}).forEach(k => {
            $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
        });

        Object.keys(errors || {}).forEach(k => {
            if (!k.startsWith('items.')) return;
            const m = k.match(/^items\.(\d+)\.(.+)$/);
            if (!m) return;
            const idx = parseInt(m[1], 10);
            const field = m[2];
            const $tr = $("#itemsTbody tr").eq(idx);
            $tr.find(`[data-ierr="${field}"]`).removeClass("hidden").text(errors[k][0]);
        });
    }

    function findProduct(pid) {
        return products.find(x => String(x.id) === String(pid));
    }

    function unitOptions(selectedId) {
        let html = `<option value="" disabled ${!selectedId ? 'selected' : ''}>Select unit</option>`;
        units.forEach(u => {
            const label = u.short_name ? `${u.name} (${u.short_name})` : u.name;
            html += `<option value="${u.id}" ${String(u.id)===String(selectedId)?'selected':''}>${escapeHtml(label)}</option>`;
        });
        return html;
    }

    function productOptions(selectedId) {
        let html = `<option value="" ${!selectedId ? 'selected' : ''}>Search and select product</option>`;
        products.forEach(p => {
            const identifiers = [p.sku, p.product_code, p.barcode]
                .filter(Boolean)
                .map(String)
                .join(' | ');
            const label = identifiers ? `${p.name} — ${identifiers}` : p.name;
            html += `<option value="${p.id}" ${String(p.id)===String(selectedId)?'selected':''}>${escapeHtml(label)}</option>`;
        });
        return html;
    }

    function initProductSearch($select) {
        const element = $select?.get?.(0);
        if (!element || typeof TomSelect === 'undefined' || element.tomselect) return null;

        return new TomSelect(element, {
            create: false,
            allowEmptyOption: true,
            maxOptions: 500,
            placeholder: 'Search name, SKU, code or barcode',
            searchField: ['text'],
            sortField: [{ field: 'text', direction: 'asc' }],
        });
    }

    function unitBadgeText(unitId) {
        const u = units.find(x => String(x.id) === String(unitId));
        if (!u) return "—";
        return u.short_name ? u.short_name : u.name;
    }

    function renumberRows() {
        $("#itemsTbody tr").each(function(i) {
            $(this).find(".row-no").text(String(i + 1));
        });
        const rows = $("#itemsTbody tr").length;
        $("#rowCountText, #stickyRows").text(String(rows));
    }

    // ✅ Helper: set auto unit + auto cost (only if not manual)
    function applyProductDefaults($tr, pid) {
        const p = findProduct(pid);

        // sku line
        $tr.find(".item-sku").text(p?.sku ? `SKU: ${p.sku}` : "");

        // default unit
        const defaultUnitId = p?.product_unit_id || p?.unit?.id || "";
        if (defaultUnitId) {
            $tr.find(".item-unit_id").val(String(defaultUnitId));
            $tr.find(".item-unit-badge").text(unitBadgeText(defaultUnitId) || "—");
        }

        // ✅ price logic:
        // - if user manually edited cost => do not override
        // - else override on product change
        const $cost = $tr.find(".item-unit_cost");
        const manual = $cost.data("manual") === true;

        if (!manual) {
            const buy = (p?.buy_price ?? p?.purchase_price ?? p?.cost_price ?? null);
            $cost.val(buy != null && buy !== "" ? money2(buy) : "");
        }

        // qty default
        const $qty = $tr.find(".item-qty");
        const qv = parseFloat($qty.val());
        if (!qv || qv <= 0) $qty.val("1");
    }

    function addRow(item = null, focus = true) {
        const pid    = item?.product_id || "";
        const unitId = item?.unit_id || "";
        const cost   = (item && item.unit_cost != null) ? item.unit_cost : "";
        const qty    = (item && item.qty != null) ? item.qty : "";

        const row = $(`
            <tr>
                <td class="px-4 py-3 text-gray-500 font-mono text-xs align-top">
                    <span class="row-no">1</span>
                </td>

                <td class="px-4 py-3">
                    <select class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-product">
                        ${productOptions(pid)}
                    </select>
                    <p class="text-xs text-red-600 hidden mt-1" data-ierr="product_id"></p>
                    <div class="text-xs text-gray-500 font-mono mt-1 item-sku"></div>
                </td>

                <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                        <select class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-unit_id">
                            ${unitOptions(unitId)}
                        </select>
                        <span class="px-2 py-1 border border-gray-200 bg-gray-50 text-xs font-mono item-unit-badge">—</span>
                    </div>
                    <p class="text-xs text-red-600 hidden mt-1" data-ierr="unit_id"></p>
                </td>

                <td class="px-4 py-3">
                    <input type="number" step="0.01" placeholder="0.00"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-unit_cost text-right font-mono"
                        value="${escapeHtml(cost)}">
                    <p class="text-xs text-red-600 hidden mt-1" data-ierr="unit_cost"></p>
                    <div class="text-[11px] text-gray-400 mt-1 select-none">

                    </div>
                </td>

                <td class="px-4 py-3">
                    <input type="number" step="0.001" min="0"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-qty text-right font-mono"
                        value="${escapeHtml(qty)}">
                    <p class="text-xs text-red-600 hidden mt-1" data-ierr="qty"></p>
                </td>

                <td class="px-4 py-3 text-right font-mono font-bold item-total">0.00</td>

                <td class="px-4 py-3 text-center">
                    <button type="button" class="text-red-600 hover:bg-red-50 p-2 rounded btn-remove" title="Remove">🗑</button>
                </td>
            </tr>
        `);

        $("#itemsTbody").append(row);
        const productSearch = initProductSearch(row.find('.item-product'));

        // mark manual if item has cost (draft/load)
        if (item && item.unit_cost != null && String(item.unit_cost) !== "") {
            row.find(".item-unit_cost").data("manual", true);
        }

        // hydrate unit badge
        if (unitId) row.find(".item-unit-badge").text(unitBadgeText(unitId) || "—");

        // apply defaults if product set and not manual override
        if (pid) applyProductDefaults(row, pid);

        renumberRows();
        recalc();

        if (focus) {
            if (productSearch) productSearch.focus();
            else row.find(".item-product").trigger('focus');
        }
    }

    function recalc() {
        let grand = 0;
        let count = 0;

        $("#itemsTbody tr").each(function() {
            const $tr = $(this);
            const pid = $tr.find(".item-product").val();

            const unit = parseFloat($tr.find(".item-unit_cost").val() || 0);
            const qty  = parseFloat($tr.find(".item-qty").val() || 0);

            if (pid) count++;

            const line = Math.round((unit * qty) * 100) / 100;
            grand += line;
            $tr.find(".item-total").text(line.toFixed(2));
        });

        $("#grandTotalText, #stickyGrand").text(grand.toFixed(2));
        $("#totalItemsText, #stickyItems").text(String(count));

        renumberRows();
    }

    // initial row
    addRow(null, true);

    // add/clear/remove
    $("#btnAddItem").on("click", () => addRow());
    $("#btnClear").on("click", function() {
        $("#itemsTbody .item-product").each(function() {
            if (this.tomselect) this.tomselect.destroy();
        });
        $("#itemsTbody").html("");
        addRow(null, true);
        toast("Items cleared");
        recalc();
    });

    $(document).on("click", ".btn-remove", function() {
        const $row = $(this).closest("tr");
        const select = $row.find('.item-product').get(0);
        if (select?.tomselect) select.tomselect.destroy();
        $row.remove();
        if ($("#itemsTbody tr").length === 0) addRow(null, true);
        recalc();
    });

    // ✅ Manual tracking: user edited cost => do not auto change later
    $(document).on("input", ".item-unit_cost", function() {
        $(this).data("manual", true);
    });

    // ✅ Optional: double click cost to reset auto price for selected product
    $(document).on("dblclick", ".item-unit_cost", function() {
        const $tr = $(this).closest("tr");
        const pid = $tr.find(".item-product").val();
        $(this).data("manual", false);
        if (pid) applyProductDefaults($tr, pid);
        recalc();
        toast("Auto price restored");
    });

    // ✅ Product change: ALWAYS update price (only if not manual)
    $(document).on("change", ".item-product", function() {
        const $tr = $(this).closest("tr");
        const pid = $tr.find(".item-product").val();

        // if product changed, we should re-apply defaults
        applyProductDefaults($tr, pid);

        recalc();
    });

    $(document).on("change", ".item-unit_id", function() {
        const $tr = $(this).closest("tr");
        const uid = $tr.find(".item-unit_id").val();
        $tr.find(".item-unit-badge").text(unitBadgeText(uid) || "—");
        recalc();
    });

    $(document).on("input", ".item-qty", function() {
        recalc();
    });

    // ENTER on qty => add next row
    $(document).on("keydown", ".item-qty", function(e) {
        if (e.key !== "Enter") return;
        e.preventDefault();

        const $tr = $(this).closest("tr");
        const $next = $tr.next("tr");
        if ($next.length) {
            const select = $next.find('.item-product').get(0);
            if (select?.tomselect) select.tomselect.focus();
            else $next.find(".item-product").trigger('focus');
        } else {
            addRow(null, true);
        }
    });

    function collectPayload() {
        const items = [];
        $("#itemsTbody tr").each(function() {
            const $tr = $(this);
            const product_id = $tr.find(".item-product").val();
            const unit_id    = $tr.find(".item-unit_id").val();
            const unit_cost  = $tr.find(".item-unit_cost").val();
            const qty        = $tr.find(".item-qty").val();

            if (product_id) {
                items.push({ product_id, unit_id, unit_cost, qty });
            }
        });

        return {
            supplier_id: $('[name="supplier_id"]').val(),
            warehouse_id: $('[name="warehouse_id"]').val(),
            purchase_date: $('[name="purchase_date"]').val(),
            status: $('[name="status"]').val(),
            notes: $('[name="notes"]').val(),
            items
        };
    }

    $("#purchaseForm").on("submit", function(e) {
        e.preventDefault();
        clearErrors();

        const payload = collectPayload();
        if (!payload.items.length) {
            $("#err_items").removeClass("hidden").text("Please add at least 1 item.");
            toast("Please add at least 1 item", "error");
            return;
        }

        $("#btnSave").prop("disabled", true).addClass("opacity-60");

        $.ajax({
            url: "{{ route('store-panel.purchases.store') }}",
            method: "POST",
            data: payload
        })
        .done(res => {
            if (!res.ok) return toast("Something went wrong", "error");
            toast(res.message || "Saved");

            if (res.print_url) window.open(res.print_url, "_blank");
            window.location.href = res.grn_url || res.redirect || "{{ route('store-panel.purchases.index') }}";
        })
        .fail(xhr => {
            if (xhr.status === 422) {
                showErrors(xhr.responseJSON.errors);
                toast("Please fix the errors", "error");
            } else {
                toast("Request failed", "error");
            }
        })
        .always(() => {
            $("#btnSave").prop("disabled", false).removeClass("opacity-60");
        });
    });

})();
</script>
@endpush
