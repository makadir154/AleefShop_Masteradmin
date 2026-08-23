@extends('store-panel::layouts.app')
@section('content')
<div class="p-6 space-y-6">
    <div class="flex justify-between items-center"><h1 class="text-2xl font-black text-slate-900">Inventory Alerts</h1><form method="POST" action="{{ route('store-panel.inventory.alerts.scan-expiry') }}">@csrf<button class="bg-slate-900 text-white px-4 py-2 rounded-xl font-bold">Scan Expiry</button></form></div>
    @include('store-panel::inventory._flash')
    <div class="bg-white rounded-2xl shadow overflow-hidden"><table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3">SL</th><th class="p-3">Type</th><th class="p-3 text-left">Warehouse</th><th class="p-3 text-left">Product</th><th class="p-3">Current</th><th class="p-3">Threshold</th><th class="p-3">Resolved</th><th class="p-3">Action</th></tr></thead>
    <tbody>@forelse($alerts as $alert)<tr class="border-t"><td class="p-3 text-center font-mono font-bold">{{ $alerts->firstItem() + $loop->index }}</td><td class="p-3 text-center font-bold">{{ $alert->type }}</td><td class="p-3">{{ $alert->warehouse?->name }}</td><td class="p-3 font-bold">{{ $alert->product?->name }}</td><td class="p-3 text-center">{{ $alert->current_qty }}</td><td class="p-3 text-center">{{ $alert->threshold_qty }}</td><td class="p-3 text-center">{{ $alert->is_resolved ? 'Yes' : 'No' }}</td><td class="p-3 text-center">@if(!$alert->is_resolved)<form method="POST" action="{{ route('store-panel.inventory.alerts.resolve', $alert) }}">@csrf<button class="text-emerald-600 font-bold">Resolve</button></form>@endif</td></tr>@empty<tr><td colspan="8" class="p-6 text-center text-slate-500">No alerts.</td></tr>@endforelse</tbody></table></div>
    {{ $alerts->links() }}
</div>
@endsection
