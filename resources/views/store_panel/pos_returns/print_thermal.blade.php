<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $return->return_no }} • Sale Return</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#fff;color:#000;font:12px/1.35 Arial,sans-serif}.receipt{width:80mm;margin:0 auto;padding:4mm 3mm}.center{text-align:center}.right{text-align:right}.bold{font-weight:700}.line{border-top:1px dashed #000;margin:5px 0}.void{border:2px solid #000;padding:5px;text-align:center;font-size:18px;font-weight:900;margin:5px 0}.muted{font-size:10px}table{width:100%;border-collapse:collapse}th,td{padding:2px 1px;vertical-align:top}th{border-bottom:1px solid #000;text-align:left}.amount td{padding:1px}.tag{font-size:9px;border:1px solid #000;padding:1px 3px;display:inline-block}.no-print{margin:8px auto;width:80mm;display:flex;gap:6px}button{padding:7px 12px}@media print{.no-print{display:none}.receipt{width:80mm;padding:2mm}body{margin:0}}
</style>
</head>
<body>
<div class="no-print"><button onclick="window.print()">Print</button><button onclick="window.close()">Close</button></div>
<div class="receipt">
    <div class="center bold" style="font-size:16px">{{ restaurant('name','Store') }}</div>
    <div class="center">SALE RETURN / EXCHANGE</div>
    @if($return->status === 'cancelled')
        <div class="void">VOID / CANCELLED</div>
        <div><b>Void Reason:</b> {{ $return->void_reason ?: '-' }}</div>
    @endif
    <div class="line"></div>
    <table>
        <tr><td>Return No</td><td class="right bold">{{ $return->return_no }}</td></tr>
        <tr><td>Date</td><td class="right">{{ optional($return->return_date)->format('d-m-Y') }} {{ $return->return_time }}</td></tr>
        <tr><td>Mode</td><td class="right">{{ strtoupper($return->mode) }}</td></tr>
        @if($return->sale)<tr><td>Invoice</td><td class="right">{{ $return->sale->invoice_no }}</td></tr>@endif
        <tr><td>Customer</td><td class="right">{{ $return->customer?->name ?: 'Walk-in' }}{{ $return->customer?->phone ? ' / '.$return->customer->phone : '' }}</td></tr>
        @if($return->warehouse)<tr><td>Warehouse</td><td class="right">{{ $return->warehouse->name }}</td></tr>@endif
    </table>

    <div class="line"></div>
    <div class="bold">RETURNED ITEMS</div>
    <table>
        <thead><tr><th>Item</th><th class="right">Qty</th><th class="right">Rate</th><th class="right">Total</th></tr></thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td>
                    <b>{{ $item->product?->name ?: 'Product #'.$item->product_id }}</b>
                    @if($item->variant)<div class="muted">{{ $item->variant->name }}{{ $item->variant->sku ? ' • '.$item->variant->sku : '' }}</div>@endif
                    <div class="muted">Disposition: {{ ucfirst($item->disposition ?: 'restock') }}</div>
                    @if($item->batch_no || $item->lot_no || $item->mfg_date || $item->expiry_date)
                        <div class="muted">
                            {{ $item->batch_no ? 'Batch '.$item->batch_no : '' }}
                            {{ $item->lot_no ? ' • Lot '.$item->lot_no : '' }}
                            {{ $item->mfg_date ? ' • MFG '.optional($item->mfg_date)->format('d-m-Y') : '' }}
                            {{ $item->expiry_date ? ' • EXP '.optional($item->expiry_date)->format('d-m-Y') : '' }}
                        </div>
                    @endif
                </td>
                <td class="right">{{ number_format((float)$item->qty,3) }}</td>
                <td class="right">{{ number_format((float)$item->net_unit_price ?: (float)$item->unit_price,2) }}</td>
                <td class="right">{{ number_format((float)$item->line_total,2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="line"></div>
    <table class="amount">
        <tr><td>Gross Returned</td><td class="right">{{ number_format((float)$return->subtotal,2) }}</td></tr>
        @if((float)$return->discount > 0)<tr><td>Allocated Discount</td><td class="right">-{{ number_format((float)$return->discount,2) }}</td></tr>@endif
        @if((float)$return->vat > 0)<tr><td>Allocated VAT</td><td class="right">{{ number_format((float)$return->vat,2) }}</td></tr>@endif
        <tr class="bold"><td>Return Total</td><td class="right">{{ number_format((float)$return->total,2) }}</td></tr>
        @if((float)$return->due_reduction_amount > 0)<tr><td>Old Due Reduced</td><td class="right">{{ number_format((float)$return->due_reduction_amount,2) }}</td></tr>@endif
        @if((float)$return->loyalty_redeemed_restored > 0)<tr><td>Points Restored</td><td class="right">{{ number_format((float)$return->loyalty_redeemed_restored,3) }}</td></tr>@endif
        @if((float)$return->loyalty_redeemed_value_restored > 0)<tr><td>Point Value Restored</td><td class="right">{{ number_format((float)$return->loyalty_redeemed_value_restored,2) }}</td></tr>@endif
        @if((float)$return->customer_credit_amount > 0)<tr><td>Store Credit</td><td class="right">{{ number_format((float)$return->customer_credit_amount,2) }}</td></tr>@endif
    </table>

    @if($return->mode === 'exchange' && $return->exchangeSale)
        <div class="line"></div>
        <div class="bold">EXCHANGE ITEMS • {{ $return->exchangeSale->invoice_no }}</div>
        <table>
            <thead><tr><th>Item</th><th class="right">Qty</th><th class="right">Rate</th><th class="right">Total</th></tr></thead>
            <tbody>
            @foreach($return->exchangeSale->items as $item)
                <tr><td>{{ $item->product?->name ?: $item->product_name }}@if($item->variant)<div class="muted">{{ $item->variant->name }}</div>@endif @if($item->batch)<div class="muted">{{ $item->batch->batch_no ? 'Batch '.$item->batch->batch_no : '' }}{{ $item->batch->lot_no ? ' • Lot '.$item->batch->lot_no : '' }}{{ $item->batch->expiry_date ? ' • EXP '.optional($item->batch->expiry_date)->format('d-m-Y') : '' }}</div>@endif</td><td class="right">{{ number_format((float)$item->qty,3) }}</td><td class="right">{{ number_format((float)$item->unit_price,2) }}</td><td class="right">{{ number_format((float)$item->line_total,2) }}</td></tr>
            @endforeach
            </tbody>
        </table>
        <table class="amount"><tr class="bold"><td>Exchange Total</td><td class="right">{{ number_format((float)$return->exchange_sale_total,2) }}</td></tr></table>
    @endif

    <div class="line"></div>
    <table class="amount">
        <tr class="bold"><td>Settlement</td><td class="right">{{ strtoupper($return->settlement_direction ?: 'none') }} {{ number_format((float)$return->settlement_amount,2) }}</td></tr>
        @foreach($payments as $payment)
            <tr><td>{{ strtoupper($payment->direction ?: 'out') }} • {{ $payment->account?->name ?: $payment->method?->name ?: 'Account' }}</td><td class="right">{{ number_format((float)$payment->amount,2) }}</td></tr>
            @if($payment->reference)<tr><td colspan="2" class="muted">Ref: {{ $payment->reference }}</td></tr>@endif
        @endforeach
    </table>
    <div class="line"></div>
    <div><b>Reason:</b> {{ $return->reason ?: '-' }}</div>
    @if($return->note)<div><b>Note:</b> {{ $return->note }}</div>@endif
    <div class="center muted" style="margin-top:8px">Processed by {{ $return->user?->name ?: 'Store User' }}</div>
</div>
<script>window.addEventListener('load',()=>{ if(new URLSearchParams(location.search).get('auto')==='1') window.print(); });</script>
</body>
</html>
