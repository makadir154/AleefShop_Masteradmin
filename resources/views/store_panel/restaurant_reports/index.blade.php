@extends('store-panel::layouts.app')
@section('content')
<div class="p-4 space-y-3">
    <div>
        <h1 class="text-xl font-bold">Restaurant Reports</h1>
        <p class="text-gray-500">Restaurant-only menu sales, kitchen, production, purchase, VAT and profit reports.</p>
    </div>
    <div class="bg-white border rounded-lg p-3 flex flex-wrap gap-2 items-end">
        <div><label class="block">Report</label><select id="report" class="sp-input min-w-[220px]">@foreach($reports as $k=>$v)<option value="{{ $k }}" @selected($selected===$k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="block">Period</label><select id="period" class="sp-input"><option value="today">Today</option><option value="this_month" selected>This Month</option><option value="last_month">Last Month</option><option value="this_year">This Year</option><option value="custom">Custom Date</option></select></div>
        <div><label class="block">From</label><input id="from" type="date" class="sp-input" value="{{ now()->startOfMonth()->toDateString() }}"></div>
        <div><label class="block">To</label><input id="to" type="date" class="sp-input" value="{{ now()->toDateString() }}"></div>
        <button id="generate" class="btn-primary" type="button">Generate</button>
        <a id="printBtn" class="btn-primary opacity-50 pointer-events-none" target="_blank">Print</a>
        <a id="exportBtn" class="btn-primary opacity-50 pointer-events-none">Excel</a>
    </div>
    <div id="paper" class="bg-white border rounded-lg p-4"><div class="text-center text-gray-500 py-10">Select report and click Generate.</div></div>
</div>
@endsection
@push('script')
<script>
(()=>{
    const iso=d=>{const x=new Date(d.getTime()-d.getTimezoneOffset()*60000);return x.toISOString().slice(0,10)};
    function applyPeriod(){
        const now=new Date(), y=now.getFullYear(), m=now.getMonth(); let f,t;
        if(period.value==='today'){f=t=now;}
        else if(period.value==='this_month'){f=new Date(y,m,1);t=now;}
        else if(period.value==='last_month'){f=new Date(y,m-1,1);t=new Date(y,m,0);}
        else if(period.value==='this_year'){f=new Date(y,0,1);t=now;}
        else return;
        from.value=iso(f);to.value=iso(t);
    }
    period.onchange=()=>{applyPeriod();};
    [from,to].forEach(x=>x.onchange=()=>{period.value='custom'});
    async function go(){
        generate.disabled=true;
        let r=report.value,u=new URL("{{ url('/store-erp/restaurant-reports/data') }}/"+r,location.origin);
        u.searchParams.set('from',from.value);u.searchParams.set('to',to.value);
        try{
            let x=await fetch(u,{headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}),j=await x.json().catch(()=>({}));
            if(!x.ok||!j.ok)throw new Error(j.message||'Failed to generate report.');
            paper.innerHTML=j.html;printBtn.href=j.print_url;exportBtn.href=j.export_url;
            [printBtn,exportBtn].forEach(b=>b.classList.remove('opacity-50','pointer-events-none'));
        }catch(e){paper.innerHTML='<div class="text-red-600">'+String(e.message||e)+'</div>'}
        finally{generate.disabled=false}
    }
    generate.onclick=go;
})();
</script>
@endpush
