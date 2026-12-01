@extends('store-panel::layouts.app')
@section('content')
<div class="p-4 space-y-3" style="color:#142b3a">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div><h1 class="text-xl font-bold">Stock Receive</h1><p class="text-sm text-gray-500">Verify incoming shipments before adding stock.</p></div>
        <a href="{{ route('store-panel.inventory.stock-transfers.index') }}" class="px-3 py-2 rounded border bg-white font-semibold">Stock Transfers</a>
    </div>
    @include('store-panel::inventory._flash')
    <div class="flex flex-wrap gap-2">
        @foreach(['shipped'=>'Awaiting receipt','received'=>'Received'] as $key=>$label)
            <a href="{{ route('store-panel.inventory.stock-receives.index', ['status'=>$key]) }}" class="border rounded px-4 py-2 font-semibold" style="{{ $status===$key ? 'background:#107980;color:white' : 'background:white;color:#23424a' }}">{{ $label }} · {{ $counts[$key] }}</a>
        @endforeach
    </div>
    <form method="GET" class="flex flex-wrap items-center gap-2 bg-white border rounded p-2">
        <input name="q" value="{{ $q }}" placeholder="Search transfer number" style="border:1px solid #aabfc2;background:#fff;color:#142b3a;padding:8px;min-width:220px;border-radius:4px">
        <select name="status" style="border:1px solid #aabfc2;background:#fff;padding:8px;border-radius:4px"><option value="all" @selected($status==='all')>All shipments</option><option value="shipped" @selected($status==='shipped')>Awaiting receipt</option><option value="received" @selected($status==='received')>Received</option></select>
        <button class="px-4 py-2 rounded text-white font-semibold" style="background:#107980">Filter</button>
    </form>
    <div class="overflow-x-auto border rounded bg-white">
        <table class="w-full text-sm" style="border-collapse:collapse;min-width:1000px">
            <thead style="background:#eaf2f3;color:#173c42"><tr>@foreach(['SL','Transfer No','From','Destination','Shipped At','Shipped Qty','Received Qty','Received At / By','Status','Action'] as $label)<th class="text-left border p-2">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>@forelse($items as $transfer)
                @php($received = $transfer->status === 'received')
                <tr class="hover:bg-gray-50">
                    <td class="border p-2">{{ $items->firstItem()+$loop->index }}</td><td class="border p-2 font-bold">{{ $transfer->transfer_no }}</td><td class="border p-2">{{ $transfer->fromWarehouse?->name ?? '-' }}</td><td class="border p-2">{{ $transfer->destination_name }}</td><td class="border p-2">{{ $transfer->shipped_at?->format('d M Y, H:i') ?? '-' }}</td><td class="border p-2 text-right">{{ number_format((float)$transfer->total_qty,2) }}</td><td class="border p-2 text-right">{{ $received ? number_format((float)($transfer->received_qty_sum ?? $transfer->total_qty),2) : '-' }}</td><td class="border p-2">{{ $transfer->received_at?->format('d M Y, H:i') ?? '-' }}<div class="text-xs text-gray-500">{{ $transfer->received_by_name ?? ($transfer->received_by ? 'Actor #'.$transfer->received_by : '') }}</div></td><td class="border p-2 font-semibold" style="color:{{ $received ? '#047857' : '#92400e' }}">{{ $received ? 'Received' : 'Awaiting receipt' }}</td><td class="border p-2 whitespace-nowrap"><a class="inline-block px-3 py-1 rounded text-white font-semibold" style="background:#107980" href="{{ route('store-panel.inventory.stock-receives.show',$transfer) }}">{{ $received ? 'Details' : 'Receive' }}</a> @if($received)<a class="inline-block border px-2 py-1 rounded" target="_blank" href="{{ route('store-panel.inventory.stock-transfers.print',['stockTransfer'=>$transfer,'slip'=>'receipt']) }}">Receipt slip</a>@endif</td>
                </tr>
            @empty<tr><td colspan="10" class="p-8 text-center text-gray-500">No shipments found.</td></tr>@endforelse</tbody>
        </table>
    </div>
    {{ $items->links() }}
</div>
@endsection
