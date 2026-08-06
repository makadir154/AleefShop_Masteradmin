@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="max-w-6xl mx-auto space-y-6">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Edit Purchase</h1>
                <div class="text-gray-500 mt-1">
                    PO: <span class="font-mono font-semibold">{{ $purchase->po_number }}</span>
                </div>
            </div>

            <div class="flex gap-2">
                <a target="_blank" href="{{ route('store-panel.purchases.print', $purchase) }}"
                   class="h-10 px-4 border-2 border-gray-200 bg-white hover:bg-gray-50 font-semibold inline-flex items-center">
                    Print
                </a>
                <a href="{{ route('store-panel.purchases.index') }}"
                   class="h-10 px-4 border-2 border-gray-200 bg-white hover:bg-gray-50 font-semibold inline-flex items-center">
                    Back
                </a>
            </div>
        </div>

        <form id="purchaseForm">
            @csrf
            @method('PUT')

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-5 border-b border-gray-200">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="text-xs font-semibold text-gray-500">Supplier</label>
                            <select name="supplier_id" class="w-full h-11 border-2 border-gray-200 px-3 font-semibold">
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}" @selected($purchase->supplier_id==$s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-gray-500">Warehouse</label>
                            <select name="warehouse_id" class="w-full h-11 border-2 border-gray-200 px-3 font-semibold">
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected((int) $purchase->warehouse_id === (int) $warehouse->id)>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-red-600 hidden" data-err="warehouse_id"></p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-gray-500">Purchase Date</label>
                            <input type="date" name="purchase_date"
                                   value="{{ optional($purchase->purchase_date)->format('Y-m-d') }}"
                                   class="w-full h-11 border-2 border-gray-200 px-3 font-semibold">
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-gray-500">Status</label>
                            <select name="status" class="w-full h-11 border-2 border-gray-200 px-3 font-semibold">
                                <option value="pending"  @selected($purchase->status==='pending')>Pending</option>
                                <option value="ordered"  @selected($purchase->status==='ordered')>Ordered</option>
                                <option value="received" @selected($purchase->status==='received')>Received</option>
                            </select>
                            <div class="text-xs text-gray-500 mt-1">
                                If you set <b>Received</b>, stock movement will be applied.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-5 border-b border-gray-200">
                    <label class="text-xs font-semibold text-gray-500">Notes</label>
                    <textarea name="notes" rows="2"
                        class="w-full border-2 border-gray-200 p-3 focus:outline-none focus:border-gray-900"
                        placeholder="Optional notes...">{{ $purchase->notes }}</textarea>
                </div>

                <div class="p-5">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <div class="font-bold">Items</div>
                        <button type="button" id="btnAddRow"
                            class="h-10 px-3 border-2 border-gray-200 bg-white hover:bg-gray-50 font-semibold">
                            + Add Item
                        </button>
                    </div>

                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-3 py-3 text-left font-bold w-[320px]">Product</th>
                                    <th class="px-3 py-3 text-left font-bold w-[180px]">Unit</th>
                                    <th class="px-3 py-3 text-right font-bold w-[140px]">Unit Cost</th>
                                    <th class="px-3 py-3 text-right font-bold w-[120px]">Qty</th>
                                    <th class="px-3 py-3 text-right font-bold w-[140px]">Line Total</th>
                                    <th class="px-3 py-3 text-right font-bold w-[60px]">✕</th>
                                </tr>
                            </thead>
                            <tbody id="itemsTbody" class="divide-y divide-gray-200"></tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col md:flex-row md:items-center md:justify-end gap-3">
                        <div class="border-2 border-gray-200 bg-gray-50 px-4 py-3">
                            <div class="text-xs text-gray-500">Subtotal</div>
                            <div class="font-mono text-xl font-extrabold" id="subTotal">0.00</div>
                        </div>
                        <div class="border-2 border-gray-900 bg-green-900 text-white px-4 py-3">
                            <div class="text-xs opacity-80">Total</div>
                            <div class="font-mono text-xl font-extrabold" id="grandTotal">0.00</div>
                        </div>
                    </div>

                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" id="btnSave"
                            class="h-11 px-6 border-2 border-gray-900 bg-green-900 text-white hover:bg-gray-800 font-bold">
                            Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </form>

    </div>
</div>
@endsection

@php
    $existing = $purchase->items->map(function ($it) {
        return [
            'product_id' => $it->product_id,
            'unit_id'    => $it->unit_id,
            'unit_cost'  => $it->unit_cost,
            'qty'        => $it->qty,
        ];
    })->values();
@endphp

