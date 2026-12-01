<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $editable = in_array($transfer->status, ['pending', 'approved'], true);
        $typeLabel = $transfer->transfer_type === 'warehouse_to_store' ? 'Warehouse → Store' : 'Warehouse → Warehouse';
        $qty = $transfer->total_qty ?: ($transfer->total_qty_sum ?? 0);
    ?>
    <tr class="hover:bg-gray-50">
        <td class="px-2 py-2"><?php echo e($items->firstItem() + $key); ?></td>

        <td class="px-2 py-2">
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

        <td class="px-2 py-2">
            <div class="font-medium"><?php echo e($transfer->transfer_date?->format('Y-m-d') ?? $transfer->created_at?->format('Y-m-d')); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($transfer->created_at?->format('h:i A')); ?></div>
        </td>

        <td class="px-2 py-2">
            <div class="font-semibold text-gray-900"><?php echo e($transfer->fromWarehouse?->name ?? '-'); ?></div>
            <div class="text-xs text-gray-500"><?php echo e(ucfirst($transfer->fromWarehouse?->type ?? 'warehouse')); ?></div>
        </td>

        <td class="px-2 py-2">
            <div class="font-semibold text-gray-900">
                <?php if($transfer->to_location_type === 'store'): ?>
                    <?php echo e($transfer->toStore?->name ?? $transfer->toWarehouse?->name ?? '-'); ?>

                <?php else: ?>
                    <?php echo e($transfer->toWarehouse?->name ?? '-'); ?>

                <?php endif; ?>
            </div>
            <div class="text-xs text-gray-500"><?php echo e($transfer->to_location_type === 'store' ? 'Store destination' : ucfirst($transfer->toWarehouse?->type ?? 'warehouse')); ?></div>
        </td>

        <td class="px-2 py-2 text-center">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold border-2 border-gray-200 bg-white">
                <?php echo e($transfer->items_count ?? $transfer->items()->count()); ?> item(s)
            </span>
        </td>

        <td class="px-2 py-2 text-right font-mono font-extrabold"><?php echo e(number_format((float) $qty, 2)); ?></td>
        <td class="px-2 py-2 text-right font-mono font-extrabold"><?php echo e(number_format((float) $transfer->total_amount, 2)); ?></td>

        <td class="px-2 py-2">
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
            <?php if($transfer->shipped_at): ?><div class="text-xs text-gray-600">Shipped: <?php echo e($transfer->shipped_at->format('d M Y, H:i')); ?></div><?php endif; ?>
            <?php if($transfer->received_at): ?><div class="text-xs text-gray-600">Received: <?php echo e($transfer->received_at->format('d M Y, H:i')); ?></div><div class="text-xs text-gray-600"><?php echo e($transfer->received_by_name ?? ($transfer->received_by ? 'Actor #'.$transfer->received_by : '-')); ?></div><?php endif; ?>
        </td>

        <td class="px-2 py-2 text-right">
            <div class="flex justify-end gap-1 flex-wrap text-xs">
                <a class="border rounded px-2 py-1 bg-white font-semibold" href="<?php echo e(route('store-panel.inventory.stock-transfers.show',$transfer)); ?>">Details</a>
                <a target="_blank" class="border rounded px-2 py-1 bg-white" href="<?php echo e(route('store-panel.inventory.stock-transfers.print',$transfer)); ?>">Transfer Slip</a>
                <?php if($editable): ?>
                    <a target="_blank" class="border rounded px-2 py-1" href="<?php echo e(route('store-panel.inventory.stock-transfers.edit',$transfer)); ?>">Edit</a>
                <?php endif; ?>
                <?php if($transfer->status === 'pending'): ?>
                    <button class="border rounded px-2 py-1 text-blue-700" data-approve data-url="<?php echo e(route('store-panel.inventory.stock-transfers.approve',$transfer)); ?>">Approve</button>
                <?php endif; ?>
                <?php if(in_array($transfer->status,['pending','approved'],true)): ?>
                    <button class="rounded px-3 py-1 text-white font-semibold" style="background:#107980" data-ship data-url="<?php echo e(route('store-panel.inventory.stock-transfers.ship',$transfer)); ?>">Ship</button>
                <?php endif; ?>
                <?php if(in_array($transfer->status,['shipped','received'],true)): ?>
                    <a target="_blank" class="border rounded px-2 py-1" href="<?php echo e(route('store-panel.inventory.stock-transfers.print',['stockTransfer'=>$transfer,'slip'=>'shipment'])); ?>">Shipment Slip</a>
                    <a class="rounded px-3 py-1 text-white font-semibold" style="background:#107980" href="<?php echo e(route('store-panel.inventory.stock-receives.show',$transfer)); ?>"><?php echo e($transfer->status==='shipped' ? 'Receive' : 'Receipt Details'); ?></a>
                <?php endif; ?>
                <?php if($transfer->status==='received'): ?>
                    <a target="_blank" class="border rounded px-2 py-1" href="<?php echo e(route('store-panel.inventory.stock-transfers.print',['stockTransfer'=>$transfer,'slip'=>'receipt'])); ?>">Receipt Slip</a>
                <?php endif; ?>
                <?php if($editable): ?>
                    <button class="border rounded px-2 py-1 text-red-600" data-delete data-url="<?php echo e(route('store-panel.inventory.stock-transfers.destroy',$transfer)); ?>">Delete</button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="10" class="px-4 py-10 text-center text-gray-500">No stock transfers found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/inventory/stock_transfers/partials/rows.blade.php ENDPATH**/ ?>