@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Barcode / Label Print</h1>
                    <p class="text-gray-500">A4 sticker label printing for grocery products.</p>
                </div>
            </div>

            <form id="printForm" method="POST" action="{{ route('store-panel.barcode_labels.print') }}" target="_blank">
                @csrf

                <div class="grid gap-6 lg:grid-cols-3">

                    {{-- LEFT: items --}}
                    <div class="lg:col-span-2 space-y-6">
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Select Products</h3>
                                <div class="text-xs text-gray-500 mt-1">Search and add items with quantity (how many
                                    labels).</div>
                            </div>

                            <div class="p-6 space-y-4">

                                <div class="relative">
                                    <input id="search" type="text"
                                        placeholder="Search by name / SKU / barcode / product code..."
                                        class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                                    <div id="suggest"
                                        class="absolute left-0 right-0 top-11 bg-white border-2 border-gray-200 hidden z-10 max-h-72 overflow-auto">
                                    </div>
                                </div>

                                <div class="border-2 border-gray-200">
                                    <table class="w-full text-sm">
                                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                                            <tr>
                                                <th class="text-center py-2 px-3 w-14">SL</th>
                                                <th class="text-left py-2 px-3">Product</th>
                                                <th class="text-left py-2 px-3">Price</th>
                                                <th class="text-left py-2 px-3 w-40">Qty</th>
                                                <th class="text-right py-2 px-3 w-20">Remove</th>
                                            </tr>
                                        </thead>
                                        <tbody id="itemsTbody">
                                            <tr>
                                                <td colspan="5" class="py-8 px-3 text-center text-gray-500">
                                                    No product added yet.
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="text-xs text-gray-500">
                                    Tip: Add multiple products, set qty per item, then Print.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT: settings --}}
                    <div class="space-y-6">
                        <div class="border-2 border-gray-200 bg-white">
                            <div class="p-6 border-b border-gray-200">
                                <h3 class="text-lg font-bold">Print Settings</h3>
                                <div class="text-xs text-gray-500 mt-1">Template + what info to show.</div>
                            </div>

                            <div class="p-6 space-y-4">

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">A4 Template</label>
                                    <select name="template" id="template" required
                                        class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                                        @forelse ($templates as $key => $t)
                                            <option value="{{ $key }}"
                                                data-barcode-height="{{ $t['barcode']['h'] ?? 16 }}"
                                                data-bar-width="{{ $t['barcode']['w'] ?? 1.35 }}">
                                                {{ $t['name'] }}
                                            </option>
                                        @empty
                                            <option value="" disabled selected>No A4 template configured</option>
                                        @endforelse
                                    </select>
                                    <div id="templateInfo" class="text-xs text-gray-500">Choose the A4 label layout that matches your sticker sheet.</div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Barcode Source</label>
                                    <select name="code_source" id="code_source"
                                        class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                                        <option value="barcode">Barcode</option>
                                        <option value="product_code">Product Code</option>
                                        <option value="sku">SKU</option>
                                    </select>
                                    <div class="text-xs text-gray-500">If chosen field empty, label will show “N/A”.</div>
                                </div>

                                <div class="grid gap-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="show_company" value="1" checked>
                                        Show Company ({{ restaurant('name', 'My Restaurant') }})
                                    </label>
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="show_name" value="1" checked>
                                        Show Product Name
                                    </label>
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="show_price" value="1" checked>
                                        Show Price
                                    </label>
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="show_code" value="1" checked>
                                        Show Code Text
                                    </label>
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="show_mfg_date" value="1">
                                        Show Production Date
                                    </label>
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="show_expiry_date" value="1">
                                        Show Expiry Date
                                    </label>
                                    <div class="text-xs text-gray-500 pl-6">
                                        Production / Expiry dates print only when the selected product has received batch date information.
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Barcode Height (mm)</label>
                                        <input type="number" step="0.5" name="barcode_height" value="16"
                                            class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium">Bar Width (scale)</label>
                                        <input type="number" step="0.05" name="bar_width" value="1.35"
                                            class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                                    </div>
                                </div>

                                <button type="submit" id="btnPrint"
                                    class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                                    Print Labels (A4)
                                </button>

                                <div class="text-xs text-gray-500">
                                    Opens print preview in new tab. Use browser print (Ctrl+P).
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- hidden inputs container --}}
                <div id="hiddenInputs"></div>
            </form>
        </div>
    </div>
@endsection

