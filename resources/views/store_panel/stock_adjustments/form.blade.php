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
            border: 1px solid #cbd5df;
            box-shadow: 0 10px 24px rgba(15, 23, 42, .16);
            max-height: 390px;
            overflow-y: auto;
            overflow-x: auto;
            box-sizing: border-box;
        }

        #adjSuggest .adj-suggest-desktop { display: block; width: 100%; }
        #adjSuggest .adj-suggest-mobile { display: none; }

        #adjSuggest .adj-suggest-table {
            width: 100%;
            min-width: 850px;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 11px;
            background: #fff;
        }

        #adjSuggest .adj-suggest-table th {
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

        #adjSuggest .adj-suggest-table td {
            padding: 8px 7px;
            border-right: 1px solid #d5dee7;
            border-bottom: 1px solid #d5dee7;
            color: #172033;
            background: #fff;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        #adjSuggest .adj-suggest-table td:first-child,
        #adjSuggest .adj-suggest-table th:first-child {
            border-left: 1px solid #d5dee7;
            text-align: center;
            color: #475569;
            font-size: 10px;
        }

        #adjSuggest .adj-suggest-table th.text-end,
        #adjSuggest .adj-suggest-table td.text-end { text-align: right; }
        #adjSuggest .adj-suggest-table tbody tr { cursor: pointer; }
        #adjSuggest .adj-suggest-table tbody tr:nth-child(even) td { background: #f8fafc; }
        #adjSuggest .adj-suggest-table tbody tr:hover td,
        #adjSuggest .adj-suggest-table tbody tr.active td { background: #e7f4f2; }
        #adjSuggest .adj-suggest-table .adj-code,
        #adjSuggest .adj-suggest-table .adj-barcode {
            white-space: normal;
            overflow-wrap: anywhere;
        }
        #adjSuggest .adj-suggest-table .adj-number { white-space: nowrap; }
        #adjSuggest .adj-suggest-table .adj-number {
            text-align: right;
            font-weight: 500;
            font-variant-numeric: tabular-nums;
        }
        #adjSuggest .adj-suggest-table .adj-name { font-weight: 600; line-height: 1.25; }
        #adjSuggest .adj-suggest-table .adj-variant {
            display: block;
            margin-top: 2px;
            color: #64748b;
            font-size: 10px;
            font-weight: 500;
        }

        #adjSuggest .adj-suggest-card {
            padding: 9px 10px;
            border-bottom: 1px solid #e5e7eb;
            cursor: pointer;
            background: #fff;
            color: #111827;
            font-size: 12px;
        }
        #adjSuggest .adj-suggest-card:nth-child(even) { background: #f8fafc; }
        #adjSuggest .adj-suggest-card:hover,
        #adjSuggest .adj-suggest-card.active { background: #e7f4f2; }
        #adjSuggest .adj-suggest-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            font-weight: 700;
        }
        #adjSuggest .adj-suggest-card-price { white-space: nowrap; color: #166534; font-weight: 800; }
        #adjSuggest .adj-suggest-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 10px;
            margin-top: 4px;
            color: #64748b;
            font-size: 11px;
        }
        #adjSuggest .adj-suggest-empty { padding: 12px; color: #6b7280; font-size: 13px; }

        @media (max-width: 900px) {
            #adjSuggest { max-height: 280px; }
            #adjSuggest .adj-suggest-desktop { display: none; }
            #adjSuggest .adj-suggest-mobile { display: block; }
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

                    <div>
                        <div class="text-sm font-bold mb-1">Warehouse <span class="text-red-600">*</span></div>
                        <select name="warehouse_id" required data-no-search
                            class="w-full h-10 border-2 border-gray-200 bg-white px-3 focus:outline-none focus:border-gray-900">
                            <option value="">Select warehouse</option>
                            @foreach (($warehouses ?? collect()) as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected((string)($adj->warehouse_id ?? '') === (string)$warehouse->id)>
                                    {{ $warehouse->name }}{{ $warehouse->code ? ' · '.$warehouse->code : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="text-xs text-red-600 mt-1 hidden" data-err="warehouse_id"></div>
                    </div>

                    <div class="md:col-span-1">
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
                return String(s ?? "").replace(/[&<>"']/g, m => ({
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
                const itemError = Object.entries(errors || {}).find(([key]) => key === 'items' || key.startsWith('items.'));
                if (itemError) $("#err_items").removeClass("hidden").text(itemError[1][0]);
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
                if (!$suggest.is(':visible') || !$search.length) return;
                const rect = $search[0].getBoundingClientRect();
                const isMobile = window.matchMedia('(max-width: 900px)').matches;
                const viewportWidth = document.documentElement.clientWidth;
                const maxWidth = Math.max(0, viewportWidth - 16);
                const desiredWidth = isMobile ? rect.width : Math.max(rect.width, 1000);
                const width = Math.min(desiredWidth, maxWidth);
                const left = Math.max(8, Math.min(rect.left, viewportWidth - width - 8));
                const maxHeight = Math.min(isMobile ? 280 : 390, window.innerHeight - 16);
                let top = rect.bottom + 4;
                if (top + maxHeight > window.innerHeight - 8 && rect.top > maxHeight) {
                    top = Math.max(8, rect.top - Math.min($suggest.outerHeight(), maxHeight) - 4);
                }
                $suggest.css({ left: left + 'px', top: top + 'px', width: width + 'px', maxHeight: maxHeight + 'px' });
            }

            function moneyText(value) {
                return money2(value);
            }

            function qtyText(value) {
                return (Number(value) || 0).toFixed(3);
            }

            function productTableRow(product, index) {
                const itemCode = product.product_code || product.sku || '-';
                return `
                    <tr class="${index === activeIndex ? 'active' : ''}" data-index="${index}">
                        <td>${index + 1}</td>
                        <td class="adj-code">${escapeHtml(itemCode)}</td>
                        <td class="adj-barcode">${escapeHtml(product.barcode || '-')}</td>
                        <td class="adj-name">${escapeHtml(product.name || 'Product')}
                            ${product.variant_name ? `<span class="adj-variant">${escapeHtml(product.variant_name)}</span>` : ''}
                        </td>
                        <td class="adj-number">${moneyText(product.buy_price)}</td>
                        <td class="adj-number">${moneyText(product.price ?? product.sell_price ?? 0)}</td>
                        <td class="adj-number">${qtyText(product.stock)}</td>
                    </tr>`;
            }

            function productMobileRow(product, index) {
                return `
                    <div class="adj-suggest-card ${index === activeIndex ? 'active' : ''}" data-index="${index}">
                        <div class="adj-suggest-card-head">
                            <span>${escapeHtml(product.name || 'Product')}${product.variant_name ? ` — ${escapeHtml(product.variant_name)}` : ''}</span>
                            <span class="adj-suggest-card-price">${moneyText(product.buy_price)}</span>
                        </div>
                        <div class="adj-suggest-meta">
                            <span>Code: <b>${escapeHtml(product.product_code || '-')}</b></span>
                            <span>SKU: <b>${escapeHtml(product.sku || '-')}</b></span>
                            <span>Barcode: <b>${escapeHtml(product.barcode || '-')}</b></span>
                            <span>Sale: <b>${moneyText(product.price ?? product.sell_price ?? 0)}</b></span>
                            <span>Stock: <b>${qtyText(product.stock)}</b></span>
                        </div>
                    </div>`;
            }

            function renderSuggest() {
                if (!results.length) {
                    $suggest.html('<div class="adj-suggest-empty">No products found.</div>').show();
                    placeSuggest();
                    return;
                }

                $suggest.html(`
                    <div class="adj-suggest-desktop">
                        <table class="adj-suggest-table">
                            <colgroup>
                                <col style="width:40px"><col style="width:135px"><col style="width:145px">
                                <col><col style="width:105px"><col style="width:105px"><col style="width:130px">
                            </colgroup>
                            <thead><tr>
                                <th>SL</th><th>Item Code</th><th>Barcode</th><th>Name / Variant</th>
                                <th class="text-end">Cost Price</th><th class="text-end">Sale Price</th><th class="text-end">Current Stock</th>
                            </tr></thead>
                            <tbody>${results.map(productTableRow).join('')}</tbody>
                        </table>
                    </div>
                    <div class="adj-suggest-mobile">${results.map(productMobileRow).join('')}</div>
                `).show();
                placeSuggest();
            }

            function pickProduct(product) {
                if (!product) return;
                selectedProduct = product;
                results = [];
                const label = product.name + (product.variant_name ? ` — ${product.variant_name}` : '');
                $search.val(label + (product.sku ? ` (${product.sku})` : ''));
                $('#addUnit').html(unitOptions(product.unit_id || ''));
                $('#addAmount').val(money2(product.buy_price || 0));
                $('#err_search').addClass('hidden').text('');
                hideSuggest();
                $('#addQty').val($('#addQty').val() || '1').trigger('focus').trigger('select');
            }

            function searchProducts(query) {
                query = String(query || '').trim();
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
                    if (xhr.statusText === 'abort') return;
                    results = [];
                    hideSuggest();
                    toast(xhr.responseJSON?.message || 'Product search failed', 'error');
                });
            }

            $search.on('input', function() {
                clearTimeout(searchTimer);
                selectedProduct = null;
                results = [];
                if (searchRequest) searchRequest.abort();
                hideSuggest();
                const value = $(this).val();
                searchTimer = setTimeout(() => searchProducts(value), 180);
            });

            $search.on('focus', function() {
                if (results.length) renderSuggest();
            });

            $search.on('keydown', function(e) {
                if (e.key === 'ArrowDown' && results.length) {
                    e.preventDefault();
                    activeIndex = Math.min(results.length - 1, activeIndex + 1);
                    renderSuggest();
                } else if (e.key === 'ArrowUp' && results.length) {
                    e.preventDefault();
                    activeIndex = Math.max(0, activeIndex - 1);
                    renderSuggest();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (results[activeIndex]) pickProduct(results[activeIndex]);
                } else if (e.key === 'Escape') {
                    hideSuggest();
                }
            });

            $(document).on('mousedown', '#adjSuggest [data-index]', function(e) {
                e.preventDefault();
                pickProduct(results[Number($(this).data('index'))]);
            });

            $(document).on('mousedown', function(e) {
                if (!$(e.target).closest('#adjSuggest, #productSearch').length) hideSuggest();
            });

            $(window).on('resize scroll', placeSuggest);

            function addRow(item) {
                const qtyVal = item.qty !== "" && item.qty !== undefined && item.qty !== null ? item.qty : 1;
                const amountVal = item.amount !== "" && item.amount !== undefined && item.amount !== null ? item.amount : (item.buy_price || 0);
                const $tr = $(`
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-bold text-gray-900">${escapeHtml(item.name || "Product")}</div>
                            ${item.variant_name ? `<div class="text-xs text-gray-500">${escapeHtml(item.variant_name)}</div>` : ""}
                            <div class="text-xs text-gray-500 font-mono">${escapeHtml(item.sku || item.barcode || item.product_code || "")}</div>
                            <input type="hidden" class="item-product" value="${escapeHtml(item.product_id)}">
                            <input type="hidden" class="item-product-variant" value="${escapeHtml(item.product_variant_id || "")}">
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
                    product_id: selectedProduct.product_id || selectedProduct.id,
                    product_variant_id: selectedProduct.variant_id || null,
                    variant_name: selectedProduct.variant_name || '',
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
                        product_variant_id: $tr.find(".item-product-variant").val() || null,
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
