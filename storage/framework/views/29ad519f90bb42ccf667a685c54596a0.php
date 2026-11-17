<?php if(($q ?? collect())->count() === 0): ?>
<tr><td colspan="9" class="px-3 py-10 text-center text-gray-500">No sale return found.</td></tr>
<?php else: ?>
<?php $__currentLoopData = $q; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php
    $returned = $r->items->map(function($i){
        $name = $i->product?->name ?: ('Product #'.$i->product_id);
        if($i->variant?->name) $name .= ' / '.$i->variant->name;
        return $name.' × '.number_format((float)$i->qty,3).' • '.ucfirst($i->disposition ?: 'restock');
    });
    $exchanged = $r->exchangeSale?->items?->map(function($i){
        $name = $i->product?->name ?: ($i->product_name ?: 'Product');
        if($i->variant?->name) $name .= ' / '.$i->variant->name;
        return $name.' × '.number_format((float)$i->qty,3).' • '.ucfirst($i->disposition ?: 'restock');
    }) ?? collect();
?>
<tr class="hover:bg-gray-50 align-top">
    <td class="px-3 py-3 font-mono font-bold"><?php echo e($q->firstItem()+$loop->index); ?></td>
    <td class="px-3 py-3"><div class="font-bold"><?php echo e($r->return_no); ?></div><div class="text-xs text-gray-500"><?php echo e(optional($r->return_date)->format('Y-m-d')); ?></div><?php if($r->warehouse): ?><div class="text-xs text-gray-500"><?php echo e($r->warehouse->name); ?></div><?php endif; ?></td>
    <td class="px-3 py-3"><div class="font-semibold"><?php echo e($r->customer?->name ?: ($r->customer_id ? '#'.$r->customer_id : 'Walk-in')); ?></div><?php if($r->customer?->phone): ?><div class="text-xs text-gray-500"><?php echo e($r->customer->phone); ?></div><?php endif; ?></td>
    <td class="px-3 py-3"><div class="font-semibold"><?php echo e($r->sale?->invoice_no ?: 'Direct Return'); ?></div><?php if($r->exchangeSale): ?><div class="text-xs text-teal-700">Exchange: <?php echo e($r->exchangeSale->invoice_no); ?></div><?php endif; ?></td>
    <td class="px-3 py-3 min-w-[240px]">
        <?php $__currentLoopData = $returned->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="text-xs"><?php echo e($line); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if($returned->count()>3): ?><div class="text-xs text-gray-500">+<?php echo e($returned->count()-3); ?> more returned</div><?php endif; ?>
        <?php if($exchanged->isNotEmpty()): ?><div class="mt-1 pt-1 border-t text-xs font-bold text-teal-700">Exchange</div><?php endif; ?>
        <?php $__currentLoopData = $exchanged->take(2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="text-xs text-teal-700"><?php echo e($line); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </td>
    <td class="px-3 py-3 min-w-[190px]">
        <div class="text-xs"><b><?php echo e(strtoupper($r->settlement_direction ?: 'none')); ?></b> <?php echo e(number_format((float)$r->settlement_amount,2)); ?></div>
        <?php if((float)$r->due_reduction_amount>0): ?><div class="text-xs text-amber-700">Due reduced <?php echo e(number_format((float)$r->due_reduction_amount,2)); ?></div><?php endif; ?>
        <?php if((float)$r->customer_credit_amount>0): ?><div class="text-xs text-emerald-700">Store credit <?php echo e(number_format((float)$r->customer_credit_amount,2)); ?></div><?php endif; ?>
        <?php $__currentLoopData = $r->payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="text-xs text-gray-500"><?php echo e(strtoupper($p->direction ?: 'out')); ?> • <?php echo e($p->account?->name ?: $p->method?->name); ?> <?php echo e(number_format((float)$p->amount,2)); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </td>
    <td class="px-3 py-3"><div class="inline-flex px-2 py-1 border text-xs font-bold uppercase"><?php echo e($r->mode); ?></div><div class="mt-1 inline-flex px-2 py-1 border text-xs font-bold uppercase <?php echo e($r->status==='cancelled'?'text-red-700 border-red-200':''); ?>"><?php echo e($r->status); ?></div><?php if($r->reason): ?><div class="text-xs text-gray-600 mt-1 max-w-[190px]"><b>Reason:</b> <?php echo e($r->reason); ?></div><?php endif; ?> <?php if($r->status==='cancelled' && $r->void_reason): ?><div class="text-xs text-red-700 mt-1 max-w-[190px]"><b>Void:</b> <?php echo e($r->void_reason); ?></div><?php endif; ?></td>
    <td class="px-3 py-3 text-right"><div class="font-bold"><?php echo e(number_format((float)$r->total,2)); ?></div><?php if((float)$r->exchange_sale_total>0): ?><div class="text-xs text-gray-500">Exchange <?php echo e(number_format((float)$r->exchange_sale_total,2)); ?></div><?php endif; ?></td>
    <td class="px-3 py-3 text-right"><div class="flex justify-end gap-2 flex-wrap"><a target="_blank" href="<?php echo e(route('store-panel.sale_returns.print',$r->id)); ?>" class="h-9 px-3 border-2 border-gray-200 inline-flex items-center">Print</a><?php if($r->status==='confirmed'): ?><button type="button" data-void="1" data-id="<?php echo e($r->id); ?>" data-no="<?php echo e($r->return_no); ?>" class="h-9 px-3 border-2 border-red-200 text-red-700">Void</button><?php elseif($r->status==='draft'): ?><button type="button" data-delete="1" data-id="<?php echo e($r->id); ?>" data-no="<?php echo e($r->return_no); ?>" class="h-9 px-3 border-2 border-red-200 text-red-700">Delete</button><?php endif; ?></div></td>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/sale_returns/_rows.blade.php ENDPATH**/ ?>