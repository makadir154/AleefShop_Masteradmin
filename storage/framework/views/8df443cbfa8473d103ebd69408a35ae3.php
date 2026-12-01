<?php $__env->startSection('content'); ?>
<div class="sp-compact-page">
    <div class="sp-page-head">
        <div><h1>Warehouse Stocks</h1><p>View on-hand, reserved and available stock by warehouse and product variant.</p></div>
        <span class="text-slate-500 whitespace-nowrap"><?php echo e(number_format($stocks->total())); ?> stock records</span>
    </div>
    <?php echo $__env->make('store-panel::inventory._flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <form method="GET" action="<?php echo e(route('store-panel.inventory.stocks.index')); ?>" class="sp-filter-bar mb-2">
        <div class="w-full sm:w-72">
            <label class="sp-label" for="stock-search">Product search</label>
            <input id="stock-search" name="q" value="<?php echo e(request('q')); ?>" class="sp-input" placeholder="Name, product code, SKU or barcode">
        </div>
        <div class="w-full sm:w-48">
            <label class="sp-label" for="warehouse-filter">Warehouse</label>
            <select id="warehouse-filter" name="warehouse_id" class="sp-input">
                <option value="">All warehouses</option>
                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($warehouse->id); ?>" <?php if(request('warehouse_id') == $warehouse->id): echo 'selected'; endif; ?>><?php echo e($warehouse->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <?php if(request()->filled('product_id')): ?><input type="hidden" name="product_id" value="<?php echo e(request('product_id')); ?>"><?php endif; ?>
        <label class="flex items-center gap-2 h-[30px] px-2 whitespace-nowrap"><input type="checkbox" name="low_stock" value="1" <?php if(request('low_stock')): echo 'checked'; endif; ?>> Low stock only</label>
        <button type="submit" class="sp-btn">Filter</button>
        <a href="<?php echo e(route('store-panel.inventory.stocks.index')); ?>" class="sp-btn sp-btn-secondary">Reset</a>
    </form>
    <div class="sp-table-card">
        <div class="sp-table-scroll" style="overflow-x:auto">
            <table class="w-full" style="min-width:900px">
                <thead><tr>
                    <th style="width:44px;text-align:center">SL</th><th>Warehouse</th><th>Product</th><th>Variant</th>
                    <th style="text-align:right;width:100px">Qty</th><th style="text-align:right;width:100px">Reserved</th><th style="text-align:right;width:100px">Available</th><th style="text-align:right;width:110px">Avg Cost</th>
                    <?php if($canViewLedger): ?><th style="width:112px;text-align:center">Action</th><?php endif; ?>
                </tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $stocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($isLow = (float) $row->qty <= (float) $row->reorder_point); ?>
                        <tr>
                            <td style="text-align:center"><?php echo e($stocks->firstItem() + $loop->index); ?></td>
                            <td><?php echo e($row->warehouse?->name ?? '—'); ?></td>
                            <td><strong><?php echo e($row->product?->name ?? 'Product #'.$row->product_id); ?></strong>
                                <?php if($row->product?->product_code || $row->product?->sku): ?><div class="text-slate-500 text-xs"><?php echo e(implode(' · ', array_filter([$row->product?->product_code, $row->product?->sku]))); ?></div><?php endif; ?>
                            </td>
                            <td><?php echo e($row->variant?->name ?? ($row->product_variant_id ? 'Variant #'.$row->product_variant_id : '—')); ?>

                                <?php if($row->variant?->sku): ?><div class="text-slate-500 text-xs"><?php echo e($row->variant->sku); ?></div><?php endif; ?>
                            </td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums" class="font-semibold <?php echo e($isLow ? 'text-red-700' : ''); ?>"><?php echo e(number_format((float) $row->qty, 2)); ?></td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums"><?php echo e(number_format((float) $row->reserved_qty, 2)); ?></td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums" class="font-bold <?php echo e((float) $row->available_qty > 0 ? 'text-emerald-700' : 'text-red-700'); ?>"><?php echo e(number_format((float) $row->available_qty, 2)); ?></td>
                            <td style="text-align:right;font-variant-numeric:tabular-nums"><?php echo e(number_format((float) $row->avg_cost, 2)); ?></td>
                            <?php if($canViewLedger): ?><td style="text-align:center"><a href="<?php echo e(route('store-panel.inventory.stocks.ledger', ['stock' => $row->id])); ?>" class="sp-btn sp-btn-secondary whitespace-nowrap" style="min-height:25px">Stock Ledger</a></td><?php endif; ?>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="<?php echo e($canViewLedger ? 9 : 8); ?>" style="text-align:center;padding:20px" class="text-slate-500">No stock records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-2"><?php echo e($stocks->links()); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/inventory/stocks/index.blade.php ENDPATH**/ ?>