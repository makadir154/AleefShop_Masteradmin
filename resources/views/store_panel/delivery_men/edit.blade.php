@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-8 bg-gray-50 min-h-screen">
    <div class="max-w-4xl mx-auto">
        <div class="mb-5">
            <h1 class="text-2xl font-black text-gray-900">Edit Delivery Man</h1>
            <p class="text-sm text-gray-500">{{ $deliveryMan->full_name }}</p>
        </div>

        <form method="POST" action="{{ route('store-panel.delivery-men.update', $deliveryMan) }}" enctype="multipart/form-data" class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
            @method('PUT')
            @include('store-panel::delivery_men._form')
        </form>
    </div>
</div>
@endsection
