@extends('store-panel::layouts.app')
@section('content')
<div class="p-6 space-y-6">
    <a href="{{ route('store-panel.inventory.warehouses.index') }}" class="text-emerald-600 font-bold">← Back</a>
    <div class="bg-white rounded-2xl shadow p-6"><h1 class="text-2xl font-black">{{ $warehouse->name }}</h1><p class="text-slate-500">{{ $warehouse->address }}</p></div>
    <div class="bg-white rounded-2xl shadow overflow-hidden"><table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3 text-left">Product</th><th class="p-3">Variant</th><th class="p-3">Qty</th><th class="p-3">Available</th></tr></thead><tbody>@foreach($warehouse->stocks as $stock)<tr class="border-t"><td class="p-3">{{ $stock->product?->name }}</td><td class="p-3 text-center">{{ $stock->variant?->name ?? '-' }}</td><td class="p-3 text-center">{{ $stock->qty }}</td><td class="p-3 text-center">{{ $stock->available_qty }}</td></tr>@endforeach</tbody></table></div>
</div>
@endsection
