<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-6">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
        <div><h1 class="text-2xl font-bold">Sale Returns</h1><p class="text-gray-500 text-sm">Return items, settlement, exchange products and audit status.</p></div>
        <a href="<?php echo e(route('store-panel.pos_return.screen')); ?>" target="_blank" class="h-10 px-4 bg-teal-700 text-white inline-flex items-center font-bold">+ New Return</a>
    </div>
    <div class="border-2 border-gray-200 bg-white">
        <div class="p-4 border-b border-gray-200 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-7 gap-2">
            <input id="searchInput" class="h-10 px-3 border-2 border-gray-200 xl:col-span-2" placeholder="Return / invoice / customer / product...">
            <select id="customerSelect" class="h-10 px-3 border-2 border-gray-200"><option value="">All Customers</option><?php $__currentLoopData = $customers ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>"><?php echo e($c->name); ?><?php echo e($c->phone?' - '.$c->phone:''); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <select id="modeSelect" class="h-10 px-3 border-2 border-gray-200"><option value="">All Modes</option><option value="refund">Refund</option><option value="exchange">Exchange</option><option value="adjustment">Store Credit</option></select>
            <select id="statusSelect" class="h-10 px-3 border-2 border-gray-200"><option value="">All Status</option><option value="confirmed">Confirmed</option><option value="draft">Draft</option><option value="cancelled">Cancelled / Void</option></select>
            <input id="fromDate" type="date" class="h-10 px-3 border-2 border-gray-200"><input id="toDate" type="date" class="h-10 px-3 border-2 border-gray-200">
            <select id="perPageSelect" class="h-10 px-3 border-2 border-gray-200"><option>10</option><option>20</option><option>30</option><option>50</option><option>100</option></select>
            <button id="btnReset" class="h-10 px-4 border-2 border-gray-200">Reset</button><div id="totalText" class="h-10 flex items-center text-gray-500 text-sm xl:col-span-2"></div>
        </div>
        <div class="p-4 overflow-x-auto">
            <table class="w-full text-sm text-left min-w-[1250px]"><thead class="bg-gray-100"><tr><th class="px-3 py-3">SL</th><th class="px-3 py-3">Return</th><th class="px-3 py-3">Customer</th><th class="px-3 py-3">Invoice</th><th class="px-3 py-3">Items</th><th class="px-3 py-3">Settlement</th><th class="px-3 py-3">Mode / Status</th><th class="px-3 py-3 text-right">Total</th><th class="px-3 py-3 text-right">Actions</th></tr></thead><tbody id="returnTbody" class="divide-y divide-gray-200"></tbody></table>
            <div class="mt-4 flex justify-between gap-3"><div id="pageInfo" class="text-sm text-gray-500"></div><div id="paginationWrap"></div></div>
        </div>
    </div>
</div>

<div id="voidModal" class="fixed inset-0 bg-black/40 z-[9998] hidden items-center justify-center p-4">
    <div class="bg-white border-2 border-gray-300 w-full max-w-lg">
        <div class="px-4 py-3 border-b font-bold flex justify-between"><span>Void Confirmed Return</span><button id="voidClose">×</button></div>
        <div class="p-4 space-y-3"><div class="text-sm text-red-700">Voiding reverses stock, exchange stock, account movements, old due, store credit and loyalty effects. This action requires manager authorization.</div><div><label class="text-sm font-bold">Return</label><div id="voidNo" class="font-mono"></div></div><div><label class="text-sm font-bold">Void Reason *</label><textarea id="voidReason" class="w-full min-h-[80px] px-3 py-2 border-2 border-gray-200"></textarea></div><div><label class="text-sm font-bold">Manager Password *</label><input id="voidPassword" type="password" autocomplete="off" class="w-full h-10 px-3 border-2 border-gray-200"></div><div id="voidError" class="hidden p-2 border border-red-200 text-red-700 text-sm"></div><div class="flex justify-end gap-2"><button id="voidCancel" class="h-10 px-4 border-2 border-gray-200">Cancel</button><button id="voidConfirm" class="h-10 px-4 bg-red-600 text-white font-bold">Void Return</button></div></div>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('script'); ?>
