<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title><?php echo e($order->order_no); ?></title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0
        }

        body {
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            font-size: 12px;
            width: 280px;
            margin: 0 auto;
            color: #111
        }

        .c {
            text-align: center
        }

        .line {
            border-top: 1px dashed #111;
            margin: 8px 0
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px
        }

        .b {
            font-weight: bold
        }

        .mt {
            margin-top: 6px
        }

        @media print {
            button {
                display: none
            }
        }
    </style>
</head>

<body>
    <div class="c">
        <h3><?php echo e(restaurant('name', 'Restaurant')); ?></h3>
        <div>Order Slip</div>
    </div>
    <div class="line"></div>
    <div>Order: <b><?php echo e($order->order_no); ?></b></div>
    <div>Date: <?php echo e(optional($order->created_at)->format('d M Y h:i A')); ?></div>
    <div>Type: <?php echo e(strtoupper(str_replace('_', ' ', $order->order_type))); ?></div>
    <div>Table: <?php echo e($order->table->name ?? '-'); ?></div>
    <div>Waiter: <?php echo e(trim(($order->waiter->first_name ?? '') . ' ' . ($order->waiter->last_name ?? '')) ?: '-'); ?></div>
    <?php if($order->customer_name): ?>
        <div>Customer: <?php echo e($order->customer_name); ?> <?php echo e($order->customer_phone); ?></div>
    <?php endif; ?>
    <div class="line">
    </div>
    <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="row"><span><?php echo e(number_format((float) $it->qty, 2)); ?> x
                <?php echo e($it->product_name); ?></span><span><?php echo e(number_format((float) $it->total, 2)); ?></span></div>
        <?php if($it->note): ?>
            <div style="font-size:11px">Note: <?php echo e($it->note); ?></div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <div class="line">
    </div>
    <div class="row"><span>Subtotal</span><span><?php echo e(number_format((float) $order->subtotal, 2)); ?></span></div>
    <div class="row"><span>Discount</span><span><?php echo e(number_format((float) $order->discount, 2)); ?></span></div>
    <div class="row"><span>Service</span><span><?php echo e(number_format((float) $order->service_charge, 2)); ?></span></div>
    <div class="row"><span>VAT</span><span><?php echo e(number_format((float) $order->vat, 2)); ?></span></div>
    <?php if(($order->point_discount_amount ?? 0) > 0): ?>
        <div class="row"><span>Point
                Wallet</span><span>-<?php echo e(number_format((float) $order->point_discount_amount, 2)); ?></span></div>
        <div class="row"><span>Point Used</span><span><?php echo e(number_format((float) $order->point_redeemed, 3)); ?></span>
        </div>
    <?php endif; ?>
    <div class="row b mt">
        <span>Total</span><span><?php echo e(number_format((float) $order->total, 2)); ?></span>
    </div>
    <div class="row"><span>Paid</span><span><?php echo e(number_format((float) $order->paid_amount, 2)); ?></span></div>
    <div class="row"><span>Due</span><span><?php echo e(number_format((float) $order->due_amount, 2)); ?></span></div>
    <?php if($order->payment_method): ?>
        <div class="row"><span>Method</span><span><?php echo e($order->payment_method); ?></span></div>
    <?php endif; ?>
    <div class="line"></div>
    <div class="c">Thank you</div><button onclick="window.print()">Print</button>
    <script>
        window.onload = () => setTimeout(() => window.print(), 300)
    </script>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_pos/print.blade.php ENDPATH**/ ?>