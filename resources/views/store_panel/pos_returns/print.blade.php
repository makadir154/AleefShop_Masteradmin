<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Return Print</title>
    <style>
        body{font-family: ui-monospace, monospace; font-size: 12px; margin: 12px;}
        h2{margin:0 0 6px 0;}
        table{width:100%; border-collapse: collapse;}
        td,th{padding:4px 0; border-bottom:1px dashed #ddd;}
        .r{text-align:right;}
        .b{font-weight:700;}
    </style>
</head>
<body onload="window.print()">
    <h2>SALE RETURN</h2>

    <div class="b">Return: {{ $saleReturn->return_no }}</div>
    <div>Date: {{ $saleReturn->return_date }} {{ $saleReturn->return_time }}</div>
    <div>Mode: {{ strtoupper($saleReturn->mode) }}</div>
    @if($saleReturn->sale)
        <div>Invoice: {{ $saleReturn->sale->invoice_no }}</div>
    @endif
    @if($saleReturn->customer)
        <div>Customer: {{ $saleReturn->customer->name }} {{ $saleReturn->customer->phone ? '('.$saleReturn->customer->phone.')' : '' }}</div>
    @endif

    <hr>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th class="r">Qty</th>
                <th class="r">Price</th>
                <th class="r">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($saleReturn->items as $it)
                <tr>
                    <td>{{ $it->product?->name }}</td>
                    <td class="r">{{ number_format($it->qty, 3) }}</td>
                    <td class="r">{{ number_format($it->unit_price, 2) }}</td>
                    <td class="r">{{ number_format($it->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <hr>

    <table>
        <tr><td>Subtotal</td><td class="r b">{{ number_format($saleReturn->subtotal,2) }}</td></tr>
        <tr><td>Discount</td><td class="r b">{{ number_format($saleReturn->discount,2) }}</td></tr>
        <tr><td>VAT</td><td class="r b">{{ number_format($saleReturn->vat,2) }}</td></tr>
        <tr><td class="b">Total</td><td class="r b">{{ number_format($saleReturn->total,2) }}</td></tr>
    </table>

    @if($saleReturn->payments->count())
        <hr>
        <div class="b">Payments</div>
        @foreach($saleReturn->payments as $p)
            <div>{{ $p->method?->name }}: {{ number_format($p->amount,2) }} {{ $p->reference ? '('.$p->reference.')' : '' }}</div>
        @endforeach
    @endif

    @if($saleReturn->exchangeSale)
        <hr>
        <div class="b">Exchange Sale</div>
        <div>Invoice: {{ $saleReturn->exchangeSale->invoice_no }}</div>
        <div>Total: {{ number_format($saleReturn->exchange_sale_total,2) }}</div>
    @endif

    <hr>
    <div>Thank you</div>
</body>
</html>
