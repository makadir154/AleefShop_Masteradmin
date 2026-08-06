@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Header --}}
        <div class="flex items-center gap-4">
            <a href="{{ route('store-panel.sales.index') }}"
               class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50">
                ←
            </a>
            <div class="flex-1">
                <h1 class="text-3xl font-bold tracking-tight">Edit Credit Sale</h1>
                <div class="text-sm text-gray-500 mt-1">
                    Invoice: <span class="font-mono font-semibold text-gray-900">{{ $sale->invoice_no }}</span>
                    <span class="mx-2">•</span>
                    Type: <span class="font-bold text-orange-700">CREDIT</span>
                </div>
            </div>

            <a href="{{ route('store-panel.sales.print', $sale) }}" target="_blank"
               class="h-10 px-4 inline-flex items-center justify-center border-2 border-gray-200 hover:bg-gray-50 font-semibold">
               🖨 Print
            </a>
        </div>

        <form id="saleForm">
            <div class="grid gap-6 lg:grid-cols-3">

                {{-- LEFT: Items --}}
                <div class="lg:col-span-2 space-y-6">
                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-bold">Items</h3>
                                <p class="text-sm text-gray-500">Update items for this credit invoice.</p>
                                <p class="text-sm text-red-600 hidden mt-2" id="err_items"></p>
                            </div>

                            <div class="text-xs text-gray-500">
                                Auto merge duplicates: <span class="font-bold">ON</span>
                            </div>
                        </div>

                        <div class="p-6">
                            <div class="border-2 border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="px-4 py-3 w-[38%] font-bold">Product</th>
                                            <th class="px-4 py-3 w-[18%] font-bold">Unit</th>
                                            <th class="px-4 py-3 w-[14%] font-bold">Unit Price</th>
                                            <th class="px-4 py-3 w-[12%] font-bold">Qty</th>
                                            <th class="px-4 py-3 w-[12%] font-bold text-right">Total</th>
                                            <th class="px-4 py-3 w-[6%]"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="itemsTbody" class="divide-y divide-gray-200"></tbody>
                                </table>
                            </div>

                            <button type="button" id="btnAddItem"
                                class="mt-4 w-full h-10 border-2 border-dashed border-gray-300 text-gray-700 hover:bg-gray-50 font-bold">
                                + Add Item
                            </button>
                        </div>
                    </div>
                </div>

                {{-- RIGHT: Details --}}
                <div class="space-y-6">
                    <div class="border-2 border-gray-200 bg-white sticky top-4">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold">Customer & Summary</h3>
                            <p class="text-sm text-gray-500">Credit sale requires customer.</p>
                        </div>

                        <div class="p-6 space-y-4">
                            {{-- Customer --}}
                            <div class="space-y-2">
                                <label class="text-sm font-bold">Customer</label>
                                <select name="customer_id" id="customerSelect"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                    <option value="">Select customer</option>
                                    @foreach ($customers as $c)
                                        <option value="{{ $c->id }}"
                                            data-phone="{{ e($c->phone) }}"
                                            data-email="{{ e($c->email) }}"
                                            data-address="{{ e($c->address) }}">
                                            {{ $c->name }}{{ $c->phone ? ' - '.$c->phone : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="customer_id"></p>

                                <div id="customerInfo" class="mt-2 text-xs text-gray-600 hidden border-2 border-gray-200 bg-gray-50 p-3">
                                    <div><b>Phone:</b> <span data-ci="phone"></span></div>
                                    <div><b>Email:</b> <span data-ci="email"></span></div>
                                    <div><b>Address:</b> <span data-ci="address"></span></div>
                                </div>
                            </div>

                            {{-- Date --}}
                            <div class="space-y-2">
                                <label class="text-sm font-bold">Date</label>
                                <input name="sale_date" type="date"
                                       class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                <p class="text-sm text-red-600 hidden" data-err="sale_date"></p>
                            </div>

                            {{-- Payment type (LOCKED) --}}
                            <div class="space-y-2">
                                <label class="text-sm font-bold">Payment Type</label>
                                <input type="text" value="Credit" disabled
                                       class="w-full h-10 border-2 border-gray-200 px-3 bg-gray-100 text-gray-700 font-bold">
                                <input type="hidden" name="payment_type" value="credit">
                            </div>

                            {{-- Status (keep confirmed only if you want) --}}
                            <div class="space-y-2">
                                <label class="text-sm font-bold">Status</label>
                                <select name="status"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                    <option value="confirmed">Confirmed</option>
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="status"></p>
                            </div>

                            {{-- Remark --}}
                            <div class="space-y-2">
                                <label class="text-sm font-bold">Remark</label>
                                <input name="remark" type="text" placeholder="Optional remark..."
                                       class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                                <p class="text-sm text-red-600 hidden" data-err="remark"></p>
                            </div>

                            {{-- Totals --}}
                            <div class="pt-4 border-t-2 border-gray-200 space-y-3">
                                <div class="flex justify-between items-center text-lg font-bold text-gray-900">
                                    <span>Total</span>
                                    <span class="font-mono text-2xl" id="grandTotalText">0.00</span>
                                </div>

                                <div class="flex justify-between text-sm text-gray-600">
                                    <span>Paid</span>
                                    <span class="font-mono font-bold" id="paidText">0.00</span>
                                </div>

                                <div class="flex justify-between text-sm text-gray-600">
                                    <span>Due</span>
                                    <span class="font-mono font-bold text-red-700" id="dueText">0.00</span>
                                </div>
                            </div>

                            {{-- Save --}}
                            <button id="btnSave"
                                class="w-full h-12 bg-green-900 text-white font-black hover:bg-gray-800">
                                Update Credit Sale
                            </button>

                            <div class="pt-2">
                                <a href="{{ route('store-panel.sales.print', $sale) }}" target="_blank"
                                   class="inline-flex items-center justify-center w-full h-10 border-2 border-gray-200 hover:bg-gray-50 font-bold">
                                    🖨 Print Invoice
                                </a>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </form>
    </div>
</div>

<script id="productsJson" type="application/json">{{ Illuminate\Support\Js::from($products) }}</script>
<script id="unitsJson" type="application/json">{{ Illuminate\Support\Js::from($units) }}</script>
<script id="saleJson" type="application/json">{{ Illuminate\Support\Js::from($sale) }}</script>
@endsection

@push('script')
<script>
(function () {
    $.ajaxSetup({
        headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") }
    });

    const products = JSON.parse(document.getElementById('productsJson').textContent || "[]");
    const units    = JSON.parse(document.getElementById('unitsJson').textContent || "[]");
    const sale     = JSON.parse(document.getElementById('saleJson').textContent || "{}");

    const AUTO_MERGE_DUPLICATE = true;
    const money2 = (n) => (Math.round((Number(n) || 0) * 100) / 100).toFixed(2);

    function escapeHtml(s){
        return String(s||"").replace(/[&<>"']/g,m=>({ "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;" }[m]));
    }

    function toast(msg, type="success"){
        const $c = $("#toastContainer");
        const base = "px-4 py-3 border-2 text-sm bg-white shadow";
        const color = (type==="error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
        const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${escapeHtml(msg)}</div><button type="button">✕</button></div>`);
        $t.find("button").on("click", () => $t.remove());
        $c.append($t);
        setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
    }

    function clearErrors(){
        $("[data-err]").addClass("hidden").text("");
        $("#err_items").addClass("hidden").text("");
        $("#itemsTbody tr").removeClass("bg-red-50");
        $("#customerSelect").removeClass("border-red-300");
    }

    function showErrors(errors){
        clearErrors();
        if (errors?.items) $("#err_items").removeClass("hidden").text(errors.items[0]);
        Object.keys(errors || {}).forEach(k=>{
            const $el = $(`[data-err="${k}"]`);
            if($el.length) $el.removeClass("hidden").text(errors[k][0]);
        });
    }

    function getProduct(pid){ return products.find(p => String(p.id) === String(pid)); }

    function productOptions(selectedId){
        let html = `<option value="" disabled ${!selectedId?"selected":""}>Select product</option>`;
        products.forEach(p=>{
            const sku = p.sku ? ` (${escapeHtml(p.sku)})` : "";
            html += `<option value="${p.id}" ${String(p.id)===String(selectedId)?"selected":""}>${escapeHtml(p.name)}${sku}</option>`;
        });
        return html;
    }

    function unitOptions(selectedId){
        let html = `<option value="">Default</option>`;
        units.forEach(u=>{
            if(u.status && u.status !== "active") return;
            const label = u.short_name ? `${u.name} (${u.short_name})` : u.name;
            html += `<option value="${u.id}" ${String(u.id)===String(selectedId)?"selected":""}>${escapeHtml(label)}</option>`;
        });
        return html;
    }

    function ensureDefaultUnitForRow($tr){
        const pid = $tr.find(".item-product").val();
        if(!pid) return;
        const p = getProduct(pid);
        const defaultUnitId = p?.product_unit_id ? String(p.product_unit_id) : "";
        const currentUnit = $tr.find(".item-unit-id").val() || "";
        if(!currentUnit && defaultUnitId) $tr.find(".item-unit-id").val(defaultUnitId);
    }

    function fillSellPriceIfEmpty($tr){
        const pid = $tr.find(".item-product").val();
        if(!pid) return;
        const $price = $tr.find(".item-price");
        if($price.val() !== "" && $price.val() != null) return;
        const p = getProduct(pid);
        const d = (p?.sell_price ?? p?.price ?? 0);
        if(Number(d) > 0) $price.val(money2(d));
    }

    function validateRow($tr){
        const pid = $tr.find(".item-product").val();
        const price = parseFloat($tr.find(".item-price").val() || 0);
        const qty = parseFloat($tr.find(".item-qty").val() || 0);

        let ok = true;
        const $pid = $tr.find(".item-product");
        const $price = $tr.find(".item-price");
        const $qty = $tr.find(".item-qty");

        $pid.removeClass("border-red-300");
        $price.removeClass("border-red-300");
        $qty.removeClass("border-red-300");

        if(!pid){ ok=false; $pid.addClass("border-red-300"); }
        if(!(qty > 0)){ ok=false; $qty.addClass("border-red-300"); }
        if(!(price >= 0)){ ok=false; $price.addClass("border-red-300"); }

        $tr.toggleClass("bg-red-50", !ok);
        return ok;
    }

    function findDuplicateRow(pid, uid, ignoreTr=null){
        let found = null;
        $("#itemsTbody tr").each(function(){
            const $r = $(this);
            if(ignoreTr && $r.is(ignoreTr)) return;

            const rpid = $r.find(".item-product").val();
            const ruid = $r.find(".item-unit-id").val() || "";
            if(String(rpid)===String(pid) && String(ruid)===String(uid||"")){
                found = $r; return false;
            }
        });
        return found;
    }

    function recalc(){
        let grand = 0;
        $("#itemsTbody tr").each(function(){
            const $tr = $(this);
            const pid = $tr.find(".item-product").val();
            if(!pid){ $tr.find(".item-total").text("0.00"); return; }

            const price = parseFloat($tr.find(".item-price").val() || 0);
            const qty   = parseFloat($tr.find(".item-qty").val() || 0);

            const line = Math.round((price * qty) * 100) / 100;
            grand += line;
            $tr.find(".item-total").text(money2(line));
        });

        // ✅ credit sale: paid = 0, due = grand
        const paid = 0;
        const due = grand;

        $("#grandTotalText").text(money2(grand));
        $("#paidText").text(money2(paid));
        $("#dueText").text(money2(due));
    }

    function updateCustomerInfo(){
        const id = $("#customerSelect").val();
        const $opt = $("#customerSelect option:selected");
        if(!id){ $("#customerInfo").addClass("hidden"); return; }
        $("#customerInfo").removeClass("hidden");
        $('[data-ci="phone"]').text($opt.data("phone") || "-");
        $('[data-ci="email"]').text($opt.data("email") || "-");
        $('[data-ci="address"]').text($opt.data("address") || "-");
    }

    function addRow(item=null){
        const pid = item?.product_id ? String(item.product_id) : "";
        const uid = item?.product_unit_id ? String(item.product_unit_id) : "";
        const price = (item && item.unit_price != null) ? String(item.unit_price) : "";
        const qty   = (item && item.qty != null) ? String(item.qty) : "";

        const row = $(`
            <tr>
                <td class="px-4 py-3">
                    <select class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-product">
                        ${productOptions(pid)}
                    </select>
                </td>

                <td class="px-4 py-3">
                    <select class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-unit-id">
                        ${unitOptions(uid)}
                    </select>
                </td>

                <td class="px-4 py-3">
                    <input type="number" step="0.01" placeholder="0.00"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-price font-mono"
                        value="${escapeHtml(price)}">
                </td>

                <td class="px-4 py-3">
                    <input type="number" step="0.001" min="0" placeholder="0"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 item-qty font-mono"
                        value="${escapeHtml(qty)}">
                </td>

                <td class="px-4 py-3 text-right font-mono font-bold item-total">0.00</td>

                <td class="px-4 py-3 text-center">
                    <button type="button" class="text-red-700 hover:bg-red-50 border border-red-200 px-2 py-1 rounded btn-remove" title="Remove">🗑</button>
                </td>
            </tr>
        `);

        $("#itemsTbody").append(row);

        if(pid){
            ensureDefaultUnitForRow(row);
            if(!price) fillSellPriceIfEmpty(row);
        }

        recalc();
    }

    // events
    $("#customerSelect").on("change", updateCustomerInfo);

    $(document).on("input change", ".item-product,.item-unit-id,.item-price,.item-qty", function(){
        const $tr = $(this).closest("tr");
        const pid = $tr.find(".item-product").val();
        const uid = $tr.find(".item-unit-id").val() || "";

        if($(this).hasClass("item-product")){
            ensureDefaultUnitForRow($tr);
            fillSellPriceIfEmpty($tr);
        }

        if(pid && AUTO_MERGE_DUPLICATE){
            const dup = findDuplicateRow(pid, uid, $tr);
            if(dup){
                const q1 = parseFloat(dup.find(".item-qty").val() || 0);
                const q2 = parseFloat($tr.find(".item-qty").val() || 0);
                dup.find(".item-qty").val(q1 + q2);
                $tr.remove();
                toast("Merged duplicate item", "success");
            }
        }

        validateRow($tr);
        recalc();
    });

    $(document).on("click", ".btn-remove", function(){
        $(this).closest("tr").remove();
        if($("#itemsTbody tr").length === 0) addRow();
        recalc();
    });

    $("#btnAddItem").on("click", () => addRow());

    function collectPayload(){
        const items = [];
        $("#itemsTbody tr").each(function(){
            const $tr = $(this);
            const product_id = $tr.find(".item-product").val();
            if(!product_id) return;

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
            payment_type: 'credit',
            status: $('[name="status"]').val(),
            remark: $('[name="remark"]').val(),
            items
        };
    }

    // prefill
    $("#customerSelect").val(sale.customer_id || "");
    $('[name="sale_date"]').val(sale.sale_date ? String(sale.sale_date).substring(0, 10) : "");
    $('[name="status"]').val(sale.status || "confirmed");
    $('[name="remark"]').val(sale.remark || "");
    updateCustomerInfo();

    $("#itemsTbody").html("");
    (sale.items || []).forEach(it => addRow({
        product_id: it.product_id,
        product_unit_id: it.product_unit_id,
        unit_price: it.unit_price,
        qty: it.qty
    }));
    if($("#itemsTbody tr").length === 0) addRow();
    recalc();

    $("#saleForm").on("submit", function(e){
        e.preventDefault();
        clearErrors();

        const payload = collectPayload();

        if(!payload.customer_id){
            showErrors({ customer_id: ["Customer is required for credit sales."] });
            toast("Customer required for credit sale", "error");
            $("#customerSelect").addClass("border-red-300").focus();
            return;
        }

        if(!payload.items.length){
            $("#err_items").removeClass("hidden").text("Please add at least 1 item.");
            toast("Please add at least 1 item", "error");
            return;
        }

        let allOk = true;
        $("#itemsTbody tr").each(function(){
            if(!validateRow($(this))) allOk = false;
        });
        if(!allOk){
            toast("Fix highlighted rows", "error");
            return;
        }

        $("#btnSave").prop("disabled", true).addClass("opacity-60");

        $.ajax({
            url: "{{ route('store-panel.sales.update', $sale->id) }}",
            method: "POST",
            data: { ...payload, _method: "PUT" }
        })
        .done(res=>{
            if(!res?.ok){
                toast(res?.message || "Something went wrong", "error");
                return;
            }
            toast(res.message || "Updated", "success");
            if(res.print_url) window.open(res.print_url, "_blank");
            window.location.href = res.redirect || "{{ route('store-panel.sales.index') }}";
        })
        .fail(xhr=>{
            if(xhr.status === 422){
                showErrors(xhr.responseJSON.errors || {});
                toast(xhr.responseJSON?.message || "Please fix the errors", "error");
            }else{
                toast("Request failed", "error");
            }
        })
        .always(()=> $("#btnSave").prop("disabled", false).removeClass("opacity-60"));
    });

})();
</script>
@endpush
