<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h1 class="text-3xl font-black tracking-tight text-gray-900">Online Order Conversion Queue</h1>
                <p class="text-sm text-gray-500 mt-1">This screen is only for converting storefront orders into <?php echo e($targetPosLabel ?? 'POS'); ?>. Operational status, payment, delivery and refund management are controlled from E-commerce Orders.</p>
            </div>
            <div class="flex gap-2"><a href="<?php echo e(route('store-panel.ecommerce.orders.index')); ?>" class="h-10 px-4 inline-flex items-center border bg-white font-black text-sm">Manage E-commerce Orders</a><a href="<?php echo e(route($targetPosRoute ?? 'store-panel.pos.index')); ?>" class="h-10 px-4 inline-flex items-center bg-gray-900 text-white font-black text-sm">Open <?php echo e($targetPosLabel ?? 'POS'); ?></a></div>
        </div>

        <div class="bg-white border border-gray-200 p-3 grid grid-cols-1 md:grid-cols-12 gap-2">
            <input id="q" class="md:col-span-4 h-10 border border-gray-200 px-3" placeholder="Order ID, customer, phone...">
            <select id="status" class="md:col-span-3 h-10 border border-gray-200 px-3 bg-white">
                <option value="">All order status</option>
                <?php $__currentLoopData = ['pending','confirmed','processing','handover','picked_up','delivered','refund_requested','returned','canceled','refunded','failed']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($st); ?>"><?php echo e(ucfirst(str_replace('_',' ',$st))); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select id="conversion" class="md:col-span-3 h-10 border border-gray-200 px-3 bg-white">
                <option value="pending">Waiting for sale</option>
                <option value="converted">Converted</option>
                <option value="all">All</option>
            </select>
            <button id="reload" class="md:col-span-2 h-10 bg-green-900 text-white font-black">Search</button>
        </div>

        <div class="bg-white border border-gray-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 flex justify-between"><b>Order List</b><span class="text-sm text-gray-500">Total: <b id="total">0</b></span></div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left">SL</th><th class="px-4 py-3 text-left">Order</th><th class="px-4 py-3 text-left">Customer</th>
                        <th class="px-4 py-3 text-left">Items</th><th class="px-4 py-3 text-left">Amount</th>
                        <th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-left">Payment</th>
                        <th class="px-4 py-3 text-left">Date</th><th class="px-4 py-3 text-right">Action</th>
                    </tr>
                    </thead>
                    <tbody id="rows"><tr><td colspan="9" class="px-4 py-10 text-center text-gray-500">Loading...</td></tr></tbody>
                </table>
            </div>
            <div id="pagination" class="p-4 border-t border-gray-200"></div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
<script>
(function(){
    const fetchUrl = <?php echo json_encode(route('store-panel.online-orders.fetch'), 15, 512) ?>;
    function load(url = fetchUrl){
        $.get(url, {q: $('#q').val(), status: $('#status').val(), conversion: $('#conversion').val()})
            .done(r => { $('#rows').html(r.rows_html); $('#pagination').html(r.pagination_html); $('#total').text(r.total || 0); })
            .fail(xhr => { const m=xhr.responseJSON?.message || 'Failed to load online orders.'; $('#rows').html('<tr><td colspan="9" class="px-4 py-10 text-center text-red-600">'+$('<div>').text(m).html()+'</td></tr>'); });
    }
    $('#reload,#status,#conversion').on('click change', () => load());
    let t; $('#q').on('input', () => { clearTimeout(t); t=setTimeout(()=>load(),300); });
    $(document).on('click','#pagination a',function(e){e.preventDefault();load(this.href);});
    load();
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/online_orders/index.blade.php ENDPATH**/ ?>