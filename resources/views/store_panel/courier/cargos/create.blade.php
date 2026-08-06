@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto bg-gray-100 p-4 lg:p-5 text-[13px] text-gray-900">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .c-card{background:#fff;border:1px solid #d7dde5;border-radius:10px;box-shadow:0 8px 22px rgba(15,23,42,.04)}
        .c-title{font-size:20px;font-weight:800;letter-spacing:-.02em}.c-sub{font-size:12px;font-weight:600;color:#64748b}
        .c-label{font-size:12px;font-weight:800;color:#334155;margin-bottom:4px;display:block}.c-in,.c-sel,.c-text{height:34px;border:1px solid #cbd5e1;border-radius:7px;padding:0 9px;background:#fff;width:100%;font-size:13px}.c-text{height:64px;padding:8px}.c-btn{height:34px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;padding:0 12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center}.c-btn-p{background:#111827;color:#fff;border-color:#111827}.c-btn:disabled{opacity:.55}.num{font-variant-numeric:tabular-nums}
    </style>
    <div class="mx-auto max-w-[1500px] space-y-4">
        <div class="c-card p-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div><div class="c-title">Load Cargo</div><div class="c-sub">Select route and load booked shipments into one cargo manifest.</div></div>
            <div class="flex flex-wrap gap-2">@include('store-panel::courier.partials.nav')<a href="{{ route('store-panel.courier.cargos.index') }}" class="c-btn">Back</a></div>
        </div>

        <div id="toast" class="hidden c-card p-3 font-bold"></div>

        <form id="cargoForm" class="grid gap-4 xl:grid-cols-12">
            <div class="xl:col-span-4 space-y-4">
                <div class="c-card p-4 space-y-3">
                    <div class="font-black text-base">Cargo Information</div>
                    <div><label class="c-label">Cargo Date *</label><input type="date" id="cargo_date" class="c-in" value="{{ date('Y-m-d') }}"></div>
                    <div><label class="c-label">Source Branch *</label><select id="source_branch_id" class="c-sel"><option value="">Select source</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }} — {{ $b->code }}</option>@endforeach</select></div>
                    <div><label class="c-label">Destination Branch *</label><select id="destination_branch_id" class="c-sel"><option value="">Select destination</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }} — {{ $b->code }}</option>@endforeach</select></div>
                    <div><label class="c-label">Vehicle No</label><input id="vehicle_no" class="c-in" placeholder="Truck / bus / transport no"></div>
                    <div class="grid grid-cols-2 gap-2"><div><label class="c-label">Driver Name</label><input id="driver_name" class="c-in"></div><div><label class="c-label">Driver Phone</label><input id="driver_phone" class="c-in"></div></div>
                    <div><label class="c-label">Note</label><textarea id="note" class="c-text" placeholder="Cargo note"></textarea></div>
                    <div class="border rounded-lg p-3 bg-gray-50 grid grid-cols-3 gap-2 text-center">
                        <div><div class="c-sub">Selected</div><div id="selectedCount" class="font-black text-lg num">0</div></div>
                        <div><div class="c-sub">Weight</div><div id="selectedWeight" class="font-black text-lg num">0.00</div></div>
                        <div><div class="c-sub">Charge</div><div id="selectedCharge" class="font-black text-lg num">0.00</div></div>
                    </div>
                    <button type="button" id="btnSave" class="c-btn c-btn-p w-full">Save Cargo & Print Slip</button>
                </div>
            </div>

            <div class="xl:col-span-8 c-card overflow-hidden">
                <div class="p-4 border-b grid gap-2 lg:grid-cols-4">
                    <input id="search" class="c-in lg:col-span-2" placeholder="Search tracking, sender, receiver, phone...">
                    <button type="button" id="btnLoad" class="c-btn">Load Eligible Shipments</button>
                    <button type="button" id="btnSelectAll" class="c-btn">Select All</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b"><tr><th class="p-3 w-10"></th><th class="p-3">Tracking</th><th class="p-3">Sender</th><th class="p-3">Receiver</th><th class="p-3">Route</th><th class="p-3 text-right">Weight</th><th class="p-3 text-right">Charge</th></tr></thead>
                        <tbody id="tbody"><tr><td colspan="7" class="p-8 text-center text-gray-500 font-bold">Select source and destination branch, then load shipments.</td></tr></tbody>
                    </table>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('script')
