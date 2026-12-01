<?php $__env->startSection('content'); ?>
<div class="p-4 space-y-3" style="color:#142b3a">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div><h1 class="text-xl font-bold">Stock Receive</h1><p class="text-sm text-gray-500">Verify incoming shipments before adding stock.</p></div>
        <a href="<?php echo e(route('store-panel.inventory.stock-transfers.index')); ?>" class="px-3 py-2 rounded border bg-white font-semibold">Stock Transfers</a>
    </div>
    <?php echo $__env->make('store-panel::inventory._flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="flex flex-wrap gap-2">
        <?php $__currentLoopData = ['shipped'=>'Awaiting receipt','received'=>'Received']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('store-panel.inventory.stock-receives.index', ['status'=>$key])); ?>" class="border rounded px-4 py-2 font-semibold" style="<?php echo e($status===$key ? 'background:#107980;color:white' : 'background:white;color:#23424a'); ?>"><?php echo e($label); ?> · <?php echo e($counts[$key]); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <form method="GET" class="flex flex-wrap items-center gap-2 bg-white border rounded p-2">
        <input name="q" value="<?php echo e($q); ?>" placeholder="Search transfer number" style="border:1px solid #aabfc2;background:#fff;color:#142b3a;padding:8px;min-width:220px;border-radius:4px">
        <select name="status" style="border:1px solid #aabfc2;background:#fff;padding:8px;border-radius:4px"><option value="all" <?php if($status==='all'): echo 'selected'; endif; ?>>All shipments</option><option value="shipped" <?php if($status==='shipped'): echo 'selected'; endif; ?>>Awaiting receipt</option><option value="received" <?php if($status==='received'): echo 'selected'; endif; ?>>Received</option></select>
        <button class="px-4 py-2 rounded text-white font-semibold" style="background:#107980">Filter</button>
    </form>
    <div class="overflow-x-auto border rounded bg-white">
        <table class="w-full text-sm" style="border-collapse:collapse;min-width:1000px">
            <thead style="background:#eaf2f3;color:#173c42"><tr><?php $__currentLoopData = ['SL','Transfer No','From','Destination','Shipped At','Shipped Qty','Received Qty','Received At / By','Status','Action']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th class="text-left border p-2"><?php echo e($label); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr></thead>
            <tbody><?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php ($received = $transfer->status === 'received'); ?>
                <tr class="hover:bg-gray-50">
                    <td class="border p-2"><?php echo e($items->firstItem()+$loop->index); ?></td><td class="border p-2 font-bold"><?php echo e($transfer->transfer_no); ?></td><td class="border p-2"><?php echo e($transfer->fromWarehouse?->name ?? '-'); ?></td><td class="border p-2"><?php echo e($transfer->destination_name); ?></td><td class="border p-2"><?php echo e($transfer->shipped_at?->format('d M Y, H:i') ?? '-'); ?></td><td class="border p-2 text-right"><?php echo e(number_format((float)$transfer->total_qty,2)); ?></td><td class="border p-2 text-right"><?php echo e($received ? number_format((float)($transfer->received_qty_sum ?? $transfer->total_qty),2) : '-'); ?></td><td class="border p-2"><?php echo e($transfer->received_at?->format('d M Y, H:i') ?? '-'); ?><div class="text-xs text-gray-500"><?php echo e($transfer->received_by_name ?? ($transfer->received_by ? 'Actor #'.$transfer->received_by : '')); ?></div></td><td class="border p-2 font-semibold" style="color:<?php echo e($received ? '#047857' : '#92400e'); ?>"><?php echo e($received ? 'Received' : 'Awaiting receipt'); ?></td><td class="border p-2 whitespace-nowrap"><a class="inline-block px-3 py-1 rounded text-white font-semibold" style="background:#107980" href="<?php echo e(route('store-panel.inventory.stock-receives.show',$transfer)); ?>"><?php echo e($received ? 'Details' : 'Receive'); ?></a> <?php if($received): ?><a class="inline-block border px-2 py-1 rounded" target="_blank" href="<?php echo e(route('store-panel.inventory.stock-transfers.print',['stockTransfer'=>$transfer,'slip'=>'receipt'])); ?>">Receipt slip</a><?php endif; ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="10" class="p-8 text-center text-gray-500">No shipments found.</td></tr><?php endif; ?></tbody>
        </table>
    </div>
    <?php echo e($items->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/inventory/stock_transfers/receiving_index.blade.php ENDPATH**/ ?>