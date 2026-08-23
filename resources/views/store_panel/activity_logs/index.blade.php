@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page">
    <div class="sp-page-head"><div><h1>Store Activity Log</h1><p>Track Store Panel page views, reports, creates, updates, deletes, prints and exports by user.</p></div></div>
    <div class="sp-form-panel mb-2">
        <div class="sp-form-grid sp-form-grid-6">
            <div class="sp-field sp-col-span-2"><label>Search</label><input id="logQ" placeholder="User, route, URL, IP"></div>
            <div class="sp-field"><label>Method</label><select id="logMethod"><option value="">All</option><option>GET</option><option>POST</option><option>PUT</option><option>PATCH</option><option>DELETE</option></select></div>
            <div class="sp-field"><label>Actor</label><select id="logActor"><option value="">All</option><option value="vendor">Vendor</option><option value="vendor_employee">Employee</option><option value="admin">Admin</option></select></div>
            <div class="sp-field"><label>Event</label><select id="logEvent"><option value="">All</option><option value="view">View</option><option value="report">Report</option><option value="create/action">Create / Action</option><option value="update">Update</option><option value="delete">Delete</option><option value="print">Print</option><option value="export">Export</option></select></div>
            <div class="sp-field"><label>Rows</label><select id="logPer"><option>25</option><option>50</option><option>100</option></select></div>
            <div class="sp-field"><label>From</label><input id="logFrom" type="date"></div>
            <div class="sp-field"><label>To</label><input id="logTo" type="date"></div>
        </div>
    </div>
    <div class="sp-table-card">
        <div class="overflow-x-auto"><table class="sp-table min-w-[1100px]"><thead><tr><th>SL</th><th>Date / Time</th><th>User</th><th>Event</th><th>Method</th><th>Activity</th><th>Route</th><th>Status</th><th>IP</th><th class="text-right">Time</th><th>Details</th></tr></thead><tbody id="activityRows"><tr><td colspan="11" class="text-center">Loading...</td></tr></tbody></table></div>
        <div class="sp-table-footer"><span id="activityTotal">Loading...</span><div id="activityPagination"></div></div>
    </div>
</div>
<div id="activityDetailModal" class="fixed inset-0 z-[9999] hidden bg-black/40 p-4"><div class="mx-auto mt-10 max-w-3xl bg-white border shadow-xl"><div class="flex items-center justify-between border-b p-2"><b>Activity Details</b><button type="button" data-close-log>Close</button></div><pre id="activityDetail" class="max-h-[70vh] overflow-auto whitespace-pre-wrap p-3 text-xs"></pre></div></div>
@endsection
@push('script')
<script>
(() => {
    let currentPage = 1, timer = null, controller = null;
    const val = id => document.getElementById(id)?.value || '';
    const load = async (page = 1) => {
        currentPage = page;
        controller?.abort(); controller = new AbortController();
        const p = new URLSearchParams({page, q:val('logQ'), method:val('logMethod'), actor_type:val('logActor'), event_type:val('logEvent'), from_date:val('logFrom'), to_date:val('logTo'), per_page:val('logPer')});
        document.getElementById('activityRows').innerHTML='<tr><td colspan="11" class="text-center">Loading...</td></tr>';
        try {
            const r = await fetch(`{{ route('store-panel.activity-logs.fetch') }}?${p}`, {headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},signal:controller.signal});
            const d = await r.json(); if(!r.ok||!d.ok) throw new Error('Failed to load activity log.');
            document.getElementById('activityRows').innerHTML=d.rows_html;
            document.getElementById('activityPagination').innerHTML=d.pagination_html;
            document.getElementById('activityTotal').textContent=`${Number(d.total||0).toLocaleString()} activity record(s)`;
        } catch(e) { if(e.name!=='AbortError') document.getElementById('activityRows').innerHTML=`<tr><td colspan="11" class="text-center">${e.message}</td></tr>`; }
    };
    ['logMethod','logActor','logEvent','logFrom','logTo','logPer'].forEach(id=>document.getElementById(id)?.addEventListener('change',()=>load(1)));
    document.getElementById('logQ')?.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>load(1),250)});
    document.addEventListener('click', e => {
        const page=e.target.closest('[data-page]'); if(page){e.preventDefault();load(Number(page.dataset.page)||1);return;}
        const detail=e.target.closest('[data-log-detail]'); if(detail){let text='No request data'; try { text = decodeURIComponent(escape(atob(detail.dataset.logDetail || ''))) || text; } catch(_) {} document.getElementById('activityDetail').textContent=text;document.getElementById('activityDetailModal').classList.remove('hidden');}
        if(e.target.closest('[data-close-log]')) document.getElementById('activityDetailModal').classList.add('hidden');
    });
    load();
})();
</script>
@endpush
