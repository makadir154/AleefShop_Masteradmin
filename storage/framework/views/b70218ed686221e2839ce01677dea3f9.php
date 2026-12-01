<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3"><?php echo e($items->firstItem() + $key); ?></td>

        <td class="px-4 py-3 font-mono font-medium">
            <a class="underline" href="<?php echo e(route('store-panel.stock_adjustments.show', $a)); ?>"><?php echo e($a->adjustment_no); ?></a>
        </td>

        <td class="px-4 py-3"><?php echo e($a->adjustment_date?->format('Y-m-d')); ?></td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800">
                <?php echo e($a->type); ?>

            </span>
        </td>

        <td class="px-4 py-3"><?php echo e($a->user?->name ?? '-'); ?></td>

        <td class="px-4 py-3 text-right font-mono"><?php echo e(number_format($a->total_in_qty, 3)); ?></td>
        <td class="px-4 py-3 text-right font-mono"><?php echo e(number_format($a->total_out_qty, 3)); ?></td>
        <td class="px-4 py-3 text-right font-mono font-bold"><?php echo e(number_format($a->total_amount, 2)); ?></td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a href="<?php echo e(route('store-panel.stock_adjustments.edit', $a)); ?>" class="p-2 hover:bg-gray-100 rounded"
                    title="Edit">✎</a>
                <a href="<?php echo e(route('store-panel.stock_adjustments.show', $a)); ?>" class="p-2 hover:bg-gray-100 rounded"
                    title="View">👁</a>
                <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="<?php echo e($a->id); ?>"
                    data-no="<?php echo e(e($a->adjustment_no)); ?>">🗑</button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="9" class="px-4 py-6 text-center text-gray-500">No adjustments found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/stock_adjustments/partials/rows.blade.php ENDPATH**/ ?>