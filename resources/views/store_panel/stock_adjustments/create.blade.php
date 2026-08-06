@extends('store-panel::layouts.app')

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="p-4 lg:p-8">
        <div class="mx-auto space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">New Stock Adjustment</h1>
                    <p class="text-gray-500">Add IN/OUT lines for wastage, return, bonus received, damage, consumption,
                        conversion.</p>
                </div>
                <a href="{{ route('store-panel.stock_adjustments.index') }}"
                    class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 inline-flex items-center">← Back</a>
            </div>

            <form id="adjForm" class="bg-white border-2 border-gray-200">
                <div class="p-6 border-b border-gray-200 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <div class="text-sm font-bold mb-1">Date</div>
                        <input name="adjustment_date" type="date" value="{{ date('Y-m-d') }}"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <div class="text-xs text-red-600 mt-1 hidden" data-err="adjustment_date"></div>
                    </div>

                    <div>
                        <div class="text-sm font-bold mb-1">Type</div>
                        <select name="type" id="adjType"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            @foreach (['Expired / Wastage', 'Return', 'Bonus Items Received', 'Damage / Broken', 'Production Consumption', 'Unit Conversion'] as $t)
                                <option value="{{ $t }}">{{ $t }}</option>
                            @endforeach
                        </select>
                        <div class="text-xs text-red-600 mt-1 hidden" data-err="type"></div>
                    </div>

                    <div class="md:col-span-2">
                        <div class="text-sm font-bold mb-1">Note</div>
                        <input name="note" type="text" placeholder="Optional note..."
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <div class="text-xs text-red-600 mt-1 hidden" data-err="note"></div>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    {{-- Add bar --}}
                    <div class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                        <div class="md:col-span-2 relative">
                            <div class="text-sm font-bold mb-1">Product</div>
                            <input id="productSearch" type="text" placeholder="Search name / SKU / barcode"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            <div id="suggestBox"
                                class="absolute left-0 right-0 mt-1 bg-white border-2 border-gray-200 shadow hidden max-h-72 overflow-auto z-50">
                            </div>
                            <div class="text-xs text-red-600 mt-1 hidden" id="err_search"></div>
                        </div>

                        <div>
                            <div class="text-sm font-bold mb-1">Unit</div>
                            <select id="addUnit"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="">Default</option>
                            </select>
                        </div>

                        <div>
                            <div class="text-sm font-bold mb-1">Direction</div>
                            <select id="addDir"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="out">OUT</option>
                                <option value="in">IN</option>
                            </select>
                        </div>

                        <div>
                            <div class="text-sm font-bold mb-1">Qty</div>
                            <input id="addQty" type="number" step="0.000001" min="0.000001"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                placeholder="1">
                        </div>

                        <div>
                            <div class="text-sm font-bold mb-1">Amount</div>
                            <input id="addAmount" type="number" step="0.01" min="0"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                placeholder="0.00">
                        </div>

                        <div>
                            <button type="button" id="btnAdd"
                                class="w-full h-10 bg-green-900 text-white hover:bg-gray-800">+ Add</button>
                        </div>
                    </div>

                    <div class="text-xs text-red-600 hidden" id="err_items"></div>

                    {{-- Table --}}
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold w-[42%]">Product</th>
                                    <th class="px-4 py-3 text-left font-bold w-[16%]">Unit</th>
                                    <th class="px-4 py-3 text-left font-bold w-[10%]">Dir</th>
                                    <th class="px-4 py-3 text-left font-bold w-[12%]">Qty</th>
                                    <th class="px-4 py-3 text-left font-bold w-[10%]">Amount</th>
                                    <th class="px-4 py-3 text-right font-bold w-[10%]">Total</th>
                                    <th class="px-4 py-3 text-right font-bold w-[4%]"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsTbody" class="divide-y divide-gray-200"></tbody>
                        </table>
                    </div>

                    <div class="flex justify-between items-center">
                        <div class="text-sm text-gray-600" id="itemsMeta">0 item(s)</div>
                        <div class="text-lg font-bold">Grand: <span class="font-mono" id="grandText">0.00</span></div>
                    </div>

                    <button id="btnSave" type="submit" class="h-10 px-4 bg-green-900 text-white hover:bg-gray-800">
                        Create Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script id="productsJson" type="application/json">{{ Illuminate\Support\Js::from($products) }}</script>
    <script id="unitsJson" type="application/json">{{ Illuminate\Support\Js::from($units) }}</script>
@endsection

