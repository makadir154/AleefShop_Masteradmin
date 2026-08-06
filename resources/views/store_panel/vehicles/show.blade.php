@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-8">
    <div class="mb-5 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-gray-900">{{ $vehicle->display_name }}</h1>
            <p class="text-sm text-gray-500">Vehicle details and delivery man assignment.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('store-panel.vehicles.index') }}" class="px-4 py-2 rounded-lg border bg-white font-semibold">Back</a>
            <a href="{{ route('store-panel.vehicles.edit', $vehicle) }}" class="px-4 py-2 rounded-lg bg-[#006a62] text-white font-bold">Edit</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            @if($vehicle->image)
                <img src="{{ asset('storage/'.$vehicle->image) }}" class="w-full h-56 object-cover rounded-xl border" alt="Vehicle">
            @else
                <div class="w-full h-56 rounded-xl border bg-gray-50 flex items-center justify-center text-6xl">🚚</div>
            @endif

            <div class="mt-4">
                @if($vehicle->is_active)
                    <span class="px-3 py-1 rounded-full bg-green-100 text-green-700 text-xs font-bold">Active</span>
                @else
                    <span class="px-3 py-1 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">Inactive</span>
                @endif
            </div>
        </div>

        <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <h3 class="font-black text-gray-900 mb-4">Vehicle Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><div class="text-gray-500">Name</div><div class="font-bold">{{ $vehicle->name }}</div></div>
                <div><div class="text-gray-500">Code</div><div class="font-bold">{{ $vehicle->code ?: '-' }}</div></div>
                <div><div class="text-gray-500">Type</div><div class="font-bold capitalize">{{ $vehicle->type }}</div></div>
                <div><div class="text-gray-500">Ownership</div><div class="font-bold capitalize">{{ $vehicle->ownership_type }}</div></div>
                <div><div class="text-gray-500">Brand / Model</div><div class="font-bold">{{ trim($vehicle->brand.' '.$vehicle->model) ?: '-' }}</div></div>
                <div><div class="text-gray-500">Color</div><div class="font-bold">{{ $vehicle->color ?: '-' }}</div></div>
                <div><div class="text-gray-500">Registration No</div><div class="font-bold">{{ $vehicle->registration_no ?: '-' }}</div></div>
                <div><div class="text-gray-500">License Plate</div><div class="font-bold">{{ $vehicle->license_plate ?: '-' }}</div></div>
                <div><div class="text-gray-500">Fuel Type</div><div class="font-bold capitalize">{{ $vehicle->fuel_type }}</div></div>
                <div><div class="text-gray-500">Capacity</div><div class="font-bold">{{ number_format((float) $vehicle->capacity_kg, 2) }} kg</div></div>
                <div><div class="text-gray-500">Max Orders</div><div class="font-bold">{{ $vehicle->max_orders }}</div></div>
                <div><div class="text-gray-500">Document</div><div class="font-bold">@if($vehicle->document_path)<a href="{{ asset('storage/'.$vehicle->document_path) }}" target="_blank" class="text-blue-600">View Document</a>@else - @endif</div></div>
            </div>

            @if($vehicle->note)
                <div class="mt-4 border-t pt-4">
                    <div class="text-gray-500 text-sm">Note</div>
                    <div class="font-semibold">{{ $vehicle->note }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mt-4">
        <h3 class="font-black text-gray-900 mb-4">Expiry Dates</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
            <div><div class="text-gray-500">Purchase</div><div class="font-bold">{{ optional($vehicle->purchase_date)->format('d M Y') ?: '-' }}</div></div>
            <div><div class="text-gray-500">Insurance</div><div class="font-bold">{{ optional($vehicle->insurance_expire_date)->format('d M Y') ?: '-' }}</div></div>
            <div><div class="text-gray-500">Fitness</div><div class="font-bold">{{ optional($vehicle->fitness_expire_date)->format('d M Y') ?: '-' }}</div></div>
            <div><div class="text-gray-500">Tax Token</div><div class="font-bold">{{ optional($vehicle->tax_token_expire_date)->format('d M Y') ?: '-' }}</div></div>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mt-4">
        <h3 class="font-black text-gray-900 mb-4">Assigned Delivery Men</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="text-left px-3 py-2">Name</th>
                        <th class="text-left px-3 py-2">Phone</th>
                        <th class="text-left px-3 py-2">Type</th>
                        <th class="text-left px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($vehicle->deliveryMen as $man)
                        <tr>
                            <td class="px-3 py-2 font-bold">{{ trim(($man->f_name ?? '').' '.($man->l_name ?? '')) ?: 'Delivery Man #'.$man->id }}</td>
                            <td class="px-3 py-2">{{ $man->phone }}</td>
                            <td class="px-3 py-2">{{ $man->type }}</td>
                            <td class="px-3 py-2">{{ $man->status ? 'Active' : 'Inactive' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">No delivery man assigned.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
