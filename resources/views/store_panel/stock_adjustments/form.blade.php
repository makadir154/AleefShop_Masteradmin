@extends('store-panel::layouts.app')

@php
    $isEdit = !empty($adj);
    $pageTitle = $isEdit ? 'Edit Stock Adjustment' : 'New Stock Adjustment';
    $saveLabel = $isEdit ? 'Update Adjustment' : 'Create Adjustment';
@endphp

@push('style')
    <style>
        #adjSuggest {
            position: fixed;
            z-index: 100000;
            display: none;
            background: #fff;
            border: 1px solid #d7e1e3;
            box-shadow: 0 10px 24px rgba(15, 23, 42, .16);
            max-height: 280px;
            overflow: auto;
        }

        #adjSuggest .adj-suggest-row {
            display: block;
            width: 100%;
            text-align: left;
            background: #fff !important;
            color: #111827 !important;
            border: 0 !important;
            border-bottom: 1px solid #e5e7eb !important;
            border-radius: 0 !important;
            height: auto !important;
            min-height: 46px !important;
            max-height: none !important;
            padding: 8px 10px !important;
            line-height: 1.35 !important;
            font-weight: 600 !important;
        }

        #adjSuggest .adj-suggest-row.active,
        #adjSuggest .adj-suggest-row:hover {
            background: #e7f4f2 !important;
            color: #111827 !important;
        }

        #adjSuggest .adj-suggest-meta {
            display: block;
            margin-top: 2px;
            color: #4b5563 !important;
            font-size: 11px;
            font-weight: 500;
        }

        #adjSuggest .adj-suggest-empty {
            padding: 10px;
            color: #6b7280;
            font-size: 13px;
        }
    </style>
@endpush

