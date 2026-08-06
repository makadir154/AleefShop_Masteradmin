@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto bg-gray-100 p-4 lg:p-5 text-[13px] text-gray-900">
    <style>.c-card{background:#fff;border:1px solid #d7dde5;border-radius:10px;box-shadow:0 8px 22px rgba(15,23,42,.04)}.c-title{font-size:20px;font-weight:800}.c-sub{font-size:12px;font-weight:600;color:#64748b}.c-label{font-size:12px;font-weight:800;color:#334155;margin-bottom:4px;display:block}.c-in,.c-sel{height:34px;border:1px solid #cbd5e1;border-radius:7px;padding:0 9px;background:#fff;width:100%;font-size:13px}.c-btn{height:34px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;padding:0 12px;font-weight:700;display:inline-flex;align-items:center}.c-btn-p{background:#111827;color:#fff;border-color:#111827}</style>
    <div class="mx-auto max-w-[1500px] space-y-4">
        <div class="c-card p-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"><div><div class="c-title">Receive Cargo {{ $cargo->cargo_no }}</div><div class="c-sub">Destination: {{ $cargo->destinationBranch?->name ?? '-' }}</div></div><div class="flex flex-wrap gap-2">@include('store-panel::courier.partials.nav')<a class="c-btn" href="{{ route('store-panel.courier.cargos.show',$cargo) }}">Back</a></div></div>
        <form method="POST" action="{{ route('store-panel.courier.cargos.receive.store',$cargo) }}" class="c-card overflow-hidden">@csrf
            <div class="p-4 border-b max-w-xs"><label class="c-label">Received Date/Time</label><input class="c-in" type="datetime-local" name="received_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></div>
            <div class="overflow-x-auto"><table class="w-full text-left"><thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b"><tr><th class="p-3">Tracking</th><th class="p-3">Receiver</th><th class="p-3">Weight</th><th class="p-3">Condition</th><th class="p-3">Note</th></tr></thead><tbody class="divide-y">
                @foreach($cargo->items as $i=>$item)
                    <tr><td class="p-3 font-mono font-black">{{ $item->tracking_no }}<input type="hidden" name="items[{{ $i }}][id]" value="{{ $item->id }}"></td><td class="p-3"><div class="font-bold">{{ $item->shipment?->receiver_name }}</div><div class="c-sub">{{ $item->shipment?->receiver_phone }}</div></td><td class="p-3 font-mono">{{ number_format((float)($item->shipment?->weight ?? 0),2) }}</td><td class="p-3"><select class="c-sel" name="items[{{ $i }}][received_condition]"><option value="good">Good</option><option value="damaged">Damaged</option><option value="missing">Missing</option></select></td><td class="p-3"><input class="c-in" name="items[{{ $i }}][received_note]" placeholder="optional note"></td></tr>
                @endforeach
            </tbody></table></div>
            <div class="p-4 border-t flex justify-end gap-2"><button class="c-btn c-btn-p">Confirm Cargo Receive</button></div>
        </form>
    </div>
</div>
@endsection
