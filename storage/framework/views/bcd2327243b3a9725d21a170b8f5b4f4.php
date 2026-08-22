<?php if($items->hasPages()): ?>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="text-sm text-gray-500">Showing <?php echo e($items->firstItem()); ?> to <?php echo e($items->lastItem()); ?> of <?php echo e($items->total()); ?></div>
        <div class="flex flex-wrap gap-2">
            <?php if(!$items->onFirstPage()): ?>
                <a href="#" data-page="<?php echo e($items->currentPage() - 1); ?>" class="px-3 h-10 inline-flex items-center border-2 border-gray-200 rounded-xl">Prev</a>
            <?php endif; ?>
            <?php $__currentLoopData = $items->getUrlRange(1, $items->lastPage()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="#" data-page="<?php echo e($page); ?>" class="px-4 h-10 inline-flex items-center border-2 rounded-xl <?php echo e($page == $items->currentPage() ? 'bg-[#107980] text-white border-[#107980]' : 'border-gray-200'); ?>"><?php echo e($page); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php if($items->hasMorePages()): ?>
                <a href="#" data-page="<?php echo e($items->currentPage() + 1); ?>" class="px-3 h-10 inline-flex items-center border-2 border-gray-200 rounded-xl">Next</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_tables/partials/pagination.blade.php ENDPATH**/ ?>