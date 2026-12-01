
<?php
    $shop = restaurant();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Purchase Return • <?php echo e($ret->return_no); ?></title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Inter, "Segoe UI", Arial, Helvetica, sans-serif;
            color: #111;
            margin: 0;
            background: #fff;
        }

        .page {
            width: 210mm;
            min-height: 297mm;
            padding: 12mm;
            margin: 0 auto;
        }

        .hdr {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #111;
            padding-bottom: 10px;
        }

        .brand {
            font-size: 18px;
            font-weight: 800;
        }

        .muted {
            color: #555;
            font-size: 12px;
        }

        .title {
            font-size: 16px;
            font-weight: 900;
            margin-top: 4px;
        }

        .box {
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            font-size: 12px;
        }

        th {
            background: #f5f5f5;
            text-align: left;
        }

        .right {
            text-align: right;
        }

        .tot {
            margin-top: 10px;
            display: flex;
            justify-content: flex-end;
        }

        .tot .box {
            width: 320px;
        }

        .sig {
            margin-top: 28px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
        }

        .sig .line {
            border-top: 1px solid #111;
            padding-top: 6px;
            font-size: 12px;
            text-align: center;
        }

        .ftr {
            margin-top: 18px;
            border-top: 1px solid #ddd;
            padding-top: 8px;
            font-size: 11px;
            color: #666;
            display: flex;
            justify-content: space-between;
        }

        @media print {
            .page {
                width: auto;
                min-height: auto;
                padding: 10mm;
            }
        }
    </style>
</head>

<body>
    <div class="page">
        <div class="hdr">
            <div>
              <div class="brand"><?php echo e($shop->name ?? 'My Shop'); ?></div>
            <div class="muted"><?php echo e($shop->address ?? ''); ?></div>
            <div class="muted"><?php echo e($shop->mobile ?? ''); ?></div>
            </div>
            <div style="text-align:right;">
                <div class="title">PURCHASE RETURN</div>
                <div class="muted"><b>Return No:</b> <?php echo e($ret->return_no); ?></div>
                <div class="muted"><b>Date:</b> <?php echo e(optional($ret->return_date)->format('Y-m-d')); ?></div>
                <div class="muted"><b>Status:</b> <?php echo e(strtoupper($ret->status)); ?></div>
                <div class="muted"><b>Type:</b> <?php echo e($ret->return_type === 'by_purchase' ? 'BY PURCHASE' : 'DIRECT'); ?>

                </div>
                <?php if($ret->purchase): ?>
                    <div class="muted"><b>PO:</b> <?php echo e($ret->purchase->po_number); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div style="margin-top:10px; display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
            <div class="box">
                <div style="font-weight:800; margin-bottom:6px;">Supplier</div>
                <div><b><?php echo e($ret->supplier->name ?? ''); ?></b></div>
                <div class="muted"><?php echo e($ret->supplier->phone ?? ''); ?></div>
                <div class="muted"><?php echo e($ret->supplier->code ?? ''); ?></div>
            </div>
            <div class="box">
                <div style="font-weight:800; margin-bottom:6px;">Notes</div>
                <div class="muted"><?php echo e($ret->notes ?? '—'); ?></div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>Product</th>
                    <th style="width:90px;">Unit</th>
                    <th class="right" style="width:90px;">Cost</th>
                    <th class="right" style="width:90px;">Qty</th>
                    <th class="right" style="width:110px;">Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $ret->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($i + 1); ?></td>
                        <td>
                            <b><?php echo e($it->product->name ?? ''); ?></b><br>
                            <span class="muted"><?php echo e($it->product->sku ?? ''); ?>

                                <?php echo e($it->product->barcode ? ' • ' . $it->product->barcode : ''); ?></span>
                        </td>
                        <td><?php echo e($it->unit?->short_name ?? ($it->unit?->name ?? '')); ?></td>
                        <td class="right"><?php echo e(number_format((float) $it->unit_cost, 2)); ?></td>
                        <td class="right"><?php echo e(number_format((float) $it->qty, 3)); ?></td>
                        <td class="right"><?php echo e(number_format((float) $it->line_total, 2)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>

        <div class="tot">
            <div class="box">
                <div style="display:flex; justify-content:space-between; font-size:12px;">
                    <span>Subtotal</span>
                    <b><?php echo e(number_format((float) $ret->subtotal, 2)); ?></b>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:14px; margin-top:6px;">
                    <span>Total</span>
                    <b><?php echo e(number_format((float) $ret->total, 2)); ?></b>
                </div>
            </div>
        </div>

        <div class="sig">
            <div class="line">Prepared By</div>
            <div class="line">Checked By</div>
            <div class="line">Authorized By</div>
        </div>

        <div class="ftr">
            <div>Printed: <?php echo e(now()->format('Y-m-d H:i')); ?></div>
            <div>System • Purchase Return</div>
        </div>
    </div>

    <?php if(request('autoprint')): ?>
        <script>
            window.onload = () => window.print();
        </script>
    <?php endif; ?>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchase_returns/print.blade.php ENDPATH**/ ?>