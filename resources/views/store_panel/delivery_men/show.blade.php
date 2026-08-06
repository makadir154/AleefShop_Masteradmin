@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-8 bg-gray-50 min-h-screen">
    <div class="max-w-5xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-black text-gray-900">{{ $deliveryMan->full_name }}</h1>
                <p class="text-sm text-gray-500">Delivery man details</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('store-panel.delivery-men.edit', $deliveryMan) }}" class="px-4 py-2 bg-[#006a62] text-white rounded-lg font-bold hover:bg-[#00564f]">Edit</a>
                <a href="{{ route('store-panel.delivery-men.index') }}" class="px-4 py-2 border rounded-lg font-bold hover:bg-gray-50">Back</a>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
            <div class="flex flex-col md:flex-row gap-5">
                <img src="{{ $deliveryMan->image_url }}" class="w-28 h-28 rounded-full object-cover border" alt="">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 flex-1">
                    <div><div class="text-xs text-gray-500 font-bold">Phone</div><div class="font-black">{{ $deliveryMan->phone }}</div></div>
                    <div><div class="text-xs text-gray-500 font-bold">Email</div><div class="font-black">{{ $deliveryMan->email ?: '-' }}</div></div>
                    <div><div class="text-xs text-gray-500 font-bold">Type</div><div class="font-black">{{ str_replace('_', ' ', ucfirst($deliveryMan->type)) }}</div></div>
                    <div><div class="text-xs text-gray-500 font-bold">Application</div><div class="font-black">{{ ucfirst($deliveryMan->application_status) }}</div></div>
                    <div><div class="text-xs text-gray-500 font-bold">Zone / Store</div><div class="font-black">Zone {{ $deliveryMan->zone_id ?: '-' }} / Store {{ $deliveryMan->store_id ?: '-' }}</div></div>
                    <div><div class="text-xs text-gray-500 font-bold">Vehicle</div><div class="font-black">{{ $deliveryMan->vehicle_id ?: '-' }}</div></div>
                    <div><div class="text-xs text-gray-500 font-bold">Identity</div><div class="font-black">{{ $deliveryMan->identity_type ?: '-' }} / {{ $deliveryMan->identity_number ?: '-' }}</div></div>
                    <div><div class="text-xs text-gray-500 font-bold">Orders</div><div class="font-black">Current {{ $deliveryMan->current_orders }} / Assigned {{ $deliveryMan->assigned_order_count }} / Done {{ $deliveryMan->order_count }}</div></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
