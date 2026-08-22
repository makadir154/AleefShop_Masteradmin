<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3">
            <?php echo e($r->production_date?->format('Y-m-d') ?? '-'); ?>

        </td>

        <td class="px-4 py-3 text-gray-700">
            <?php echo e($r->notes ?? '-'); ?>

        </td>

        <td class="px-4 py-3">
            <?php if($r->status === 'completed'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-100 text-green-800">
                    Completed
                </span>
            <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-blue-100 text-blue-800">
                    In Progress
                </span>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            <?php echo e(number_format((float) ($r->amount ?? 0), 2)); ?>

        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button class="p-2 hover:bg-gray-100 rounded" data-edit data-id="<?php echo e($r->id); ?>"
                    data-date="<?php echo e($r->production_date?->format('Y-m-d')); ?>" data-amount="<?php echo e($r->amount); ?>"
                    data-status="<?php echo e($r->status); ?>" data-notes="<?php echo e(e($r->notes)); ?>" title="Edit">✎</button>

                <button class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete data-id="<?php echo e($r->id); ?>"
                    title="Delete">🗑</button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="5" class="px-4 py-6 text-center text-gray-500">No production logs found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/kitchen_production/partials/rows.blade.php ENDPATH**/ ?>