<?php if($items->lastPage() > 1): ?>
    <?php
        $current = $items->currentPage();
        $last = $items->lastPage();
        $delta = 2; // how many pages to show around current

        $start = max(2, $current - $delta);
        $end   = min($last - 1, $current + $delta);
    ?>

    <div class="flex items-center justify-between gap-3">
        <div class="text-sm text-gray-500">
            Showing <?php echo e($items->firstItem() ?? 0); ?> - <?php echo e($items->lastItem() ?? 0); ?> of <?php echo e($items->total()); ?>

        </div>
        <div class="flex flex-wrap items-center gap-2">
            
            <button
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
                data-page="<?php echo e(max(1, $current - 1)); ?>"
                <?php if($items->onFirstPage()): echo 'disabled'; endif; ?>
            >Prev</button>
            
            <button
                class="h-10 px-3 border-2 <?php echo e($current == 1 ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50'); ?>"
                <?php if($current != 1): ?> data-page="1" <?php else: ?> disabled <?php endif; ?>
            >1</button>

            
            <?php if($start > 2): ?>
                <span class="h-10 px-2 flex items-center text-gray-400 select-none">…</span>
            <?php endif; ?>

            
            <?php for($p = $start; $p <= $end; $p++): ?>
                <?php if($p === $current): ?>
                    <button class="h-10 px-3 border-2 border-gray-900 bg-green-900 text-white" disabled><?php echo e($p); ?></button>
                <?php else: ?>
                    <button class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50" data-page="<?php echo e($p); ?>"><?php echo e($p); ?></button>
                <?php endif; ?>
            <?php endfor; ?>

            
            <?php if($end < $last - 1): ?>
                <span class="h-10 px-2 flex items-center text-gray-400 select-none">…</span>
            <?php endif; ?>

            
            <?php if($last > 1): ?>
                <button
                    class="h-10 px-3 border-2 <?php echo e($current == $last ? 'border-gray-900 bg-green-900 text-white' : 'border-gray-200 hover:bg-gray-50'); ?>"
                    <?php if($current != $last): ?> data-page="<?php echo e($last); ?>" <?php else: ?> disabled <?php endif; ?>
                ><?php echo e($last); ?></button>
            <?php endif; ?>

            
            <button
                class="h-10 px-3 border-2 border-gray-200 hover:bg-gray-50 disabled:opacity-50"
                data-page="<?php echo e(min($last, $current + 1)); ?>"
                <?php if(!$items->hasMorePages()): echo 'disabled'; endif; ?>
            >Next</button>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/sales/partials/pagination.blade.php ENDPATH**/ ?>