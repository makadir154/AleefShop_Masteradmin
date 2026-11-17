<?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $conversionRow = $converted->get($order->id);
        $customerName = trim(($order->customer?->f_name ?? '') . ' ' . ($order->customer?->l_name ?? '')) ?: ($order->customer?->name ?? 'Guest');
        $blocked = in_array($order->order_status, ['canceled','failed','refunded'], true);
    ?>
    <tr class="border-b border-gray-100 hover:bg-gray-50">
        <td><?php echo e(($orders->currentPage()-1)*$orders->perPage()+$loop->iteration); ?></td>
        <td class="px-4 py-3 font-black">#<?php echo e($order->id); ?></td>
        <td class="px-4 py-3">
            <div class="font-bold text-gray-900"><?php echo e($customerName); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($order->customer?->phone ?: '-'); ?></div>
        </td>
        <td class="px-4 py-3"><?php echo e($order->details_count); ?></td>
        <td class="px-4 py-3 font-bold"><?php echo e(number_format((float)$order->order_amount, 2)); ?> <?php echo e($order->currency_code); ?></td>
        <td class="px-4 py-3">
            <span class="px-2 py-1 text-xs font-black border border-gray-200"><?php echo e(strtoupper($order->order_status)); ?></span>
        </td>
        <td class="px-4 py-3">
            <div class="font-semibold"><?php echo e(strtoupper($order->payment_status)); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($order->payment_method ?: '-'); ?></div>
        </td>
        <td class="px-4 py-3 text-xs text-gray-500"><?php echo e(optional($order->created_at)->format('d M Y, h:i A')); ?></td>
        <td class="px-4 py-3 text-right">
            <?php if($conversionRow): ?>
                <a href="<?php echo e($conversionRow['url']); ?>" target="_blank"
                   class="inline-flex h-9 items-center px-3 border border-green-200 bg-green-50 text-green-800 font-bold">
                    <?php echo e($conversionRow['label']); ?>

                </a>
            <?php elseif($blocked): ?>
                <span class="text-xs font-bold text-gray-400">Not convertible</span>
            <?php else: ?>
                <a href="<?php echo e(route($targetPosRoute ?? 'store-panel.pos.index', ['online_order_id' => $order->id])); ?>"
                   class="inline-flex h-9 items-center px-3 bg-green-900 text-white font-black hover:bg-gray-900">
                    Convert to <?php echo e($targetPosLabel ?? 'POS'); ?>

                </a>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr><td colspan="9" class="px-4 py-10 text-center text-gray-500">No online orders found.</td></tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/online_orders/partials/rows.blade.php ENDPATH**/ ?>