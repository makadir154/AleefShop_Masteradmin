<?php $__env->startSection('content'); ?>
<div class="p-6 space-y-6">
    <h1 class="text-2xl font-black text-slate-900">Stock Movements</h1>
    <div class="bg-white rounded-2xl shadow p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="warehouse_id" class="border rounded-xl px-3 py-2"><option value="">All warehouses</option><?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($warehouse->id); ?>" <?php if(request('warehouse_id') == $warehouse->id): echo 'selected'; endif; ?>><?php echo e($warehouse->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <input name="movement_type" value="<?php echo e(request('movement_type')); ?>" placeholder="movement type" class="border rounded-xl px-3 py-2">
            <input type="date" name="from_date" value="<?php echo e(request('from_date')); ?>" class="border rounded-xl px-3 py-2">
            <input type="date" name="to_date" value="<?php echo e(request('to_date')); ?>" class="border rounded-xl px-3 py-2">
            <button class="bg-slate-900 text-white rounded-xl px-4 py-2 font-bold">Filter</button>
        </form>
    </div>
    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3">Date</th><th class="p-3 text-left">Warehouse</th><th class="p-3 text-left">Product</th><th class="p-3">Type</th><th class="p-3">Qty</th><th class="p-3">Signed</th><th class="p-3">Source</th></tr></thead>
        <tbody><?php $__empty_1 = true; $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr class="border-t"><td class="p-3 text-center"><?php echo e(optional($m->date)->format('Y-m-d')); ?></td><td class="p-3"><?php echo e($m->warehouse?->name); ?></td><td class="p-3 font-bold"><?php echo e($m->product?->name); ?></td><td class="p-3 text-center"><?php echo e($m->movement_type); ?></td><td class="p-3 text-center"><?php echo e($m->quantity); ?></td><td class="p-3 text-center"><?php echo e($m->signed_qty); ?></td><td class="p-3 text-center"><?php echo e($m->source); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="7" class="p-6 text-center text-slate-500">No movements found.</td></tr><?php endif; ?></tbody></table>
    </div>
    <?php echo e($movements->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/inventory/movements/index.blade.php ENDPATH**/ ?>