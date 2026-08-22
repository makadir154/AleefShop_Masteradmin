<?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php
        $badge = match ($item->status) {
            'available' => 'bg-green-50 text-green-700 border-green-200',
            'occupied' => 'bg-red-50 text-red-700 border-red-200',
            'reserved' => 'bg-amber-50 text-amber-700 border-amber-200',
            'cleaning' => 'bg-slate-50 text-slate-700 border-slate-200',
            'inactive' => 'bg-gray-100 text-gray-500 border-gray-200',
            default => 'bg-gray-50 text-gray-700 border-gray-200',
        };
    ?>
    <div data-status="<?php echo e($item->status); ?>" class="border-2 border-gray-200 bg-white rounded-2xl p-4 hover:shadow-lg transition">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="text-xl font-black text-gray-900"><?php echo e($item->name); ?></div>
                <div class="text-sm text-gray-500"><?php echo e($item->floor ?: 'No floor'); ?> • <?php echo e($item->seats); ?> seats</div>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-black border <?php echo e($badge); ?>"><?php echo e($item->status_label); ?></span>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3">
                <div class="text-xs text-gray-500">Running Bill</div>
                <div class="font-black text-gray-900"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?> <?php echo e(number_format($item->running_amount, 2)); ?></div>
            </div>
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3">
                <div class="text-xs text-gray-500">Sort</div>
                <div class="font-black text-gray-900"><?php echo e($item->sort_order); ?></div>
            </div>
        </div>
        <?php if($item->note): ?>
            <div class="mt-3 text-sm text-gray-500"><?php echo e($item->note); ?></div>
        <?php endif; ?>
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" data-edit data-item='<?php echo json_encode($item, 15, 512) ?>' class="h-9 px-3 border-2 border-gray-200 rounded-xl bg-white hover:bg-gray-50 font-bold text-sm">Edit</button>
            <button type="button" data-delete data-id="<?php echo e($item->id); ?>" class="h-9 px-3 border-2 border-red-200 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 font-bold text-sm">Delete</button>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <div class="col-span-full border-2 border-dashed border-gray-200 rounded-2xl py-12 text-center text-gray-500">No restaurant tables found.</div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_tables/partials/rows.blade.php ENDPATH**/ ?>