<?php
    $shop = restaurant();

    $subtotal = (float) ($purchase->subtotal ?? 0);
    $discount = (float) ($purchase->discount ?? 0);
    $vat = (float) ($purchase->vat ?? 0);
    $shipping = (float) ($purchase->shipping_cost ?? 0);
    $other = (float) ($purchase->other_cost ?? 0);
    $total = (float) ($purchase->total ?? 0);

    $items = $purchase->items ?? collect();
    $autoPrint = request()->boolean('autoprint');
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Invoice - <?php echo e($purchase->po_number); ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #111111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.35;
        }

        .page {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 10mm 11mm;
            background: #ffffff;
        }

        .top-border {
            border-top: 2px solid #111111;
            margin-bottom: 10px;
        }

        .header {
            display: grid;
            grid-template-columns: 1fr 245px;
            gap: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #111111;
        }

        .company-name {
            font-size: 22px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .3px;
            margin-bottom: 4px;
        }

        .company-info {
            font-size: 11.5px;
            color: #222222;
            margin-bottom: 2px;
        }

        .invoice-box {
            border: 1px solid #111111;
            padding: 9px 10px;
        }

        .invoice-box-title {
            font-size: 16px;
            font-weight: 900;
            text-align: center;
            text-transform: uppercase;
            border-bottom: 1px solid #111111;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            padding: 3px 0;
            font-size: 11.5px;
        }

        .meta-row span:first-child {
            font-weight: 700;
            color: #333333;
        }

        .meta-row span:last-child {
            font-weight: 800;
            text-align: right;
        }

        .main-title {
            text-align: center;
            font-size: 24px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 15px 0 12px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }

        .box {
            border: 1px solid #111111;
            min-height: 92px;
        }

        .box-title {
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 6px 8px;
            border-bottom: 1px solid #111111;
            background: #ffffff;
        }

        .box-body {
            padding: 8px;
        }

        .supplier-name {
            font-size: 13px;
            font-weight: 900;
            margin-bottom: 4px;
        }

        .muted {
            color: #333333;
            font-size: 11.5px;
            margin-bottom: 2px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 3px 0;
            vertical-align: top;
            font-size: 11.5px;
        }

        .info-table td:first-child {
            width: 110px;
            font-weight: 700;
            color: #333333;
        }

        .info-table td:nth-child(2) {
            width: 8px;
            text-align: center;
        }

        .info-table td:last-child {
            font-weight: 700;
            color: #111111;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 8px;
        }

        .items th,
        .items td {
            border: 1px solid #111111;
            padding: 6px 6px;
            vertical-align: top;
        }

        .items th {
            background: #ffffff;
            color: #111111;
            font-size: 10.5px;
            font-weight: 900;
            text-transform: uppercase;
            text-align: center;
        }

        .items td {
            font-size: 11.5px;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .product-name {
            font-weight: 800;
            margin-bottom: 2px;
        }

        .product-code {
            font-size: 10.5px;
            color: #333333;
        }

        .after-table {
            display: grid;
            grid-template-columns: 1fr 310px;
            gap: 12px;
            align-items: start;
            margin-top: 12px;
        }

        .remarks {
            border: 1px solid #111111;
            min-height: 102px;
        }

        .remarks-body {
            padding: 8px;
            font-size: 11.5px;
            color: #222222;
            min-height: 70px;
        }

        .totals {
            border: 1px solid #111111;
        }

        .total-row,
        .grand-row {
            display: grid;
            grid-template-columns: 1fr 120px;
            border-bottom: 1px solid #111111;
        }

        .total-row:last-child {
            border-bottom: 0;
        }

        .total-row span,
        .grand-row span {
            padding: 6px 8px;
            font-size: 11.8px;
        }

        .total-row span:first-child,
        .grand-row span:first-child {
            border-right: 1px solid #111111;
            font-weight: 700;
        }

        .total-row span:last-child,
        .grand-row span:last-child {
            text-align: right;
            font-weight: 800;
        }

        .grand-row {
            border-top: 1px solid #111111;
            border-bottom: 0;
        }

        .grand-row span {
            font-size: 14px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .amount-words {
            margin-top: 10px;
            border: 1px solid #111111;
            display: grid;
            grid-template-columns: 130px 1fr;
        }

        .amount-words div {
            padding: 7px 8px;
            font-size: 11.5px;
        }

        .amount-words div:first-child {
            font-weight: 900;
            text-transform: uppercase;
            border-right: 1px solid #111111;
        }

        .signature {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 38px;
        }

        .sig-box {
            text-align: center;
            padding-top: 7px;
            border-top: 1px solid #111111;
            font-size: 11.5px;
            font-weight: 700;
        }

        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #111111;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 10.5px;
            color: #333333;
        }

        .status {
            display: inline-block;
            font-weight: 900;
            text-transform: uppercase;
        }

        .preview-toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 10px;
            background: #f3f4f6;
            border-bottom: 1px solid #d1d5db;
        }

        .preview-toolbar button {
            border: 1px solid #111827;
            background: #ffffff;
            color: #111827;
            border-radius: 5px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .preview-toolbar button.primary {
            background: #111827;
            color: #ffffff;
        }

        @media print {
            @page {
                size: A4;
                margin: 0;
            }

            html,
            body {
                background: #ffffff;
            }

            .preview-toolbar {
                display: none !important;
            }

            .page {
                width: 210mm;
                min-height: 297mm;
                margin: 0;
                padding: 10mm 11mm;
            }
        }
    </style>
</head>

<body>
    <?php if (! ($autoPrint)): ?>
        <div class="preview-toolbar">
            <button type="button" class="primary" onclick="window.print()">Print / Save as PDF</button>
            <button type="button" onclick="window.close()">Close</button>
        </div>
    <?php endif; ?>

    <div class="page">
        <div class="top-border"></div>

        
        <div class="header">
            <div>
                <div class="company-name"><?php echo e($shop->name ?? 'My Shop'); ?></div>

                <?php if(!empty($shop->address)): ?>
                    <div class="company-info"><?php echo e($shop->address); ?></div>
                <?php endif; ?>

                <?php if(!empty($shop->mobile)): ?>
                    <div class="company-info">Phone: <?php echo e($shop->mobile); ?></div>
                <?php endif; ?>

                <?php if(!empty($shop->email)): ?>
                    <div class="company-info">Email: <?php echo e($shop->email); ?></div>
                <?php endif; ?>
            </div>

            <div class="invoice-box">
                <div class="invoice-box-title">Purchase Invoice</div>

                <div class="meta-row">
                    <span>PO No</span>
                    <span><?php echo e($purchase->po_number ?? '—'); ?></span>
                </div>

                <div class="meta-row">
                    <span>Date</span>
                    <span><?php echo e(optional($purchase->purchase_date)->format('Y-m-d') ?? '—'); ?></span>
                </div>

                <div class="meta-row">
                    <span>Status</span>
                    <span class="status"><?php echo e($purchase->status ?? '—'); ?></span>
                </div>

                <?php if(!empty($purchase->received_at)): ?>
                    <div class="meta-row">
                        <span>Received</span>
                        <span><?php echo e(\Carbon\Carbon::parse($purchase->received_at)->format('Y-m-d')); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="main-title">Purchase Invoice</div>

        
        <div class="details-grid">
            <div class="box">
                <div class="box-title">Supplier Details</div>
                <div class="box-body">
                    <div class="supplier-name"><?php echo e($purchase->supplier->name ?? '—'); ?></div>

                    <?php if(!empty($purchase->supplier->code)): ?>
                        <div class="muted">Code: <?php echo e($purchase->supplier->code); ?></div>
                    <?php endif; ?>

                    <?php if(!empty($purchase->supplier->phone)): ?>
                        <div class="muted">Phone: <?php echo e($purchase->supplier->phone); ?></div>
                    <?php endif; ?>

                    <?php if(!empty($purchase->supplier->email)): ?>
                        <div class="muted">Email: <?php echo e($purchase->supplier->email); ?></div>
                    <?php endif; ?>

                    <?php if(!empty($purchase->supplier->address)): ?>
                        <div class="muted">Address: <?php echo e($purchase->supplier->address); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="box">
                <div class="box-title">Invoice Details</div>
                <div class="box-body">
                    <table class="info-table">
                        <tr>
                            <td>Created</td>
                            <td>:</td>
                            <td><?php echo e(optional($purchase->created_at)->format('Y-m-d H:i') ?? '—'); ?></td>
                        </tr>

                        <tr>
                            <td>Total Items</td>
                            <td>:</td>
                            <td><?php echo e($items->count()); ?></td>
                        </tr>

                        <tr>
                            <td>Printed</td>
                            <td>:</td>
                            <td><?php echo e(now()->format('Y-m-d H:i')); ?></td>
                        </tr>

                        <?php if(!empty($purchase->reference_no)): ?>
                            <tr>
                                <td>Reference</td>
                                <td>:</td>
                                <td><?php echo e($purchase->reference_no); ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 36px;">SL</th>
                    <th>Product Description</th>
                    <th style="width: 70px;">Unit</th>
                    <th style="width: 90px;">Unit Cost</th>
                    <th style="width: 80px;">Qty</th>
                    <th style="width: 105px;">Amount</th>
                </tr>
            </thead>

            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="center"><?php echo e($i + 1); ?></td>

                        <td>
                            <div class="product-name"><?php echo e($it->product->name ?? '—'); ?></div>

                            <?php if(!empty($it->product->sku) || !empty($it->product->barcode) || !empty($it->product->product_code)): ?>
                                <div class="product-code">
                                    <?php if(!empty($it->product->sku)): ?>
                                        SKU: <?php echo e($it->product->sku); ?>

                                    <?php endif; ?>

                                    <?php if(!empty($it->product->barcode)): ?>
                                        | Barcode: <?php echo e($it->product->barcode); ?>

                                    <?php endif; ?>

                                    <?php if(!empty($it->product->product_code)): ?>
                                        | Code: <?php echo e($it->product->product_code); ?>

                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>

                        <td class="center">
                            <?php echo e($it->unit?->short_name ?? ($it->unit?->name ?? '—')); ?>

                        </td>

                        <td class="right">
                            <?php echo e(number_format((float) ($it->unit_cost ?? 0), 2)); ?>

                        </td>

                        <td class="right">
                            <?php echo e(number_format((float) ($it->qty ?? 0), 3)); ?>

                        </td>

                        <td class="right">
                            <?php echo e(number_format((float) ($it->line_total ?? 0), 2)); ?>

                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="center">No purchase items found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        
        <div class="after-table">
            <div class="remarks">
                <div class="box-title">Remarks / Notes</div>
                <div class="remarks-body">
                    <?php echo e($purchase->notes ?: '—'); ?>

                </div>
            </div>

            <div class="totals">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span><?php echo e(number_format($subtotal, 2)); ?></span>
                </div>

                <?php if($discount > 0): ?>
                    <div class="total-row">
                        <span>Discount</span>
                        <span>- <?php echo e(number_format($discount, 2)); ?></span>
                    </div>
                <?php endif; ?>

                <?php if($vat > 0): ?>
                    <div class="total-row">
                        <span>VAT</span>
                        <span><?php echo e(number_format($vat, 2)); ?></span>
                    </div>
                <?php endif; ?>

                <?php if($shipping > 0): ?>
                    <div class="total-row">
                        <span>Shipping Cost</span>
                        <span><?php echo e(number_format($shipping, 2)); ?></span>
                    </div>
                <?php endif; ?>

                <?php if($other > 0): ?>
                    <div class="total-row">
                        <span>Other Cost</span>
                        <span><?php echo e(number_format($other, 2)); ?></span>
                    </div>
                <?php endif; ?>

                <div class="grand-row">
                    <span>Grand Total</span>
                    <span><?php echo e(number_format($total, 2)); ?></span>
                </div>
            </div>
        </div>

        
        <div class="signature">
            <div class="sig-box">Prepared By</div>
            <div class="sig-box">Checked By</div>
            <div class="sig-box">Received By</div>
            <div class="sig-box">Authorized By</div>
        </div>

        
        <div class="footer">
            <div>Generated by purchase management system</div>
            <div><?php echo e($shop->name ?? 'My Shop'); ?></div>
        </div>
    </div>

    <script>
        const autoPrint = <?php echo json_encode($autoPrint, 15, 512) ?>;

        window.addEventListener('load', function() {
            if (!autoPrint) return;

            setTimeout(function() {
                window.focus();
                window.print();
            }, 250);
        });

        window.addEventListener('afterprint', function() {
            if (autoPrint && window.opener) {
                window.close();
            }
        });
    </script>
</body>

</html><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/purchases/print.blade.php ENDPATH**/ ?>