@section('content')
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="p-4 lg:p-8">
        <div class="mx-auto space-y-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">{{ $pageTitle }}</h1>
                    <p class="text-gray-500">
                        @if ($isEdit)
                            {{ $adj->adjustment_no }} — search a product, pick it from the list, then add the line.
                        @else
                            Search a product, pick it from the list, then add the IN or OUT line.
                        @endif
                    </p>
                </div>
                <a href="{{ route('store-panel.stock_adjustments.index') }}"
                    class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 inline-flex items-center">← Back</a>
            </div>

            <form id="adjForm" class="bg-white border-2 border-gray-200">
                <div class="p-6 border-b border-gray-200 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <div class="text-sm font-bold mb-1">Date</div>
                        <input name="adjustment_date" type="date"
                            value="{{ optional($adj?->adjustment_date)->format('Y-m-d') ?: date('Y-m-d') }}"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <div class="text-xs text-red-600 mt-1 hidden" data-err="adjustment_date"></div>
                    </div>

                    <div>
                        <div class="text-sm font-bold mb-1">Type</div>
                        <select name="type" id="adjType" data-no-search
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            @foreach (['Expired / Wastage', 'Return', 'Bonus Items Received', 'Damage / Broken', 'Production Consumption', 'Unit Conversion'] as $type)
                                <option value="{{ $type }}" @selected(optional($adj)->type === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <div class="text-xs text-red-600 mt-1 hidden" data-err="type"></div>
                    </div>

                    <div class="md:col-span-2">
                        <div class="text-sm font-bold mb-1">Note</div>
                        <input name="note" type="text" value="{{ $adj->note ?? '' }}" placeholder="Optional note..."
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <div class="text-xs text-red-600 mt-1 hidden" data-err="note"></div>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        <div class="md:col-span-4">
                            <div class="text-sm font-bold mb-1">Product</div>
                            <input id="productSearch" type="text" autocomplete="off"
                                placeholder="Type name, SKU, barcode, or code"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            <div class="text-xs text-red-600 mt-1 hidden" id="err_search"></div>
                        </div>

                        <div class="md:col-span-2">
                            <div class="text-sm font-bold mb-1">Unit</div>
                            <select id="addUnit" data-no-search
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="">Default</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <div class="text-sm font-bold mb-1">Direction</div>
                            <select id="addDir" data-no-search
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="out">OUT</option>
                                <option value="in">IN</option>
                            </select>
                        </div>

                        <div class="md:col-span-1">
                            <div class="text-sm font-bold mb-1">Qty</div>
                            <input id="addQty" type="number" step="0.001" min="0.001" placeholder="1"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        </div>

                        <div class="md:col-span-2">
                            <div class="text-sm font-bold mb-1">Amount</div>
                            <input id="addAmount" type="number" step="0.01" min="0" placeholder="0.00"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        </div>

                        <div class="md:col-span-1">
                            <button type="button" id="btnAdd"
                                class="w-full h-10 bg-green-900 text-white hover:bg-gray-800">+ Add</button>
                        </div>
                    </div>

                    <div class="text-xs text-red-600 hidden" id="err_items"></div>

                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm" data-no-auto-sl="1">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold">Product</th>
                                    <th class="px-4 py-3 text-left font-bold">Unit</th>
                                    <th class="px-4 py-3 text-left font-bold">Dir</th>
                                    <th class="px-4 py-3 text-left font-bold">Qty</th>
                                    <th class="px-4 py-3 text-left font-bold">Amount</th>
                                    <th class="px-4 py-3 text-right font-bold">Total</th>
                                    <th class="px-4 py-3 text-right font-bold"></th>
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
                        {{ $saveLabel }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="adjSuggest"></div>
@endsection

@push('script')
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            const units = @json($units ?? []);
            const existingItems = @json($existingItems ?? []);
            const money2 = n => (Math.round((Number(n) || 0) * 100) / 100).toFixed(2);

            function escapeHtml(s) {
                return String(s || "").replace(/[&<>"']/g, m => ({
                    "&": "&amp;",
                    "<": "&lt;",
                    ">": "&gt;",
                    '"': "&quot;",
                    "'": "&#039;"
                } [m]));
            }

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
                    <div>${escapeHtml(msg)}</div><button type="button" class="text-gray-500 hover:text-gray-900">✕</button></div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
                $("#err_items, #err_search").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(key => {
                    const $el = $(`[data-err="${key}"]`);
                    if ($el.length) $el.removeClass("hidden").text(errors[key][0]);
                });
                if (errors?.items) $("#err_items").removeClass("hidden").text(errors.items[0]);
            }

            function unitOptions(selectedId) {
                let html = `<option value="">Default</option>`;
                units.forEach(unit => {
                    const selected = String(unit.id) === String(selectedId || "") ? "selected" : "";
                    html += `<option value="${unit.id}" ${selected}>${escapeHtml(unit.name)}</option>`;
                });
                return html;
            }

            $("#addUnit").html(unitOptions(""));

            const $search = $("#productSearch");
            const $suggest = $("#adjSuggest");
            $(document.body).append($suggest);
            let selectedProduct = null;
            let results = [];
            let activeIndex = -1;
            let searchTimer = null;
            let searchRequest = null;

            function hideSuggest() {
                $suggest.hide().empty();
                activeIndex = -1;
            }

            function placeSuggest() {
                const box = $search[0].getBoundingClientRect();
                $suggest.css({
                    left: Math.max(8, box.left) + "px",
                    top: (box.bottom + 4) + "px",
                    width: Math.max(box.width, 280) + "px"
                });
            }

            function renderSuggest() {
                if (!results.length) {
                    $suggest.html('<div class="adj-suggest-empty">No products found.</div>').show();
                    placeSuggest();
                    return;
                }

                $suggest.html(results.map((product, index) => `
                    <button type="button" class="adj-suggest-row ${index === activeIndex ? "active" : ""}" data-index="${index}">
                        <span>${escapeHtml(product.name || "Product")}</span>
                        <span class="adj-suggest-meta">
                            ${escapeHtml(product.sku || "-")}
                            ${product.barcode ? " • " + escapeHtml(product.barcode) : ""}
                            ${product.product_code ? " • " + escapeHtml(product.product_code) : ""}
                            • Stock ${Number(product.stock || 0).toFixed(3)}
                            ${product.unit_name ? " • " + escapeHtml(product.unit_name) : ""}
                        </span>
                    </button>
                `).join("")).show();
                placeSuggest();
            }

            function pickProduct(product) {
                if (!product) return;
                selectedProduct = product;
                $search.val(product.name + (product.sku ? ` (${product.sku})` : ""));
                $("#addUnit").html(unitOptions(product.unit_id || ""));
                if (!$("#addAmount").val()) $("#addAmount").val(money2(product.buy_price || 0));
                $("#err_search").addClass("hidden").text("");
                hideSuggest();
                $("#addQty").val($("#addQty").val() || "1").trigger("focus").trigger("select");
            }

            function searchProducts(query) {
                query = String(query || "").trim();
                selectedProduct = null;
                if (searchRequest) searchRequest.abort();
                if (!query) {
                    results = [];
                    hideSuggest();
                    return;
                }

                searchRequest = $.get("{{ route('store-panel.stock_adjustments.products.search') }}", { q: query });
                searchRequest.done(res => {
                    results = res?.items || [];
                    activeIndex = results.length ? 0 : -1;
                    renderSuggest();
                }).fail(xhr => {
                    if (xhr.statusText === "abort") return;
                    results = [];
                    hideSuggest();
                    toast(xhr.responseJSON?.message || "Product search failed", "error");
                });
            }

            $search.on("input", function() {
                clearTimeout(searchTimer);
                const value = $(this).val();
                searchTimer = setTimeout(() => searchProducts(value), 180);
            });

            $search.on("focus", function() {
                if (results.length) renderSuggest();
            });

            $search.on("keydown", function(e) {
                if (e.key === "ArrowDown" && results.length) {
                    e.preventDefault();
                    activeIndex = Math.min(results.length - 1, activeIndex + 1);
                    renderSuggest();
                } else if (e.key === "ArrowUp" && results.length) {
                    e.preventDefault();
                    activeIndex = Math.max(0, activeIndex - 1);
                    renderSuggest();
                } else if (e.key === "Enter") {
                    e.preventDefault();
                    if (results[activeIndex]) pickProduct(results[activeIndex]);
                } else if (e.key === "Escape") {
                    hideSuggest();
                }
            });

            $(document).on("mousedown", "#adjSuggest .adj-suggest-row", function(e) {
                e.preventDefault();
                pickProduct(results[Number($(this).data("index"))]);
            });

            $(document).on("mousedown", function(e) {
                if (!$(e.target).closest("#adjSuggest, #productSearch").length) hideSuggest();
            });

            $(window).on("resize scroll", placeSuggest);

            function addRow(item) {
                const qtyVal = item.qty !== "" && item.qty !== undefined && item.qty !== null ? item.qty : 1;
                const amountVal = item.amount !== "" && item.amount !== undefined && item.amount !== null ? item.amount : (item.buy_price || 0);
                const $tr = $(`
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-bold text-gray-900">${escapeHtml(item.name || "Product")}</div>
                            <div class="text-xs text-gray-500 font-mono">${escapeHtml(item.sku || item.barcode || item.product_code || "")}</div>
                            <input type="hidden" class="item-product" value="${escapeHtml(item.product_id)}">
                        </td>
                        <td class="px-4 py-3">
                            <select data-no-search class="item-unit w-full h-9 border-2 border-gray-200 px-2">${unitOptions(item.product_unit_id || item.unit_id || "")}</select>
                        </td>
                        <td class="px-4 py-3">
                            <select data-no-search class="item-dir w-full h-9 border-2 border-gray-200 px-2">
                                <option value="out" ${item.direction === "in" ? "" : "selected"}>OUT</option>
                                <option value="in" ${item.direction === "in" ? "selected" : ""}>IN</option>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <input class="item-qty w-full h-9 border-2 border-gray-200 px-2 font-mono" type="number" step="0.001" min="0.001" value="${escapeHtml(qtyVal)}">
                        </td>
                        <td class="px-4 py-3">
                            <input class="item-amount w-full h-9 border-2 border-gray-200 px-2 font-mono" type="number" step="0.01" min="0" value="${escapeHtml(money2(amountVal))}">
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold"><span class="item-total">0.00</span></td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="btn-remove text-red-600 hover:bg-red-50 px-2 py-1">✕</button>
                        </td>
                    </tr>
                `);
                $("#itemsTbody").append($tr);
                recalc();
            }

            function tryAdd() {
                if (!selectedProduct) {
                    $("#err_search").removeClass("hidden").text("Select a product from the suggestion list.");
                    toast("Select a product from the list", "error");
                    $search.trigger("focus");
                    return;
                }
                $("#err_search").addClass("hidden").text("");
                addRow({
                    product_id: selectedProduct.id,
                    name: selectedProduct.name,
                    sku: selectedProduct.sku,
                    barcode: selectedProduct.barcode,
                    product_code: selectedProduct.product_code,
                    product_unit_id: $("#addUnit").val() || selectedProduct.unit_id,
                    direction: $("#addDir").val(),
                    qty: $("#addQty").val(),
                    amount: $("#addAmount").val(),
                    buy_price: selectedProduct.buy_price
                });
                selectedProduct = null;
                results = [];
                hideSuggest();
                $search.val("").trigger("focus");
                $("#addUnit").html(unitOptions(""));
                $("#addQty").val("");
                $("#addAmount").val("");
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
                let total = 0;
                let count = 0;
                $("#itemsTbody tr").each(function() {
                    const $tr = $(this);
                    const qty = parseFloat($tr.find(".item-qty").val() || 0) || 0;
                    const amount = parseFloat($tr.find(".item-amount").val() || 0) || 0;
                    const line = Math.round(qty * amount * 100) / 100;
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
                        amount: $tr.find(".item-amount").val()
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
                    url: @json($saveUrl),
                    method: @json($saveMethod),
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
                        showErrors(xhr.responseJSON?.errors || {});
                        toast("Please fix the highlighted fields", "error");
                    } else {
                        toast(xhr.responseJSON?.message || "Server error", "error");
                    }
                }).always(() => {
                    submitting = false;
                    $("#btnSave").prop("disabled", false).text(@json($saveLabel));
                });
            });

            $("#adjType").on("change", function() {
                if (@json($isEdit)) return;
                const outTypes = ["Expired / Wastage", "Damage / Broken", "Production Consumption"];
                $("#addDir").val(outTypes.includes($(this).val()) ? "out" : "in");
            });

            existingItems.forEach(addRow);
            if (!existingItems.length) $("#adjType").trigger("change");
            recalc();
            setTimeout(() => $search.trigger("focus"), 50);
        })();
    </script>
@endpush
