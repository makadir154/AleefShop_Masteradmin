<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-6">
    <div class="mx-auto space-y-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl font-black text-gray-900">POS Register Sessions</h1>
                <p class="mt-1 text-sm text-gray-500">Cashier opening, sales, cash movement, submission and cash-difference history.</p>
            </div>
            <div class="flex gap-2">
                <a href="<?php echo e(route('store-panel.pos.index')); ?>" class="inline-flex h-10 items-center border border-gray-200 bg-white px-4 text-sm font-black hover:bg-gray-50">Open POS</a>
                <a href="<?php echo e(route('store-panel.pos-registers.index')); ?>" class="inline-flex h-10 items-center bg-green-900 px-4 text-sm font-black text-white hover:bg-gray-800">Manage Registers</a>
            </div>
        </div>

        <form method="GET" class="grid grid-cols-1 gap-2 border border-gray-200 bg-white p-3 md:grid-cols-12">
            <input name="q" value="<?php echo e(request('q')); ?>" placeholder="Session #, register, note..." class="h-10 border border-gray-200 px-3 text-sm md:col-span-3">
            <select name="register_id" class="h-10 border border-gray-200 bg-white px-3 text-sm md:col-span-2">
                <option value="">All Registers</option>
                <?php $__currentLoopData = $registers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $register): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($register->id); ?>" <?php if((string)request('register_id') === (string)$register->id): echo 'selected'; endif; ?>><?php echo e($register->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select name="status" class="h-10 border border-gray-200 bg-white px-3 text-sm md:col-span-2">
                <option value="">All Status</option>
                <option value="open" <?php if(request('status') === 'open'): echo 'selected'; endif; ?>>Open</option>
                <option value="closed" <?php if(request('status') === 'closed'): echo 'selected'; endif; ?>>Submitted / Closed</option>
            </select>
            <input type="date" name="from_date" value="<?php echo e(request('from_date')); ?>" class="h-10 border border-gray-200 px-3 text-sm md:col-span-2">
            <input type="date" name="to_date" value="<?php echo e(request('to_date')); ?>" class="h-10 border border-gray-200 px-3 text-sm md:col-span-2">
            <button class="h-10 bg-gray-900 px-4 text-sm font-black text-white md:col-span-1">Filter</button>
        </form>

        <div class="overflow-hidden border border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1250px] text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-left">
                        <tr>
                            <th class="px-3 py-3 font-black">Session</th>
                            <th class="px-3 py-3 font-black">Register / Cashier</th>
                            <th class="px-3 py-3 font-black">Opened</th>
                            <th class="px-3 py-3 text-right font-black">Opening</th>
                            <th class="px-3 py-3 text-right font-black">Sales</th>
                            <th class="px-3 py-3 text-right font-black">Cash Sales</th>
                            <th class="px-3 py-3 text-right font-black">Cash In</th>
                            <th class="px-3 py-3 text-right font-black">Cash Out</th>
                            <th class="px-3 py-3 text-right font-black">Refund</th>
                            <th class="px-3 py-3 text-right font-black">Expected</th>
                            <th class="px-3 py-3 text-right font-black">Counted</th>
                            <th class="px-3 py-3 text-right font-black">Difference</th>
                            <th class="px-3 py-3 font-black">Status / Closed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__empty_1 = true; $__currentLoopData = $sessions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $session): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $openKey = ($session->opened_by_type ?? 'unknown') . ':' . $session->opened_by;
                                $closeKey = ($session->closed_by_type ?? 'unknown') . ':' . $session->closed_by;
                                $difference = (float)($session->cash_difference ?? 0);
                            ?>
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-3 py-3 font-black">#<?php echo e($session->id); ?></td>
                                <td class="px-3 py-3">
                                    <div class="font-black"><?php echo e($session->register?->name ?? ('Register #'.$session->pos_register_id)); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo e($actorMaps[$openKey] ?? ucfirst(str_replace('_', ' ', $session->opened_by_type ?? 'cashier')).' #'.$session->opened_by); ?></div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap"><?php echo e(optional($session->opened_at)->format('d M Y h:i A') ?? '-'); ?></td>
                                <td class="px-3 py-3 text-right"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->opening_cash)); ?></td>
                                <td class="px-3 py-3 text-right"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->sales_total)); ?></td>
                                <td class="px-3 py-3 text-right"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->cash_sales_total)); ?></td>
                                <td class="px-3 py-3 text-right text-green-700"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->cash_in)); ?></td>
                                <td class="px-3 py-3 text-right text-red-700"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->cash_out)); ?></td>
                                <td class="px-3 py-3 text-right"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->refund_total)); ?></td>
                                <td class="px-3 py-3 text-right font-bold"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->expected_cash)); ?></td>
                                <td class="px-3 py-3 text-right font-bold"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->closing_cash)); ?></td>
                                <td class="px-3 py-3 text-right font-black <?php echo e($difference < 0 ? 'text-red-700' : ($difference > 0 ? 'text-amber-700' : 'text-green-700')); ?>"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($difference)); ?></td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex px-2 py-1 text-xs font-black <?php echo e($session->status === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'); ?>"><?php echo e(strtoupper($session->status)); ?></span>
                                    <?php if($session->closed_at): ?>
                                        <div class="mt-1 whitespace-nowrap text-xs text-gray-500"><?php echo e(optional($session->closed_at)->format('d M Y h:i A')); ?></div>
                                        <?php if($session->closed_by): ?>
                                            <div class="text-xs text-gray-500"><?php echo e($actorMaps[$closeKey] ?? ('Cashier #'.$session->closed_by)); ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if($session->closing_note): ?>
                                        <div class="mt-1 max-w-[220px] text-xs text-gray-500"><?php echo e($session->closing_note); ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="13" class="px-4 py-10 text-center text-gray-500">No register session found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 p-4"><?php echo e($sessions->links()); ?></div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/pos_registers/sessions.blade.php ENDPATH**/ ?>