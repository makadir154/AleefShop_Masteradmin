<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        /* 80mm thermal */
        @page {
            size: 80mm auto;
            margin: 0;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: ui-monospace, Menlo, Consolas, monospace;
            font-size: 12px;
            color: #000;
        }

        .wrap {
            width: 72mm;
            /* content area */
            padding: 4mm;
            /* inner padding */
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .h {
            font-weight: 800;
        }

        .small {
            font-size: 11px;
        }

        .tiny {
            font-size: 10px;
        }

        .line {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 2px 0;
            vertical-align: top;
        }

        .muted {
            opacity: .85;
        }

        /* print tweaks */
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
    <div class="wrap">

        
        <div class="center h" style="font-size: 14px;">
            <?php echo e(restaurant('name', 'My Shop')); ?>

        </div>
        <?php if(restaurant('address', '')): ?>
            <div class="center small muted"><?php echo e(restaurant('address', '')); ?></div>
        <?php endif; ?>
        <?php if(restaurant('mobile', '')): ?>
            <div class="center small muted"><?php echo e(restaurant('mobile', '')); ?></div>
        <?php endif; ?>

        <div class="line"></div>

        
        <div class="small">
            <div><b>Invoice:</b> <?php echo e($sale->invoice_no); ?></div>
            <div>
                <b>Date:</b>
                <?php echo e(optional($sale->sale_at ?? $sale->sold_at)->format('d-m-Y h:i A') ?? now()->format('d-m-Y h:i A')); ?>

            </div>
            <div><b>Sold By:</b> <?php echo e(optional($sale->user)->name ?? '-'); ?></div>
            <?php $receiptOrderType = $sale->order_type ?? 'takeaway'; ?>
            <div><b>Order Type:</b> <?php echo e($receiptOrderType === 'home_delivery' ? 'Home Delivery' : ($receiptOrderType === 'online_delivery' ? 'Online / E-commerce Delivery' : 'Take Away')); ?></div>

            <?php if(in_array($receiptOrderType, ['home_delivery', 'online_delivery'], true)): ?>
                <div><b>Delivery Customer:</b> <?php echo e($sale->delivery_customer_name ?: optional($sale->customer)->name ?: '-'); ?></div>
                <div><b>Phone:</b> <?php echo e($sale->delivery_phone ?: optional($sale->customer)->phone ?: '-'); ?></div>
                <div><b>Address:</b> <?php echo e($sale->delivery_address ?: '-'); ?></div>
                <?php if($sale->delivery_area): ?><div><b>Area:</b> <?php echo e($sale->delivery_area); ?></div><?php endif; ?>
                <?php if($sale->delivery_note): ?><div><b>Delivery Note:</b> <?php echo e($sale->delivery_note); ?></div><?php endif; ?>
                <?php if($sale->deliveryMan): ?><div><b>Delivery Man:</b> <?php echo e($sale->deliveryMan->full_name); ?><?php echo e($sale->deliveryMan->phone ? ' - '.$sale->deliveryMan->phone : ''); ?></div><?php endif; ?>
                <div><b>Delivery Status:</b> <?php echo e(ucwords(str_replace('_', ' ', $sale->delivery_status ?: 'pending'))); ?></div>
            <?php endif; ?>

            <?php if(($sale->sale_type ?? ($sale->payment_type ?? '')) === 'credit'): ?>
                <div><b>Customer:</b> <?php echo e(optional($sale->customer)->name ?? '-'); ?></div>
            <?php endif; ?>
        </div>

        <div class="line"></div>

        
        <table>
            <?php $printedBundleGroups = []; ?>
            <?php $__currentLoopData = $sale->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($it->product_bundle_id && $it->bundle_group_uuid && !isset($printedBundleGroups[$it->bundle_group_uuid])): ?>
                    <?php
                        $printedBundleGroups[$it->bundle_group_uuid] = true;
                        $bundleComponentRows = $sale->items->where('bundle_group_uuid', $it->bundle_group_uuid);
                    ?>
                    <tr>
                        <td colspan="2" class="h" style="padding-top: 6px;">
                            Bundle: <?php echo e($it->bundle_name ?: 'Product Bundle'); ?>

                            (<?php echo e(number_format((float) ($it->bundle_qty ?? 1), 0)); ?> × <?php echo e(number_format((float) $bundleComponentRows->sum('line_total') / max(1, (float) ($it->bundle_qty ?? 1)), 2)); ?>)
                        </td>
                    </tr>
                <?php endif; ?>
                <?php
                    $name = $it->product_name ?? (optional($it->product)->name ?? 'Item');

                    // unit text: try sale item unit -> product unit -> dash
                    $unitTxt =
                        optional($it->productUnit)->short_name ??
                        (optional($it->productUnit)->name ??
                            (optional(optional($it->product)->unit)->short_name ??
                                (optional(optional($it->product)->unit)->name ?? '')));

                    $qty = (float) ($it->qty ?? 0);
                    $price = (float) ($it->unit_price ?? 0);
                    $line = (float) ($it->line_total ?? $qty * $price);
                ?>

                <tr>
                    <td colspan="2">
                        <div class="h"><?php echo e($name); ?></div>
                        <?php if($it->variant?->name): ?>
                            <div class="tiny muted"><?php echo e($it->variant->name); ?></div>
                        <?php endif; ?>
                        <?php $receiptAddOns = is_array($it->add_ons ?? null) ? $it->add_ons : []; ?>
                        <?php if(count($receiptAddOns)): ?>
                            <div class="tiny muted">Add-ons:
                                <?php echo e(collect($receiptAddOns)->map(fn ($addon) => ($addon['name'] ?? 'Add-on') . ' × ' . number_format((float) ($addon['quantity'] ?? 1), 3))->implode(', ')); ?>

                                (<?php echo e(number_format((float) ($it->total_add_on_price ?? 0), 2)); ?>)
                            </div>
                        <?php endif; ?>
                        <div class="tiny muted">
                            <?php if(!empty($it->sku)): ?>
                                SKU: <?php echo e($it->sku); ?>

                            <?php endif; ?>
                            <?php if(!empty($it->barcode)): ?>
                                <?php echo e(!empty($it->sku) ? ' • ' : ''); ?>BC: <?php echo e($it->barcode); ?>

                            <?php endif; ?>
                        </div>
                    </td>
                </tr>

                <tr class="small">
                    <td>
                        <?php echo e(number_format($qty, 3)); ?>

                        <?php if($unitTxt): ?>
                            <?php echo e($unitTxt); ?>

                        <?php endif; ?>
                        x <?php echo e(number_format($price, 2)); ?>

                    </td>
                    <td class="right"><?php echo e(number_format($line, 2)); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </table>

        <div class="line"></div>

        
        <?php
            // your fields might be: sub_total / subtotal, grand_total / total, paid_total / paid_amount, due_total / due_amount
            $sub = (float) ($sale->sub_total ?? ($sale->subtotal ?? 0));
            $addOnTotal = (float) ($sale->add_on_total ?? $sale->items->sum('total_add_on_price'));
            $discount = (float) ($sale->discount ?? 0);
            $vat = (float) ($sale->vat ?? 0);
            $shipping = (float) ($sale->shipping_charge ?? 0);
            $grand = (float) ($sale->grand_total ?? ($sale->total ?? 0));

            $paid = (float) ($sale->paid_total ?? ($sale->paid_amount ?? 0));
            $due = (float) ($sale->due_total ?? ($sale->due_amount ?? 0));

            $change = (float) ($sale->change_amount ?? 0);
            $rounding = (float) ($sale->rounding ?? 0);
        ?>

        <table class="small">
            <tr>
                <td>Sub Total</td>
                <td class="right"><?php echo e(number_format($sub, 2)); ?></td>
            </tr>

            <?php if($addOnTotal > 0): ?>
                <tr>
                    <td>Add-ons</td>
                    <td class="right"><?php echo e(number_format($addOnTotal, 2)); ?></td>
                </tr>
            <?php endif; ?>

            <?php if($discount > 0): ?>
                <tr>
                    <td>Discount</td>
                    <td class="right"><?php echo e(number_format($discount, 2)); ?></td>
                </tr>
            <?php endif; ?>

            <?php if($vat > 0): ?>
                <tr>
                    <td>VAT</td>
                    <td class="right"><?php echo e(number_format($vat, 2)); ?></td>
                </tr>
            <?php endif; ?>

            <?php if($shipping > 0): ?>
                <tr>
                    <td>Shipping / Online Charge</td>
                    <td class="right"><?php echo e(number_format($shipping, 2)); ?></td>
                </tr>
            <?php endif; ?>

            <?php if((float) ($sale->point_discount_amount ?? 0) > 0): ?>
                <tr>
                    <td>Point Discount</td>
                    <td class="right"><?php echo e(number_format((float) $sale->point_discount_amount, 2)); ?></td>
                </tr>
            <?php endif; ?>

            <?php if($rounding != 0): ?>
                <tr>
                    <td>Rounding</td>
                    <td class="right"><?php echo e(number_format($rounding, 2)); ?></td>
                </tr>
            <?php endif; ?>

            <tr>
                <td class="h">Grand Total</td>
                <td class="right h" style="font-size: 14px;"><?php echo e(number_format($grand, 2)); ?></td>
            </tr>

            <tr>
                <td>Paid</td>
                <td class="right"><?php echo e(number_format($paid, 2)); ?></td>
            </tr>

            <?php if($due > 0.009): ?>
                <tr>
                    <td>Due</td>
                    <td class="right"><?php echo e(number_format($due, 2)); ?></td>
                </tr>
            <?php endif; ?>

            <?php if($change > 0.009): ?>
                <tr>
                    <td>Change</td>
                    <td class="right"><?php echo e(number_format($change, 2)); ?></td>
                </tr>
            <?php endif; ?>
        </table>

        
        <?php if($sale->relationLoaded('payments') ? $sale->payments->count() : optional($sale->payments)->count()): ?>
            <div class="line"></div>
            <div class="small h">Payments</div>

            <table class="small">
                <?php $__currentLoopData = $sale->payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e(optional($p->paymentMethod)->name ?? 'Method'); ?></td>
                        <td class="right"><?php echo e(number_format((float) $p->amount, 2)); ?></td>
                    </tr>
                    <?php if(!empty($p->reference)): ?>
                        <tr>
                            <td colspan="2" class="tiny muted">Ref: <?php echo e($p->reference); ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </table>
        <?php endif; ?>

        <div class="line"></div>
        <div class="center small">Thank you</div>

    </div>

    
    <script>
        window.onload = function() {
            window.print();
            // close after print (small delay to allow print dialog)
            setTimeout(() => window.close(), 600);
        };
    </script>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/pos/receipt_80mm.blade.php ENDPATH**/ ?>