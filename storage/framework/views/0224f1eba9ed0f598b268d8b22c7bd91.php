<div class="overflow-x-auto report-table-wrap"><table class="w-full border-collapse text-xs"><thead><tr><?php $__currentLoopData = $headings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $heading): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th class="border bg-gray-100 px-2 py-1 text-left font-black"><?php echo e($heading); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr data-report-row>
    <?php $__currentLoopData = $headings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $heading): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $value = $row[$heading] ?? '';
            $isMoney = in_array($heading, $money ?? [], true);
        ?>
        <td class="border <?php echo e($isMoney ? 'text-right tabular-nums' : ''); ?>"><?php echo e(is_numeric($value) && $isMoney ? number_format((float) $value, 2) : $value); ?></td>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
<tr><td colspan="<?php echo e(count($headings)); ?>" class="border p-8 text-center text-gray-400">No data found for selected filters.</td></tr>
<?php endif; ?>
</tbody></table></div>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/reports/rapid/partials/table.blade.php ENDPATH**/ ?>