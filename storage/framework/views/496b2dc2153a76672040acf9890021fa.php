<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto bg-slate-50 p-4 lg:p-8">
    <div class="mx-auto max-w-[1500px] space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-3xl font-black tracking-tight text-slate-950">E-commerce Dashboard</h1>
                <p class="text-sm font-semibold text-slate-500">Orders, stock, payments and delivery assignment overview.</p>
            </div>
            <div class="flex gap-2">
                <a href="<?php echo e(route('store-panel.ecommerce.orders.create')); ?>" class="inline-flex h-11 items-center rounded-xl bg-[#107980] px-4 text-sm font-black text-white hover:bg-[#0d665d]">+ New Order</a>
                <a href="<?php echo e(route('store-panel.ecommerce.delivery_assignments.index')); ?>" class="inline-flex h-11 items-center rounded-xl border bg-white px-4 text-sm font-black text-slate-700 hover:bg-slate-50">Delivery Assign</a>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-5">
            <?php $__currentLoopData = [['Orders', $stats['orders']], ['Pending', $stats['pending']], ['Products', $stats['products']], ['Sales', number_format($stats['sales'], 2)], ['Due', number_format($stats['due'], 2)]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-black uppercase tracking-wide text-slate-500"><?php echo e($s[0]); ?></div>
                    <div class="mt-2 font-mono text-2xl font-black text-slate-950"><?php echo e($s[1]); ?></div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b p-5 font-black">Recent Orders</div>
                <table class="w-full text-sm">
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="border-b hover:bg-slate-50">
                            <td class="p-3 font-mono font-bold"><?php echo e($o->order_no); ?></td>
                            <td class="p-3"><?php echo e($o->customer_name); ?><div class="text-xs text-slate-500"><?php echo e($o->customer_phone); ?></div></td>
                            <td class="p-3 text-right font-mono font-black"><?php echo e(number_format($o->total, 2)); ?></td>
                            <td class="p-3"><span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-black"><?php echo e($o->order_status); ?></span></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td class="p-6 text-center text-slate-500">No orders found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b p-5 font-black">Low Stock</div>
                <table class="w-full text-sm">
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $lowStock; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="border-b hover:bg-slate-50">
                            <td class="p-3 font-bold"><?php echo e($p->name); ?><div class="text-xs text-slate-500"><?php echo e($p->sku); ?></div></td>
                            <td class="p-3 text-right font-mono font-black text-red-600"><?php echo e(number_format($p->stock ?? 0, 2)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td class="p-6 text-center text-slate-500">No low stock.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/ecommerce/dashboard.blade.php ENDPATH**/ ?>