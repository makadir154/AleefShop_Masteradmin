<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $sl = ($items->currentPage() - 1) * $items->perPage() + ($i + 1);
        $date = $order->created_at ? $order->created_at->format('Y-m-d') : '-';
        $time = $order->created_at ? $order->created_at->format('h:i A') : '';
        $customer = $order->customer_name ?: 'Walk-in';
        $phone = $order->customer_phone ?: '';
        $table = $order->table?->name ?? '-';
        $waiter = $order->waiter?->name ?? '-';
        $due = max(0, (float) $order->due_amount);

        $statusClass = match ($order->status) {
            'paid' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-800',
            'ready' => 'bg-blue-100 text-blue-800',
            'preparing' => 'bg-yellow-100 text-yellow-800',
            'served' => 'bg-purple-100 text-purple-800',
            default => 'bg-gray-100 text-gray-800',
        };
    ?>

    <tr class="hover:bg-gray-50 align-top">
        <td class="px-4 py-3 font-mono font-bold"><?php echo e($sl); ?></td>

        <td class="px-4 py-3">
            <a href="<?php echo e(route('store-panel.restaurant.orders.print', $order)); ?>" target="_blank"
                class="font-mono font-bold hover:underline">
                <?php echo e($order->order_no); ?>

            </a>
            <div class="text-xs text-gray-500 mt-1">
                Date: <?php echo e($date); ?>

                <?php if($time): ?>
                    • Time: <?php echo e($time); ?>

                <?php endif; ?>
                • Items: <?php echo e($order->items->count()); ?>

            </div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold"><?php echo e($customer); ?></div>
            <?php if($phone): ?>
                <div class="text-xs text-gray-500 font-mono"><?php echo e($phone); ?></div>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3 font-semibold"><?php echo e($table); ?></td>
        <td class="px-4 py-3"><?php echo e($waiter); ?></td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold <?php echo e($statusClass); ?>">
                <?php echo e(strtoupper(str_replace('_', ' ', $order->status))); ?>

            </span>
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            <?php echo e(number_format((float) $order->total, 2)); ?>

        </td>

        <td class="px-4 py-3 text-right font-mono font-bold text-green-700">
            <?php echo e(number_format((float) $order->paid_amount, 2)); ?>

        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            <span class="<?php echo e($due > 0 ? 'text-red-700' : 'text-green-700'); ?>">
                <?php echo e(number_format($due, 2)); ?>

            </span>
        </td>

        <td class="px-4 py-3">
            <div class="flex justify-end gap-2">
                <a href="<?php echo e(route('store-panel.restaurant.orders.print', $order)); ?>" target="_blank"
                    class="p-2 hover:bg-gray-100 rounded border border-gray-200" title="Print">
                    🖨
                </a>

                <?php if($order->status !== 'paid'): ?>
                    <button class="p-2 text-red-700 hover:bg-red-50 rounded border border-red-200" title="Delete"
                        data-delete-order data-id="<?php echo e($order->id); ?>" data-order="<?php echo e(e($order->order_no)); ?>">
                        🗑
                    </button>
                <?php else: ?>
                    <button class="p-2 rounded border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed"
                        title="Paid order cannot be deleted" disabled>
                        🔒
                    </button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="10" class="px-4 py-10 text-center text-gray-500">
            No restaurant orders found.
        </td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_orders/partials/rows.blade.php ENDPATH**/ ?>