@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-8">
    <div class="mb-5 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-gray-900">Vehicles</h1>
            <p class="text-sm text-gray-500">Manage delivery vehicles and assign them to delivery men.</p>
        </div>
        <a href="{{ route('store-panel.vehicles.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-[#107980] text-white font-bold">+ Add Vehicle</a>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-700 font-semibold">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700 font-semibold">{{ session('error') }}</div>
    @endif

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-4">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" class="border border-gray-300 rounded-lg px-3 py-2" placeholder="Search name, reg no, plate...">

            <select name="type" class="border border-gray-300 rounded-lg px-3 py-2">
                <option value="">All Types</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2">
                <option value="">All Status</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>

            <div class="flex gap-2">
                <button class="px-4 py-2 rounded-lg bg-gray-900 text-white font-bold">Filter</button>
                <a href="{{ route('store-panel.vehicles.index') }}" class="px-4 py-2 rounded-lg border bg-white font-semibold">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="text-left px-4 py-3">SL</th>
                        <th class="text-left px-4 py-3">Vehicle</th>
                        <th class="text-left px-4 py-3">Type</th>
                        <th class="text-left px-4 py-3">Reg / Plate</th>
                        <th class="text-left px-4 py-3">Capacity</th>
                        <th class="text-left px-4 py-3">Assigned</th>
                        <th class="text-left px-4 py-3">Status</th>
                        <th class="text-right px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($vehicles as $vehicle)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-mono font-bold">{{ $vehicles->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($vehicle->image)
                                        <img src="{{ asset('storage/'.$vehicle->image) }}" class="h-11 w-11 rounded-lg object-cover border" alt="Vehicle">
                                    @else
                                        <div class="h-11 w-11 rounded-lg border bg-gray-50 flex items-center justify-center text-gray-400">🚚</div>
                                    @endif
                                    <div>
                                        <div class="font-black text-gray-900">{{ $vehicle->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $vehicle->brand }} {{ $vehicle->model }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ str_replace('_', ' ', $vehicle->type) }}</td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs">Reg: {{ $vehicle->registration_no ?: '-' }}</div>
                                <div class="font-mono text-xs text-gray-500">Plate: {{ $vehicle->license_plate ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                {{ number_format((float) $vehicle->capacity_kg, 2) }} kg
                                <div class="text-xs text-gray-500">Max orders: {{ $vehicle->max_orders }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $vehicle->delivery_men_count ?? 0 }} delivery man</td>
                            <td class="px-4 py-3">
                                @if($vehicle->is_active)
                                    <span class="px-2 py-1 rounded-full bg-green-100 text-green-700 text-xs font-bold">Active</span>
                                @else
                                    <span class="px-2 py-1 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('store-panel.vehicles.show', $vehicle) }}" class="px-3 py-1.5 rounded-lg border bg-white font-semibold">View</a>
                                <a href="{{ route('store-panel.vehicles.edit', $vehicle) }}" class="px-3 py-1.5 rounded-lg border bg-white font-semibold">Edit</a>
                                <form action="{{ route('store-panel.vehicles.destroy', $vehicle) }}" method="POST" class="inline" onsubmit="return confirm('Delete this vehicle?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-red-600 font-semibold">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-gray-500">No vehicle found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t">
            {{ $vehicles->links() }}
        </div>
    </div>
</div>
@endsection
