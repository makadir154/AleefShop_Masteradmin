@extends('store-panel::layouts.app')
@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">@include('store-panel::ecommerce.partials.toast')
<div class="mx-auto space-y-6">
    <div><h1 class="text-3xl font-bold tracking-tight">Coupons</h1><p class="text-gray-500">Create store coupons. Admin/global coupons are visible but read-only.</p></div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="border-2 border-gray-200 bg-white">
            <div class="p-5 border-b font-bold">Coupon Form</div>
            <form id="mainForm" class="p-5 space-y-4">@csrf
                <div><label class="text-sm font-medium">Title</label><input name="title" class="w-full h-10 border-2 px-3"><p data-err="title" class="hidden text-sm text-red-600"></p></div>
                <div><label class="text-sm font-medium">Code</label><input name="code" class="w-full h-10 border-2 px-3"><p data-err="code" class="hidden text-sm text-red-600"></p></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-sm font-medium">Discount Type</label><select name="discount_type" class="w-full h-10 border-2 px-3"><option value="amount">Flat</option><option value="percentage">Percent</option></select></div>
                    <div><label class="text-sm font-medium">Discount</label><input name="discount" type="number" min="0" step="0.01" class="w-full h-10 border-2 px-3"><p data-err="discount" class="hidden text-sm text-red-600"></p></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-sm font-medium">Minimum Purchase</label><input name="min_purchase" type="number" min="0" step="0.01" class="w-full h-10 border-2 px-3"></div>
                    <div><label class="text-sm font-medium">Max Discount</label><input name="max_discount" type="number" min="0" step="0.01" class="w-full h-10 border-2 px-3"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-sm font-medium">Usage Limit</label><input name="limit" type="number" min="1" class="w-full h-10 border-2 px-3"></div>
                    <div><label class="text-sm font-medium">Coupon Type</label><input name="coupon_type" value="default" class="w-full h-10 border-2 px-3"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-sm font-medium">Start Date</label><input name="start_date" type="date" class="w-full h-10 border-2 px-3"></div>
                    <div><label class="text-sm font-medium">Expire Date</label><input name="expire_date" type="date" class="w-full h-10 border-2 px-3"><p data-err="expire_date" class="hidden text-sm text-red-600"></p></div>
                </div>
                <label class="flex items-center gap-2"><input type="checkbox" name="status" value="1" checked> Active</label>
                <div class="grid grid-cols-2 gap-2"><button id="btnSave" class="h-10 bg-gray-900 text-white font-bold">Save</button><button type="button" id="btnReset" class="h-10 border-2">Reset</button></div>
            </form>
        </div>
        <div class="lg:col-span-2 border-2 border-gray-200 bg-white">
            <div class="p-5 border-b flex justify-between gap-3"><div class="font-bold">Coupon List</div><input id="searchInput" placeholder="Search code/title..." class="h-10 border-2 px-3"></div>
            <div class="p-5 overflow-x-auto"><table class="w-full text-sm"><thead class="bg-gray-100"><tr><th class="p-3 text-left">SL</th><th class="p-3 text-left">Coupon</th><th class="p-3">Type</th><th class="p-3 text-right">Value</th><th class="p-3">Validity</th><th class="p-3 text-right">Actions</th></tr></thead><tbody id="tbody"></tbody></table><div class="mt-4 flex justify-between"><div id="totalText" class="text-sm text-gray-500"></div><div id="paginationWrap"></div></div></div>
        </div>
    </div>
</div></div>
<script>
const couponRoutes = {
    fetch: @json(route('store-panel.ecommerce.coupons.fetch')),
    store: @json(route('store-panel.ecommerce.coupons.store')),
    update: @json(route('store-panel.ecommerce.coupons.update', ['coupon' => '__ID__'])),
    destroy: @json(route('store-panel.ecommerce.coupons.destroy', ['coupon' => '__ID__']))
};
(function(){
let currentPage=1,q='',editId='';
const tbody=document.getElementById('tbody'),pag=document.getElementById('paginationWrap'),total=document.getElementById('totalText'),form=document.getElementById('mainForm');
const urlFor=(tpl,id)=>tpl.replace('__ID__',encodeURIComponent(String(id)));
function errClear(){document.querySelectorAll('[data-err]').forEach(e=>{e.classList.add('hidden');e.textContent='';});}
function errShow(errors){errClear();Object.keys(errors||{}).forEach(k=>{let e=document.querySelector(`[data-err="${k}"]`);if(e){e.classList.remove('hidden');e.textContent=errors[k][0];}});}
async function load(page=1){currentPage=page;tbody.innerHTML='<tr><td colspan="6" class="p-6 text-center text-gray-500">Loading...</td></tr>';let r=await fetch(couponRoutes.fetch+'?page='+page+'&q='+encodeURIComponent(q),{headers:{Accept:'application/json'}}).then(r=>r.json());tbody.innerHTML=r.rows_html;pag.innerHTML=r.pagination_html;total.textContent=r.total+' total';}
function reset(){form.reset();form.querySelector('[name=status]').checked=true;editId='';document.getElementById('btnSave').textContent='Save';errClear();}
document.getElementById('searchInput')?.addEventListener('input',e=>{clearTimeout(window.couponSearchTimer);window.couponSearchTimer=setTimeout(()=>{q=e.target.value.trim();load(1)},300)});
document.addEventListener('click',e=>{let p=e.target.closest('[data-page]');if(p){e.preventDefault();load(parseInt(p.dataset.page||'1'));}});
document.addEventListener('click',e=>{let b=e.target.closest('[data-edit]');if(!b)return;editId=b.dataset.id;['title','code','discount_type','discount','min_purchase','max_discount','limit','start_date','expire_date','coupon_type'].forEach(name=>{const input=form.querySelector(`[name="${name}"]`);if(input)input.value=b.dataset[name]??'';});form.querySelector('[name=status]').checked=b.dataset.status==='1';document.getElementById('btnSave').textContent='Update';ecomToast('Edit mode enabled');});
document.addEventListener('click',async e=>{let b=e.target.closest('[data-delete]');if(!b)return;if(!confirm('Delete this coupon?'))return;try{let r=await ecomPost(urlFor(couponRoutes.destroy,b.dataset.id),{},'DELETE');ecomToast(r.message||'Deleted');load(currentPage)}catch(x){ecomToast(x.message||'Delete failed','error')}});
form?.addEventListener('submit',async e=>{e.preventDefault();errClear();let fd=new FormData(form),d={};fd.forEach((v,k)=>d[k]=v);d.status=form.querySelector('[name=status]').checked?1:0;try{let r=await ecomPost(editId?urlFor(couponRoutes.update,editId):couponRoutes.store,d,editId?'PUT':'POST');ecomToast(r.message||'Saved');reset();load(currentPage)}catch(x){errShow(x.errors||{});ecomToast(x.message||'Please fix errors','error')}});
document.getElementById('btnReset')?.addEventListener('click',reset);
load();
})();
</script>
@endsection