<script>
(function(){
$.ajaxSetup({headers:{'X-CSRF-TOKEN':$('meta[name="csrf-token"]').attr('content')}});
let currentPage=1, req=null, voidId=null;
const state=()=>({q:$('#searchInput').val().trim(),customer_id:$('#customerSelect').val(),mode:$('#modeSelect').val(),status:$('#statusSelect').val(),from_date:$('#fromDate').val(),to_date:$('#toDate').val(),per_page:$('#perPageSelect').val()});
function toast(msg,type='success'){const cls=type==='error'?'border-red-200 text-red-700':'border-green-200 text-green-700';const t=$(`<div class="px-4 py-3 border-2 bg-white ${cls}">${$('<div>').text(msg).html()}</div>`);$('#toastContainer').append(t);setTimeout(()=>t.fadeOut(200,()=>t.remove()),3000)}
function loadList(page=1){currentPage=page;if(req)req.abort();$('#returnTbody').html('<tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>');req=$.get(<?php echo json_encode(route('store-panel.sale_returns.fetch'), 15, 512) ?>,{page,...state()}).done(r=>{$('#returnTbody').html(r.rows_html);$('#paginationWrap').html(r.pagination_html);$('#totalText').text(`${r.total} total`);$('#pageInfo').text(`Showing ${r.meta?.from||0}-${r.meta?.to||0} of ${r.meta?.total||0}`)}).fail(x=>{if(x.statusText!=='abort')toast('Failed to load sale returns','error')})}
let t;$('#searchInput').on('input',()=>{clearTimeout(t);t=setTimeout(()=>loadList(1),300)});$('#customerSelect,#modeSelect,#statusSelect,#fromDate,#toDate,#perPageSelect').on('change',()=>loadList(1));$('#btnReset').on('click',()=>{$('#searchInput,#fromDate,#toDate').val('');$('#customerSelect,#modeSelect,#statusSelect').val('');$('#perPageSelect').val('10');loadList(1)});$(document).on('click','[data-page]',function(e){e.preventDefault();loadList(parseInt($(this).data('page'))||1)});
$(document).on('click','[data-delete]',function(){const id=$(this).data('id');if(!confirm(`Delete draft return ${$(this).data('no')}?`))return;$.ajax({url:`<?php echo e(url('/store-erp/sale-returns')); ?>/${id}`,method:'POST',data:{_method:'DELETE'}}).done(r=>{toast(r.message||'Deleted');loadList(currentPage)}).fail(x=>toast(x.responseJSON?.message||'Delete failed','error'))});
function closeVoid(){voidId=null;$('#voidModal').addClass('hidden').removeClass('flex');$('#voidReason,#voidPassword').val('');$('#voidError').addClass('hidden').text('')}
$(document).on('click','[data-void]',function(){voidId=$(this).data('id');$('#voidNo').text($(this).data('no'));$('#voidModal').removeClass('hidden').addClass('flex')});$('#voidClose,#voidCancel').on('click',closeVoid);$('#voidConfirm').on('click',function(){const reason=$('#voidReason').val().trim(),password=$('#voidPassword').val();if(!reason||!password){$('#voidError').removeClass('hidden').text('Reason and manager password are required.');return}const b=$(this).prop('disabled',true);$.ajax({url:`<?php echo e(url('/store-erp/sale-returns')); ?>/${voidId}/void`,method:'DELETE',contentType:'application/json',data:JSON.stringify({reason,manager_password:password})}).done(r=>{closeVoid();toast(r.message||'Return voided');loadList(currentPage)}).fail(x=>{const e=x.responseJSON?.errors;$('#voidError').removeClass('hidden').text(e?Object.values(e).flat().join(' '):(x.responseJSON?.message||'Void failed'))}).always(()=>b.prop('disabled',false))});
loadList(1);
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/sale_returns/index.blade.php ENDPATH**/ ?>