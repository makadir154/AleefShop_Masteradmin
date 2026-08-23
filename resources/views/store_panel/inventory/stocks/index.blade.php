@extends('store-panel::layouts.app')
@section('content')
<div class="p-6 space-y-6">
    <h1 class="text-2xl font-black text-slate-900">Warehouse Stocks</h1>
    @include('store-panel::inventory._flash')
    <div class="bg-white rounded-2xl shadow p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="warehouse_id" class="border rounded-xl px-3 py-2">
                <option value="">All warehouses</option>
                @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(request('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>@endforeach
            </select>
            <label class="flex items-center gap-2"><input type="checkbox" name="low_stock" value="1" @checked(request('low_stock'))> Low stock only</label>
            <button class="bg-slate-900 text-white rounded-xl px-4 py-2 font-bold">Filter</button>
        </form>
    </div>
    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3">SL</th><th class="p-3 text-left">Warehouse</th><th class="p-3 text-left">Product</th><th class="p-3">Variant</th><th class="p-3">Qty</th><th class="p-3">Reserved</th><th class="p-3">Available</th><th class="p-3">Avg Cost</th></tr></thead>
        <tbody>@forelse($stocks as $row)<tr class="border-t"><td class="p-3 text-center font-mono font-bold">{{ $stocks->firstItem() + $loop->index }}</td><td class="p-3">{{ $row->warehouse?->name }}</td><td class="p-3 font-bold">{{ $row->product?->name }}</td><td class="p-3 text-center">{{ $row->variant?->name ?? '-' }}</td><td class="p-3 text-center">{{ $row->qty }}</td><td class="p-3 text-center">{{ $row->reserved_qty }}</td><td class="p-3 text-center">{{ $row->available_qty }}</td><td class="p-3 text-center">{{ $row->avg_cost }}</td></tr>@empty<tr><td colspan="8" class="p-6 text-center text-slate-500">No stock found.</td></tr>@endforelse</tbody></table>
    </div>
    {{ $stocks->links() }}
</div>
@endsection
