<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Shipment {{ $shipment->shipment_no }}</title>
    <style>
        *{box-sizing:border-box} body{margin:0;background:#f5f5f5;color:#111827;font-family:Arial,Helvetica,sans-serif;font-size:12px}.page{max-width:900px;margin:18px auto;background:#fff;border:2px solid #111827;padding:24px}.toolbar{max-width:900px;margin:18px auto 0;display:flex;justify-content:flex-end;gap:8px}.btn{border:1px solid #d1d5db;background:#fff;padding:10px 16px;font-weight:700;cursor:pointer}.btn.primary{background:#111827;color:#fff;border-color:#111827}.top{display:flex;justify-content:space-between;gap:20px;border-bottom:2px solid #111827;padding-bottom:15px}.title{font-size:24px;font-weight:900}.muted{color:#6b7280}.mono{font-family:Consolas,monospace}.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:16px}.box{border:1px solid #d1d5db;padding:14px}.box-title{font-size:10px;text-transform:uppercase;font-weight:800;color:#6b7280;letter-spacing:.05em}.big{font-size:18px;font-weight:900;margin-top:5px}.row{display:flex;justify-content:space-between;gap:12px;padding:4px 0}.section{margin-top:16px}.section-title{font-size:13px;font-weight:900;margin-bottom:7px}.table-wrap{border:1px solid #d1d5db;overflow:hidden}.tbl{width:100%;border-collapse:collapse}.tbl th,.tbl td{padding:8px;border-bottom:1px solid #e5e7eb;vertical-align:top}.tbl th{background:#f3f4f6;text-align:left;font-size:11px}.tbl td.num,.tbl th.num{text-align:right}.tbl tr:last-child td{border-bottom:0}.status{display:inline-block;border:1px solid #cbd5e1;border-radius:999px;padding:4px 8px;font-size:10px;font-weight:800}.totals{margin-left:auto;max-width:360px}.total-row{display:flex;justify-content:space-between;padding:5px 0}.grand{border-top:2px solid #111827;margin-top:5px;padding-top:8px;font-size:16px;font-weight:900}.signature{display:grid;grid-template-columns:1fr 1fr;gap:50px;margin-top:50px}.sig{border-top:1px solid #111827;padding-top:6px;text-align:center;font-weight:700}@media(max-width:700px){.grid2{grid-template-columns:1fr}.top{flex-direction:column}.page{margin:0;border:0}.toolbar{margin:8px}}@media print{body{background:#fff}.toolbar{display:none}.page{margin:0;max-width:none;border:0;padding:8mm}@page{size:A4;margin:8mm}}
    </style>
</head>
<body>
@php
    $fmt = fn($n) => number_format((float)($n ?? 0), 2);
    $dm = $order->deliveryMan;
    $dmName = $dm ? trim(($dm->f_name ?? '').' '.($dm->l_name ?? '')) : '';
@endphp
<div class="toolbar"><button class="btn primary" onclick="window.print()">Print</button><button class="btn" onclick="window.close()">Close</button></div>
<div class="page">
    <div class="top">
        <div><div class="title">SHIPMENT LABEL</div><div class="muted">E-commerce delivery / courier copy</div></div>
        <div style="text-align:right"><div class="muted">Shipment No</div><div class="big mono">{{ $shipment->shipment_no }}</div><div class="muted">Order: {{ $order->order_no }}</div></div>
    </div>

    <div class="grid2">
        <div class="box">
            <div class="box-title">Receiver</div>
            <div class="big">{{ $order->customer_name ?: '-' }}</div>
            <div class="mono" style="font-weight:800;margin-top:4px">{{ $order->customer_phone ?: '-' }}</div>
            @if($order->customer_email)<div class="muted" style="margin-top:3px">{{ $order->customer_email }}</div>@endif
            <div style="margin-top:10px;line-height:1.6">{{ $order->shipping_address ?: '-' }}@if($order->shipping_area), {{ $order->shipping_area }}@endif @if($order->shipping_city), {{ $order->shipping_city }}@endif</div>
        </div>
        <div class="box">
            <div class="box-title">Fulfillment</div>
            <div class="row"><span>Courier</span><b>{{ $shipment->courier_name ?: ($dmName ?: 'Own Delivery') }}</b></div>
            <div class="row"><span>Delivery Man</span><b>{{ $dmName ?: '-' }}</b></div>
            <div class="row"><span>Tracking</span><b class="mono">{{ $shipment->tracking_no ?: $order->tracking_no ?: '-' }}</b></div>
            <div class="row"><span>Status</span><span class="status">{{ ucwords(str_replace('_',' ', $shipment->status ?: $order->delivery_status)) }}</span></div>
            <div class="row"><span>Shipping Charge</span><b class="mono">{{ $fmt($order->shipping_charge) }}</b></div>
            <div class="row"><span>Shipped</span><b>{{ $shipment->shipped_date ? \Carbon\Carbon::parse($shipment->shipped_date)->format('d M Y') : '-' }}</b></div>
            <div class="row"><span>Delivered</span><b>{{ $shipment->delivered_date ? \Carbon\Carbon::parse($shipment->delivered_date)->format('d M Y') : '-' }}</b></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Products</div>
        <div class="table-wrap"><table class="tbl"><thead><tr><th>Product</th><th>Batch / Expiry</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead><tbody>
        @forelse($order->items as $item)
            <tr><td><b>{{ $item->product_name }}</b>@if($item->variant_name)<div class="muted">{{ $item->variant_name }}</div>@endif @if($item->sku)<div class="mono muted">{{ $item->sku }}</div>@endif</td><td>@if($item->batch_no)<div>Batch: <b>{{ $item->batch_no }}</b></div>@endif @if($item->lot_no)<div>Lot: {{ $item->lot_no }}</div>@endif @if($item->expiry_date)<div>EXP: {{ optional($item->expiry_date)->format('d M Y') }}</div>@endif @if(!$item->batch_no && !$item->lot_no && !$item->expiry_date)-@endif</td><td class="num mono">{{ number_format((float)$item->qty, 3) }}</td><td class="num mono">{{ $fmt($item->unit_price) }}</td><td class="num mono"><b>{{ $fmt($item->line_total) }}</b></td></tr>
        @empty<tr><td colspan="5" style="text-align:center;color:#6b7280">No items.</td></tr>@endforelse
        </tbody></table></div>
    </div>

    <div class="grid2 section">
        <div class="box"><div class="box-title">Shipment / Delivery Note</div><div style="margin-top:8px;white-space:pre-line">{{ $shipment->note ?: $order->delivery_note ?: '-' }}</div></div>
        <div class="box totals"><div class="total-row"><span>Subtotal</span><b class="mono">{{ $fmt($order->subtotal) }}</b></div><div class="total-row"><span>Discount</span><b class="mono">{{ $fmt($order->discount) }}</b></div><div class="total-row"><span>VAT</span><b class="mono">{{ $fmt($order->vat) }}</b></div><div class="total-row"><span>Shipping</span><b class="mono">{{ $fmt($order->shipping_charge) }}</b></div><div class="total-row grand"><span>Total</span><span class="mono">{{ $fmt($order->total) }}</span></div><div class="total-row"><span>Paid</span><b class="mono">{{ $fmt($order->paid_amount) }}</b></div><div class="total-row"><span>Due / COD</span><b class="mono">{{ $fmt($order->due_amount) }}</b></div></div>
    </div>

    @if($order->payments->isNotEmpty())
    <div class="section"><div class="section-title">Payment History</div><div class="table-wrap"><table class="tbl"><thead><tr><th>Date</th><th>Method</th><th>Account</th><th>Reference</th><th class="num">Amount</th></tr></thead><tbody>@foreach($order->payments as $payment)<tr><td>{{ optional($payment->created_at)->format('d M Y H:i') }}</td><td>{{ ucfirst($payment->payment_method ?: '-') }}</td><td>{{ $payment->account?->name ?: '-' }}</td><td class="mono">{{ $payment->transaction_ref ?: '-' }}</td><td class="num mono">{{ $fmt($payment->amount) }}</td></tr>@endforeach</tbody></table></div></div>
    @endif

    <div class="signature"><div class="sig">Prepared By</div><div class="sig">Received By</div></div>
</div>
</body>
</html>
