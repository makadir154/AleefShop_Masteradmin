@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-8">
    <div class="mb-5 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-black text-gray-900">Edit Vehicle</h1>
            <p class="text-sm text-gray-500">Update {{ $vehicle->display_name }}.</p>
        </div>
        <a href="{{ route('store-panel.vehicles.show', $vehicle) }}" class="px-4 py-2 rounded-lg border bg-white font-semibold">View</a>
    </div>

    <form action="{{ route('store-panel.vehicles.update', $vehicle) }}" method="POST" enctype="multipart/form-data">
        @method('PUT')
        @include('store-panel::vehicles._form')
    </form>
</div>
@endsection
