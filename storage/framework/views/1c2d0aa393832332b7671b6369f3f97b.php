<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-6">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Complete GRN</h1>
                <p class="text-gray-500">Stock is added only when this GRN is completed.</p>
            </div>

            <?php if($errors->any()): ?>
                <div class="border border-red-200 bg-red-50 text-red-700 px-4 py-3">
                    <?php echo e($errors->first()); ?>

                </div>
            <?php endif; ?>

            <div class="bg-white border border-gray-200 p-4">
                <label class="text-sm font-semibold">Purchase</label>
                <select class="mt-2 h-11 border rounded-lg px-3 w-full max-w-xl" data-no-search
                    onchange="if (this.value) window.location = this.value">
                    <option value="">Select an open purchase</option>
                    <?php $__currentLoopData = $openPurchases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $open): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e(route('store-panel.grn.create', ['purchase_id' => $open->id])); ?>"
                            <?php if(optional($purchase)->id === $open->id): echo 'selected'; endif; ?>>
                            <?php echo e($open->po_number); ?> — <?php echo e($open->supplier?->name ?? 'No supplier'); ?> (<?php echo e($open->status); ?>)
                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <?php if($purchase): ?>
                <form method="POST" action="<?php echo e(route('store-panel.grn.store')); ?>" class="space-y-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="purchase_id" value="<?php echo e($purchase->id); ?>">

                    <div class="bg-white border border-gray-200 p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <div class="text-xs text-gray-500">Purchase</div>
                            <div class="font-mono font-bold"><?php echo e($purchase->po_number); ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Supplier</div>
                            <div class="font-semibold"><?php echo e($purchase->supplier?->name ?? '-'); ?></div>
                        </div>
                        <div>
                            <label class="text-sm font-semibold">GRN date</label>
                            <input type="date" name="grn_date" value="<?php echo e(old('grn_date', date('Y-m-d'))); ?>"
                                class="mt-1 h-11 w-full border rounded-lg px-3" required>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 overflow-x-auto">
                        <table class="min-w-[1180px] w-full table-fixed text-sm" data-no-auto-sl="1">
                            <thead class="bg-gray-50 text-left">
                                <tr>
                                    <th class="px-3 py-3 w-[18%]">Product</th>
                                    <th class="px-3 py-3 w-[9%]">Ordered</th>
                                    <th class="px-3 py-3 w-[9%]">Remaining</th>
                                    <th class="px-3 py-3 w-[11%]">Receive qty</th>
                                    <th class="px-3 py-3 w-[13%]">Batch no</th>
                                    <th class="px-3 py-3 w-[13%]">Lot no</th>
                                    <th class="px-3 py-3 w-[13.5%]">Production date <span class="text-xs font-normal text-gray-500">(Optional)</span></th>
                                    <th class="px-3 py-3 w-[13.5%]">Expiry date <span class="text-xs font-normal text-gray-500">(Optional)</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $lines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr class="border-t align-top">
                                        <td class="px-3 py-3">
                                            <div class="font-semibold"><?php echo e($line->product?->name ?? 'Product'); ?></div>
                                            <?php if($line->variant?->name): ?>
                                                <div class="text-xs text-teal-700 font-semibold">Variation: <?php echo e($line->variant->name); ?></div>
                                            <?php endif; ?>
                                            <div class="text-xs text-gray-500 font-mono"><?php echo e($line->variant?->sku ?: $line->product?->sku); ?></div>
                                            <input type="hidden" name="items[<?php echo e($index); ?>][purchase_item_id]" value="<?php echo e($line->id); ?>">
                                        </td>
                                        <td class="px-3 py-3 font-mono"><?php echo e(number_format((float) $line->qty, 3)); ?></td>
                                        <td class="px-3 py-3 font-mono"><?php echo e(number_format((float) $line->remaining_qty, 3)); ?></td>
                                        <td class="px-2 py-2">
                                            <input name="items[<?php echo e($index); ?>][qty]" type="number" min="0" step="0.001"
                                                max="<?php echo e($line->remaining_qty); ?>"
                                                value="<?php echo e(old('items.'.$index.'.qty', $line->remaining_qty)); ?>"
                                                class="h-10 w-full min-w-0 border rounded px-2">
                                        </td>
                                        <td class="px-2 py-2">
                                            <input name="items[<?php echo e($index); ?>][batch_no]" value="<?php echo e(old('items.'.$index.'.batch_no')); ?>"
                                                class="h-10 w-full min-w-0 border rounded px-2" placeholder="Batch">
                                        </td>
                                        <td class="px-2 py-2">
                                            <input name="items[<?php echo e($index); ?>][lot_no]" value="<?php echo e(old('items.'.$index.'.lot_no')); ?>"
                                                class="h-10 w-full min-w-0 border rounded px-2" placeholder="Lot">
                                        </td>
                                        <td class="px-2 py-2">
                                            <input name="items[<?php echo e($index); ?>][mfg_date]" type="date" value="<?php echo e(old('items.'.$index.'.mfg_date')); ?>"
                                                class="h-10 w-full min-w-0 border rounded px-2">
                                        </td>
                                        <td class="px-2 py-2">
                                            <input name="items[<?php echo e($index); ?>][expiry_date]" type="date" value="<?php echo e(old('items.'.$index.'.expiry_date')); ?>"
                                                class="h-10 w-full min-w-0 border rounded px-2">
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">Nothing left to receive on this purchase.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <label class="text-sm font-semibold">Note</label>
                        <textarea name="notes" class="mt-1 w-full border rounded-lg p-3" rows="2"><?php echo e(old('notes')); ?></textarea>
                    </div>

                    <?php if($lines->isNotEmpty()): ?>
                        <div class="flex justify-end gap-2">
                            <a href="<?php echo e(route('store-panel.grn.index')); ?>" class="h-11 px-5 inline-flex items-center border font-semibold">Cancel</a>
                            <button type="submit" class="h-11 px-6 bg-[#107980] text-white font-bold">Complete GRN</button>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/grn/create.blade.php ENDPATH**/ ?>