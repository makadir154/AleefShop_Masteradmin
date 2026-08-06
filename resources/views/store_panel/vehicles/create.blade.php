@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-8">
    <div class="mb-5 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-black text-gray-900">Add Vehicle</h1>
            <p class="text-sm text-gray-500">Create vehicle for delivery man assignment.</p>
        </div>
        <a href="{{ route('store-panel.vehicles.index') }}" class="px-4 py-2 rounded-lg border bg-white font-semibold">Back</a>
    </div>

    <form action="{{ route('store-panel.vehicles.store') }}" method="POST" enctype="multipart/form-data">
        @include('store-panel::vehicles._form')
    </form>
</div>
@endsection