@push('script')
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            const products = JSON.parse(document.getElementById('productsJson').textContent || "[]");
            const units = JSON.parse(document.getElementById('unitsJson').textContent || "[]");

            const money2 = n => (Math.round((Number(n) || 0) * 100) / 100).toFixed(2);

            function escapeHtml(s) {
                return String(s || '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                } [m]));
            }

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${escapeHtml(msg)}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
                $("#err_items").addClass("hidden").text("");
                $("#err_search").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    const $el = $(`[data-err="${k}"]`);
                    if ($el.length) $el.removeClass("hidden").text(errors[k][0]);
                });
                if (errors?.items) $("#err_items").removeClass("hidden").text(errors.items[0]);
            }

            function getProduct(pid) {
                return products.find(p => String(p.id) === String(pid));
            }

            function unitOptions(selectedId) {
                let html = `<option value="">Default</option>`;
                units.forEach(u => {
                    if (u.status && u.status !== 'active') return;
                    const label = u.short_name ? `${u.name} (${u.short_name})` : u.name;
                    html +=
                        `<option value="${u.id}" ${String(u.id)===String(selectedId)?'selected':''}>${escapeHtml(label)}</option>`;
                });
                return html;
            }

            // ---------- Suggest ----------
            const $search = $("#productSearch");
            const $suggest = $("#suggestBox");
            let selectedProductId = null;

            function filterProducts(q) {
                q = String(q || "").trim().toLowerCase();
                if (!q) return [];
                return products.filter(p => {
                    const name = String(p.name || "").toLowerCase();
                    const sku = String(p.sku || "").toLowerCase();
                    const barcode = String(p.barcode || "").toLowerCase();
                    return name.includes(q) || sku.includes(q) || barcode.includes(q);
                });
            }

            function renderSuggest(list) {
                if (!list.length) {
                    $suggest.addClass("hidden").html("");
                    return;
                }
                const html = list.slice(0, 12).map(p => `
            <div class="px-3 py-2 border-b border-gray-200 hover:bg-gray-50 cursor-pointer" data-pid="${p.id}">
                <div class="font-bold text-gray-900">${escapeHtml(p.name)}</div>
                <div class="text-xs text-gray-500 font-mono">${escapeHtml(p.sku||"")}</div>
            </div>
        `).join("");
                $suggest.html(html).removeClass("hidden");
            }

            $search.on("input", function() {
                selectedProductId = null;
                $("#addUnit").html(`<option value="">Default</option>`);
                renderSuggest(filterProducts($(this).val()));
            });

            $(document).on("mousedown", "#suggestBox [data-pid]", function(e) {
                e.preventDefault();
                const pid = $(this).data("pid");
                const p = getProduct(pid);
                if (!p) return;
                selectedProductId = String(pid);
                $search.val(p.name + (p.sku ? ` (${p.sku})` : ""));
                $("#addUnit").html(unitOptions(p.product_unit_id || ""));
                $suggest.addClass("hidden").html("");
                $("#addQty").val($("#addQty").val() || "1").focus().select();
            });

            $(document).on("click", function(e) {
                if ($(e.target).closest("#suggestBox, #productSearch").length === 0) {
                    $suggest.addClass("hidden").html("");
                }
            });

            // ---------- Table ----------
            function addRow({
                product_id,
                product_unit_id = "",
                direction = "out",
                qty = "",
                amount = ""
            }) {
                const p = getProduct(product_id);
                if (!p) return;
                const qtyVal = qty !== "" ? qty : 1;
                const amountVal = amount !== "" ? amount : 0;

                const $tr = $(`
            <tr>
                <td class="px-4 py-3">
                    <div class="font-bold text-gray-900">${escapeHtml(p.name)}</div>
                    <div class="text-xs text-gray-500 font-mono">${escapeHtml(p.sku||"")}</div>
                    <input type="hidden" class="item-product" value="${escapeHtml(product_id)}">
                </td>
                <td class="px-4 py-3">
                    <select class="item-unit w-full h-9 border-2 border-gray-200 px-2">${unitOptions(product_unit_id || (p.product_unit_id||""))}</select>
                </td>
                <td class="px-4 py-3">
                    <select class="item-dir w-full h-9 border-2 border-gray-200 px-2">
                        <option value="out" ${direction==="out"?"selected":""}>OUT</option>
                        <option value="in"  ${direction==="in"?"selected":""}>IN</option>
                    </select>
                </td>
                <td class="px-4 py-3">
                    <input class="item-qty w-full h-9 border-2 border-gray-200 px-2 font-mono" type="number" step="0.000001" min="0.000001" value="${escapeHtml(qtyVal)}">
                </td>
                <td class="px-4 py-3">
                    <input class="item-amount w-full h-9 border-2 border-gray-200 px-2 font-mono" type="number" step="0.01" min="0" value="${escapeHtml(money2(amountVal))}">
                </td>
                <td class="px-4 py-3 text-right font-mono font-bold">
                    <span class="item-total">0.00</span>
                </td>
                <td class="px-4 py-3 text-right">
                    <button type="button" class="btn-remove text-red-600 hover:bg-red-50 px-2 py-1">✕</button>
                </td>
            </tr>
        `);

                $("#itemsTbody").append($tr);
                recalc();
            }

            function tryAdd() {
                if (!selectedProductId) {
                    $("#err_search").removeClass("hidden").text("Select a product from suggestion.");
                    toast("Select product from list", "error");
                    return;
                }
                $("#err_search").addClass("hidden").text("");

                addRow({
                    product_id: selectedProductId,
                    product_unit_id: $("#addUnit").val(),
                    direction: $("#addDir").val(),
                    qty: $("#addQty").val(),
                    amount: $("#addAmount").val(),
                });

                selectedProductId = null;
                $search.val("").focus();
                $("#addUnit").html(`<option value="">Default</option>`);
                $("#addQty").val("");
                $("#addAmount").val("");
                recalc();
            }

            $("#btnAdd").on("click", tryAdd);
            $("#addQty, #addAmount").on("keydown", function(e) {
                if (e.key === "Enter") {
                    e.preventDefault();
                    tryAdd();
                }
            });

            $(document).on("click", ".btn-remove", function() {
                $(this).closest("tr").remove();
                recalc();
            });

            $(document).on("input change", ".item-qty,.item-amount,.item-dir,.item-unit", recalc);

            function recalc() {
                let total = 0,
                    count = 0;
                $("#itemsTbody tr").each(function() {
                    const $tr = $(this);
                    const qty = parseFloat($tr.find(".item-qty").val() || 0) || 0;
                    const amt = parseFloat($tr.find(".item-amount").val() || 0) || 0;
                    const line = Math.round((qty * amt) * 100) / 100;
                    total += line;
                    count++;
                    $tr.find(".item-total").text(money2(line));
                });
                $("#itemsMeta").text(`${count} item(s)`);
                $("#grandText").text(money2(total));
            }

            function collectPayload() {
                const items = [];
                $("#itemsTbody tr").each(function() {
                    const $tr = $(this);
                    items.push({
                        product_id: $tr.find(".item-product").val(),
                        product_unit_id: $tr.find(".item-unit").val(),
                        direction: $tr.find(".item-dir").val(),
                        qty: $tr.find(".item-qty").val(),
                        amount: $tr.find(".item-amount").val(),
                    });
                });
                return {
                    adjustment_date: $('[name="adjustment_date"]').val(),
                    type: $('[name="type"]').val(),
                    note: $('[name="note"]').val(),
                    items
                };
            }

            let submitting = false;

            $("#adjForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const payload = collectPayload();
                if (!payload.items.length) {
                    $("#err_items").removeClass("hidden").text("Please add at least 1 item.");
                    toast("No items", "error");
                    return;
                }

                if (submitting) return;
                submitting = true;
                $("#btnSave").prop("disabled", true).text("Saving...");

                $.ajax({
                    url: "{{ route('store-panel.stock_adjustments.store') }}",
                    method: "POST",
                    data: payload
                }).done(res => {
                    if (!res?.ok) {
                        toast(res?.message || "Failed", "error");
                        return;
                    }
                    toast(res.message || "Saved");
                    window.location.href = res.redirect || "{{ route('store-panel.stock_adjustments.index') }}";
                }).fail(xhr => {
                    if (xhr.status === 422) {
                        showErrors(xhr.responseJSON.errors || {});
                        toast("Validation error", "error");
                    } else {
                        toast("Server error", "error");
                    }
                }).always(() => {
                    submitting = false;
                    $("#btnSave").prop("disabled", false).text("Create Adjustment");
                });
            });

            // type-based direction default (nice UX)
            $("#adjType").on("change", function() {
                const t = $(this).val();
                const outTypes = ['Expired / Wastage', 'Damage / Broken', 'Production Consumption'];
                $("#addDir").val(outTypes.includes(t) ? 'out' : 'in');
            }).trigger("change");

            recalc();
            setTimeout(() => $search.focus().select(), 50);
        })();
    </script>
@endpush
