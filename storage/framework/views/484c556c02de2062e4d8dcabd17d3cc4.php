<?php
    $money = fn ($n) => number_format((float) ($n ?? 0), 2);
    $number = fn ($n, $decimals = 3) => number_format((float) ($n ?? 0), $decimals);
?>

<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $fullName = trim(($c->f_name ?? '') . ' ' . ($c->l_name ?? ''));
        $displayName = $fullName !== '' ? $fullName : ($c->name ?? 'Customer');

        $opening = (float) ($c->opening_balance ?? 0);
        $cash = (float) ($c->cash_total ?? 0);
        $credit = (float) ($c->credit_total ?? 0);
        $paid = (float) ($c->total_paid ?? 0);
        $return = (float) ($c->return_total ?? 0);
        $due = max(0, $opening + $credit - $paid - $return);

        $wallet = (float) ($c->wallet_balance ?? 0);
        $loyalty = (float) ($c->loyalty_point ?? 0);

        $isActive = in_array($c->status, [1, '1', true, 'active'], true);
    ?>

    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 shrink-0 border-2 border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center">
                    <?php if($c->image): ?>
                        <img src="<?php echo e(asset($c->image)); ?>" class="h-full w-full object-cover" alt="">
                    <?php else: ?>
                        <span class="text-xs font-bold text-gray-500">
                            <?php echo e(strtoupper(substr($displayName ?: 'C', 0, 1))); ?>

                        </span>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="font-semibold text-gray-900"><?php echo e($displayName); ?></div>
                    <div class="text-xs text-gray-500 font-mono">
                        <?php echo e($c->code ?: '—'); ?>

                        <?php if($c->ref_code): ?>
                            • REF: <?php echo e($c->ref_code); ?>

                        <?php endif; ?>
                    </div>
                    <div class="text-xs text-gray-500">
                        Type: <?php echo e(ucfirst($c->type ?? 'both')); ?>

                    </div>
                </div>
            </div>
        </td>

        <td class="px-4 py-3">
            <div class="text-gray-900"><?php echo e($c->phone ?: '-'); ?></div>
            <div class="text-xs text-gray-500 break-all"><?php echo e($c->email ?: ''); ?></div>
            <div class="text-xs text-gray-500">
                <?php echo e($c->area ?: '-'); ?><?php echo e($c->city ? ' • ' . $c->city : ''); ?>

            </div>
        </td>

        <td class="px-4 py-3">
            <div class="text-xs text-gray-500">User ID</div>
            <div class="font-mono font-semibold text-gray-900">#<?php echo e($c->id); ?></div>

            <div class="text-xs text-gray-500 mt-1">
                Zone: <span class="font-mono"><?php echo e($c->zone_id ?: '-'); ?></span>
            </div>

            <div class="text-xs text-gray-500">
                Orders: <span class="font-mono"><?php echo e($c->order_count ?? 0); ?></span>
            </div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="font-mono font-semibold <?php echo e($wallet > 0 ? 'text-green-700' : 'text-gray-900'); ?>">
                <?php echo e($money($wallet)); ?>

            </div>
            <div class="text-xs text-gray-500">
                Available: <?php echo e($money($opening + $wallet)); ?>

            </div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="font-mono font-semibold text-gray-900">
                <?php echo e($number($loyalty, 3)); ?>

            </div>

            <?php if($c->pro_account_coin): ?>
                <div class="text-xs text-gray-500">
                    Pro: <?php echo e($c->pro_account_coin); ?>

                </div>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3 text-right font-mono"><?php echo e($money($opening)); ?></td>
        <td class="px-4 py-3 text-right font-mono"><?php echo e($money($cash)); ?></td>
        <td class="px-4 py-3 text-right font-mono"><?php echo e($money($credit)); ?></td>

        <td class="px-4 py-3 text-right">
            <div class="font-mono text-green-700 font-semibold"><?php echo e($money($paid)); ?></div>
            <div class="text-xs text-gray-500">Return: <?php echo e($money($return)); ?></div>
        </td>

        <td class="px-4 py-3 text-right font-mono">
            <span class="<?php echo e($due > 0 ? 'text-red-600 font-bold' : 'text-green-600 font-bold'); ?>">
                <?php echo e($money($due)); ?>

            </span>
        </td>

        <td class="px-4 py-3">
            <div class="flex flex-col gap-1">
                <?php if($isActive): ?>
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                        Active
                    </span>
                <?php else: ?>
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                        Inactive
                    </span>
                <?php endif; ?>

                <?php if($c->is_phone_verified): ?>
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-green-50 text-green-700 border border-green-100">
                        Phone Verified
                    </span>
                <?php endif; ?>

                <?php if($c->is_from_pos): ?>
                    <span class="inline-flex w-fit items-center px-2.5 py-0.5 text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-100">
                        POS
                    </span>
                <?php endif; ?>
            </div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="inline-flex gap-2 justify-end">
                <a href="<?php echo e(route('store-panel.customers.show', $c)); ?>"
                    class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50"
                    title="View Ledger">
                    👁
                </a>

                <a href="<?php echo e(route('store-panel.customers.edit', $c)); ?>"
                    class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">
                    Edit
                </a>

                <button type="button" data-delete data-id="<?php echo e($c->id); ?>" data-name="<?php echo e(e($displayName)); ?>"
                    class="px-3 h-9 inline-flex items-center border-2 border-red-200 text-red-700 hover:bg-red-50">
                    Delete
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="12" class="px-4 py-8 text-center text-gray-500">
            No customers found.
        </td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/customers/partials/rows.blade.php ENDPATH**/ ?>