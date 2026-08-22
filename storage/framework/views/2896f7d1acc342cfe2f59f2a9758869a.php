<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-medium"><?php echo e($r->name); ?> <?php if((int)($r->store_id ?? 0) === 0): ?><span class="ml-2 text-[10px] font-black uppercase text-gray-400">Shared</span><?php endif; ?></td>
        <td class="px-4 py-3">
            <?php if($r->status === 'active'): ?>
                <span
                    class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-600 text-white">Active</span>
            <?php else: ?>
                <span
                    class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-200 text-gray-600">Inactive</span>
            <?php endif; ?>
        </td>
        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <?php if((int)($r->store_id ?? 0) === 0): ?>
                    <span class="text-xs font-bold text-gray-400">Read only</span>
                <?php else: ?>
                    <button class="p-2 hover:bg-gray-100 rounded" data-edit data-id="<?php echo e($r->id); ?>"
                        data-name="<?php echo e(e($r->name)); ?>" data-status="<?php echo e($r->status); ?>" aria-label="Edit <?php echo e($r->name); ?>">Edit</button>
                    <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="<?php echo e($r->id); ?>"
                        data-name="<?php echo e(e($r->name)); ?>" aria-label="Delete <?php echo e($r->name); ?>">Delete</button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="3" class="px-4 py-6 text-center text-gray-500">No roles found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/designations/partials/rows.blade.php ENDPATH**/ ?>