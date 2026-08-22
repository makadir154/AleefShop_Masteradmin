<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto bg-slate-50 p-4 lg:p-8">
    <?php echo $__env->make('store-panel::ecommerce.partials.toast', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="mx-auto max-w-[1500px] space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-3xl font-black tracking-tight text-slate-950">E-commerce Orders</h1>
                <p class="text-sm font-semibold text-slate-500">Manage website/admin orders, user customers, payment and delivery status.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="<?php echo e(route('store-panel.ecommerce.delivery_assignments.index')); ?>" class="inline-flex h-11 items-center rounded-xl border bg-white px-4 text-sm font-black text-slate-700 hover:bg-slate-50">Delivery Assign</a>
                <a href="<?php echo e(route('store-panel.ecommerce.orders.create')); ?>" class="inline-flex h-11 items-center rounded-xl bg-[#107980] px-4 text-sm font-black text-white hover:bg-[#0d665d]">+ New Order</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b p-5 md:flex-row md:items-center md:justify-between">
                <div class="font-black text-slate-900">Order List</div>
                <div class="flex flex-wrap gap-2">
                    <select id="statusFilter" class="h-10 rounded-xl border px-3 text-sm font-bold">
                        <option value="">All Status</option>
                        <?php $__currentLoopData = ['pending','confirmed','processing','packed','shipped','delivered','canceled','returned']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($s); ?>"><?php echo e(ucfirst($s)); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <input id="searchInput" placeholder="Search order/user/phone..." class="h-10 w-72 rounded-xl border px-3 text-sm font-bold">
                </div>
            </div>

            <div class="overflow-x-auto p-5">
                <table class="w-full text-sm">
                    <thead class="bg-slate-100 text-slate-700">
                        <tr>
                            <th class="p-3 text-left">Order</th>
                            <th class="p-3 text-left">User / Customer</th>
                            <th class="p-3 text-right">Total</th>
                            <th class="p-3 text-right">Paid</th>
                            <th class="p-3 text-right">Due</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Delivery</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tbody"></tbody>
                </table>
                <div class="mt-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div id="totalText" class="text-sm font-semibold text-slate-500"></div>
                    <div id="paginationWrap"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentPage = 1, q = '', status = '';
const fetchUrl = '<?php echo e(route('store-panel.ecommerce.orders.fetch')); ?>';
async function load(page = 1){
    currentPage = page;
    tbody.innerHTML = '<tr><td colspan="8" class="p-6 text-center text-slate-500">Loading...</td></tr>';
    const r = await fetch(fetchUrl + '?page=' + page + '&q=' + encodeURIComponent(q) + '&status=' + encodeURIComponent(status), {headers:{Accept:'application/json'}}).then(x=>x.json());
    tbody.innerHTML = r.rows_html;
    paginationWrap.innerHTML = r.pagination_html;
    totalText.textContent = (r.total || 0) + ' total';
}
searchInput.addEventListener('input', e => { clearTimeout(window.ecomOrderTimer); window.ecomOrderTimer = setTimeout(()=>{ q = e.target.value.trim(); load(1); }, 300); });
statusFilter.addEventListener('change', e => { status = e.target.value; load(1); });
document.addEventListener('click', e => { const p = e.target.closest('[data-page]'); if(p){ e.preventDefault(); load(parseInt(p.dataset.page)); } });
load();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/ecommerce/orders/index.blade.php ENDPATH**/ ?>