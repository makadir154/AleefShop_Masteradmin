@extends('store-panel::layouts.app')

@section('content')
<style>
.ec-orders-page{--ec:#107980;--ec-dark:#0b666c;--line:#dbe3ec;--muted:#64748b}
.ec-orders-page #statsGrid>div{border-color:#dbe3ec!important;box-shadow:0 1px 3px rgba(15,23,42,.05)!important;transition:transform .14s ease,box-shadow .14s ease}
.ec-orders-page #statsGrid>div:hover{transform:translateY(-1px);box-shadow:0 6px 18px rgba(15,23,42,.07)!important}
.ec-orders-page input,.ec-orders-page select{background:#fff;border-color:#d7e0ea!important;outline:none;transition:border-color .15s ease,box-shadow .15s ease}
.ec-orders-page input:focus,.ec-orders-page select:focus{border-color:#0f8588!important;box-shadow:0 0 0 3px rgba(15,133,136,.10)!important}
.ec-orders-table{border-collapse:separate!important;border-spacing:0!important;border:1px solid #dbe3ec!important;border-radius:12px!important;overflow:visible!important;background:#fff!important}
.ec-orders-table thead th{position:sticky;top:0;z-index:4;background:#eef6f6!important;color:#334155!important;border-bottom:1px solid #cfdbe4!important;font-size:11px!important;text-transform:uppercase!important;letter-spacing:.025em!important;white-space:nowrap!important}
.ec-orders-table tbody td{border-bottom:1px solid #e5ebf1!important;background:#fff!important;vertical-align:middle!important}
.ec-orders-table tbody tr:hover td{background:#f8fbfb!important}
.ec-orders-table tbody tr:last-child td{border-bottom:0!important}
.ec-orders-table .ec-actions-col,.ec-orders-table .ec-actions-cell{position:sticky!important;right:0!important;z-index:5!important;min-width:190px!important;width:190px!important;border-left:1px solid #dbe3ec!important;background:#fff!important;box-shadow:-5px 0 10px -10px rgba(15,23,42,.45)!important}
.ec-orders-table thead .ec-actions-col{z-index:8!important;background:#e7f3f3!important}
.ec-orders-table tbody tr:hover .ec-actions-cell{background:#f8fbfb!important}
.ec-orders-table .ec-sl-col,.ec-orders-table .ec-sl-cell{width:54px!important;min-width:54px!important;text-align:center!important}
.ec-orders-table .ec-order-col{min-width:285px!important}.ec-orders-table .ec-customer-col{min-width:220px!important}.ec-orders-table .ec-status-col{min-width:175px!important}.ec-orders-table .ec-delivery-col{min-width:160px!important}
.ec-order-actions{display:flex!important;align-items:center!important;gap:6px!important;white-space:nowrap!important}
.ec-order-actions>a,.ec-order-actions>button{appearance:none!important;display:inline-flex!important;height:32px!important;align-items:center!important;justify-content:center!important;padding:0 9px!important;border-radius:8px!important;font-size:10px!important;line-height:1!important;font-weight:900!important;text-decoration:none!important;box-shadow:none!important}
.ec-action-manage{border:1px solid #0f8588!important;color:#0f6f73!important;background:#fff!important}.ec-action-manage:hover{background:#ecfdfb!important}
.ec-action-next{border:1px solid #107980!important;color:#fff!important;background:#107980!important}.ec-action-next:hover{background:#0b666c!important}
.ec-action-delivered{border:1px solid #059669!important;color:#fff!important;background:#059669!important}.ec-action-delivered:hover{background:#047857!important}
.ec-action-print{border:1px solid #d7e0ea!important;color:#475569!important;background:#fff!important}.ec-action-print:hover{background:#f8fafc!important}
.ec-order-link{text-decoration:none!important}.ec-order-link:hover{text-decoration:underline!important}
@media(max-width:900px){.ec-orders-table .ec-actions-col,.ec-orders-table .ec-actions-cell{min-width:170px!important;width:170px!important}.ec-order-actions>a,.ec-order-actions>button{padding:0 7px!important}}
</style>
<div class="ec-orders-page flex-1 overflow-auto bg-slate-50 p-4 lg:p-8">
@include('store-panel::ecommerce.partials.toast')
<div class="mx-auto max-w-[1600px] space-y-5">
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div>
            <h1 class="text-3xl font-black tracking-tight text-slate-950">E-commerce Order Management</h1>
            <p class="text-sm font-semibold text-slate-500">One workflow for order, payment, stock, shipment and delivery.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('store-panel.ecommerce.delivery_assignments.index') }}" class="inline-flex h-10 items-center rounded-xl border bg-white px-4 text-sm font-black text-slate-700">Delivery Assign</a>
            <a href="{{ route('store-panel.ecommerce.shipments.index') }}" class="inline-flex h-10 items-center rounded-xl border bg-white px-4 text-sm font-black text-slate-700">Shipments</a>
            <a href="{{ route('store-panel.ecommerce.orders.create') }}" class="inline-flex h-10 items-center rounded-xl bg-[#107980] px-4 text-sm font-black text-white">+ New Order</a>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-7" id="statsGrid">
        @foreach ([['total','Total'],['pending','Pending'],['processing','Processing'],['ready','Ready'],['out','Out for Delivery'],['delivered','Delivered'],['due','Due']] as [$key,$label])
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-[11px] font-black uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-1 font-mono text-2xl font-black text-slate-950" data-stat="{{ $key }}">0</div>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b p-4">
            <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-5 2xl:grid-cols-9">
                <input id="searchInput" class="h-10 rounded-xl border px-3 text-sm font-bold xl:col-span-2" placeholder="Order, customer, phone, tracking, transaction...">
                <select id="statusFilter" class="h-10 rounded-xl border px-3 text-sm font-bold">
                    <option value="">All Order Status</option>
                    @foreach($statuses as $s)<option value="{{ $s }}">{{ \App\StorePanel\Services\EcommerceOrderWorkflowService::orderLabel($s) }}</option>@endforeach
                </select>
                <select id="paymentFilter" class="h-10 rounded-xl border px-3 text-sm font-bold">
                    <option value="">All Payment</option><option value="unpaid">Unpaid</option><option value="partial">Partial</option><option value="paid">Paid</option><option value="refunded">Refunded</option>
                </select>
                <select id="deliveryFilter" class="h-10 rounded-xl border px-3 text-sm font-bold">
                    <option value="">All Delivery</option>
                    @foreach($deliveryStatuses as $s)<option value="{{ $s }}">{{ \App\StorePanel\Services\EcommerceOrderWorkflowService::deliveryLabel($s) }}</option>@endforeach
                </select>
                <select id="channelFilter" class="h-10 rounded-xl border px-3 text-sm font-bold"><option value="">All Channels</option>@foreach($channels as $channel)<option value="{{ $channel }}">{{ ucfirst($channel) }}</option>@endforeach</select>
                <select id="deliveryManFilter" class="h-10 rounded-xl border px-3 text-sm font-bold"><option value="">All Delivery Men</option>@foreach($deliveryMen as $dm)<option value="{{ $dm->id }}">{{ $dm->full_name }}</option>@endforeach</select>
                <input id="dateFrom" type="date" class="h-10 rounded-xl border px-3 text-sm font-bold" title="Date from">
                <input id="dateTo" type="date" class="h-10 rounded-xl border px-3 text-sm font-bold" title="Date to">
            </div>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    <input id="paymentMethod" class="h-9 w-48 rounded-xl border px-3 text-xs font-bold" placeholder="Payment method">
                    <select id="perPage" class="h-9 rounded-xl border px-3 text-xs font-bold"><option>20</option><option>50</option><option>100</option></select>
                </div>
                <button id="clearFilters" type="button" class="h-9 rounded-xl border bg-white px-4 text-xs font-black text-slate-700">Clear Filters</button>
            </div>
        </div>

        <div id="loadError" class="hidden m-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700">
            Could not load orders. <button type="button" id="retryBtn" class="underline">Retry</button>
        </div>
        <div class="overflow-x-auto p-4">
            <table class="ec-orders-table w-full min-w-[1280px] text-sm" data-no-sl="1">
                <thead><tr id="ordersHeaderRow">
                    <th data-col="sl" class="ec-sl-col p-3">SL</th>
                    <th data-col="order" class="ec-order-col p-3 text-left">Order</th>
                    <th data-col="customer" class="ec-customer-col p-3 text-left">Customer</th>
                    <th data-col="total" class="p-3 text-right">Total</th>
                    <th data-col="paid" class="p-3 text-right">Paid</th>
                    <th data-col="due" class="p-3 text-right">Due</th>
                    <th data-col="status" class="ec-status-col p-3 text-center">Order / Payment</th>
                    <th data-col="delivery" class="ec-delivery-col p-3 text-center">Delivery</th>
                    <th data-col="actions" class="ec-actions-col p-3 text-left">Actions</th>
                </tr></thead>
                <tbody id="tbody"></tbody>
            </table>
            <div class="mt-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between"><div id="totalText" class="text-sm font-semibold text-slate-500"></div><div id="paginationWrap"></div></div>
        </div>
    </div>
</div>
</div>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const fetchUrl = @json(route('store-panel.ecommerce.orders.fetch'));
    const csrf = @json(csrf_token());
    const controls = ['searchInput','statusFilter','paymentFilter','deliveryFilter','channelFilter','deliveryManFilter','dateFrom','dateTo','paymentMethod','perPage'];
    let timer = null, controller = null;

    function normalizeOrdersTable(){
        const table=document.querySelector('.ec-orders-table');
        const row=$('ordersHeaderRow') || table?.querySelector('thead tr');
        if(!table || !row) return;

        // This table intentionally owns its SL column. Remove any legacy/global
        // auto-generated serial cells before checking the exact structure.
        row.querySelectorAll('th.sp-auto-sl').forEach(th=>th.remove());
        table.querySelectorAll('tbody tr').forEach(tr=>{
            tr.querySelectorAll('td.sp-auto-sl').forEach(td=>td.remove());
        });

        const expected=['sl','order','customer','total','paid','due','status','delivery','actions'];
        const current=[...row.querySelectorAll('th')].map(th=>th.dataset.col||th.textContent.trim().toLowerCase().replace(/\s*\/\s*/g,'_').replace(/\s+/g,'_'));
        if(current.join('|')!==expected.join('|')){
            row.innerHTML='<th data-col="sl" class="ec-sl-col p-3">SL</th><th data-col="order" class="ec-order-col p-3 text-left">Order</th><th data-col="customer" class="ec-customer-col p-3 text-left">Customer</th><th data-col="total" class="p-3 text-right">Total</th><th data-col="paid" class="p-3 text-right">Paid</th><th data-col="due" class="p-3 text-right">Due</th><th data-col="status" class="ec-status-col p-3 text-center">Order / Payment</th><th data-col="delivery" class="ec-delivery-col p-3 text-center">Delivery</th><th data-col="actions" class="ec-actions-col p-3 text-left">Actions</th>';
        }
    }

    function readFilters() {
        return {q:$('searchInput').value.trim(),status:$('statusFilter').value,payment_status:$('paymentFilter').value,delivery_status:$('deliveryFilter').value,channel:$('channelFilter').value,delivery_man_id:$('deliveryManFilter').value,date_from:$('dateFrom').value,date_to:$('dateTo').value,payment_method:$('paymentMethod').value.trim(),per_page:$('perPage').value};
    }
    function applyFromUrl(){ const p=new URLSearchParams(location.search); const map={q:'searchInput',status:'statusFilter',payment_status:'paymentFilter',delivery_status:'deliveryFilter',channel:'channelFilter',delivery_man_id:'deliveryManFilter',date_from:'dateFrom',date_to:'dateTo',payment_method:'paymentMethod',per_page:'perPage'}; Object.entries(map).forEach(([k,id])=>{if(p.has(k)) $(id).value=p.get(k)}); }
    function urlFor(page){ const p=new URLSearchParams(); Object.entries(readFilters()).forEach(([k,v])=>{if(v) p.set(k,v)}); if(page>1)p.set('page',page); return fetchUrl+'?'+p.toString(); }
    async function load(page=1){
        if(controller) controller.abort(); controller=new AbortController();
        $('loadError').classList.add('hidden'); $('tbody').innerHTML='<tr><td colspan="9" class="p-8 text-center text-slate-500">Loading orders...</td></tr>';
        const browserUrl=new URL(location.href); browserUrl.search=''; const filterParams=new URLSearchParams(urlFor(page).split('?')[1]||''); filterParams.forEach((v,k)=>browserUrl.searchParams.set(k,v)); history.replaceState(null,'',browserUrl);
        try{
            const res=await fetch(urlFor(page),{headers:{Accept:'application/json'},signal:controller.signal});
            const body=await res.json(); if(!res.ok||!body.ok) throw new Error(body.message||'Load failed');
            $('tbody').innerHTML=body.rows_html||''; $('paginationWrap').innerHTML=body.pagination_html||''; $('totalText').textContent=(body.total||0)+' order(s)';
            Object.entries(body.stats||{}).forEach(([k,v])=>{const el=document.querySelector('[data-stat="'+k+'"]'); if(el) el.textContent=k==='due'?Number(v||0).toFixed(2):v;});
        }catch(e){ if(e.name==='AbortError')return; $('tbody').innerHTML=''; $('loadError').classList.remove('hidden'); }
    }
    async function quickStatus(btn){
        if(!confirm(btn.dataset.confirm||('Change order to '+btn.dataset.label+'?')))return;
        btn.disabled=true;
        try{const res=await fetch(btn.dataset.url,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({order_status:btn.dataset.status,idempotency_key:'list-'+btn.dataset.order+'-'+btn.dataset.status})}); const b=await res.json(); if(!res.ok||!b.ok)throw new Error(b.message||Object.values(b.errors||{})?.[0]?.[0]||'Update failed'); await load(Number(new URLSearchParams(location.search).get('page')||1));}catch(e){alert(e.message)}finally{btn.disabled=false;}
    }
    controls.forEach(id=>$(id).addEventListener(id==='searchInput'||id==='paymentMethod'?'input':'change',()=>{clearTimeout(timer);timer=setTimeout(()=>load(1),id==='searchInput'||id==='paymentMethod'?320:10)}));
    $('clearFilters').onclick=()=>{controls.forEach(id=>{if(id==='perPage')$(id).value='20';else $(id).value=''});load(1)}; $('retryBtn').onclick=()=>load(Number(new URLSearchParams(location.search).get('page')||1));
    document.addEventListener('click',e=>{const p=e.target.closest('[data-page]');if(p){e.preventDefault();load(Number(p.dataset.page||1));return;} const q=e.target.closest('[data-quick-status]');if(q){e.preventDefault();quickStatus(q);}});
    normalizeOrdersTable(); applyFromUrl(); load(Number(new URLSearchParams(location.search).get('page')||1));
})();
</script>
@endsection
