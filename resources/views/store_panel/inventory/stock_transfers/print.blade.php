@php
    $shop = restaurant();
    $items = $stockTransfer->items ?? collect();
    $totalQty = $items->sum(fn ($item) => (float) $item->qty);
    $totalAmount = $items->sum(fn ($item) => (float) ($item->line_total ?: ((float) $item->qty * (float) $item->cost)));
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stock Transfer - {{ $stockTransfer->transfer_no }}</title>
    <style>
        *{box-sizing:border-box} html,body{margin:0;padding:0;background:#fff;color:#111;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;font-size:12px;line-height:1.35}.page{width:210mm;min-height:297mm;margin:0 auto;padding:10mm 11mm;background:#fff}.top-border{border-top:2px solid #111;margin-bottom:10px}.header{display:grid;grid-template-columns:1fr 245px;gap:20px;padding-bottom:10px;border-bottom:1px solid #111}.company-name{font-size:22px;font-weight:900;text-transform:uppercase;letter-spacing:.3px;margin-bottom:4px}.company-info{font-size:11.5px;color:#222;margin-bottom:2px}.invoice-box{border:1px solid #111;padding:9px 10px}.invoice-box-title{font-size:16px;font-weight:900;text-align:center;text-transform:uppercase;border-bottom:1px solid #111;padding-bottom:6px;margin-bottom:6px}.meta-row{display:flex;justify-content:space-between;gap:8px;padding:3px 0;font-size:11.5px}.meta-row span:first-child{font-weight:700;color:#333}.meta-row span:last-child{font-weight:800;text-align:right}.main-title{text-align:center;font-size:24px;font-weight:900;text-transform:uppercase;letter-spacing:1px;margin:15px 0 12px}.details-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px}.box{border:1px solid #111;min-height:92px}.box-title{font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.4px;padding:6px 8px;border-bottom:1px solid #111;background:#fff}.box-body{padding:8px}.party-name{font-size:13px;font-weight:900;margin-bottom:4px}.muted{color:#333;font-size:11.5px;margin-bottom:2px}.info-table{width:100%;border-collapse:collapse}.info-table td{padding:3px 0;vertical-align:top;font-size:11.5px}.info-table td:first-child{width:112px;font-weight:700;color:#333}.info-table td:nth-child(2){width:8px;text-align:center}.info-table td:last-child{font-weight:700;color:#111}table.items{width:100%;border-collapse:collapse;table-layout:fixed;margin-top:8px}.items th,.items td{border:1px solid #111;padding:6px 6px;vertical-align:top}.items th{background:#fff;color:#111;font-size:10.5px;font-weight:900;text-transform:uppercase;text-align:center}.items td{font-size:11.5px}.center{text-align:center}.right{text-align:right}.product-name{font-weight:800;margin-bottom:2px}.product-code{font-size:10.5px;color:#333;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}.summary{margin-top:12px;display:grid;grid-template-columns:1fr 250px;gap:14px}.summary-table{width:100%;border-collapse:collapse}.summary-table td{border:1px solid #111;padding:7px 8px}.summary-table td:first-child{font-weight:800}.summary-table td:last-child{text-align:right;font-weight:900;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}.note-box{border:1px solid #111;min-height:72px;padding:8px}.signatures{display:grid;grid-template-columns:1fr 1fr 1fr;gap:30px;margin-top:42px}.sig{text-align:center;border-top:1px solid #111;padding-top:6px;font-weight:800}.print-actions{position:fixed;top:10px;right:10px;display:flex;gap:6px}.print-actions button{border:1px solid #111;background:#fff;padding:8px 10px;font-weight:800;cursor:pointer}@media print{.print-actions{display:none}.page{width:auto;min-height:auto;margin:0;padding:0}.top-border{margin-top:0}@page{size:A4;margin:10mm}}
    </style>
</head>
<body>
<div class="print-actions"><button onclick="window.print()">Print</button><button onclick="window.close()">Close</button></div>
<div class="page">
    <div class="top-border"></div>
    <div class="header">
        <div>
            <div class="company-name">{{ $shop->name ?? 'My Shop' }}</div>
            @if (!empty($shop->address))<div class="company-info">{{ $shop->address }}</div>@endif
            @if (!empty($shop->phone))<div class="company-info">Phone: {{ $shop->phone }}</div>@endif
            @if (!empty($shop->email))<div class="company-info">Email: {{ $shop->email }}</div>@endif
        </div>
        <div class="invoice-box">
            <div class="invoice-box-title">Stock Transfer</div>
            <div class="meta-row"><span>No</span><span>{{ $stockTransfer->transfer_no }}</span></div>
            <div class="meta-row"><span>Date</span><span>{{ $stockTransfer->transfer_date?->format('Y-m-d') }}</span></div>
            <div class="meta-row"><span>Status</span><span>{{ strtoupper($stockTransfer->status) }}</span></div>
        </div>
    </div>

    <div class="main-title">Stock Transfer Challan</div>

    <div class="details-grid">
        <div class="box">
            <div class="box-title">From</div>
            <div class="box-body">
                <div class="party-name">{{ $stockTransfer->fromWarehouse?->name ?? '-' }}</div>
                <div class="muted">Type: {{ ucfirst($stockTransfer->fromWarehouse?->type ?? 'warehouse') }}</div>
                @if ($stockTransfer->fromWarehouse?->address)<div class="muted">{{ $stockTransfer->fromWarehouse?->address }}</div>@endif
                @if ($stockTransfer->fromWarehouse?->phone)<div class="muted">Phone: {{ $stockTransfer->fromWarehouse?->phone }}</div>@endif
            </div>
        </div>
        <div class="box">
            <div class="box-title">To</div>
            <div class="box-body">
                <div class="party-name">
                    @if ($stockTransfer->to_location_type === 'store')
                        {{ $stockTransfer->toStore?->name ?? $stockTransfer->toWarehouse?->name ?? '-' }}
                    @else
                        {{ $stockTransfer->toWarehouse?->name ?? '-' }}
                    @endif
                </div>
                <div class="muted">Destination: {{ $stockTransfer->to_location_type === 'store' ? 'Store' : 'Warehouse' }}</div>
                @if ($stockTransfer->toWarehouse?->address)<div class="muted">{{ $stockTransfer->toWarehouse?->address }}</div>@endif
                @if ($stockTransfer->toWarehouse?->phone)<div class="muted">Phone: {{ $stockTransfer->toWarehouse?->phone }}</div>@endif
            </div>
        </div>
    </div>

    <div class="box" style="min-height:0;margin-bottom:10px">
        <div class="box-title">Transfer Information</div>
        <div class="box-body">
            <table class="info-table">
                <tr><td>Transfer Type</td><td>:</td><td>{{ $stockTransfer->transfer_type === 'warehouse_to_store' ? 'Warehouse to Store' : 'Warehouse to Warehouse' }}</td></tr>
                <tr><td>Requested At</td><td>:</td><td>{{ $stockTransfer->requested_at?->format('Y-m-d h:i A') ?? '-' }}</td></tr>
                <tr><td>Shipped At</td><td>:</td><td>{{ $stockTransfer->shipped_at?->format('Y-m-d h:i A') ?? '-' }}</td></tr>
                <tr><td>Received At</td><td>:</td><td>{{ $stockTransfer->received_at?->format('Y-m-d h:i A') ?? '-' }}</td></tr>
            </table>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width:38px">SL</th>
                <th>Product</th>
                <th style="width:80px">Unit</th>
                <th style="width:92px">Qty</th>
                <th style="width:92px">Cost</th>
                <th style="width:105px">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>
                        <div class="product-name">{{ $item->product?->name ?? '-' }}</div>
                        <div class="product-code">{{ $item->product?->sku ?: '-' }}{{ $item->product?->barcode ? ' • '.$item->product?->barcode : '' }}{{ $item->product?->product_code ? ' • '.$item->product?->product_code : '' }}</div>
                    </td>
                    <td class="center">{{ $item->unit?->unit ?? $item->product?->unit?->unit ?? '-' }}</td>
                    <td class="right">{{ number_format((float) $item->qty, 3) }}</td>
                    <td class="right">{{ number_format((float) $item->cost, 2) }}</td>
                    <td class="right">{{ number_format((float) ($item->line_total ?: ((float) $item->qty * (float) $item->cost)), 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">No items found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <div class="note-box"><strong>Note:</strong><br>{{ $stockTransfer->note ?: 'No note.' }}</div>
        <table class="summary-table">
            <tr><td>Total Items</td><td>{{ $items->count() }}</td></tr>
            <tr><td>Total Qty</td><td>{{ number_format((float) $totalQty, 3) }}</td></tr>
            <tr><td>Total Amount</td><td>{{ number_format((float) $totalAmount, 2) }}</td></tr>
        </table>
    </div>

    <div class="signatures">
        <div class="sig">Prepared By</div>
        <div class="sig">Shipped By</div>
        <div class="sig">Received By</div>
    </div>
</div>
@if (request('autoprint'))
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
</body>
</html>
