<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Kitchen Slip - {{ $order->order_no }}</title>
    <style>
        @page{size:80mm auto;margin:3mm}*{box-sizing:border-box}body{width:72mm;margin:0 auto;color:#111;font:12px/1.35 Arial,sans-serif}.center{text-align:center}.title{font-size:18px;font-weight:900}.label{font-size:10px;text-transform:uppercase;letter-spacing:.08em}.line{border-top:1px dashed #111;margin:7px 0}.meta{display:grid;grid-template-columns:1fr 1fr;gap:4px 10px}.item{padding:7px 0;border-bottom:1px dashed #777}.item-main{display:flex;gap:8px;font-size:15px;font-weight:900}.qty{min-width:35px}.note{margin-top:3px;font-weight:700}.muted{font-size:10px;color:#444}.actions{margin-top:12px;text-align:center}.actions button{padding:7px 14px;font-weight:700}@media print{.actions{display:none}}
    </style>
</head>
<body>
    @php $kitchenItems = $order->items->where('send_to_kitchen', true); @endphp
    <div class="center"><div class="title">KITCHEN ORDER</div><div>{{ restaurant('name', 'Restaurant') }}</div></div>
    <div class="line"></div>
    <div class="meta">
        <div><span class="label">Order</span><br><b>{{ $order->order_no }}</b></div>
        <div><span class="label">Time</span><br><b>{{ optional($order->updated_at ?: $order->created_at)->format('h:i A') }}</b></div>
        <div><span class="label">Type</span><br><b>{{ strtoupper(str_replace('_',' ', $order->order_type)) }}</b></div>
        <div><span class="label">Table</span><br><b>{{ $order->table?->name ?: '-' }}</b></div>
        <div><span class="label">Waiter</span><br><b>{{ $order->waiter?->full_name ?: '-' }}</b></div>
        <div><span class="label">Kitchen Status</span><br><b>{{ strtoupper($order->kitchen_status ?: 'PENDING') }}</b></div>
    </div>
    <div class="line"></div>
    @forelse($kitchenItems as $item)
        <div class="item">
            <div class="item-main"><span class="qty">{{ number_format((float)$item->qty, 2) }}×</span><span>{{ $item->product_name }}</span></div>
            @if($item->size)<div class="muted">Variation: {{ $item->size }}</div>@endif
            @if($item->note)<div class="note">NOTE: {{ $item->note }}</div>@endif
        </div>
    @empty
        <div class="center"><b>No kitchen items in this order.</b></div>
    @endforelse
    @if($order->note)<div class="line"></div><div><b>ORDER NOTE:</b> {{ $order->note }}</div>@endif
    <div class="line"></div><div class="center muted">Printed {{ now()->format('d M Y, h:i:s A') }}</div>
    <div class="actions"><button type="button" onclick="window.print()">Print Kitchen Slip</button></div>
    <script>window.addEventListener('load',()=>setTimeout(()=>window.print(),250));</script>
</body>
</html>
