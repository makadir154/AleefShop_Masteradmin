<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $editable = $r->status === 'draft';
    ?>
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3"><?php echo e($items->firstItem() + $key); ?></td>

        <td class="px-4 py-3">
            <div class="font-mono font-semibold">
                <a href="<?php echo e(route('store-panel.purchase_returns.print', $r)); ?>" target="_blank" class="hover:underline">
                    <?php echo e($r->return_no); ?>

                </a>
            </div>
            <div class="text-xs text-gray-500">
                ID: <span class="font-mono"><?php echo e($r->id); ?></span>
                <?php if(!empty($r->returned_at)): ?>
                    • Returned: <span
                        class="font-mono"><?php echo e(\Carbon\Carbon::parse($r->returned_at)->format('Y-m-d')); ?></span>
                <?php endif; ?>
            </div>
            <?php if($r->purchase_id): ?>
                <div class="text-xs text-gray-500 mt-1">
                    PO: <span class="font-mono font-semibold"><?php echo e($r->purchase?->po_number ?? '-'); ?></span>
                </div>
            <?php endif; ?>
            <?php if(!$editable): ?>
                <div
                    class="mt-1 text-[11px] inline-flex items-center px-2 py-0.5 border-2 border-gray-200 bg-gray-50 font-bold text-gray-700">
                    Locked (<?php echo e(strtoupper($r->status)); ?>)
                </div>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3">
            <div class="font-medium"><?php echo e(\Carbon\Carbon::parse($r->return_date)->format('Y-m-d')); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($r->created_at?->format('h:i A')); ?></div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900"><?php echo e($r->supplier?->name ?? '-'); ?></div>
            <div class="text-xs text-gray-500 font-mono"><?php echo e($r->supplier?->phone ?? ''); ?></div>
        </td>

        <td class="px-4 py-3">
            <?php if($r->return_type === 'by_purchase'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-indigo-100 text-indigo-800">By
                    Purchase</span>
            <?php else: ?>
                <span
                    class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-slate-100 text-slate-800">Direct</span>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3">
            <span
                class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold border-2 border-gray-200 bg-white">
                <?php echo e($r->items_count ?? $r->items()->count()); ?> item(s)
            </span>
        </td>

        <td class="px-4 py-3">
            <?php if($r->status === 'returned'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-green-100 text-green-800">✅
                    Returned</span>
            <?php elseif($r->status === 'cancelled'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-red-100 text-red-800">⛔
                    Cancelled</span>
            <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-yellow-100 text-yellow-800">⏳
                    Draft</span>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3">
            <div class="text-xs text-gray-600"><?php echo e(\Illuminate\Support\Str::limit((string) $r->notes, 42)); ?></div>
        </td>

        <td class="px-4 py-3 text-right font-mono font-extrabold">
            <?php echo e(number_format((float) $r->total, 2)); ?>

        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a target="_blank" href="<?php echo e(route('store-panel.purchase_returns.print', $r)); ?>"
                    class="p-2 hover:bg-gray-100 border-2 border-transparent hover:border-gray-200"
                    title="Print">👁</a>

                
                

                <button class="p-2 text-red-600 hover:bg-red-50 border-2 border-transparent hover:border-red-200"
                    data-delete data-id="<?php echo e($r->id); ?>" data-no="<?php echo e(e($r->return_no)); ?>"
                    title="Delete">🗑</button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="10" class="px-4 py-10 text-center text-gray-500">No returns found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchase_returns/partials/rows.blade.php ENDPATH**/ ?>