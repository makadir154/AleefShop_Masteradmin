<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $opening   = (float) ($s->opening_balance ?? 0);

        $purchases = (float) ($s->purchase_total ?? 0);
        $returns   = (float) ($s->return_total ?? 0);
        $paid      = (float) ($s->total_paid ?? 0);

        // Supplier Bill = Opening + Purchases - Returns
        $bill = $opening + $purchases - $returns;

        // Due / Balance = Bill - Paid
        $bal = $bill - $paid;

        $isActive = (bool) ($s->is_active ?? false);
    ?>

    <tr class="hover:bg-gray-50 transition-colors">
        
        <td class="px-4 py-3">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="font-semibold text-gray-900 truncate"><?php echo e($s->name); ?></div>
                    <div class="text-xs text-gray-500 font-mono mt-0.5"><?php echo e($s->code); ?></div>
                </div>

                <span class="shrink-0 inline-flex items-center px-2 py-0.5 text-[11px] font-bold rounded-full
                    <?php echo e($isActive ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500'); ?>">
                    <?php echo e($isActive ? 'Active' : 'Inactive'); ?>

                </span>
            </div>
        </td>

        
        <td class="px-4 py-3">
            <div class="text-gray-900"><?php echo e($s->phone ?? '—'); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($s->email ?? '—'); ?></div>
        </td>

        
        <td class="px-4 py-3 text-right font-mono">
            <?php echo e(number_format($opening, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right font-mono">
            <?php echo e(number_format($purchases, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right font-mono">
            <?php echo e(number_format($returns, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right font-mono font-bold text-gray-900">
            <?php echo e(number_format($bill, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right font-mono font-bold text-gray-900">
            <?php echo e(number_format($paid, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right font-mono font-bold <?php echo e($bal > 0 ? 'text-red-600' : 'text-green-600'); ?>">
            <?php echo e(number_format($bal, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-1.5">
                
                <a class="inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-gray-100"
                   href="<?php echo e(route('store-panel.suppliers.show', $s)); ?>"
                   title="View / Ledger">👁</a>

                
                <a class="inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-gray-100"
                   href="<?php echo e(route('store-panel.supplier_payments.index', ['supplier_id' => $s->id])); ?>"
                   title="Payments">💳</a>

                
                <a class="inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-gray-100"
                   href="<?php echo e(route('store-panel.suppliers.edit', $s)); ?>"
                   title="Edit">✎</a>

                
                <button type="button"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-600 hover:bg-red-50"
                        data-delete
                        data-id="<?php echo e($s->id); ?>"
                        data-name="<?php echo e(e($s->name)); ?>"
                        title="Delete">🗑</button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="9" class="px-4 py-8 text-center text-gray-500">
            No suppliers found.
        </td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/suppliers/partials/rows.blade.php ENDPATH**/ ?>