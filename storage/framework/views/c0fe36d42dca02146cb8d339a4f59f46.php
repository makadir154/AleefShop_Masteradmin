<?php if($items->lastPage() > 1): ?>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-sm text-gray-500">
            Showing <?php echo e($items->firstItem() ?? 0); ?> - <?php echo e($items->lastItem() ?? 0); ?> of <?php echo e($items->total()); ?>

        </div>

        <div class="flex flex-wrap gap-2">
            
            <button
                type="button"
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                data-page="<?php echo e(max(1, $items->currentPage() - 1)); ?>"
                <?php if($items->onFirstPage()): echo 'disabled'; endif; ?>
            >
                Prev
            </button>

            
            <?php for($p = 1; $p <= $items->lastPage(); $p++): ?>
                <?php if($p === $items->currentPage()): ?>
                    <button
                        type="button"
                        class="h-10 px-3 border-2 border-gray-900 bg-green-900 text-white"
                        disabled
                    >
                        <?php echo e($p); ?>

                    </button>
                <?php else: ?>
                    <button
                        type="button"
                        class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50"
                        data-page="<?php echo e($p); ?>"
                    >
                        <?php echo e($p); ?>

                    </button>
                <?php endif; ?>
            <?php endfor; ?>

            
            <button
                type="button"
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                data-page="<?php echo e(min($items->lastPage(), $items->currentPage() + 1)); ?>"
                <?php if(! $items->hasMorePages()): echo 'disabled'; endif; ?>
            >
                Next
            </button>
        </div>
    </div>
<?php endif; ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-upgrade\resources\views/store_panel/categories/partials/pagination.blade.php ENDPATH**/ ?>