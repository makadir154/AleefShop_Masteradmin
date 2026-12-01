<?php $__env->startSection('content'); ?>
<div class="p-4 lg:p-8 bg-gray-50 min-h-screen">
    <div class="max-w-7xl mx-auto space-y-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-gray-900">Delivery Men</h1>
                <p class="text-sm text-gray-500">Manage delivery riders, status, zone, store and application approval.</p>
            </div>
            <a href="<?php echo e(route('store-panel.delivery-men.create')); ?>" class="inline-flex items-center justify-center px-4 py-2 bg-[#107980] text-white font-bold rounded-lg hover:bg-[#0d665d]">+ Add Delivery Man</a>
        </div>

        <?php if(session('success')): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg font-semibold"><?php echo e(session('success')); ?></div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg font-semibold"><?php echo e(session('error')); ?></div>
        <?php endif; ?>

        <form method="GET" class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                <input type="text" name="q" value="<?php echo e($q ?? ''); ?>" class="border border-gray-300 rounded-lg px-3 py-2" placeholder="Search name, phone, email">
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Status</option>
                    <option value="1" <?php if(($status ?? '') === '1'): echo 'selected'; endif; ?>>Enabled</option>
                    <option value="0" <?php if(($status ?? '') === '0'): echo 'selected'; endif; ?>>Disabled</option>
                </select>
                <select name="application_status" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Applications</option>
                    <option value="approved" <?php if(($applicationStatus ?? '') === 'approved'): echo 'selected'; endif; ?>>Approved</option>
                    <option value="pending" <?php if(($applicationStatus ?? '') === 'pending'): echo 'selected'; endif; ?>>Pending</option>
                    <option value="denied" <?php if(($applicationStatus ?? '') === 'denied'): echo 'selected'; endif; ?>>Denied</option>
                </select>
                <select name="type" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Types</option>
                    <option value="zone_wise" <?php if(($type ?? '') === 'zone_wise'): echo 'selected'; endif; ?>>Zone Wise</option>
                    <option value="restaurant_wise" <?php if(($type ?? '') === 'restaurant_wise'): echo 'selected'; endif; ?>>Restaurant Wise</option>
                </select>
                <button class="bg-gray-900 text-white font-bold rounded-lg px-4 py-2">Filter</button>
            </div>
        </form>

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">SL</th>
                            <th class="px-4 py-3 text-left">Delivery Man</th>
                            <th class="px-4 py-3 text-left">Contact</th>
                            <th class="px-4 py-3 text-left">Type</th>
                            <th class="px-4 py-3 text-left">Orders</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__empty_1 = true; $__currentLoopData = $deliveryMen; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $man): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-mono font-bold"><?php echo e($deliveryMen->firstItem() + $loop->index); ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img src="<?php echo e($man->image_url); ?>" class="w-10 h-10 rounded-full object-cover border" alt="">
                                        <div>
                                            <div class="font-black text-gray-900"><?php echo e($man->full_name); ?></div>
                                            <div class="text-xs text-gray-500">ID: <?php echo e($man->id); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold"><?php echo e($man->phone); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo e($man->email ?: '-'); ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-50 text-blue-700 font-bold"><?php echo e(str_replace('_', ' ', ucfirst($man->type))); ?></span>
                                    <div class="text-xs text-gray-500 mt-1"><?php echo e(ucfirst($man->application_status)); ?></div>
                                </td>
                             
                                <td class="px-4 py-3">
                                    <div>Current: <b><?php echo e($man->current_orders); ?></b></div>
                                    <div class="text-xs text-gray-500">Assigned: <?php echo e($man->assigned_order_count); ?> / Done: <?php echo e($man->order_count); ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="space-y-1">
                                        <span class="inline-flex px-2 py-1 text-xs rounded-full font-bold <?php echo e($man->status ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'); ?>"><?php echo e($man->status ? 'Enabled' : 'Disabled'); ?></span>
                                        <span class="inline-flex px-2 py-1 text-xs rounded-full font-bold <?php echo e($man->active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600'); ?>"><?php echo e($man->active ? 'Active' : 'Inactive'); ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex gap-2">
                                        <a href="<?php echo e(route('store-panel.delivery-men.show', $man)); ?>" class="px-3 py-1.5 border rounded-lg font-bold hover:bg-gray-50">View</a>
                                        <a href="<?php echo e(route('store-panel.delivery-men.edit', $man)); ?>" class="px-3 py-1.5 border rounded-lg font-bold hover:bg-gray-50">Edit</a>
                                        <form method="POST" action="<?php echo e(route('store-panel.delivery-men.toggle-status', $man)); ?>"><?php echo csrf_field(); ?><button class="px-3 py-1.5 border rounded-lg font-bold hover:bg-gray-50" type="submit"><?php echo e($man->status ? 'Disable' : 'Enable'); ?></button></form>
                                        <form method="POST" action="<?php echo e(route('store-panel.delivery-men.destroy', $man)); ?>" onsubmit="return confirm('Delete this delivery man?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="px-3 py-1.5 border border-red-200 text-red-600 rounded-lg font-bold hover:bg-red-50" type="submit">Delete</button></form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">No delivery man found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t"><?php echo e($deliveryMen->links()); ?></div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/delivery_men/index.blade.php ENDPATH**/ ?>