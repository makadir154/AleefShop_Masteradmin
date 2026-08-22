<?php if(($q ?? collect())->count() === 0): ?>
    <tr>
        <td colspan="8" class="px-4 py-10 text-center text-gray-500">
            No sale return found
        </td>
    </tr>
<?php else: ?>
    <?php $__currentLoopData = $q; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $custName = $r->customer?->name ?: ($r->customer_id ? '#' . $r->customer_id : '-');
            $custPhone = $r->customer?->phone;
            $inv = $r->sale?->invoice_no ?: '-';
        ?>

        <tr class="hover:bg-gray-50">
            <td class="px-4 py-3">
                <div class="font-bold text-gray-900"><?php echo e($r->return_no); ?></div>
                <div class="text-xs text-gray-500">
                    <?php echo e(\Illuminate\Support\Carbon::parse($r->return_date)->format('Y-m-d')); ?></div>
            </td>

            <td class="px-4 py-3">
                <div class="font-semibold text-gray-900"><?php echo e($custName); ?></div>
                <?php if($custPhone): ?>
                    <div class="text-xs text-gray-500"><?php echo e($custPhone); ?></div>
                <?php endif; ?>
            </td>

            <td class="px-4 py-3">
                <div class="font-semibold text-gray-900"><?php echo e($inv); ?></div>
            </td>

            <td class="px-4 py-3">
                <span class="inline-flex px-2 py-1 border border-gray-200 text-xs font-bold uppercase">
                    <?php echo e($r->mode); ?>

                </span>
            </td>

            <td class="px-4 py-3">
                <span class="inline-flex px-2 py-1 border border-gray-200 text-xs font-bold uppercase">
                    <?php echo e($r->status); ?>

                </span>
            </td>

            <td class="px-4 py-3 text-right">
                <div class="font-bold text-gray-900"><?php echo e(number_format((float) $r->total, 2)); ?></div>
                <?php if((float) $r->refund_amount > 0): ?>
                    <div class="text-xs text-gray-500">Refund: <?php echo e(number_format((float) $r->refund_amount, 2)); ?></div>
                <?php endif; ?>
                <?php if((float) $r->adjustment_amount > 0): ?>
                    <div class="text-xs text-gray-500">Adj: <?php echo e(number_format((float) $r->adjustment_amount, 2)); ?></div>
                <?php endif; ?>
            </td>

            <td class="px-4 py-3">
                <div class="text-gray-900 font-semibold"><?php echo e($r->user?->name ?? '-'); ?></div>
            </td>

            <td class="px-4 py-3 text-right">
                <div class="flex justify-end gap-2">
                    <a target="_blank" href="<?php echo e(route('store-panel.sale_returns.print', $r->id)); ?>?autoprint=1"
                        class="inline-flex items-center justify-center h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 font-medium">
                        Print
                    </a>

                    <button type="button" data-delete="1" data-id="<?php echo e($r->id); ?>" data-no="<?php echo e($r->return_no); ?>"
                        class="inline-flex items-center justify-center h-9 px-3 border-2 border-red-200 text-red-700 hover:bg-red-50 font-medium">
                        Delete
                    </button>
                </div>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/sale_returns/_rows.blade.php ENDPATH**/ ?>