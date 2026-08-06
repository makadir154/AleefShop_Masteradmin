@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto bg-gray-100 p-4 lg:p-5 text-[13px] text-gray-900">
    <style>.c-card{background:#fff;border:1px solid #d7dde5;border-radius:10px;box-shadow:0 8px 22px rgba(15,23,42,.04)}.c-title{font-size:20px;font-weight:800}.c-sub{font-size:12px;font-weight:600;color:#64748b}.c-btn{height:34px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;padding:0 12px;font-weight:700;display:inline-flex;align-items:center}.c-btn-p{background:#111827;color:#fff;border-color:#111827}.badge{display:inline-flex;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:800;border:1px solid #d1d5db;background:#f9fafb}</style>
    <div class="mx-auto max-w-[1500px] space-y-4">
        <div class="c-card p-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div><div class="c-title">Cargo {{ $cargo->cargo_no }}</div><div class="c-sub">{{ $cargo->sourceBranch?->name ?? '-' }} → {{ $cargo->destinationBranch?->name ?? '-' }} • {{ optional($cargo->cargo_date)->format('Y-m-d') }}</div></div>
            <div class="flex flex-wrap gap-2">@include('store-panel::courier.partials.nav')<a class="c-btn" href="{{ route('store-panel.courier.cargos.index') }}">Back</a><a class="c-btn" target="_blank" href="{{ route('store-panel.courier.cargos.print', $cargo) }}">Load Slip</a>@if(in_array($cargo->status,['loaded','in_transit']))<a class="c-btn c-btn-p" href="{{ route('store-panel.courier.cargos.receive', $cargo) }}">Receive Cargo</a>@endif @if($cargo->status==='received')<a class="c-btn" target="_blank" href="{{ route('store-panel.courier.cargos.receive.print', $cargo) }}">Receive Slip</a>@endif</div>
        </div>
        @if(session('success'))<div class="c-card p-3 text-green-700 font-bold">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="c-card p-3 text-red-700 font-bold">{{ session('error') }}</div>@endif
        <div class="grid gap-4 lg:grid-cols-4">
            <div class="c-card p-4"><div class="c-sub">Status</div><div class="mt-1"><span class="badge">{{ ucwords(str_replace('_',' ', $cargo->status)) }}</span></div></div>
            <div class="c-card p-4"><div class="c-sub">Vehicle</div><div class="font-black">{{ $cargo->vehicle_no ?: '-' }}</div></div>
            <div class="c-card p-4"><div class="c-sub">Driver</div><div class="font-black">{{ $cargo->driver_name ?: '-' }}</div><div class="c-sub">{{ $cargo->driver_phone ?: '' }}</div></div>
            <div class="c-card p-4"><div class="c-sub">Total Shipments</div><div class="font-black text-xl">{{ $cargo->items->count() }}</div></div>
        </div>
        <div class="c-card overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b"><tr><th class="p-3">Tracking</th><th class="p-3">Receiver</th><th class="p-3">Service</th><th class="p-3 text-right">Weight</th><th class="p-3">Shipment Status</th><th class="p-3">Receive Condition</th></tr></thead>
                <tbody class="divide-y">
                @foreach($cargo->items as $item)
                    <tr class="hover:bg-gray-50"><td class="p-3 font-mono font-black">{{ $item->tracking_no }}</td><td class="p-3"><div class="font-bold">{{ $item->shipment?->receiver_name }}</div><div class="c-sub">{{ $item->shipment?->receiver_phone }}</div></td><td class="p-3">{{ $item->shipment?->service?->name ?? '-' }}</td><td class="p-3 text-right font-mono">{{ number_format((float)($item->shipment?->weight ?? 0),2) }}</td><td class="p-3"><span class="badge">{{ ucwords(str_replace('_',' ', $item->shipment?->status ?? '-')) }}</span></td><td class="p-3"><span class="badge">{{ ucfirst($item->received_condition) }}</span><div class="c-sub">{{ $item->received_note }}</div></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
