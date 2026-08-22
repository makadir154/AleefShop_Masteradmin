<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $sl = ($items->currentPage() - 1) * $items->perPage() + ($i + 1);
        $date = $s->sale_date ? \Carbon\Carbon::parse($s->sale_date)->format('Y-m-d') : '-';
        $time = $s->created_at ? $s->created_at->format('h:i A') : '';
        $cust = $s->customer?->name ?? 'Walk-in';
        $mobile = $s->customer?->phone ?? '';

        $paid = round((float) ($s->paid_from_sale_payments ?? 0), 2);
        $allocatedDiscount = round((float) ($s->allocated_discount ?? 0), 2);
        $due  = max(0, round((float) $s->total - $paid - $allocatedDiscount, 2));
    ?>

    <tr class="hover:bg-gray-50 align-top">
        <td class="px-4 py-3 font-mono font-bold text-gray-900">
            <?php echo e($sl); ?>

        </td>

        <td class="px-4 py-3">
            <div class="font-mono font-bold text-gray-900">
                <a class="hover:underline" href="<?php echo e(route('store-panel.sales.print', $s)); ?>" target="_blank">
                    <?php echo e($s->invoice_no); ?>

                </a>
            </div>
            <div class="text-xs text-gray-500 mt-1">
                <span class="font-semibold">Date:</span> <?php echo e($date); ?>

                <?php if($time): ?>
                    <span class="mx-1">•</span>
                    <span class="font-semibold">Time:</span> <?php echo e($time); ?>

                <?php endif; ?>
                <span class="mx-1">•</span>
                <span class="font-semibold">Items:</span> <?php echo e($s->items->count()); ?>

            </div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900"><?php echo e($cust); ?></div>
            <?php if($mobile): ?>
                <div class="text-xs text-gray-500 font-mono mt-1"><?php echo e($mobile); ?></div>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3">
            <?php if($s->payment_type === 'credit'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-orange-100 text-orange-800">
                    Credit
                </span>
            <?php elseif($s->payment_type === 'mixed'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-yellow-100 text-yellow-800">
                    Mixed
                </span>
            <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-green-100 text-green-800">
                    Cash
                </span>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3">
            <?php if($s->status === 'confirmed'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-blue-100 text-blue-800">
                    Confirmed
                </span>
            <?php elseif($s->status === 'cancelled'): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-red-100 text-red-800">
                    Cancelled
                </span>
            <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-gray-100 text-gray-800">
                    Draft
                </span>
            <?php endif; ?>
        </td>

        
        <td class="px-4 py-3 text-right font-mono font-bold">
            <?php echo e(number_format((float) $s->total, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right font-mono font-bold text-green-700">
            <?php echo e(number_format($paid, 2)); ?>

        </td>

        
        <td class="px-4 py-3 text-right font-mono font-bold">
            <span class="<?php echo e($due > 0 ? 'text-red-700' : 'text-green-700'); ?>">
                <?php echo e(number_format($due, 2)); ?>

            </span>
        </td>

        <td class="px-4 py-3">
            <div class="flex justify-end gap-2">
                <button
                    class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    title="View"
                    data-view
                    data-id="<?php echo e($s->id); ?>">
                    👁
                </button>

                <a
                    class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    title="Print"
                    target="_blank"
                    href="<?php echo e(route('store-panel.sales.print', $s)); ?>">
                    🖨
                </a>

                <?php
                    $canEdit = $s->payment_type === 'credit';
                ?>

                <?php if($canEdit): ?>
                    <a
                        class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                        title="Edit"
                        href="<?php echo e(route('store-panel.sales.edit', $s)); ?>">
                        ✎
                    </a>
                <?php else: ?>
                    <button
                        type="button"
                        class="p-2 rounded border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed"
                        title="Only credit sales are editable"
                        disabled>
                        🔒
                    </button>
                <?php endif; ?>

                <button
                    class="p-2 text-red-700 hover:bg-red-50 rounded border border-red-200"
                    title="Delete"
                    data-delete
                    data-id="<?php echo e($s->id); ?>"
                    data-inv="<?php echo e(e($s->invoice_no)); ?>">
                    🗑
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="9" class="px-4 py-10 text-center text-gray-500">No sales found.</td>
    </tr>
<?php endif; ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/sales/partials/rows.blade.php ENDPATH**/ ?>