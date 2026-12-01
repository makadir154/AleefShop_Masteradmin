<?php $__env->startSection('content'); ?>
<div class="sp-compact-page">
    <div class="sp-page-head">
        <div>
            <h1>Stock Ledger — <?php echo e($row->product?->name ?? 'Product #'.$row->product_id); ?></h1>
            <p><?php echo e($row->warehouse?->name ?? 'Warehouse #'.$row->warehouse_id); ?> · <?php echo e($row->variant?->name ?? ($row->product_variant_id ? 'Variant #'.$row->product_variant_id : 'Base product')); ?>

                <?php if($row->variant?->sku ?? $row->product?->sku): ?> · SKU: <?php echo e($row->variant?->sku ?? $row->product?->sku); ?><?php endif; ?>
            </p>
        </div>
        <a href="<?php echo e(route('store-panel.inventory.stocks.index', ['warehouse_id' => $row->warehouse_id])); ?>" class="sp-btn sp-btn-secondary whitespace-nowrap">Back to Stocks</a>
    </div>
    <?php echo $__env->make('store-panel::inventory._flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <form method="GET" action="<?php echo e(route('store-panel.inventory.stocks.ledger', ['stock' => $row->id])); ?>" class="sp-filter-bar mb-2">
        <div><label for="ledger-from" class="sp-label">From date</label><input type="date" id="ledger-from" name="from_date" value="<?php echo e($from); ?>" class="sp-input"></div>
        <div><label for="ledger-to" class="sp-label">To date</label><input type="date" id="ledger-to" name="to_date" value="<?php echo e($to); ?>" class="sp-input"></div>
        <button class="sp-btn" type="submit">Filter</button>
        <a href="<?php echo e(route('store-panel.inventory.stocks.ledger', ['stock' => $row->id])); ?>" class="sp-btn sp-btn-secondary">All Dates</a>
    </form>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-2">
        <div class="sp-stat-card"><span>Opening balance</span><b><?php echo e(number_format($opening, 2)); ?></b></div>
        <div class="sp-stat-card"><span>Stock in</span><b class="text-emerald-700"><?php echo e(number_format($totalIn, 2)); ?></b></div>
        <div class="sp-stat-card"><span>Stock out</span><b class="text-red-700"><?php echo e(number_format($totalOut, 2)); ?></b></div>
        <div class="sp-stat-card"><span>Closing balance</span><b style="color:#107980"><?php echo e(number_format($closing, 2)); ?></b></div>
    </div>
    <?php if(abs($baseline) >= 0.000001): ?>
        <div class="mb-2 px-2 py-2 border border-amber-200 bg-amber-50 text-amber-900 text-xs">Includes an inferred starting balance of <?php echo e(number_format($baseline, 2)); ?> (current warehouse stock less all recorded movements). Earlier stock may not have movement records.</div>
    <?php endif; ?>
    <div class="sp-table-card">
        <div class="sp-table-scroll" style="overflow-x:auto">
            <table class="w-full" style="min-width:780px;font-variant-numeric:tabular-nums">
                <thead><tr>
                    <th style="width:48px;text-align:center">SL</th><th style="width:110px">Date</th><th>Transaction</th><th>Reference</th><th>Note</th>
                    <th style="width:110px;text-align:right">Stock In</th><th style="width:110px;text-align:right">Stock Out</th><th style="width:120px;text-align:right">Balance</th>
                </tr></thead>
                <tbody>
                    <tr style="background:#eef6f5;font-weight:700">
                        <td style="text-align:center"><?php echo e($movements->currentPage() === 1 ? '1' : '—'); ?></td>
                        <td><?php echo e($movements->currentPage() > 1 ? ($movements->first()?->date?->format('d M Y') ?? '—') : ($from ? \Carbon\Carbon::parse($from)->format('d M Y') : '—')); ?></td>
                        <td colspan="3"><?php echo e($movements->currentPage() === 1 ? 'Opening balance' : 'Balance brought forward (page)'); ?></td><td></td><td></td>
                        <td style="text-align:right"><?php echo e(number_format($pageOpening, 2)); ?></td>
                    </tr>
                    <?php $__empty_1 = true; $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $type = $movement->movement_type ?: ($movement->source ?: $movement->type);
                            $labels = ['opening' => 'Opening Stock', 'opening_stock' => 'Opening Stock', 'purchase' => 'Purchase', 'sale' => 'Sale', 'return' => 'Return', 'sale_return' => 'Sale Return', 'purchase_return' => 'Purchase Return', 'transfer_in' => 'Transfer In', 'transfer_out' => 'Transfer Out', 'adjustment_in' => 'Adjustment In', 'adjustment_out' => 'Adjustment Out', 'in' => 'Stock In', 'out' => 'Stock Out'];
                            $reference = $movement->source_id ?? $movement->reference_id;
                        ?>
                        <tr>
                            <td style="text-align:center"><?php echo e($movements->firstItem() + $loop->index + 1); ?></td>
                            <td class="whitespace-nowrap"><?php echo e($movement->date?->format('d M Y')); ?></td>
                            <td class="font-semibold"><?php echo e($labels[$type] ?? ucwords(str_replace('_', ' ', $type))); ?></td>
                            <td><?php echo e($reference ? '#'.$reference : '—'); ?></td>
                            <td style="overflow-wrap:anywhere"><?php echo e($movement->note ?: '—'); ?></td>
                            <td style="text-align:right" class="text-emerald-700"><?php echo e($movement->ledger_in > 0 ? number_format($movement->ledger_in, 2) : '—'); ?></td>
                            <td style="text-align:right" class="text-red-700"><?php echo e($movement->ledger_out > 0 ? number_format($movement->ledger_out, 2) : '—'); ?></td>
                            <td style="text-align:right" class="font-bold"><?php echo e(number_format($movement->ledger_balance, 2)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8" class="text-slate-500" style="text-align:center;padding:16px">No stock movements in this period.</td></tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <?php if($movements->hasMorePages()): ?><tr><td colspan="7" style="text-align:right;font-weight:600">Balance carried forward (page)</td><td style="text-align:right;font-weight:600"><?php echo e(number_format($balance, 2)); ?></td></tr><?php endif; ?>
                    <tr style="background:#e4f1f0;font-weight:800"><td colspan="5" style="text-align:right">Closing balance (selected period)</td><td style="text-align:right"><?php echo e(number_format($totalIn, 2)); ?></td><td style="text-align:right"><?php echo e(number_format($totalOut, 2)); ?></td><td style="text-align:right"><?php echo e(number_format($closing, 2)); ?></td></tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="mt-2"><?php echo e($movements->links()); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/inventory/stocks/ledger.blade.php ENDPATH**/ ?>