@extends('store-panel::layouts.app')
@section('content')
<div class="p-6 space-y-6">
    <h1 class="text-2xl font-black text-slate-900">Stock Movements</h1>
    <div class="bg-white rounded-2xl shadow p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="warehouse_id" class="border rounded-xl px-3 py-2"><option value="">All warehouses</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(request('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select>
            <input name="movement_type" value="{{ request('movement_type') }}" placeholder="movement type" class="border rounded-xl px-3 py-2">
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="border rounded-xl px-3 py-2">
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="border rounded-xl px-3 py-2">
            <button class="bg-slate-900 text-white rounded-xl px-4 py-2 font-bold">Filter</button>
        </form>
    </div>
    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3">SL</th><th class="p-3">Date</th><th class="p-3 text-left">Warehouse</th><th class="p-3 text-left">Product</th><th class="p-3">Type</th><th class="p-3">Qty</th><th class="p-3">Signed</th><th class="p-3">Source</th></tr></thead>
        <tbody>@forelse($movements as $m)<tr class="border-t"><td class="p-3 text-center font-mono font-bold">{{ $movements->firstItem() + $loop->index }}</td><td class="p-3 text-center">{{ optional($m->date)->format('Y-m-d') }}</td><td class="p-3">{{ $m->warehouse?->name }}</td><td class="p-3 font-bold">{{ $m->product?->name }}</td><td class="p-3 text-center">{{ $m->movement_type }}</td><td class="p-3 text-center">{{ $m->quantity }}</td><td class="p-3 text-center">{{ $m->signed_qty }}</td><td class="p-3 text-center">{{ $m->source }}</td></tr>@empty<tr><td colspan="8" class="p-6 text-center text-slate-500">No movements found.</td></tr>@endforelse</tbody></table>
    </div>
    {{ $movements->links() }}
</div>
@endsection
