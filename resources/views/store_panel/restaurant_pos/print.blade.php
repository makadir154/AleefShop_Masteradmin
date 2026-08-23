<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $order->order_no }}</title>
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
        <h3>{{ restaurant('name', 'Restaurant') }}</h3>
        <div>Order Slip</div>
    </div>
    <div class="line"></div>
    <div>Order: <b>{{ $order->order_no }}</b></div>
    <div>Date: {{ optional($order->created_at)->format('d M Y h:i A') }}</div>
    <div>Type: {{ strtoupper(str_replace('_', ' ', $order->order_type)) }}</div>
    <div>Table: {{ $order->table->name ?? '-' }}</div>
    <div>Waiter: {{ trim(($order->waiter->first_name ?? '') . ' ' . ($order->waiter->last_name ?? '')) ?: '-' }}</div>
    @if ($order->customer_name)
        <div>Customer: {{ $order->customer_name }} {{ $order->customer_phone }}</div>
    @endif
    <div class="line">
    </div>
    @foreach ($order->items as $it)
        <div class="row"><span>{{ number_format((float) $it->qty, 2) }} x
                {{ $it->product_name }}</span><span>{{ number_format((float) $it->total, 2) }}</span></div>
        @if ($it->note)
            <div style="font-size:11px">Note: {{ $it->note }}</div>
        @endif
    @endforeach
    <div class="line">
    </div>
    <div class="row"><span>Subtotal</span><span>{{ number_format((float) $order->subtotal, 2) }}</span></div>
    <div class="row"><span>Discount</span><span>{{ number_format((float) $order->discount, 2) }}</span></div>
    <div class="row"><span>Service</span><span>{{ number_format((float) $order->service_charge, 2) }}</span></div>
    <div class="row"><span>VAT</span><span>{{ number_format((float) $order->vat, 2) }}</span></div>
    @if (($order->point_discount_amount ?? 0) > 0)
        <div class="row"><span>Point
                Wallet</span><span>-{{ number_format((float) $order->point_discount_amount, 2) }}</span></div>
        <div class="row"><span>Point Used</span><span>{{ number_format((float) $order->point_redeemed, 3) }}</span>
        </div>
    @endif
    <div class="row b mt">
        <span>Total</span><span>{{ number_format((float) $order->total, 2) }}</span>
    </div>
    @if (($order->prepaid_amount ?? 0) > 0)
        <div class="row"><span>Online Prepaid</span><span>{{ number_format((float) $order->prepaid_amount, 2) }}</span></div>
    @endif
    <div class="row"><span>Paid</span><span>{{ number_format((float) $order->paid_amount, 2) }}</span></div>
    <div class="row"><span>Due</span><span>{{ number_format((float) $order->due_amount, 2) }}</span></div>
    @if ($order->payment_method)
        <div class="row"><span>Method</span><span>{{ $order->payment_method }}</span></div>
    @endif
    <div class="line"></div>
    <div class="c">Thank you</div><button onclick="window.print()">Print</button>
    <script>
        window.onload = () => setTimeout(() => window.print(), 300)
    </script>
</body>

</html>
