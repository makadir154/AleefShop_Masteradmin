<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Cash Withdraw</h1>
                <p class="text-gray-500 mt-1">Withdraw from a Bank account to a Cash or Mobile Bank account.</p>
            </div>
            <a href="<?php echo e(route('store-panel.cash.withdraws.create')); ?>"
               class="h-10 px-5 bg-green-900 hover:bg-gray-800 text-white inline-flex items-center justify-center font-medium rounded">
                + Add Withdraw
            </a>
        </div>

        <?php if(session('success')): ?>
            <div class="p-3 border-2 border-green-600 bg-green-50 text-green-800 rounded"><?php echo e(session('success')); ?></div>
        <?php endif; ?>
        <?php if($errors->any()): ?>
            <div class="p-3 border-2 border-red-600 bg-red-50 text-red-800 rounded">
                <ul class="list-disc pl-5"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
            </div>
        <?php endif; ?>

        <form method="GET" action="<?php echo e(route('store-panel.cash.withdraws.index')); ?>"
              class="bg-white border-2 border-gray-200 p-4 grid grid-cols-1 md:grid-cols-4 gap-3 md:items-end rounded">
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">From Bank Account</label>
                <select name="account_id" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
                    <option value="">All bank accounts</option>
                    <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($a->id); ?>" <?php if((string)($accountId ?? '') === (string)$a->id): echo 'selected'; endif; ?>><?php echo e($a->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">From</label>
                <input type="date" name="from" value="<?php echo e($from ?? ''); ?>" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">To</label>
                <input type="date" name="to" value="<?php echo e($to ?? ''); ?>" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="h-10 px-5 border-2 border-gray-900 hover:bg-gray-50 font-medium rounded">Filter</button>
                <a href="<?php echo e(route('store-panel.cash.withdraws.index')); ?>" class="h-10 px-5 border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 inline-flex items-center font-medium rounded">Reset</a>
            </div>
        </form>

        <div class="bg-white border-2 border-gray-200 overflow-x-auto rounded">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b-2 border-gray-200">
                    <tr>
                        <th class="text-left py-3 px-4 font-bold">Date</th>
                        <th class="text-left py-3 px-4 font-bold">From Bank</th>
                        <th class="text-left py-3 px-4 font-bold">To Cash / Mobile</th>
                        <th class="text-left py-3 px-4 font-bold">Reference</th>
                        <th class="text-left py-3 px-4 font-bold">Remark</th>
                        <th class="text-right py-3 px-4 font-bold">Amount</th>
                        <th class="text-right py-3 px-4 font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4"><?php echo e($t->tx_date ? \Illuminate\Support\Carbon::parse($t->tx_date)->format('Y-m-d') : '-'); ?></td>
                            <td class="py-3 px-4 font-medium"><?php echo e($t->account?->name ?? '-'); ?></td>
                            <td class="py-3 px-4 font-medium"><?php echo e($destinationAccounts->get($t->group_uuid)?->account?->name ?? '-'); ?></td>
                            <td class="py-3 px-4 font-mono text-xs"><?php echo e($t->reference_no ?? '-'); ?></td>
                            <td class="py-3 px-4"><?php echo e($t->remark ?? '-'); ?></td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-red-700"><?php echo e(number_format((float)$t->amount, 2)); ?></td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex gap-2">
                                    <a href="<?php echo e(route('store-panel.cash.withdraws.edit', $t)); ?>" class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 rounded">Edit</a>
                                    <form method="POST" action="<?php echo e(route('store-panel.cash.withdraws.destroy', $t)); ?>" onsubmit="return confirm('Delete this cash withdraw?')">
                                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="h-9 px-3 border-2 border-red-200 text-red-600 hover:bg-red-50 rounded">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="py-10 px-4 text-center text-gray-500">No cash withdraws found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div><?php echo e($items->links()); ?></div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/account_cash/withdraw_index.blade.php ENDPATH**/ ?>