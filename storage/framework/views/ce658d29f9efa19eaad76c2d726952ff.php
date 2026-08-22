<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr class="border-b border-gray-200 hover:bg-gray-50">
    <td class="py-3 px-4 font-medium"><?php echo e($m->name); ?> <?php if((int)($m->store_id ?? 0) === 0): ?><span class="ml-2 text-[10px] font-black uppercase text-gray-400">Shared</span><?php endif; ?></td>

    <td class="py-3 px-4">
        <span class="text-xs font-mono px-2 py-1 border border-gray-200 bg-gray-50">
            <?php echo e($m->code ?? '-'); ?>

        </span>
    </td>

    <td class="py-3 px-4">
        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800">
            <?php echo e(strtoupper($m->type ?? 'other')); ?>

        </span>
    </td>

    <td class="py-3 px-4">
        <?php if($m->is_active): ?>
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-600 text-white">Active</span>
        <?php else: ?>
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-gray-200 text-gray-600">Inactive</span>
        <?php endif; ?>
    </td>

    <td class="py-3 px-4 text-right">
        <div class="inline-flex gap-2">
            <?php if((int)($m->store_id ?? 0) === 0): ?>
                <span class="text-xs font-bold text-gray-400">Read only</span>
            <?php else: ?>
                <button class="p-2 hover:bg-gray-100 rounded"
                    data-edit aria-label="Edit <?php echo e($m->name); ?>"
                    data-row='<?php echo json_encode([
                        "id"=>$m->id, "name"=>$m->name, "code"=>$m->code) ?>'>Edit</button>
                <button class="p-2 text-red-600 hover:bg-red-50 rounded"
                    data-delete data-id="<?php echo e($m->id); ?>"
                    data-name="<?php echo e(e($m->name)); ?>" aria-label="Delete <?php echo e($m->name); ?>">Delete</button>
            <?php endif; ?>
        </div>
    </td>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
<tr>
    <td colspan="5" class="py-8 px-4 text-center text-gray-500">No payment methods found.</td>
</tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/payment_methods/partials/rows.blade.php ENDPATH**/ ?>