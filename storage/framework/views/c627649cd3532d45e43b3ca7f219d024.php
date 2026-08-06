<?php if($registers->hasPages()): ?>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-sm text-gray-500">
            Showing
            <span class="font-semibold text-gray-800"><?php echo e($registers->firstItem()); ?></span>
            to
            <span class="font-semibold text-gray-800"><?php echo e($registers->lastItem()); ?></span>
            of
            <span class="font-semibold text-gray-800"><?php echo e($registers->total()); ?></span>
            results
        </div>

        <div class="flex items-center gap-1 flex-wrap justify-end">
            <?php if($registers->onFirstPage()): ?>
                <span class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 text-gray-400 bg-gray-50 cursor-not-allowed">
                    Prev
                </span>
            <?php else: ?>
                <a href="#" data-page="<?php echo e($registers->currentPage() - 1); ?>"
                    class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    Prev
                </a>
            <?php endif; ?>

            <?php
                $start = max(1, $registers->currentPage() - 2);
                $end = min($registers->lastPage(), $registers->currentPage() + 2);
            ?>

            <?php if($start > 1): ?>
                <a href="#" data-page="1"
                    class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    1
                </a>

                <?php if($start > 2): ?>
                    <span class="h-9 px-2 inline-flex items-center justify-center text-gray-400">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for($page = $start; $page <= $end; $page++): ?>
                <?php if($page == $registers->currentPage()): ?>
                    <span class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-green-900 bg-green-900 text-white font-semibold">
                        <?php echo e($page); ?>

                    </span>
                <?php else: ?>
                    <a href="#" data-page="<?php echo e($page); ?>"
                        class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                        <?php echo e($page); ?>

                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if($end < $registers->lastPage()): ?>
                <?php if($end < $registers->lastPage() - 1): ?>
                    <span class="h-9 px-2 inline-flex items-center justify-center text-gray-400">...</span>
                <?php endif; ?>

                <a href="#" data-page="<?php echo e($registers->lastPage()); ?>"
                    class="h-9 min-w-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    <?php echo e($registers->lastPage()); ?>

                </a>
            <?php endif; ?>

            <?php if($registers->hasMorePages()): ?>
                <a href="#" data-page="<?php echo e($registers->currentPage() + 1); ?>"
                    class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 hover:bg-gray-50">
                    Next
                </a>
            <?php else: ?>
                <span class="h-9 px-3 inline-flex items-center justify-center border border-gray-200 text-gray-400 bg-gray-50 cursor-not-allowed">
                    Next
                </span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/pos_registers/partials/pagination.blade.php ENDPATH**/ ?>