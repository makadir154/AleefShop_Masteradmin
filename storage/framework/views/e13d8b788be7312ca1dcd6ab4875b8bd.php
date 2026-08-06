<?php if($items->hasPages()): ?>
    <div class="flex flex-wrap gap-2">
        
        <?php if($items->onFirstPage()): ?>
            <span class="h-9 px-3 inline-flex items-center border-2 border-gray-200 text-gray-400">Prev</span>
        <?php else: ?>
            <a data-page href="<?php echo e($items->previousPageUrl()); ?>"
                class="h-9 px-3 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50">Prev</a>
        <?php endif; ?>

        
        <?php $__currentLoopData = $items->getUrlRange(1, $items->lastPage()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if($page == $items->currentPage()): ?>
                <span
                    class="h-9 px-3 inline-flex items-center bg-green-900 text-white border-2 border-gray-900"><?php echo e($page); ?></span>
            <?php else: ?>
                <a data-page href="<?php echo e($url); ?>"
                    class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50"><?php echo e($page); ?></a>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        
        <?php if($items->hasMorePages()): ?>
            <a data-page href="<?php echo e($items->nextPageUrl()); ?>"
                class="h-9 px-3 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50">Next</a>
        <?php else: ?>
            <span class="h-9 px-3 inline-flex items-center border-2 border-gray-200 text-gray-400">Next</span>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/accounts/partials/pagination.blade.php ENDPATH**/ ?>