<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-black tracking-tight text-gray-900">Restaurant Tables</h1>
                <p class="text-gray-500">Manage dine-in tables, floors, seats and table status.</p>
            </div>
            <button id="btnOpenCreate" class="h-11 px-5 font-bold text-white bg-[#107980] hover:bg-[#0d665d] rounded-xl">+ Add Table</button>
        </div>

        <div class="border-2 border-gray-200 bg-white rounded-2xl overflow-hidden">
            <div class="p-5 border-b border-gray-200 grid grid-cols-1 lg:grid-cols-4 gap-3">
                <input id="searchInput" type="text" placeholder="Search table, floor or note..." class="lg:col-span-2 h-11 border-2 border-gray-200 rounded-xl px-3 focus:outline-none focus:border-[#107980]">
                <select id="statusFilter" class="h-11 border-2 border-gray-200 rounded-xl px-3 focus:outline-none focus:border-[#107980]">
                    <option value="">All Status</option><option value="available">Available</option><option value="occupied">Occupied</option><option value="reserved">Reserved</option><option value="cleaning">Cleaning</option><option value="inactive">Inactive</option>
                </select>
                <input id="floorFilter" type="text" placeholder="Floor filter" class="h-11 border-2 border-gray-200 rounded-xl px-3 focus:outline-none focus:border-[#107980]">
            </div>
            <div class="p-5">
                <div class="flex justify-between mb-4"><strong>Total: <span id="totalText">...</span></strong></div>
                <div id="tableGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4"></div>
                <div id="paginationWrap" class="mt-5"></div>
            </div>
        </div>
    </div>
</div>

<div id="tableModal" class="fixed inset-0 z-[9998] hidden">
    <div class="absolute inset-0 bg-black/40" data-close-modal></div>
    <div class="relative max-w-2xl w-[94%] mx-auto mt-16 bg-white border-2 border-gray-200 rounded-2xl overflow-hidden shadow-2xl">
        <div class="p-5 border-b border-gray-200 flex items-center justify-between">
            <h3 id="modalTitle" class="text-xl font-black">Add Table</h3>
            <button class="h-10 w-10 border-2 border-gray-200 rounded-xl" data-close-modal>✕</button>
        </div>
        <form id="tableForm" class="p-5 space-y-4">
            <input type="hidden" id="table_id">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="text-sm font-bold">Table Name</label><input id="name" class="mt-1 w-full h-11 border-2 border-gray-200 rounded-xl px-3"><p class="text-sm text-red-600 hidden" id="err_name"></p></div>
                <div><label class="text-sm font-bold">Floor</label><input id="floor" class="mt-1 w-full h-11 border-2 border-gray-200 rounded-xl px-3"><p class="text-sm text-red-600 hidden" id="err_floor"></p></div>
                <div><label class="text-sm font-bold">Seats</label><input id="seats" type="number" value="2" min="1" class="mt-1 w-full h-11 border-2 border-gray-200 rounded-xl px-3"><p class="text-sm text-red-600 hidden" id="err_seats"></p></div>
                <div><label class="text-sm font-bold">Status</label><select id="status" class="mt-1 w-full h-11 border-2 border-gray-200 rounded-xl px-3"><option value="available">Available</option><option value="occupied">Occupied</option><option value="reserved">Reserved</option><option value="cleaning">Cleaning</option><option value="inactive">Inactive</option></select><p class="text-sm text-red-600 hidden" id="err_status"></p></div>
                <div><label class="text-sm font-bold">Running Amount</label><input id="running_amount" type="number" step="0.01" value="0" class="mt-1 w-full h-11 border-2 border-gray-200 rounded-xl px-3"><p class="text-sm text-red-600 hidden" id="err_running_amount"></p></div>
                <div><label class="text-sm font-bold">Sort Order</label><input id="sort_order" type="number" value="0" class="mt-1 w-full h-11 border-2 border-gray-200 rounded-xl px-3"><p class="text-sm text-red-600 hidden" id="err_sort_order"></p></div>
            </div>
            <div><label class="text-sm font-bold">Note</label><input id="note" class="mt-1 w-full h-11 border-2 border-gray-200 rounded-xl px-3"><p class="text-sm text-red-600 hidden" id="err_note"></p></div>
            <button id="btnSave" class="w-full h-12 bg-[#107980] text-white font-black rounded-xl">Save Table</button>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
