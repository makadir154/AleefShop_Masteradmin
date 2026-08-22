<?php if($items->lastPage() > 1): ?>
<div class="flex gap-2 flex-wrap justify-end">
    <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
        data-page="<?php echo e(max(1, $items->currentPage() - 1)); ?>" <?php if($items->onFirstPage()): ?> disabled <?php endif; ?>>Prev</button>

    <?php
        $start = max(1, $items->currentPage() - 2);
        $end = min($items->lastPage(), $items->currentPage() + 2);
    ?>

    <?php if($start > 1): ?>
        <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="1">1</button>
        <?php if($start > 2): ?><span class="h-10 px-2 inline-flex items-center text-gray-500">...</span><?php endif; ?>
    <?php endif; ?>

    <?php for($p = $start; $p <= $end; $p++): ?>
        <?php if($p === $items->currentPage()): ?>
            <button class="h-10 px-3 border-2 border-gray-900 bg-green-900 text-white" disabled><?php echo e($p); ?></button>
        <?php else: ?>
            <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="<?php echo e($p); ?>"><?php echo e($p); ?></button>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if($end < $items->lastPage()): ?>
        <?php if($end < $items->lastPage() - 1): ?><span class="h-10 px-2 inline-flex items-center text-gray-500">...</span><?php endif; ?>
        <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="<?php echo e($items->lastPage()); ?>"><?php echo e($items->lastPage()); ?></button>
    <?php endif; ?>

    <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
        data-page="<?php echo e(min($items->lastPage(), $items->currentPage() + 1)); ?>" <?php if(!$items->hasMorePages()): ?> disabled <?php endif; ?>>Next</button>
</div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/inventory/stock_transfers/partials/pagination.blade.php ENDPATH**/ ?>