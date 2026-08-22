<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr class="border-b hover:bg-slate-50">
    <td class="p-3">
        <a href="<?php echo e(route('store-panel.ecommerce.orders.show', $o)); ?>" class="font-mono font-black text-[#107980] underline"><?php echo e($o->order_no); ?></a>
        <div class="text-xs font-semibold text-slate-500"><?php echo e($o->order_date ? \Carbon\Carbon::parse($o->order_date)->format('Y-m-d') : '-'); ?> • <?php echo e($o->order_source ?? $o->order_channel ?? 'admin'); ?></div>
    </td>
    <td class="p-3">
        <div class="font-black text-slate-900"><?php echo e($o->customer_name); ?></div>
        <div class="text-xs text-slate-500"><?php echo e($o->customer_phone); ?></div>
    </td>
    <td class="p-3 text-right font-mono font-black"><?php echo e(number_format($o->total, 2)); ?></td>
    <td class="p-3 text-right font-mono"><?php echo e(number_format($o->paid_amount, 2)); ?></td>
    <td class="p-3 text-right font-mono font-black <?php echo e($o->due_amount > 0 ? 'text-red-600' : 'text-emerald-600'); ?>"><?php echo e(number_format($o->due_amount, 2)); ?></td>
    <td class="p-3 text-center">
        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-black uppercase"><?php echo e($o->order_status); ?></span>
        <div class="mt-1 text-xs text-slate-500">Pay: <?php echo e($o->payment_status); ?></div>
    </td>
    <td class="p-3 text-center">
        <span class="rounded-full bg-cyan-50 px-2 py-1 text-xs font-black uppercase text-cyan-700"><?php echo e($o->delivery_status ?? 'pending'); ?></span>
        <?php if(!empty($o->delivery_man_id)): ?>
            <div class="mt-1 text-xs text-slate-500">DM #<?php echo e($o->delivery_man_id); ?></div>
        <?php endif; ?>
    </td>
    <td class="p-3 text-right whitespace-nowrap">
        <a class="inline-flex h-9 items-center rounded-lg border px-3 text-xs font-black hover:bg-slate-50" href="<?php echo e(route('store-panel.ecommerce.orders.show', $o)); ?>">View</a>
        <a target="_blank" class="inline-flex h-9 items-center rounded-lg border px-3 text-xs font-black hover:bg-slate-50" href="<?php echo e(route('store-panel.ecommerce.orders.print', $o)); ?>">Print</a>
        <a class="inline-flex h-9 items-center rounded-lg border px-3 text-xs font-black text-[#107980] hover:bg-slate-50" href="<?php echo e(route('store-panel.ecommerce.delivery_assignments.index', ['q' => $o->order_no])); ?>">Assign</a>
    </td>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
<tr><td colspan="8" class="p-6 text-center text-slate-500">No order found.</td></tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/ecommerce/orders/partials/rows.blade.php ENDPATH**/ ?>