<script>
(function(){
    const CSRF=document.querySelector('meta[name="csrf-token"]').content;
    const $=id=>document.getElementById(id); let rows=[];
    const money=n=>Number(n||0).toFixed(2), clean=s=>String(s||'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    function msg(t,err=false){toast.className='c-card p-3 font-bold '+(err?'text-red-700':'text-green-700');toast.textContent=t;toast.classList.remove('hidden');setTimeout(()=>toast.classList.add('hidden'),3500)}
    function render(){
        if(!rows.length){tbody.innerHTML='<tr><td colspan="7" class="p-8 text-center text-gray-500 font-bold">No eligible shipments found for this route.</td></tr>';calc();return;}
        tbody.innerHTML=rows.map(r=>`<tr class="hover:bg-gray-50"><td class="p-3"><input type="checkbox" class="chk" data-id="${r.id}" data-weight="${r.weight}" data-charge="${r.charge}"></td><td class="p-3"><div class="font-mono font-black">${clean(r.tracking_no)}</div><div class="c-sub">${clean(r.booking_date)}</div></td><td class="p-3">${clean(r.sender)}</td><td class="p-3">${clean(r.receiver)}</td><td class="p-3"><div class="font-bold">${clean(r.route)}</div><div class="c-sub">${clean(r.service)}</div></td><td class="p-3 text-right num">${money(r.weight)}</td><td class="p-3 text-right num">${money(r.charge)}</td></tr>`).join('');
        document.querySelectorAll('.chk').forEach(x=>x.onchange=calc);calc();
    }
    function calc(){let c=0,w=0,ch=0;document.querySelectorAll('.chk:checked').forEach(x=>{c++;w+=Number(x.dataset.weight||0);ch+=Number(x.dataset.charge||0)});selectedCount.textContent=c;selectedWeight.textContent=money(w);selectedCharge.textContent=money(ch)}
    async function load(){
        if(!source_branch_id.value||!destination_branch_id.value){msg('Select source and destination branch first.',true);return;}
        const qs=new URLSearchParams({source_branch_id:source_branch_id.value,destination_branch_id:destination_branch_id.value,q:search.value});
        tbody.innerHTML='<tr><td colspan="7" class="p-8 text-center text-gray-500 font-bold">Loading...</td></tr>';
        const res=await fetch('{{ route('store-panel.courier.cargos.eligible_shipments') }}?'+qs,{headers:{Accept:'application/json'}}).then(r=>r.json());rows=res.items||[];render();
    }
    btnLoad.onclick=load; source_branch_id.onchange=load; destination_branch_id.onchange=load; let tm; search.oninput=()=>{clearTimeout(tm);tm=setTimeout(load,300)};
    btnSelectAll.onclick=()=>{document.querySelectorAll('.chk').forEach(x=>x.checked=true);calc()};
    btnSave.onclick=async()=>{
        const ids=[...document.querySelectorAll('.chk:checked')].map(x=>x.dataset.id);
        if(!ids.length){msg('Select at least one shipment.',true);return;}
        btnSave.disabled=true;btnSave.textContent='Saving...';
        try{const res=await fetch('{{ route('store-panel.courier.cargos.store') }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({cargo_date:cargo_date.value,source_branch_id:source_branch_id.value,destination_branch_id:destination_branch_id.value,vehicle_no:vehicle_no.value,driver_name:driver_name.value,driver_phone:driver_phone.value,note:note.value,shipment_ids:ids})});const data=await res.json();if(!res.ok)throw data;msg(data.message||'Cargo saved');if(data.print_url)window.open(data.print_url,'_blank');setTimeout(()=>location.href=data.redirect_url,600)}catch(e){msg(e.message||Object.values(e.errors||{})?.[0]?.[0]||'Save failed',true);btnSave.disabled=false;btnSave.textContent='Save Cargo & Print Slip'}
    };
})();
</script>
@endpush
