<!doctype html>
<html>
<head>
<meta charset="utf-8"><title>Cargo Slip {{ $cargo->cargo_no }}</title><script src="https://cdn.tailwindcss.com"></script>
<style>@page{size:A4;margin:10mm}body{print-color-adjust:exact;-webkit-print-color-adjust:exact}.paper{width:190mm;margin:0 auto}.line{border-top:1px solid #111}@media print{.no-print{display:none!important}body{background:#fff!important}}</style>
</head>
<body class="bg-gray-100 text-gray-950 text-[12px]">
<div class="no-print fixed top-3 right-3 flex gap-2"><button onclick="print()" class="px-4 h-8 bg-gray-900 text-white rounded">Print</button><button onclick="close()" class="px-4 h-8 bg-white border rounded">Close</button></div>
<main class="paper bg-white p-5 my-4 border border-gray-300">
    <div class="flex justify-between border-b border-gray-900 pb-3">
        <div><div class="text-xl font-black">Cargo Loading Slip / Manifest</div><div class="text-gray-600">Courier Cargo Load Copy</div></div>
        <div class="text-right"><div class="text-[11px] uppercase text-gray-500 font-bold">Cargo No</div><div class="font-mono text-lg font-black">{{ $cargo->cargo_no }}</div><div>{{ optional($cargo->cargo_date)->format('Y-m-d') }}</div></div>
    </div>
    <div class="grid grid-cols-4 gap-2 my-3">
        <div class="border p-2"><b>From</b><br>{{ $cargo->sourceBranch?->name ?? '-' }}<br><span class="text-gray-500">{{ $cargo->sourceBranch?->code ?? '' }}</span></div>
        <div class="border p-2"><b>To</b><br>{{ $cargo->destinationBranch?->name ?? '-' }}<br><span class="text-gray-500">{{ $cargo->destinationBranch?->code ?? '' }}</span></div>
        <div class="border p-2"><b>Vehicle</b><br>{{ $cargo->vehicle_no ?: '-' }}<br><span class="text-gray-500">{{ $cargo->driver_name ?: '' }}</span></div>
        <div class="border p-2"><b>Driver Phone</b><br>{{ $cargo->driver_phone ?: '-' }}<br><span class="text-gray-500">Total: {{ $cargo->items->count() }} slips</span></div>
    </div>
    <table class="w-full border-collapse border text-[11px]"><thead><tr class="bg-gray-100"><th class="border p-1 text-left">SL</th><th class="border p-1 text-left">Tracking</th><th class="border p-1 text-left">Receiver</th><th class="border p-1 text-left">Phone</th><th class="border p-1 text-left">Service</th><th class="border p-1 text-right">Weight</th><th class="border p-1 text-right">COD</th></tr></thead><tbody>
    @foreach($cargo->items as $i=>$item)
    <tr><td class="border p-1">{{ $i+1 }}</td><td class="border p-1 font-mono font-bold">{{ $item->tracking_no }}</td><td class="border p-1">{{ $item->shipment?->receiver_name }}</td><td class="border p-1">{{ $item->shipment?->receiver_phone }}</td><td class="border p-1">{{ $item->shipment?->service?->name ?? '-' }}</td><td class="border p-1 text-right">{{ number_format((float)($item->shipment?->weight ?? 0),2) }}</td><td class="border p-1 text-right">{{ number_format((float)($item->shipment?->cod_amount ?? 0),2) }}</td></tr>
    @endforeach
    </tbody></table>
    <div class="grid grid-cols-3 gap-8 mt-10 text-center"><div><div class="line mb-1"></div>Prepared By</div><div><div class="line mb-1"></div>Driver / Carrier</div><div><div class="line mb-1"></div>Branch Seal</div></div>
</main>
<script>window.addEventListener('load',()=>setTimeout(()=>print(),350))</script>
</body></html>