@push('script')
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            const $suggest = $("#suggest");
            const $tbody = $("#itemsTbody");
            const $hidden = $("#hiddenInputs");

            const items = new Map(); // id => {id,name,price,sku,barcode,product_code,qty}

            function syncTemplateDefaults() {
                const $option = $("#template option:selected");
                if (!$option.length || !$option.val()) return;

                const barcodeHeight = $option.data("barcode-height");
                const barWidth = $option.data("bar-width");
                if (barcodeHeight) $("[name='barcode_height']").val(barcodeHeight);
                if (barWidth) $("[name='bar_width']").val(barWidth);
                $("#templateInfo").text($option.text().trim());
            }

            $("#template").on("change", syncTemplateDefaults);
            syncTemplateDefaults();

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2400);
            }

            function render() {
                if (items.size === 0) {
                    $tbody.html(
                        `<tr><td colspan="5" class="py-8 px-3 text-center text-gray-500">No product added yet.</td></tr>`
                        );
                    $hidden.html("");
                    return;
                }

                let html = "";
                let hiddenHtml = "";
                let idx = 0;

                items.forEach((p) => {
                    html += `
            <tr class="border-b border-gray-200 hover:bg-gray-50">
                <td class="py-2 px-3 text-center font-mono font-bold">${idx + 1}</td>
                <td class="py-2 px-3">
                    <div class="font-medium">${escapeHtml(p.name)}</div>
                    <div class="text-xs text-gray-500 font-mono">
                        SKU: ${escapeHtml(p.sku||'-')}
                        ${p.barcode ? ' • BAR: '+escapeHtml(p.barcode) : ''}
                        ${p.product_code ? ' • CODE: '+escapeHtml(p.product_code) : ''}
                    </div>
                </td>
                <td class="py-2 px-3 font-mono">${Number(p.sell_price||0).toFixed(2)}</td>
                <td class="py-2 px-3">
                    <input type="number" min="1" class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                           value="${p.qty}" data-qty="${p.id}">
                </td>
                <td class="py-2 px-3 text-right">
                    <button type="button" class="px-3 h-10 border-2 border-gray-200 hover:bg-gray-50" data-remove="${p.id}">✕</button>
                </td>
            </tr>
            `;

                    hiddenHtml += `
                <input type="hidden" name="items[${idx}][id]" value="${p.id}">
                <input type="hidden" name="items[${idx}][qty]" value="${p.qty}" data-hqty="${p.id}">
            `;
                    idx++;
                });

                $tbody.html(html);
                $hidden.html(hiddenHtml);
            }

            function escapeHtml(str) {
                return (str ?? "").toString()
                    .replaceAll("&", "&amp;")
                    .replaceAll("<", "&lt;")
                    .replaceAll(">", "&gt;")
                    .replaceAll('"', "&quot;")
                    .replaceAll("'", "&#039;");
            }

            let t = null;
            $("#search").on("input", function() {
                clearTimeout(t);
                const q = $(this).val().trim();
                if (!q) {
                    $suggest.addClass("hidden").html("");
                    return;
                }

                t = setTimeout(async () => {
                    const res = await $.get("{{ route('store-panel.barcode_labels.search') }}", {
                        q
                    });
                    if (!res.ok) return;

                    if (!res.items.length) {
                        $suggest.removeClass("hidden").html(
                            `<div class="p-3 text-sm text-gray-500">No result</div>`);
                        return;
                    }

                    const list = res.items.map(p => `
                <button type="button" style="background:#fff!important;color:#111827!important" class="w-full text-left px-3 py-2 hover:bg-teal-50 border-b border-gray-100"
                        data-p='${JSON.stringify(p).replaceAll("'","&#039;")}'>
                    <div class="font-medium">${escapeHtml(p.name)}</div>
                    <div class="text-xs text-gray-500 font-mono">
                        SKU: ${escapeHtml(p.sku||'-')} • Price: ${Number(p.sell_price||0).toFixed(2)}
                        ${p.barcode ? ' • BAR: '+escapeHtml(p.barcode) : ''}
                        ${p.product_code ? ' • CODE: '+escapeHtml(p.product_code) : ''}
                    </div>
                </button>
            `).join("");

                    $suggest.removeClass("hidden").html(list);
                }, 250);
            });

            $(document).on("click", "#suggest button", function() {
                const p = $(this).data("p");
                if (!p?.id) return;

                const existing = items.get(p.id);
                if (existing) {
                    existing.qty += 1;
                    items.set(p.id, existing);
                } else {
                    items.set(p.id, {
                        ...p,
                        qty: 1
                    });
                }

                $("#search").val("");
                $suggest.addClass("hidden").html("");
                render();
            });

            $(document).on("input", "[data-qty]", function() {
                const id = parseInt($(this).attr("data-qty"), 10);
                const v = Math.max(1, parseInt($(this).val() || "1", 10));
                const p = items.get(id);
                if (!p) return;
                p.qty = v;
                items.set(id, p);

                // sync hidden input
                $(`[data-hqty="${id}"]`).val(v);
            });

            $(document).on("click", "[data-remove]", function() {
                const id = parseInt($(this).attr("data-remove"), 10);
                items.delete(id);
                render();
            });

            // hide suggestion on outside click
            $(document).on("click", function(e) {
                if (!$(e.target).closest("#search, #suggest").length) {
                    $suggest.addClass("hidden").html("");
                }
            });

            $("#printForm").on("submit", function(e) {
                if (items.size === 0) {
                    e.preventDefault();
                    toast("Add at least one product first.", "error");
                    return;
                }
                // ensure hidden qty inputs are updated
                items.forEach(p => $(`[data-hqty="${p.id}"]`).val(p.qty));
            });

            render();
        })();
    </script>
@endpush
