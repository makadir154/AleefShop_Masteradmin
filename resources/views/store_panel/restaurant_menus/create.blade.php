@extends('store-panel::layouts.app')

@push('style')
<style>
    .restaurant-menu-editor .rm-title { font-size: 18px !important; }
    .restaurant-menu-editor .rm-subtitle { font-size: 13px !important; }
    .restaurant-menu-editor label,
    .restaurant-menu-editor .rm-help,
    .restaurant-menu-editor li { font-size: 12.5px !important; }
    .restaurant-menu-editor input:not([type="checkbox"]):not([type="radio"]),
    .restaurant-menu-editor select,
    .restaurant-menu-editor textarea {
        font-size: 13px !important;
    }
    .restaurant-menu-editor table,
    .restaurant-menu-editor table th,
    .restaurant-menu-editor table td { font-size: 12px !important; }
</style>
@endpush

@section('content')
<div class="restaurant-menu-editor p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="rm-title font-bold">Create Restaurant Menu</h1>
            <p class="rm-subtitle text-gray-500">Create a prepared menu, variations and ingredient recipe for Restaurant POS.</p>
        </div>
        <a href="{{ route('store-panel.restaurant.menus.index') }}" class="btn-primary">Back to Menus</a>
    </div>

    @if($errors->any())
        <div class="border border-red-300 bg-red-50 text-red-700 rounded-lg p-3">
            <div class="font-bold mb-1">Please fix the following:</div>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('store-panel::restaurant_menus.partials.form', [
        'action' => route('store-panel.restaurant.menus.store'),
        'method' => 'POST',
        'menu' => null,
    ])
</div>
@endsection
