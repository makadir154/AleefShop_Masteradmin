<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-6 bg-slate-50/60">
        <div class="mx-auto space-y-5">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-[#107980]">
                        <span class="h-2 w-2 rounded-full bg-[#107980]"></span>
                        Purchase Receiving
                    </div>
                    <h1 class="mt-1 text-2xl lg:text-3xl font-black tracking-tight text-slate-900">Goods Received Notes</h1>
                    <p class="mt-1 text-sm text-slate-500">Receive purchase stock and review completed GRN history from one clean screen.</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="<?php echo e(route('store-panel.batch-expiry-products.index')); ?>"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-[#107980]/30 bg-white px-4 text-sm font-bold text-[#107980] hover:bg-[#107980]/5">
                        <i data-lucide="package-search" class="h-4 w-4"></i>
                        Batch & Expiry Products
                    </a>
                    <?php if($grnEnabled): ?>
                        <a href="<?php echo e(route('store-panel.grn.create')); ?>"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#107980] px-4 text-sm font-bold text-white hover:bg-[#0d696f]">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                            New GRN
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if(session('success')): ?>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    <?php echo e(session('success')); ?>

                </div>
            <?php endif; ?>

            <?php if (! ($grnEnabled)): ?>
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    GRN is inactive. Turn it on from Store Configuration. Until then, marking a purchase as received adds stock immediately.
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Completed GRNs</p>
                            <p class="mt-1 text-2xl font-black text-slate-900"><?php echo e(number_format($notes->total())); ?></p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                            <i data-lucide="clipboard-check" class="h-5 w-5"></i>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-sky-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-sky-700">Open Purchases</p>
                            <p class="mt-1 text-2xl font-black text-sky-900"><?php echo e(number_format($openPurchases->count())); ?></p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-100 text-sky-700">
                            <i data-lucide="shopping-cart" class="h-5 w-5"></i>
                        </div>
                    </div>
                </div>

                <a href="<?php echo e(route('store-panel.batch-expiry-products.index', ['status' => 'expired'])); ?>"
                    class="rounded-xl border border-rose-200 bg-white p-4 hover:border-rose-300">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-rose-700">Expired Batches</p>
                            <p class="mt-1 text-2xl font-black text-rose-900"><?php echo e(number_format($expirySummary['expired'] ?? 0)); ?></p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                            <i data-lucide="triangle-alert" class="h-5 w-5"></i>
                        </div>
                    </div>
                </a>

                <a href="<?php echo e(route('store-panel.batch-expiry-products.index', ['status' => 'expiring', 'days' => 30])); ?>"
                    class="rounded-xl border border-amber-200 bg-white p-4 hover:border-amber-300">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-amber-700">Expiring in 30 Days</p>
                            <p class="mt-1 text-2xl font-black text-amber-900"><?php echo e(number_format($expirySummary['expiring'] ?? 0)); ?></p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <i data-lucide="clock-3" class="h-5 w-5"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-slate-200 p-4">
                    <div>
                        <h2 class="font-black text-slate-900">GRN History</h2>
                        <p class="text-xs text-slate-500">Search by GRN, PO, supplier, product, SKU, batch or lot number.</p>
                    </div>
                    <form method="GET" action="<?php echo e(route('store-panel.grn.index')); ?>" class="flex w-full lg:w-auto gap-2">
                        <div class="relative flex-1 lg:w-[420px]">
                            <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="q" value="<?php echo e($search); ?>"
                                placeholder="Search GRN, purchase, supplier..."
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-sm focus:border-[#107980] focus:outline-none">
                        </div>
                        <button type="submit" class="h-10 rounded-lg bg-slate-900 px-4 text-sm font-bold text-white">Search</button>
                        <?php if($search !== ''): ?>
                            <a href="<?php echo e(route('store-panel.grn.index')); ?>" class="inline-flex h-10 items-center rounded-lg border border-slate-300 px-3 text-sm font-bold text-slate-600">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1050px] text-sm" data-no-auto-sl="1">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 w-16 text-center">SL</th>
                                <th class="px-4 py-3">GRN</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Purchase</th>
                                <th class="px-4 py-3">Supplier</th>
                                <th class="px-4 py-3">Products</th>
                                <th class="px-4 py-3 text-right">Received Qty</th>
                                <th class="px-4 py-3">Expiry Overview</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php $__empty_1 = true; $__currentLoopData = $notes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $note): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <?php
                                    $itemCount = $note->items->count();
                                    $receivedQty = (float) $note->items->sum('qty');
                                    $expiredCount = $note->items->filter(fn ($item) => $item->expiry_date && $item->expiry_date->copy()->startOfDay()->lt(today()))->count();
                                    $soonCount = $note->items->filter(function ($item) {
                                        if (! $item->expiry_date) return false;
                                        $expiry = $item->expiry_date->copy()->startOfDay();
                                        return ! $expiry->lt(today()) && $expiry->lte(today()->addDays(30));
                                    })->count();
                                ?>
                                <tr class="align-middle hover:bg-slate-50/60">
                                    <td class="px-4 py-4 text-center font-mono font-bold text-slate-500"><?php echo e(($notes->firstItem() ?? 1) + $loop->index); ?></td>
                                    <td class="px-4 py-4">
                                        <div class="font-mono font-bold text-slate-900"><?php echo e($note->grn_no); ?></div>
                                        <div class="mt-1 text-xs text-slate-400">Completed</div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap font-medium text-slate-700"><?php echo e(optional($note->grn_date)->format('d M Y')); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap font-mono text-slate-700"><?php echo e($note->purchase?->po_number ?? '-'); ?></td>
                                    <td class="px-4 py-4 font-semibold text-slate-800"><?php echo e($note->supplier?->name ?? '-'); ?></td>
                                    <td class="px-4 py-4 min-w-[230px]">
                                        <div class="space-y-1">
                                            <?php $__currentLoopData = $note->items->take(2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <div class="flex items-center gap-2">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-[#107980]"></span>
                                                    <span class="font-medium text-slate-700">
                                                        <?php echo e($item->product?->name ?? 'Product'); ?>

                                                        <?php if($item->variant?->name): ?>
                                                            <span class="text-xs text-teal-700">(<?php echo e($item->variant->name); ?>)</span>
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            <?php if($itemCount > 2): ?>
                                                <div class="pl-3.5 text-xs font-bold text-[#107980]">+ <?php echo e($itemCount - 2); ?> more product<?php echo e(($itemCount - 2) > 1 ? 's' : ''); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-right font-mono font-bold text-slate-800"><?php echo e(number_format($receivedQty, 3)); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <?php if($expiredCount > 0): ?>
                                            <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700"><?php echo e($expiredCount); ?> Expired</span>
                                        <?php elseif($soonCount > 0): ?>
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-700"><?php echo e($soonCount); ?> Expiring Soon</span>
                                        <?php else: ?>
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">OK</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="<?php echo e(route('store-panel.grn.show', $note)); ?>"
                                                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-[#107980] hover:text-[#107980]">
                                                <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                                View
                                            </a>
                                            <a href="<?php echo e(route('store-panel.grn.print', $note)); ?>" target="_blank" rel="noopener"
                                                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#107980]/30 bg-[#107980]/5 px-3 text-xs font-bold text-[#107980] hover:bg-[#107980]/10">
                                                <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                                                Print
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="9" class="px-4 py-14 text-center">
                                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                            <i data-lucide="inbox" class="h-5 w-5"></i>
                                        </div>
                                        <p class="mt-3 font-bold text-slate-700">No GRN found</p>
                                        <p class="mt-1 text-sm text-slate-400">Create a GRN or change your search.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if($notes->hasPages()): ?>
                    <div class="border-t border-slate-200 p-4"><?php echo e($notes->links()); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/grn/index.blade.php ENDPATH**/ ?>