<script>
(function(){
$.ajaxSetup({headers:{"X-CSRF-TOKEN":$('meta[name="csrf-token"]').attr('content')}});
const routes={fetch:"<?php echo e(route('store-panel.restaurant.tables.fetch')); ?>",store:"<?php echo e(route('store-panel.restaurant.tables.store')); ?>",base:"<?php echo e(url('/store-erp/restaurant-tables')); ?>/"};
function toast(msg,type='success'){const c=type==='error'?'border-red-200 text-red-700':'border-green-200 text-green-700';const t=$(`<div class="px-4 py-3 border-2 ${c} bg-white shadow rounded-xl">${msg}</div>`);$('#toastContainer').append(t);setTimeout(()=>t.fadeOut(200,()=>t.remove()),2500)}
function clearErrors(){$('[id^="err_"]').addClass('hidden').text('')}
function showErrors(e){clearErrors();Object.keys(e||{}).forEach(k=>$(`#err_${k}`).removeClass('hidden').text(e[k][0]))}
function data(){return{name:$('#name').val(),floor:$('#floor').val(),seats:$('#seats').val(),status:$('#status').val(),running_amount:$('#running_amount').val(),sort_order:$('#sort_order').val(),note:$('#note').val()}}
function openModal(d=null){clearErrors();if(d){$('#modalTitle').text('Edit Table');$('#table_id').val(d.id);$('#name').val(d.name);$('#floor').val(d.floor||'');$('#seats').val(d.seats);$('#status').val(d.status);$('#running_amount').val(d.running_amount||0);$('#sort_order').val(d.sort_order||0);$('#note').val(d.note||'');$('#btnSave').text('Update Table')}else{$('#modalTitle').text('Add Table');$('#table_id').val('');$('#tableForm')[0].reset();$('#seats').val(2);$('#status').val('available');$('#running_amount').val(0);$('#sort_order').val(0);$('#btnSave').text('Save Table')}$('#tableModal').removeClass('hidden')}
function closeModal(){$('#tableModal').addClass('hidden')}
$(document).on('click','[data-close-modal]',closeModal);$('#btnOpenCreate').on('click',()=>openModal());
let currentPage=1,req=null,timer=null;function loadList(page=1){currentPage=page;if(req)req.abort();$('#tableGrid').html('<div class="col-span-full py-10 text-center text-gray-500">Loading...</div>');req=$.get(routes.fetch,{page,q:$('#searchInput').val(),status:$('#statusFilter').val(),floor:$('#floorFilter').val()}).done(r=>{$('#tableGrid').html(r.rows_html);$('#paginationWrap').html(r.pagination_html);$('#totalText').text(r.total)}).fail(x=>{if(x.statusText!=='abort')toast('Failed to load tables','error')})}
loadList();$('#searchInput,#floorFilter').on('input',()=>{clearTimeout(timer);timer=setTimeout(()=>loadList(1),300)});$('#statusFilter').on('change',()=>loadList(1));
$(document).on('click','[data-page]',function(e){e.preventDefault();loadList(parseInt($(this).data('page'),10))});$(document).on('click','[data-edit]',function(){openModal($(this).data('item'))});$(document).on('click','[data-delete]',function(){if(!confirm('Delete this table?'))return;$.ajax({url:routes.base+$(this).data('id'),type:'DELETE'}).done(r=>{toast(r.message);loadList(currentPage)}).fail(()=>toast('Delete failed','error'))});
$('#tableForm').on('submit',function(e){e.preventDefault();const id=$('#table_id').val();$.ajax({url:id?routes.base+id:routes.store,type:id?'PUT':'POST',data:data()}).done(r=>{toast(r.message);closeModal();loadList(currentPage)}).fail(x=>{if(x.status===422)showErrors(x.responseJSON.errors);toast(x.responseJSON?.message||'Save failed','error')})});
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_tables/index.blade.php ENDPATH**/ ?>