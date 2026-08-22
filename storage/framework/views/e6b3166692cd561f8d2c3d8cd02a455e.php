<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3"><?php echo e($key + 1); ?></td>
        <td class="px-4 py-3"><?php echo e($r->expense_date?->format('Y-m-d')); ?></td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 border border-gray-200 text-xs font-medium text-gray-800">
                <?php echo e($r->type?->name ?? '-'); ?>

            </span>
        </td>

        
        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 border border-gray-200 text-xs font-medium text-gray-800">
                <?php echo e($r->account?->name ?? '-'); ?>

            </span>
        </td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 border border-gray-200 text-xs font-medium text-gray-800">
                <?php echo e($r->ledgerAccount?->name ?? 'General Expense'); ?>

            </span>
        </td>

        <td class="px-4 py-3"><?php echo e($r->description); ?></td>
        <td class="px-4 py-3"><?php echo e($r->paid_to ?? '-'); ?></td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            <?php echo e(number_format((float) $r->amount, 2)); ?>

        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a href="<?php echo e(route('store-panel.expenses.edit', $r)); ?>" class="p-2 hover:bg-gray-100 rounded" title="Edit">✎</a>

                <?php if($r->receipt_path): ?>
                    <a href="<?php echo e(asset($r->receipt_path)); ?>" target="_blank"
                       class="p-2 hover:bg-gray-100 rounded" title="View receipt">👁</a>
                <?php endif; ?>

                <button class="p-2 text-red-600 hover:bg-red-50 rounded"
                        data-delete data-id="<?php echo e($r->id); ?>"
                        data-text="<?php echo e(e($r->description)); ?>" title="Delete">🗑</button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="9" class="px-4 py-6 text-center text-gray-500">No expenses found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/expenses/partials/rows.blade.php ENDPATH**/ ?>