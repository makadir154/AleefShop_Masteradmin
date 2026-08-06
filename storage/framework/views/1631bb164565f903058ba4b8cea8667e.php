<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        // ✅ normalize boolean + safe numbers
        $isActive = (bool) ($a->is_active ?? $a->status === 'active');
        $opening = (float) ($a->opening_balance ?? 0);
        $balance = (float) ($a->balance ?? $opening);

        $row = [
            'id' => $a->id,
            'payment_method_id' => $a->payment_method_id,
            'name' => $a->name,
            'account_no' => $a->account_no,
            'provider' => $a->provider,
            'opening_balance' => $opening,
            'note' => $a->note,
            'is_active' => $isActive ? 1 : 0, // ✅ use boolean not status string
        ];
    ?>

    <tr class="border-b border-gray-200 hover:bg-gray-50">
        <td class="py-3 px-4"><?php echo e($loop->iteration); ?></td>
        <td class="py-3 px-4 font-medium">
            <div class="text-gray-900"><?php echo e($a->name); ?></div>
            <?php if($a->note): ?>
                <div class="text-xs text-gray-500"><?php echo e($a->note); ?></div>
            <?php endif; ?>
        </td>

        <td class="py-3 px-4">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800">
                <?php echo e($a->method_name ?? '-'); ?>

            </span>
        </td>

        <td class="py-3 px-4 font-mono text-xs"><?php echo e($a->account_no ?? '-'); ?></td>
        <td class="py-3 px-4"><?php echo e($a->provider ?? '-'); ?></td>

        <td class="py-3 px-4 text-right font-mono">
            <?php echo e(number_format($opening, 2)); ?>

        </td>

        
        <td class="py-3 px-4 text-right font-mono">
            <?php echo e(number_format($balance, 2)); ?>

        </td>

        <td class="py-3 px-4">
            <?php if($isActive): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-600 text-white">
                    Active
                </span>
            <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-200 text-gray-600">
                    Inactive
                </span>
            <?php endif; ?>
        </td>

        <td class="py-3 px-4 text-right">
            <div class="inline-flex gap-2">
                <a class="p-2 hover:bg-gray-100 rounded" href="<?php echo e(route('store-panel.accounts.ledger', $a->id)); ?>"
                    title="Ledger">📒</a>
                <button type="button" class="p-2 hover:bg-gray-100 rounded" data-edit
                    data-row='<?php echo json_encode($row, 15, 512) ?>'>
                    ✎
                </button>

                <button type="button" class="p-2 text-red-600 hover:bg-red-50 rounded" data-delete
                    data-id="<?php echo e($a->id); ?>" data-name="<?php echo e(e($a->name)); ?>">
                    🗑
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="8" class="py-8 px-4 text-center text-gray-500">
            No accounts found.
        </td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/accounts/partials/rows.blade.php ENDPATH**/ ?>