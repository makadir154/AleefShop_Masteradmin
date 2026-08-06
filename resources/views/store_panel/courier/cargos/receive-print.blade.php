<!doctype html>
<html>
<head><meta charset="utf-8"><title>Receive Slip {{ $cargo->cargo_no }}</title><script src="https://cdn.tailwindcss.com"></script><style>@page{size:A4;margin:10mm}.paper{width:190mm;margin:0 auto}.line{border-top:1px solid #111}@media print{.no-print{display:none!important}body{background:#fff!important}}</style></head>
<body class="bg-gray-100 text-gray-950 text-[12px]">
<div class="no-print fixed top-3 right-3 flex gap-2"><button onclick="print()" class="px-4 h-8 bg-gray-900 text-white rounded">Print</button><button onclick="close()" class="px-4 h-8 bg-white border rounded">Close</button></div>
<main class="paper bg-white p-5 my-4 border border-gray-300">
    <div class="flex justify-between border-b border-gray-900 pb-3"><div><div class="text-xl font-black">Cargo Receive Slip</div><div class="text-gray-600">Destination Branch Receive Copy</div></div><div class="text-right"><div class="text-[11px] uppercase text-gray-500 font-bold">Cargo No</div><div class="font-mono text-lg font-black">{{ $cargo->cargo_no }}</div><div>Received: {{ optional($cargo->received_at)->format('Y-m-d H:i') ?: '-' }}</div></div></div>
    <div class="grid grid-cols-3 gap-2 my-3"><div class="border p-2"><b>From</b><br>{{ $cargo->sourceBranch?->name ?? '-' }}</div><div class="border p-2"><b>Destination</b><br>{{ $cargo->destinationBranch?->name ?? '-' }}</div><div class="border p-2"><b>Status</b><br>{{ ucwords($cargo->status) }}<br>Total: {{ $cargo->items->count() }}</div></div>
    <table class="w-full border-collapse border text-[11px]"><thead><tr class="bg-gray-100"><th class="border p-1 text-left">SL</th><th class="border p-1 text-left">Tracking</th><th class="border p-1 text-left">Receiver</th><th class="border p-1">Condition</th><th class="border p-1 text-left">Note</th></tr></thead><tbody>
    @foreach($cargo->items as $i=>$item)<tr><td class="border p-1">{{ $i+1 }}</td><td class="border p-1 font-mono font-bold">{{ $item->tracking_no }}</td><td class="border p-1">{{ $item->shipment?->receiver_name }} / {{ $item->shipment?->receiver_phone }}</td><td class="border p-1 text-center">{{ ucfirst($item->received_condition) }}</td><td class="border p-1">{{ $item->received_note }}</td></tr>@endforeach
    </tbody></table>
    <div class="grid grid-cols-3 gap-8 mt-10 text-center"><div><div class="line mb-1"></div>Received By</div><div><div class="line mb-1"></div>Checked By</div><div><div class="line mb-1"></div>Branch Seal</div></div>
</main><script>window.addEventListener('load',()=>setTimeout(()=>print(),350))</script>
</body></html>
