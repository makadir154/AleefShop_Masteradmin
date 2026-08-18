@extends('store-panel::layouts.app')
@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8"><meta name="csrf-token" content="{{ csrf_token() }}">@include('store-panel::ecommerce.partials.toast')
<div class="mx-auto space-y-6">
    <div><h1 class="text-3xl font-bold tracking-tight">Coupons</h1><p class="text-gray-500">Create flat or percent coupon codes.</p></div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="border-2 border-gray-200 bg-white">
            <div class="p-5 border-b font-bold">Form</div>
            <form id="mainForm" class="p-5 space-y-4">@csrf

<div><label>Code</label><input name="code" class="w-full h-10 border-2 px-3"><p data-err="code" class="hidden text-sm text-red-600"></p></div>
<div><label>Name</label><input name="name" class="w-full h-10 border-2 px-3"></div>
<select name="type" class="w-full h-10 border-2 px-3"><option value="flat">Flat</option><option value="percent">Percent</option></select>
<div class="grid grid-cols-2 gap-3"><input name="value" type="number" step="0.01" placeholder="Value" class="h-10 border-2 px-3"><input name="minimum_order_amount" type="number" step="0.01" placeholder="Minimum" class="h-10 border-2 px-3"></div>
<div class="grid grid-cols-2 gap-3"><input name="maximum_discount" type="number" step="0.01" placeholder="Max Discount" class="h-10 border-2 px-3"><input name="usage_limit" type="number" placeholder="Usage Limit" class="h-10 border-2 px-3"></div>
<div class="grid grid-cols-2 gap-3"><input name="starts_at" type="date" class="h-10 border-2 px-3"><input name="expires_at" type="date" class="h-10 border-2 px-3"></div>
<label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>

                <div class="grid grid-cols-2 gap-2"><button id="btnSave" class="h-10 bg-gray-900 text-white font-bold">Save</button><button type="button" id="btnReset" class="h-10 border-2">Reset</button></div>
            </form>
        </div>
        <div class="lg:col-span-2 border-2 border-gray-200 bg-white">
            <div class="p-5 border-b flex justify-between"><div class="font-bold">List</div><input id="searchInput" placeholder="Search..." class="h-10 border-2 px-3"></div>
            <div class="p-5 overflow-x-auto"><table class="w-full text-sm"><thead class="bg-gray-100"><tr><th class="p-3 text-left">Coupon</th><th class="p-3">Type</th><th class="p-3 text-right">Value</th><th class="p-3">Validity</th><th class="p-3 text-right">Actions</th></tr></thead><tbody id="tbody"></tbody></table><div class="mt-4 flex justify-between"><div id="totalText" class="text-sm text-gray-500"></div><div id="paginationWrap"></div></div></div>
        </div>
    </div>
</div></div>
<script>const fetchUrl='{{ route('store-panel.ecommerce.coupons.fetch') }}', storeUrl='{{ route('store-panel.ecommerce.coupons.store') }}', baseUrl='{{ url('/store-erp/ecommerce/coupons') }}';</script>

<script>
(function(){
let currentPage=1,q='',editId='';const tbody=document.getElementById('tbody'),pag=document.getElementById('paginationWrap'),total=document.getElementById('totalText'),form=document.getElementById('mainForm');
function errClear(){document.querySelectorAll('[data-err]').forEach(e=>{e.classList.add('hidden');e.textContent='';});}
function errShow(errors){errClear();Object.keys(errors||{}).forEach(k=>{let e=document.querySelector(`[data-err="${k}"]`);if(e){e.classList.remove('hidden');e.textContent=errors[k][0];}});}
async function load(page=1){currentPage=page;tbody.innerHTML='<tr><td colspan="20" class="p-6 text-center text-gray-500">Loading...</td></tr>';let r=await fetch(fetchUrl+'?page='+page+'&q='+encodeURIComponent(q),{headers:{Accept:'application/json'}}).then(r=>r.json());tbody.innerHTML=r.rows_html;pag.innerHTML=r.pagination_html;total.textContent=r.total+' total';}
document.getElementById('searchInput')?.addEventListener('input',e=>{clearTimeout(window.tt);window.tt=setTimeout(()=>{q=e.target.value.trim();load(1)},300)});
document.addEventListener('click',e=>{let p=e.target.closest('[data-page]');if(p){e.preventDefault();load(parseInt(p.dataset.page));}});
document.addEventListener('click',e=>{let b=e.target.closest('[data-edit]');if(!b)return;editId=b.dataset.id;form.querySelectorAll('[name]').forEach(i=>{if(i.name==='_token')return;if(i.type==='checkbox')i.checked=(b.dataset[i.name]=='1');else i.value=b.dataset[i.name]??'';});document.getElementById('btnSave').textContent='Update';ecomToast('Edit mode enabled');});
document.addEventListener('click',async e=>{let b=e.target.closest('[data-delete]');if(!b)return;if(!confirm('Delete this record?'))return;try{let r=await ecomPost(baseUrl+'/'+b.dataset.id,{},'DELETE');ecomToast(r.message||'Deleted');load(currentPage)}catch(x){ecomToast(x.message||'Delete failed','error')}});
form?.addEventListener('submit',async e=>{e.preventDefault();errClear();let fd=new FormData(form),d={};fd.forEach((v,k)=>d[k]=v);form.querySelectorAll('input[type=checkbox]').forEach(c=>d[c.name]=c.checked?1:0);try{let r=await ecomPost(editId?baseUrl+'/'+editId:storeUrl,d,editId?'PUT':'POST');ecomToast(r.message||'Saved');form.reset();editId='';document.getElementById('btnSave').textContent='Save';load(currentPage)}catch(x){errShow(x.errors||{});ecomToast(x.message||'Please fix errors','error')}});
document.getElementById('btnReset')?.addEventListener('click',()=>{form.reset();editId='';document.getElementById('btnSave').textContent='Save';errClear();});
load();
})();
</script>

@endsection
