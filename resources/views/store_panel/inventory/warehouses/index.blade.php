@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page">
    <div class="sp-page-head flex items-center justify-between gap-2"><div><h1 class="font-black">Warehouses</h1><p class="text-gray-500">Store stock locations and branches.</p></div><a href="{{ route('store-panel.inventory.warehouses.create') }}" class="sp-btn">+ New Warehouse</a></div>
    @include('store-panel::inventory._flash')
    <form method="GET" class="sp-filter-bar mb-2"><input name="q" value="{{ $q ?? '' }}" class="sp-input max-w-[320px]" placeholder="Search warehouse, code, phone"><button class="sp-btn">Search</button><a href="{{ route('store-panel.inventory.warehouses.index') }}" class="sp-btn sp-btn-secondary">Reset</a></form>
    <div class="sp-table-card overflow-x-auto"><table class="w-full"><thead><tr><th>SL</th><th>Name</th><th>Code</th><th>Type</th><th>Stocks</th><th>Status</th><th>Default</th><th>Action</th></tr></thead><tbody>
    @forelse($warehouses as $warehouse)<tr><td>{{ ($warehouses->currentPage()-1)*$warehouses->perPage()+$loop->iteration }}</td><td><b>{{ $warehouse->name }}</b><div class="text-gray-500">{{ $warehouse->location ?? $warehouse->address }}</div></td><td>{{ $warehouse->code }}</td><td>{{ strtoupper($warehouse->type) }}</td><td>{{ $warehouse->stocks_count }}</td><td>{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</td><td>{{ $warehouse->is_default ? 'Yes' : 'No' }}</td><td><div class="flex gap-1"><a href="{{ route('store-panel.inventory.warehouses.show',$warehouse) }}" class="sp-btn sp-btn-secondary">View</a><a href="{{ route('store-panel.inventory.warehouses.edit',$warehouse) }}" class="sp-btn">Edit</a><form method="POST" action="{{ route('store-panel.inventory.warehouses.destroy',$warehouse) }}" onsubmit="return confirm('Delete warehouse?')">@csrf @method('DELETE')<button class="sp-btn sp-btn-danger">Delete</button></form></div></td></tr>
    @empty<tr><td colspan="8" class="text-center text-gray-500">No warehouse found.</td></tr>@endforelse
    </tbody></table></div><div class="mt-2">{{ $warehouses->links() }}</div>
</div>
@endsection
