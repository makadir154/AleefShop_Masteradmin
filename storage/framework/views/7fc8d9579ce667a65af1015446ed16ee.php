<?php if($items->lastPage() > 1): ?>
    <div class="flex gap-2">
        <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
            data-page="<?php echo e(max(1, $items->currentPage() - 1)); ?>" <?php if($items->onFirstPage()): ?> disabled <?php endif; ?>>
            Prev
        </button>

        <?php for($p = 1; $p <= $items->lastPage(); $p++): ?>
            <?php if($p === $items->currentPage()): ?>
                <button class="h-10 px-3 border-2 border-gray-900 bg-green-900 text-white"
                    disabled><?php echo e($p); ?></button>
            <?php else: ?>
                <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50"
                    data-page="<?php echo e($p); ?>"><?php echo e($p); ?></button>
            <?php endif; ?>
        <?php endfor; ?>

        <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
            data-page="<?php echo e(min($items->lastPage(), $items->currentPage() + 1)); ?>"
            <?php if(!$items->hasMorePages()): ?> disabled <?php endif; ?>>
            Next
        </button>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchase_returns/partials/pagination.blade.php ENDPATH**/ ?>