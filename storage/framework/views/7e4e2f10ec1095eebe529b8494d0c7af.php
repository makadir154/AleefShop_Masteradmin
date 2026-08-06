<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $imageUrl = $cat->image && $cat->image !== 'def.png' ? asset($cat->image) : null;
        $isParent = (int) $cat->parent_id === 0;
    ?>

    <tr class="hover:bg-gray-50">
        
        <td class="px-4">
            <?php echo e($loop->iteration); ?>

        </td>
        <td class="px-4 py-3">
            <div class="flex items-center gap-3">
                <div
                    class="h-12 w-12 border-2 border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center">
                    <?php if($imageUrl): ?>
                        <img src="<?php echo e($imageUrl); ?>" class="h-full w-full object-cover" alt="">
                    <?php else: ?>
                        <span class="text-xs text-gray-500">No Img</span>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="font-semibold text-gray-900"><?php echo e($cat->name); ?></div>

                    <div class="text-xs text-gray-500 font-mono">
                       Slug: <?php echo e($cat->slug ?: '-'); ?>

                    </div>

                    <?php if($isParent): ?>
                        <span
                            class="inline-flex mt-1 px-2 py-0.5 text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                            Parent Category
                        </span>
                    <?php else: ?>
                        <span
                            class="inline-flex mt-1 px-2 py-0.5 text-xs font-semibold bg-purple-100 text-purple-800 border border-purple-200">
                            Sub Category
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </td>

        
        <td class="px-4 py-3">
            <?php if($isParent): ?>
                <span class="text-gray-500">No Parent</span>
            <?php else: ?>
                <div class="font-semibold text-gray-900">
                    <?php echo e(optional($cat->parent)->name ?? '-'); ?>

                </div>
                <div class="text-xs text-gray-500 font-mono">
                    Parent ID: <?php echo e($cat->parent_id); ?>

                </div>
            <?php endif; ?>
        </td>
        
        <td class="px-4 py-3 font-mono">
            <?php echo e($cat->position); ?>

        </td>

        
        <td class="px-4 py-3 font-mono">
            <?php echo e($cat->priority); ?>

        </td>

        
        <td class="px-4 py-3">
            <?php if($cat->featured): ?>
                <span
                    class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                    Featured
                </span>
            <?php else: ?>
                <span
                    class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                    No
                </span>
            <?php endif; ?>
        </td>

        
        <td class="px-4 py-3">
            <?php if($cat->status): ?>
                <span class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-green-600 text-white">
                    Active
                </span>
            <?php else: ?>
                <span class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-gray-700 text-white">
                    Inactive
                </span>
            <?php endif; ?>
        </td>

        
        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button type="button"
                    class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50" data-edit
                    data-id="<?php echo e($cat->id); ?>" data-name="<?php echo e(e($cat->name)); ?>" data-slug="<?php echo e(e($cat->slug)); ?>"
                    data-parent-id="<?php echo e($cat->parent_id); ?>" data-module-id="<?php echo e($cat->module_id); ?>"
                    data-position="<?php echo e($cat->position); ?>" data-priority="<?php echo e($cat->priority); ?>"
                    data-status="<?php echo e($cat->status ? 1 : 0); ?>" data-featured="<?php echo e($cat->featured ? 1 : 0); ?>"
                    data-image-url="<?php echo e($imageUrl); ?>">
                    ✎ Edit
                </button>

                <button type="button"
                    class="px-3 h-9 inline-flex items-center border-2 border-red-200 text-red-700 hover:bg-red-50"
                    data-delete data-id="<?php echo e($cat->id); ?>" data-name="<?php echo e(e($cat->name)); ?>">
                    🗑 Delete
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="8" class="px-4 py-8 text-center text-gray-500">
            No categories found.
        </td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-upgrade\resources\views/store_panel/categories/partials/rows.blade.php ENDPATH**/ ?>