<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $editable = in_array($transfer->status, ['pending', 'approved'], true);
        $typeLabel = $transfer->transfer_type === 'warehouse_to_store' ? 'Warehouse → Store' : 'Warehouse → Warehouse';
        $qty = $transfer->total_qty ?: ($transfer->total_qty_sum ?? 0);
    ?>
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3"><?php echo e($items->firstItem() + $key); ?></td>

        <td class="px-4 py-3">
            <div class="font-mono font-semibold">
                <a href="<?php echo e(route('store-panel.inventory.stock-transfers.print', $transfer)); ?>" target="_blank" class="hover:underline">
                    <?php echo e($transfer->transfer_no); ?>

                </a>
            </div>
            <div class="text-xs text-gray-500"><?php echo e($typeLabel); ?></div>
            <?php if(!$editable): ?>
                <div class="mt-1 text-[11px] inline-flex items-center px-2 py-0.5 border-2 border-gray-200 bg-gray-50 font-bold text-gray-700">
                    Locked
                </div>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3">
            <div class="font-medium"><?php echo e($transfer->transfer_date?->format('Y-m-d') ?? $transfer->created_at?->format('Y-m-d')); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($transfer->created_at?->format('h:i A')); ?></div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900"><?php echo e($transfer->fromWarehouse?->name ?? '-'); ?></div>
            <div class="text-xs text-gray-500"><?php echo e(ucfirst($transfer->fromWarehouse?->type ?? 'warehouse')); ?></div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900">
                <?php if($transfer->to_location_type === 'store'): ?>
                    <?php echo e($transfer->toStore?->name ?? $transfer->toWarehouse?->name ?? '-'); ?>

                <?php else: ?>
                    <?php echo e($transfer->toWarehouse?->name ?? '-'); ?>

                <?php endif; ?>
            </div>
            <div class="text-xs text-gray-500"><?php echo e($transfer->to_location_type === 'store' ? 'Store destination' : ucfirst($transfer->toWarehouse?->type ?? 'warehouse')); ?></div>
        </td>

        <td class="px-4 py-3 text-center">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold border-2 border-gray-200 bg-white">
                <?php echo e($transfer->items_count ?? $transfer->items()->count()); ?> item(s)
            </span>
        </td>

        <td class="px-4 py-3 text-right font-mono font-extrabold"><?php echo e(number_format((float) $qty, 3)); ?></td>
        <td class="px-4 py-3 text-right font-mono font-extrabold"><?php echo e(number_format((float) $transfer->total_amount, 2)); ?></td>

        <td class="px-4 py-3">
            <?php if($transfer->status === 'received'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-green-100 text-green-800">✅ Received</span>
            <?php elseif($transfer->status === 'shipped'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-purple-100 text-purple-800">🚚 Shipped</span>
            <?php elseif($transfer->status === 'approved'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-blue-100 text-blue-800">✓ Approved</span>
            <?php elseif($transfer->status === 'cancelled'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-red-100 text-red-800">Cancelled</span>
            <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-yellow-100 text-yellow-800">⏳ Pending</span>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2 flex-wrap">
                <a target="_blank" href="<?php echo e(route('store-panel.inventory.stock-transfers.print', $transfer)); ?>"
                    class="p-2 hover:bg-gray-100 border-2 border-transparent hover:border-gray-200" title="Print">🖨</a>

                <?php if($editable): ?>
                    <a target="_blank" href="<?php echo e(route('store-panel.inventory.stock-transfers.edit', $transfer)); ?>"
                        class="p-2 hover:bg-gray-100 border-2 border-transparent hover:border-gray-200" title="Edit">✎</a>
                <?php endif; ?>

                <?php if($transfer->status === 'pending'): ?>
                    <button class="p-2 text-blue-700 hover:bg-blue-50 border-2 border-transparent hover:border-blue-200" data-approve data-url="<?php echo e(route('store-panel.inventory.stock-transfers.approve', $transfer)); ?>" title="Approve">✓</button>
                <?php endif; ?>

                <?php if(in_array($transfer->status, ['pending', 'approved'], true)): ?>
                    <button class="p-2 text-indigo-700 hover:bg-indigo-50 border-2 border-transparent hover:border-indigo-200" data-ship data-url="<?php echo e(route('store-panel.inventory.stock-transfers.ship', $transfer)); ?>" title="Ship">🚚</button>
                <?php endif; ?>

                <?php if($transfer->status === 'shipped'): ?>
                    <button class="p-2 text-green-700 hover:bg-green-50 border-2 border-transparent hover:border-green-200" data-receive data-url="<?php echo e(route('store-panel.inventory.stock-transfers.receive', $transfer)); ?>" title="Receive">📥</button>
                <?php endif; ?>

                <?php if($editable): ?>
                    <button class="p-2 text-red-600 hover:bg-red-50 border-2 border-transparent hover:border-red-200" data-delete data-url="<?php echo e(route('store-panel.inventory.stock-transfers.destroy', $transfer)); ?>" title="Delete">🗑</button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="10" class="px-4 py-10 text-center text-gray-500">No stock transfers found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/inventory/stock_transfers/partials/rows.blade.php ENDPATH**/ ?>