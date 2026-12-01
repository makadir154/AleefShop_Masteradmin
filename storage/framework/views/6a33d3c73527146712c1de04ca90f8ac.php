<?php $__env->startSection('content'); ?>
<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2"><div><h1 class="text-3xl font-black"><?php echo e($title); ?></h1><p class="sp-muted">Rapid Sale-style payment register with allocation and advance tracking.</p></div><a href="<?php echo e(route('store-panel.'.$kind.'_payments.create')); ?>" class="sp-action">+ New <?php echo e($kind==='customer'?'Customer':'Supplier'); ?> Payment</a></div>
    <?php if(session('success')): ?><div class="border border-green-300 bg-green-50 p-2 font-semibold text-green-800"><?php echo e(session('success')); ?></div><?php endif; ?>

    <form method="GET" class="sp-compact-panel">
        <div class="sp-filter-row">
            <div><label class="block font-bold">Date Range</label><select id="date_mode" name="date_mode" class="w-full border" data-no-search><option value="today" <?php if(request('date_mode')==='today'): echo 'selected'; endif; ?>>Today</option><option value="monthly" <?php if(request('date_mode','monthly')==='monthly'): echo 'selected'; endif; ?>>Month</option><option value="yearly" <?php if(request('date_mode')==='yearly'): echo 'selected'; endif; ?>>Year</option><option value="custom" <?php if(request('date_mode')==='custom'): echo 'selected'; endif; ?>>Custom Date</option></select></div>
            <div class="mode-month"><label class="block font-bold">Month</label><input type="month" name="month" value="<?php echo e(request('month',now()->format('Y-m'))); ?>" class="w-full border"></div>
            <div class="mode-year"><label class="block font-bold">Year</label><select name="year" class="w-full border" data-no-search><?php for($y=now()->year+1;$y>=now()->year-15;$y--): ?><option value="<?php echo e($y); ?>" <?php if((int)request('year',now()->year)===$y): echo 'selected'; endif; ?>><?php echo e($y); ?></option><?php endfor; ?></select></div>
            <div class="mode-custom"><label class="block font-bold">From Date</label><input type="date" name="from" value="<?php echo e(request('from',now()->startOfMonth()->toDateString())); ?>" class="w-full border"></div>
            <div class="mode-custom"><label class="block font-bold">To Date</label><input type="date" name="to" value="<?php echo e(request('to',now()->toDateString())); ?>" class="w-full border"></div>
            <div><label class="block font-bold"><?php echo e($partyLabel); ?></label><select name="<?php echo e($partyField); ?>" class="w-full border searchable" data-searchable data-placeholder="All <?php echo e($partyLabel); ?>s"><option value="">All <?php echo e($partyLabel); ?>s</option><?php $__currentLoopData = $parties; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p->id); ?>" <?php if((string)request($partyField)===(string)$p->id): echo 'selected'; endif; ?>><?php echo e($kind==='customer' ? ($p->display_name ?? $p->name ?? ('Customer #'.$p->id)) : ($p->name ?? ($p->company_name ?? ($partyLabel.' #'.$p->id)))); ?><?php echo e(($p->code??null)?' · '.$p->code:''); ?><?php echo e(($p->phone??null)?' · '.$p->phone:''); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div><label class="block font-bold">Payment / Slip / Transaction</label><input name="q" value="<?php echo e(request('q')); ?>" class="w-full border" placeholder="Search..."></div>
        </div>
        <div class="mt-2 flex items-center justify-between gap-2"><span class="sp-muted"><?php echo e($rangeLabel); ?></span><div class="flex gap-2"><a href="<?php echo e(url()->current()); ?>" class="sp-action-ghost">Reset</a><button type="submit">Filter</button></div></div>
    </form>

    <div class="sp-table-card"><div class="sp-table-scroll"><table class="w-full"><thead class="bg-gray-100"><tr><th class="text-left">SL</th><th class="text-left">Date</th><th class="text-left">Payment No</th><th class="text-left"><?php echo e($partyLabel); ?></th><th class="text-left">Method / Account</th><th class="text-left">Reference</th><?php if($kind==='supplier'): ?><th class="text-left">Attachment</th><?php endif; ?><th class="text-right">Amount</th><th class="text-right">Allocated</th><th class="text-right">Advance</th><th class="text-right">Action</th></tr></thead><tbody>
        <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php ($allocated=(float)$p->amount-(float)$p->advance_amount); ?>
            <tr class="border-t hover:bg-teal-50/30">
                <td class="font-mono font-bold"><?php echo e($payments->firstItem() + $loop->index); ?></td>
                <td class="whitespace-nowrap"><?php echo e(optional($p->payment_date)->format('d-m-Y')); ?></td>
                <td class="font-bold whitespace-nowrap"><?php echo e($p->payment_no); ?></td>
                <td><?php echo e($kind==='customer'?($p->customer?->display_name??$p->customer?->name):$p->supplier?->name); ?></td>
                <td><?php echo e($p->paymentMethod?->name); ?><div class="sp-muted"><?php echo e($p->account?->name); ?></div></td>
                <td><?php echo e($p->reference ?: $p->transaction_no); ?></td>
                <?php if($kind==='supplier'): ?>
                    <td class="min-w-[180px]">
                        <?php if($p->attachment_path): ?>
                            <?php ($attachmentName=$p->attachment_original_name ?: basename($p->attachment_path)); ?>
                            <a href="<?php echo e(route('store-panel.supplier_payments.attachment',$p)); ?>" class="text-sm font-medium text-teal-700 underline decoration-teal-500 underline-offset-2 break-all hover:text-teal-900" title="Download <?php echo e($attachmentName); ?>" download="<?php echo e($attachmentName); ?>"><?php echo e($attachmentName); ?></a>
                        <?php else: ?>
                            <span class="text-xs text-gray-400">No attachment</span>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <td class="text-right font-semibold whitespace-nowrap"><?php echo e(number_format($p->amount,2)); ?></td>
                <td class="text-right whitespace-nowrap"><?php echo e(number_format($allocated,2)); ?></td>
                <td class="text-right font-semibold whitespace-nowrap"><?php echo e(number_format($p->advance_amount,2)); ?></td>
                <td><div class="flex justify-end gap-1"><a target="_blank" href="<?php echo e(route('store-panel.'.$kind.'_payments.print',$p)); ?>" class="sp-action">Print</a><a href="<?php echo e(route('store-panel.'.$kind.'_payments.edit',$p)); ?>" class="sp-action">Edit</a><form method="POST" action="<?php echo e(route('store-panel.'.$kind.'_payments.destroy',$p)); ?>" onsubmit="return confirm('Delete this payment?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button type="submit">Delete</button></form></div></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="<?php echo e($kind==='supplier'?11:10); ?>" class="text-center text-gray-400">No payments found.</td></tr><?php endif; ?>
    </tbody></table></div><div class="border-t p-2"><?php echo e($payments->links()); ?></div></div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('script'); ?><script>(function(){const m=document.getElementById('date_mode');function sync(){document.querySelectorAll('.mode-month').forEach(x=>x.style.display=m.value==='monthly'?'block':'none');document.querySelectorAll('.mode-year').forEach(x=>x.style.display=m.value==='yearly'?'block':'none');document.querySelectorAll('.mode-custom').forEach(x=>x.style.display=m.value==='custom'?'block':'none');}m?.addEventListener('change',sync);sync();})();</script><?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/payments/index.blade.php ENDPATH**/ ?>