<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $editable = $p->status !== 'cancelled';
        $purchaseTotal = $p->effective_total;
    ?>
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 text-center font-semibold whitespace-nowrap"><?php echo e($items->firstItem() + $key); ?></td>

        <td class="px-4 py-3 whitespace-nowrap">
            <div class="font-mono font-semibold">
                <a href="<?php echo e(route('store-panel.purchases.show', $p)); ?>" target="_blank" class="hover:underline">
                    <?php echo e($p->po_number); ?>

                </a>
            </div>
            <div class="text-xs text-gray-500">
                <?php if(!empty($p->received_at)): ?>
                    • Received: <span
                        class="font-mono"><?php echo e(\Carbon\Carbon::parse($p->received_at)->format('Y-m-d')); ?></span>
                <?php endif; ?>
            </div>
            <?php if(!$editable): ?>
                <div
                    class="mt-1 text-[11px] inline-flex items-center px-2 py-0.5 border-2 border-gray-200 bg-gray-50 font-bold text-gray-700">
                    Locked (Cancelled)
                </div>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3 whitespace-nowrap">
            <div class="font-medium"><?php echo e($p->purchase_date?->format('Y-m-d')); ?></div>
            <div class="text-xs text-gray-500"><?php echo e($p->created_at?->format('h:i A')); ?></div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900"><?php echo e($p->supplier?->name ?? '-'); ?></div>
            <div class="text-xs text-gray-500 font-mono"><?php echo e($p->supplier?->phone ?? ''); ?></div>
        </td>

        <td class="px-4 py-3">
            <span
                class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold border-2 border-gray-200 bg-white">
                <?php echo e($p->items_count ?? $p->items()->count()); ?> item(s)
            </span>
        </td>

        <td class="px-4 py-3">
            <?php if($p->status === 'received'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-green-100 text-green-800">✅
                    Received</span>
            <?php elseif($p->status === 'ordered'): ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-blue-100 text-blue-800">🟦
                    Ordered</span>
            <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-yellow-100 text-yellow-800">⏳
                    Draft</span>
            <?php endif; ?>
        </td>

        <td class="px-4 py-3">
            <div class="text-xs text-gray-600"><?php echo e(\Illuminate\Support\Str::limit((string) $p->notes, 42)); ?></div>
        </td>

        <td class="px-4 py-3 text-right whitespace-nowrap">
            <div class="font-mono font-extrabold text-gray-900"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($purchaseTotal, 2)); ?></div>
            <div class="mt-1 text-[11px] text-gray-500">
                Subtotal <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format((float) $p->subtotal, 2)); ?>

            </div>
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a target="_blank" href="<?php echo e(route('store-panel.purchases.show', $p)); ?>"
                    class="inline-flex h-9 w-9 items-center justify-center border-2 border-slate-300 text-slate-700 hover:border-slate-900 hover:bg-slate-50"
                    title="View Purchase" aria-label="View purchase details">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                </a>

                <?php if(\App\StorePanel\Helpers\storeConfigHelper::grnEnabled() && $p->status !== 'received' && $p->status !== 'cancelled'): ?>
                    <a href="<?php echo e(route('store-panel.grn.create', ['purchase_id' => $p->id])); ?>"
                        class="inline-flex h-9 items-center px-2 border-2 border-[#107980] text-[#107980] hover:bg-emerald-50 text-xs font-bold"
                        title="Create GRN">GRN</a>
                <?php endif; ?>

                <?php if($editable): ?>
                    <a href="<?php echo e(route('store-panel.purchase.pos', ['po_number' => $p->po_number])); ?>"
                        class="inline-flex h-9 w-9 items-center justify-center border-2 border-blue-500 text-blue-700 hover:bg-blue-50"
                        title="Update Purchase" aria-label="Update purchase">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </a>
                <?php else: ?>
                    <span class="inline-flex h-9 w-9 items-center justify-center border-2 border-slate-200 text-slate-300" title="Cancelled purchase cannot be updated">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                <?php endif; ?>

                <button type="button"
                    class="inline-flex h-9 w-9 items-center justify-center border-2 border-red-400 text-red-600 hover:bg-red-50"
                    data-delete data-id="<?php echo e($p->id); ?>" data-po="<?php echo e(e($p->po_number)); ?>"
                    title="Delete Purchase" aria-label="Delete purchase">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <tr>
        <td colspan="9" class="px-4 py-10 text-center text-gray-500">No purchases found.</td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchases/partials/rows.blade.php ENDPATH**/ ?>