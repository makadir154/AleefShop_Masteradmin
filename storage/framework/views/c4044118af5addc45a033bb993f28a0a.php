<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <tr class="hover:bg-gray-50">
        <td class="p-3">
            <?php echo e($items->firstItem() + $loop->index); ?>

        </td>

        <td class="p-3">
            <?php if($item->image): ?>
                <img src="<?php echo e(asset('uploads/brands/' . $item->image)); ?>"
                    class="h-12 w-12 object-cover border"
                    alt="<?php echo e($item->name); ?>">
            <?php else: ?>
                <div class="h-12 w-12 border bg-gray-100 flex items-center justify-center text-xs text-gray-400">
                    No Image
                </div>
            <?php endif; ?>
        </td>

        <td class="p-3">
            <div class="font-semibold"><?php echo e($item->name); ?></div>
            <?php if($item->slug): ?>
                <div class="text-xs text-gray-500 font-mono"><?php echo e($item->slug); ?></div>
            <?php endif; ?>
        </td>

        <td class="p-3 text-center">
            <?php echo e($item->products_count ?? 0); ?>

        </td>

        <td class="p-3 text-center">
            <span class="px-2 py-1 text-xs <?php echo e($item->status ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'); ?>">
                <?php echo e($item->status ? 'Active' : 'Inactive'); ?>

            </span>
        </td>

        <td class="p-3 text-right">
            <div class="inline-flex gap-2">
                <button
                    type="button"
                    class="p-2 border rounded"
                    data-edit
                    data-id="<?php echo e($item->id); ?>"
                    data-name="<?php echo e(e($item->name)); ?>"
                    data-slug="<?php echo e(e($item->slug)); ?>"
                    data-image="<?php echo e(e($item->image)); ?>"
                    data-status="<?php echo e($item->status ? 1 : 0); ?>"
                >
                    ✎
                </button>

                <button
                    type="button"
                    class="p-2 border border-red-200 text-red-600 rounded"
                    data-delete
                    data-id="<?php echo e($item->id); ?>"
                >
                    🗑
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="6" class="p-6 text-center text-gray-500">
            No brand found.
        </td>
    </tr>
<?php endif; ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/ecommerce/brands/partials/rows.blade.php ENDPATH**/ ?>