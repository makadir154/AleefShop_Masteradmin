<?php if($items->lastPage() > 1): ?>
    <div class="flex flex-wrap gap-2 justify-end">
        <button type="button"
            class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
            data-page="<?php echo e(max(1, $items->currentPage() - 1)); ?>"
            <?php if($items->onFirstPage()): echo 'disabled'; endif; ?>>
            Prev
        </button>

        <?php for($p = 1; $p <= $items->lastPage(); $p++): ?>
            <?php if($p === $items->currentPage()): ?>
                <button type="button" class="h-9 px-3 border-2 border-gray-900 bg-green-900 text-white" disabled>
                    <?php echo e($p); ?>

                </button>
            <?php else: ?>
                <button type="button"
                    class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50"
                    data-page="<?php echo e($p); ?>">
                    <?php echo e($p); ?>

                </button>
            <?php endif; ?>
        <?php endfor; ?>

        <button type="button"
            class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
            data-page="<?php echo e(min($items->lastPage(), $items->currentPage() + 1)); ?>"
            <?php if(! $items->hasMorePages()): echo 'disabled'; endif; ?>>
            Next
        </button>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/customers/partials/pagination.blade.php ENDPATH**/ ?>