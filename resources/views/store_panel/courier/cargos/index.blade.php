@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto bg-gray-100 p-4 lg:p-5 text-[13px] text-gray-900">
    <style>
        .c-card{background:#fff;border:1px solid #d7dde5;border-radius:10px;box-shadow:0 8px 22px rgba(15,23,42,.04)}
        .c-title{font-size:20px;font-weight:800;letter-spacing:-.02em}.c-sub{font-size:12px;font-weight:600;color:#64748b}
        .c-in,.c-sel{height:34px;border:1px solid #cbd5e1;border-radius:7px;padding:0 9px;background:#fff;width:100%;font-size:13px}.c-btn{height:34px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;padding:0 12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center}.c-btn-p{background:#111827;color:#fff;border-color:#111827}.badge{display:inline-flex;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:800;border:1px solid #d1d5db;background:#f9fafb}
    </style>
    <div class="mx-auto max-w-[1500px] space-y-4">
        <div class="c-card p-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="c-title">Cargo Load & Receive</div>
                <div class="c-sub">Load booked shipments into cargo, receive at destination branch, and print cargo slips.</div>
            </div>
            <div class="flex flex-wrap gap-2">
                @include('store-panel::courier.partials.nav')
                <a href="{{ route('store-panel.courier.cargos.create') }}" class="c-btn c-btn-p">+ Load Cargo</a>
            </div>
        </div>

        @if(session('success'))<div class="c-card p-3 text-green-700 font-bold">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="c-card p-3 text-red-700 font-bold">{{ session('error') }}</div>@endif

        <form method="GET" class="c-card p-4 grid gap-2 lg:grid-cols-5">
            <input name="q" value="{{ request('q') }}" class="c-in lg:col-span-2" placeholder="Search cargo no, driver, vehicle...">
            <select name="status" class="c-sel"><option value="">All Status</option>@foreach($statuses as $st)<option value="{{ $st }}" @selected(request('status')===$st)>{{ ucwords(str_replace('_',' ', $st)) }}</option>@endforeach</select>
            <select name="branch_id" class="c-sel"><option value="">All Branch</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(request('branch_id')==$b->id)>{{ $b->name }}</option>@endforeach</select>
            <button class="c-btn">Filter</button>
        </form>

        <div class="c-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b">
                        <tr>
                            <th class="p-3">SL</th><th class="p-3">Cargo No</th><th class="p-3">Route</th><th class="p-3">Vehicle / Driver</th><th class="p-3 text-center">Shipments</th><th class="p-3">Status</th><th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                    @forelse($items as $cargo)
                        <tr class="hover:bg-gray-50">
                            <td class="p-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
                            <td class="p-3"><div class="font-mono font-black">{{ $cargo->cargo_no }}</div><div class="c-sub">{{ optional($cargo->cargo_date)->format('Y-m-d') }}</div></td>
                            <td class="p-3"><div class="font-bold">{{ $cargo->sourceBranch?->name ?? '-' }}</div><div class="c-sub">to {{ $cargo->destinationBranch?->name ?? '-' }}</div></td>
                            <td class="p-3"><div class="font-bold">{{ $cargo->vehicle_no ?: '-' }}</div><div class="c-sub">{{ $cargo->driver_name ?: '-' }} {{ $cargo->driver_phone ? ' / '.$cargo->driver_phone : '' }}</div></td>
                            <td class="p-3 text-center font-mono font-bold">{{ $cargo->items_count }}</td>
                            <td class="p-3"><span class="badge">{{ ucwords(str_replace('_',' ', $cargo->status)) }}</span></td>
                            <td class="p-3 text-right"><div class="flex justify-end gap-1 flex-wrap">
                                <a class="c-btn" href="{{ route('store-panel.courier.cargos.show', $cargo) }}">Open</a>
                                <a class="c-btn" target="_blank" href="{{ route('store-panel.courier.cargos.print', $cargo) }}">Load Slip</a>
                                @if(in_array($cargo->status, ['loaded','in_transit']))<a class="c-btn" href="{{ route('store-panel.courier.cargos.receive', $cargo) }}">Receive</a>@endif
                                @if($cargo->status === 'received')<a class="c-btn" target="_blank" href="{{ route('store-panel.courier.cargos.receive.print', $cargo) }}">Receive Slip</a>@endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-8 text-center text-gray-500 font-bold">No cargo records found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-t">{{ $items->links() }}</div>
        </div>
    </div>
</div>
@endsection
