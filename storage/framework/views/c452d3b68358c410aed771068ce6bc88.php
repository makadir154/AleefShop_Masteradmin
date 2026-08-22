<?php $__env->startSection('content'); ?>
<div class="p-6 space-y-6">
    <h1 class="text-2xl font-black text-slate-900">Warehouse Stocks</h1>
    <?php echo $__env->make('store-panel::inventory._flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="bg-white rounded-2xl shadow p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="warehouse_id" class="border rounded-xl px-3 py-2">
                <option value="">All warehouses</option>
                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($warehouse->id); ?>" <?php if(request('warehouse_id') == $warehouse->id): echo 'selected'; endif; ?>><?php echo e($warehouse->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <label class="flex items-center gap-2"><input type="checkbox" name="low_stock" value="1" <?php if(request('low_stock')): echo 'checked'; endif; ?>> Low stock only</label>
            <button class="bg-slate-900 text-white rounded-xl px-4 py-2 font-bold">Filter</button>
        </form>
    </div>
    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3 text-left">Warehouse</th><th class="p-3 text-left">Product</th><th class="p-3">Variant</th><th class="p-3">Qty</th><th class="p-3">Reserved</th><th class="p-3">Available</th><th class="p-3">Avg Cost</th></tr></thead>
        <tbody><?php $__empty_1 = true; $__currentLoopData = $stocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr class="border-t"><td class="p-3"><?php echo e($row->warehouse?->name); ?></td><td class="p-3 font-bold"><?php echo e($row->product?->name); ?></td><td class="p-3 text-center"><?php echo e($row->variant?->name ?? '-'); ?></td><td class="p-3 text-center"><?php echo e($row->qty); ?></td><td class="p-3 text-center"><?php echo e($row->reserved_qty); ?></td><td class="p-3 text-center"><?php echo e($row->available_qty); ?></td><td class="p-3 text-center"><?php echo e($row->avg_cost); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="7" class="p-6 text-center text-slate-500">No stock found.</td></tr><?php endif; ?></tbody></table>
    </div>
    <?php echo e($stocks->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/inventory/stocks/index.blade.php ENDPATH**/ ?>