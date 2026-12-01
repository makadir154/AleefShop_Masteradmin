<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-6">
            <?php if(session('success')): ?>
                <div class="border border-emerald-200 bg-emerald-50 text-emerald-700 px-4 py-3"><?php echo e(session('success')); ?></div>
            <?php endif; ?>

            <div class="flex flex-col lg:flex-row justify-between items-start gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight"><?php echo e($grn->grn_no); ?></h1>
                    <p class="text-gray-500">
                        Purchase <?php echo e($grn->purchase?->po_number ?? '-'); ?>

                        · <?php echo e($grn->supplier?->name ?? '-'); ?>

                        · <?php echo e(optional($grn->grn_date)->format('Y-m-d')); ?>

                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="<?php echo e(route('store-panel.grn.print', $grn)); ?>" target="_blank" rel="noopener"
                        class="h-10 px-4 inline-flex items-center gap-2 rounded-lg bg-[#107980] text-white font-bold hover:bg-[#0d696f]">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        Print GRN
                    </a>
                    <a href="<?php echo e(route('store-panel.grn.expiry-products')); ?>" class="h-10 px-4 inline-flex items-center border border-rose-300 text-rose-700 font-semibold">Expiry Products</a>
                    <a href="<?php echo e(route('store-panel.grn.index')); ?>" class="h-10 px-4 inline-flex items-center border font-semibold">Back</a>
                </div>
            </div>

            <div class="bg-white border border-gray-200 overflow-x-auto">
                <table class="min-w-[1050px] w-full text-sm" data-no-auto-sl="1">
                    <thead class="bg-gray-50 text-left">
                        <tr>
                            <th class="px-3 py-3">Product</th>
                            <th class="px-3 py-3">Qty</th>
                            <th class="px-3 py-3">Batch No</th>
                            <th class="px-3 py-3">Lot No</th>
                            <th class="px-3 py-3">Production Date</th>
                            <th class="px-3 py-3">Expiry Date</th>
                            <th class="px-3 py-3">Expiry Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $grn->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $expiry = $item->expiry_date?->copy()->startOfDay();
                                $isExpired = $expiry && $expiry->lt(today());
                                $isSoon = $expiry && ! $isExpired && $expiry->lte(today()->addDays(30));
                            ?>
                            <tr class="border-t">
                                <td class="px-3 py-3">
                                    <div class="font-semibold"><?php echo e($item->product?->name ?? 'Product'); ?></div>
                                    <?php if($item->variant?->name): ?>
                                        <div class="text-xs text-teal-700 font-semibold">Variation: <?php echo e($item->variant->name); ?></div>
                                    <?php endif; ?>
                                    <?php if($item->variant?->sku || $item->product?->sku): ?>
                                        <div class="text-xs text-gray-500 font-mono"><?php echo e($item->variant?->sku ?: $item->product?->sku); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 font-mono"><?php echo e(number_format((float) $item->qty, 3)); ?></td>
                                <td class="px-3 py-3 font-mono"><?php echo e($item->batch_no ?: '-'); ?></td>
                                <td class="px-3 py-3 font-mono"><?php echo e($item->lot_no ?: '-'); ?></td>
                                <td class="px-3 py-3"><?php echo e(optional($item->mfg_date)->format('Y-m-d') ?: '-'); ?></td>
                                <td class="px-3 py-3 font-semibold"><?php echo e(optional($item->expiry_date)->format('Y-m-d') ?: '-'); ?></td>
                                <td class="px-3 py-3">
                                    <?php if(! $expiry): ?>
                                        <span class="px-2 py-1 text-xs font-bold bg-gray-100 text-gray-600">No Expiry</span>
                                    <?php elseif($isExpired): ?>
                                        <span class="px-2 py-1 text-xs font-bold bg-rose-100 text-rose-700">Expired</span>
                                    <?php elseif($isSoon): ?>
                                        <span class="px-2 py-1 text-xs font-bold bg-amber-100 text-amber-700">Expiring Soon</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 text-xs font-bold bg-emerald-100 text-emerald-700">Valid</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>

            <?php if($grn->notes): ?>
                <div class="border border-gray-200 bg-white px-4 py-3">
                    <div class="text-xs uppercase tracking-wide font-bold text-gray-500">Notes</div>
                    <div class="mt-1 text-gray-800"><?php echo e($grn->notes); ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/grn/show.blade.php ENDPATH**/ ?>