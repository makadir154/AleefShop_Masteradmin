<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $firstName = $s->f_name ?? ($s->first_name ?? '');
        $lastName = $s->l_name ?? ($s->last_name ?? '');
        $fullName = trim($firstName . ' ' . $lastName) ?: '—';

        $staffStatus = $s->staff_status ?? ($s->status ?? 'inactive');

        if (is_numeric($staffStatus)) {
            $staffStatus = (int) $staffStatus === 1 ? 'active' : 'inactive';
        }

        $basic = (float) ($s->basic_salary ?? ($s->monthly_salary ?? 0));
        $total = (float) ($s->total_salary ?? 0);
        $adv = (float) ($s->total_advance ?? 0);
        $ded = (float) ($s->total_deduction ?? 0);
        $net = (float) ($s->net_salary ?? $total - $ded);
        $due = (float) ($s->due_salary ?? max(0, $total - $ded - $adv));

        $cls =
            $staffStatus === 'active'
                ? 'bg-green-600 text-white'
                : ($staffStatus === 'on_leave'
                    ? 'bg-gray-200 text-gray-700'
                    : 'bg-red-100 text-red-700');

        $photo = $s->photo_path ?? ($s->image ?? null);
    ?>

    <tr class="border-b border-gray-200 hover:bg-gray-50">
        <td class="py-3 px-4">
            <div class="flex items-center gap-3">
                <div
                    class="h-9 w-9 rounded-full border border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center">
                    <?php if($photo): ?>
                        <img src="<?php echo e(asset($photo)); ?>" class="h-full w-full object-cover" alt="photo">
                    <?php else: ?>
                        <span class="text-xs font-bold text-gray-500">
                            <?php echo e(strtoupper(substr($firstName ?: 'S', 0, 1))); ?>

                        </span>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="font-medium text-gray-900"><?php echo e($fullName); ?></div>
                    <div class="text-xs text-gray-500 font-mono"><?php echo e($s->employee_code ?? '—'); ?></div>
                </div>
            </div>
        </td>

        <td class="py-3 px-4">
            <?php echo e($s->designation?->name ?? '—'); ?>

        </td>

        <td class="py-3 px-4">
            <div class="text-sm"><?php echo e($s->phone ?: '—'); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($s->email ?: '—'); ?></div>
        </td>

        <td class="py-3 px-4">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded <?php echo e($cls); ?>">
                <?php echo e(strtoupper(str_replace('_', ' ', $staffStatus))); ?>

            </span>
        </td>

        <td class="py-3 px-4 text-right font-mono">
            <?php echo e(number_format($basic, 2)); ?>

        </td>

        <td class="py-3 px-4 text-right font-mono font-bold">
            <?php echo e(number_format($total, 2)); ?>

        </td>

        <td class="py-3 px-4 text-right font-mono">
            <?php echo e(number_format($adv, 2)); ?>

        </td>

        <td class="py-3 px-4 text-right font-mono">
            <?php echo e(number_format($ded, 2)); ?>

        </td>

        <td class="py-3 px-4 text-right font-mono font-bold <?php echo e($net >= 0 ? 'text-green-700' : 'text-red-700'); ?>">
            <?php echo e(number_format($net, 2)); ?>

        </td>

        <td class="py-3 px-4 text-right font-mono <?php echo e($due > 0 ? 'text-red-700 font-bold' : 'text-gray-700'); ?>">
            <?php echo e(number_format($due, 2)); ?>

        </td>

        <td class="py-3 px-4 text-right">
            <div class="inline-flex items-center justify-end gap-2">
                <a href="<?php echo e(route('store-panel.staff.edit', $s)); ?>"
                    class="inline-flex items-center justify-center h-8 px-3 text-xs font-bold border border-gray-200 hover:bg-gray-50">
                    Edit
                </a>

                <button type="button" data-delete data-id="<?php echo e($s->id); ?>" data-name="<?php echo e($fullName); ?>"
                    class="inline-flex items-center justify-center h-8 px-3 text-xs font-bold border border-red-200 text-red-700 hover:bg-red-50">
                    Delete
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="11" class="py-10 px-4 text-center text-gray-500">
            No staff found
        </td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/staff/partials/rows.blade.php ENDPATH**/ ?>