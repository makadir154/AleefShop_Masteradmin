<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <tr>
        <td class="px-4"><?php echo e($loop->iteration); ?></td>
        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900"><?php echo e($u->unit); ?> <?php if((int)($u->store_id ?? 0) === 0): ?><span class="ml-2 text-[10px] font-black uppercase text-gray-400">Shared</span><?php endif; ?></div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="inline-flex gap-2">
                <?php if((int)($u->store_id ?? 0) === 0): ?>
                    <span class="inline-flex h-10 items-center px-3 text-xs font-bold text-gray-400">Read only</span>
                <?php else: ?>
                    <button type="button" class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-edit
                        data-id="<?php echo e($u->id); ?>" data-unit="<?php echo e($u->unit); ?>" aria-label="Edit <?php echo e($u->unit); ?>">
                        Edit
                    </button>
                    <button type="button" class="h-10 px-3 border-2 border-red-200 text-red-700 hover:bg-red-50" data-delete
                        data-id="<?php echo e($u->id); ?>" data-unit="<?php echo e($u->unit); ?>" aria-label="Delete <?php echo e($u->unit); ?>">
                        Delete
                    </button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="3" class="px-4 py-8 text-center text-gray-500">
            No units found.
        </td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/product_units/partials/rows.blade.php ENDPATH**/ ?>