@push('script')
<script>
(function(){
    $.ajaxSetup({ headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") } });

    const products = @json($products ?? []);
    const units = @json($units ?? []);
    const existing = @json($existing);

    const money = (n)=> (Number(n||0)).toFixed(2);
    const num = (n)=> Number(n||0);

    function toast(msg, type="success"){
        const $c=$("#toastContainer");
        const base="px-4 py-3 border-2 text-sm bg-white shadow";
        const color=(type==="error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
        const $t=$(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
        $t.find("button").on("click", ()=> $t.remove());
        $c.append($t);
        setTimeout(()=> $t.fadeOut(200, ()=> $t.remove()), 2600);
    }

    function productOptions(selected){
        return products.map(p=>{
            const sel = String(p.id)===String(selected) ? "selected" : "";
            return `<option value="${p.id}" ${sel}>${p.name} ${p.sku?`(${p.sku})`:''}</option>`;
        }).join("");
    }

    function unitOptions(selected){
        return units.map(u=>{
            const t = u.short_name ? `${u.name} (${u.short_name})` : u.name;
            const sel = String(u.id)===String(selected) ? "selected" : "";
            return `<option value="${u.id}" ${sel}>${t}</option>`;
        }).join("");
    }

    let rows = (existing && existing.length)
        ? existing
        : [{product_id: products[0]?.id || "", unit_id: "", unit_cost: 0, qty: 1}];

    function defaultUnitForProduct(productId){
        const p = products.find(x=> String(x.id)===String(productId));
        return p?.product_unit_id || "";
    }

    function render(){
        const html = rows.map((r,i)=>{
            const pid = r.product_id || "";
            const uid = r.unit_id || defaultUnitForProduct(pid) || "";
            rows[i].unit_id = uid;

            const line = num(r.unit_cost) * num(r.qty);
            return `
            <tr>
                <td class="px-3 py-2">
                    <select class="h-10 w-full border-2 border-gray-200 px-2 font-semibold" data-p="${i}">
                        <option value="">Select product</option>
                        ${productOptions(pid)}
                    </select>
                </td>

                <td class="px-3 py-2">
                    <select class="h-10 w-full border-2 border-gray-200 px-2 font-semibold" data-u="${i}">
                        <option value="">Select unit</option>
                        ${unitOptions(uid)}
                    </select>
                </td>

                <td class="px-3 py-2 text-right">
                    <input type="number" step="0.01" min="0"
                        class="h-10 w-[130px] border-2 border-gray-200 px-2 text-right font-mono font-bold"
                        value="${money(r.unit_cost)}" data-c="${i}">
                </td>

                <td class="px-3 py-2 text-right">
                    <input type="number" step="0.001" min="0.001"
                        class="h-10 w-[110px] border-2 border-gray-200 px-2 text-right font-mono font-bold"
                        value="${Number(r.qty||0).toFixed(3)}" data-q="${i}">
                </td>

                <td class="px-3 py-2 text-right font-mono font-extrabold">${money(line)}</td>

                <td class="px-3 py-2 text-right">
                    <button type="button" class="h-10 w-10 border-2 border-gray-200 hover:bg-red-50 text-red-600 font-bold"
                        data-del="${i}">✕</button>
                </td>
            </tr>`;
        }).join("");

        $("#itemsTbody").html(html);

        const sub = rows.reduce((s,r)=> s + (num(r.unit_cost)*num(r.qty)), 0);
        $("#subTotal").text(money(sub));
        $("#grandTotal").text(money(sub));
    }

    $(document).on("change", "[data-p]", function(){
        const i = Number($(this).attr("data-p"));
        rows[i].product_id = $(this).val();
        rows[i].unit_id = defaultUnitForProduct(rows[i].product_id) || rows[i].unit_id;
        render();
    });

    $(document).on("change", "[data-u]", function(){
        const i = Number($(this).attr("data-u"));
        rows[i].unit_id = $(this).val();
    });

    $(document).on("input", "[data-c]", function(){
        const i = Number($(this).attr("data-c"));
        rows[i].unit_cost = Math.max(0, num($(this).val()));
        render();
    });

    $(document).on("input", "[data-q]", function(){
        const i = Number($(this).attr("data-q"));
        rows[i].qty = Math.max(0.001, num($(this).val()));
        render();
    });

    $(document).on("click", "[data-del]", function(){
        const i = Number($(this).attr("data-del"));
        rows.splice(i,1);
        if(!rows.length) rows.push({product_id:"", unit_id:"", unit_cost:0, qty:1});
        render();
    });

    $("#btnAddRow").on("click", function(){
        rows.push({product_id:"", unit_id:"", unit_cost:0, qty:1});
        render();
    });

    $("#btnSave").on("click", async function(){
        for (let i=0;i<rows.length;i++){
            if(!rows[i].product_id) return toast("Select product for row "+(i+1), "error");
            if(!rows[i].unit_id) return toast("Select unit for row "+(i+1), "error");
        }

        const payload = {
            supplier_id: $("[name='supplier_id']").val(),
            purchase_date: $("[name='purchase_date']").val(),
            status: $("[name='status']").val(),
            notes: $("[name='notes']").val(),
            items: rows.map(r=>({
                product_id: r.product_id,
                unit_id: r.unit_id,
                unit_cost: num(r.unit_cost),
                qty: num(r.qty),
            })),
        };

        try{
            const res = await $.ajax({
                url: "{{ route('store-panel.purchases.update', $purchase) }}",
                type: "POST",
                data: { ...payload, _method:"PUT" }
            });

            if(res.ok){
                toast(res.message || "Updated");
                if(res.print_url) window.open(res.print_url, "_blank");
            }else{
                toast(res.message || "Update failed", "error");
            }
        }catch(xhr){
            toast(xhr?.responseJSON?.message || "Update failed", "error");
        }
    });

    render();
})();
</script>
@endpush
