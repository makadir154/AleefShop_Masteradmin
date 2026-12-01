@extends('store-panel::layouts.app')

@section('content')
<div class="p-6 space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Stock Transfer {{ $stockTransfer->transfer_no }}</h1>
            <p class="text-slate-500">{{ $stockTransfer->transfer_type === 'warehouse_to_store' ? 'Warehouse to Store' : 'Warehouse to Warehouse' }} • {{ ucfirst($stockTransfer->status) }}</p>
        </div>
        <div class="flex gap-2">
            <a target="_blank" href="{{ route('store-panel.inventory.stock-transfers.print', $stockTransfer) }}" class="bg-slate-900 text-white font-bold rounded-xl px-4 py-2">Transfer Slip</a>
            @if(in_array($stockTransfer->status,['shipped','received'],true))
                <a class="border rounded px-3 py-2 bg-white" target="_blank" href="{{ route('store-panel.inventory.stock-transfers.print',['stockTransfer'=>$stockTransfer,'slip'=>'shipment']) }}">Shipment Slip</a>
                <a class="rounded px-3 py-2 text-white" style="background:#107980" href="{{ route('store-panel.inventory.stock-receives.show',$stockTransfer) }}">{{ $stockTransfer->status==='shipped' ? 'Receive' : 'Receipt Details' }}</a>
            @endif
            @if(in_array($stockTransfer->status, ['pending','approved'], true))
                <a target="_blank" href="{{ route('store-panel.inventory.stock-transfers.edit', $stockTransfer) }}" class="bg-white border border-slate-200 text-slate-700 font-bold rounded-xl px-4 py-2">Edit</a>
            @endif
        </div>
    </div>

    @include('store-panel::inventory._flash')

    <div class="grid md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl shadow p-5">
            <div class="text-xs uppercase font-bold text-slate-500">From</div>
            <div class="font-black text-lg mt-1">{{ $stockTransfer->fromWarehouse?->name ?? '-' }}</div>
            <div class="text-sm text-slate-500">{{ ucfirst($stockTransfer->fromWarehouse?->type ?? 'warehouse') }}</div>
        </div>
        <div class="bg-white rounded-2xl shadow p-5">
            <div class="text-xs uppercase font-bold text-slate-500">To</div>
            <div class="font-black text-lg mt-1">
                @if ($stockTransfer->to_location_type === 'store')
                    {{ $stockTransfer->toStore?->name ?? $stockTransfer->toWarehouse?->name ?? '-' }}
                @else
                    {{ $stockTransfer->toWarehouse?->name ?? '-' }}
                @endif
            </div>
            <div class="text-sm text-slate-500">{{ $stockTransfer->to_location_type === 'store' ? 'Store destination' : ucfirst($stockTransfer->toWarehouse?->type ?? 'warehouse') }}</div>
        </div>
        <div class="bg-white rounded-2xl shadow p-5">
            <div class="text-xs uppercase font-bold text-slate-500">Summary</div>
            <div class="font-black text-lg mt-1">Qty {{ number_format((float) $stockTransfer->items->sum('qty'), 3) }}</div>
            <div class="text-sm text-slate-500">Amount {{ number_format((float) $stockTransfer->items->sum('line_total'), 2) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-100">
                <tr>
                    <th class="p-3 text-left">Product</th>
                    <th class="p-3 text-left">Unit</th>
                    <th class="p-3 text-right">Qty</th>
                    <th class="p-3 text-right">Cost</th>
                    <th class="p-3 text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stockTransfer->items as $item)
                    <tr class="border-t">
                        <td class="p-3">
                            <div class="font-bold">{{ $item->product?->name ?? '-' }}</div>
                            <div class="text-xs text-slate-500 font-mono">{{ $item->product?->sku ?: '-' }}{{ $item->product?->barcode ? ' • '.$item->product?->barcode : '' }}</div>
                        </td>
                        <td class="p-3">{{ $item->unit?->unit ?? $item->product?->unit?->unit ?? '-' }}</td>
                        <td class="p-3 text-right font-mono font-bold">{{ number_format((float) $item->qty, 3) }}</td>
                        <td class="p-3 text-right font-mono font-bold">{{ number_format((float) $item->cost, 2) }}</td>
                        <td class="p-3 text-right font-mono font-bold">{{ number_format((float) ($item->line_total ?: (float) $item->qty * (float) $item->cost), 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">No items found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($stockTransfer->note)
        <div class="bg-white rounded-2xl shadow p-5">
            <div class="font-black mb-1">Note</div>
            <div class="text-slate-600">{{ $stockTransfer->note }}</div>
        </div>
    @endif
</div>
@endsection
