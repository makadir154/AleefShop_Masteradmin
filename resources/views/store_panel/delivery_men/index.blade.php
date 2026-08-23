@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-8 bg-gray-50 min-h-screen">
    <div class="max-w-7xl mx-auto space-y-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-gray-900">Delivery Men</h1>
                <p class="text-sm text-gray-500">Manage delivery riders, status, zone, store and application approval.</p>
            </div>
            <a href="{{ route('store-panel.delivery-men.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-[#107980] text-white font-bold rounded-lg hover:bg-[#0d665d]">+ Add Delivery Man</a>
        </div>

        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg font-semibold">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg font-semibold">{{ session('error') }}</div>
        @endif

        <form method="GET" class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                <input type="text" name="q" value="{{ $q ?? '' }}" class="border border-gray-300 rounded-lg px-3 py-2" placeholder="Search name, phone, email">
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Status</option>
                    <option value="1" @selected(($status ?? '') === '1')>Enabled</option>
                    <option value="0" @selected(($status ?? '') === '0')>Disabled</option>
                </select>
                <select name="application_status" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Applications</option>
                    <option value="approved" @selected(($applicationStatus ?? '') === 'approved')>Approved</option>
                    <option value="pending" @selected(($applicationStatus ?? '') === 'pending')>Pending</option>
                    <option value="denied" @selected(($applicationStatus ?? '') === 'denied')>Denied</option>
                </select>
                <select name="type" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Types</option>
                    <option value="zone_wise" @selected(($type ?? '') === 'zone_wise')>Zone Wise</option>
                    <option value="restaurant_wise" @selected(($type ?? '') === 'restaurant_wise')>Restaurant Wise</option>
                </select>
                <button class="bg-gray-900 text-white font-bold rounded-lg px-4 py-2">Filter</button>
            </div>
        </form>

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">SL</th>
                            <th class="px-4 py-3 text-left">Delivery Man</th>
                            <th class="px-4 py-3 text-left">Contact</th>
                            <th class="px-4 py-3 text-left">Type</th>
                            <th class="px-4 py-3 text-left">Orders</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($deliveryMen as $man)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-mono font-bold">{{ $deliveryMen->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $man->image_url }}" class="w-10 h-10 rounded-full object-cover border" alt="">
                                        <div>
                                            <div class="font-black text-gray-900">{{ $man->full_name }}</div>
                                            <div class="text-xs text-gray-500">ID: {{ $man->id }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold">{{ $man->phone }}</div>
                                    <div class="text-xs text-gray-500">{{ $man->email ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-50 text-blue-700 font-bold">{{ str_replace('_', ' ', ucfirst($man->type)) }}</span>
                                    <div class="text-xs text-gray-500 mt-1">{{ ucfirst($man->application_status) }}</div>
                                </td>
                             
                                <td class="px-4 py-3">
                                    <div>Current: <b>{{ $man->current_orders }}</b></div>
                                    <div class="text-xs text-gray-500">Assigned: {{ $man->assigned_order_count }} / Done: {{ $man->order_count }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="space-y-1">
                                        <span class="inline-flex px-2 py-1 text-xs rounded-full font-bold {{ $man->status ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">{{ $man->status ? 'Enabled' : 'Disabled' }}</span>
                                        <span class="inline-flex px-2 py-1 text-xs rounded-full font-bold {{ $man->active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $man->active ? 'Active' : 'Inactive' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex gap-2">
                                        <a href="{{ route('store-panel.delivery-men.show', $man) }}" class="px-3 py-1.5 border rounded-lg font-bold hover:bg-gray-50">View</a>
                                        <a href="{{ route('store-panel.delivery-men.edit', $man) }}" class="px-3 py-1.5 border rounded-lg font-bold hover:bg-gray-50">Edit</a>
                                        <form method="POST" action="{{ route('store-panel.delivery-men.toggle-status', $man) }}">@csrf<button class="px-3 py-1.5 border rounded-lg font-bold hover:bg-gray-50" type="submit">{{ $man->status ? 'Disable' : 'Enable' }}</button></form>
                                        <form method="POST" action="{{ route('store-panel.delivery-men.destroy', $man) }}" onsubmit="return confirm('Delete this delivery man?')">@csrf @method('DELETE')<button class="px-3 py-1.5 border border-red-200 text-red-600 rounded-lg font-bold hover:bg-red-50" type="submit">Delete</button></form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">No delivery man found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t">{{ $deliveryMen->links() }}</div>
        </div>
    </div>
</div>
@endsection
