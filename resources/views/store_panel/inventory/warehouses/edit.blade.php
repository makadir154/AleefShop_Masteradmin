@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page max-w-[1100px] mx-auto"><div class="sp-page-head"><h1 class="font-black">Edit Warehouse</h1><p class="text-gray-500">{{ $warehouse->name }} · {{ $warehouse->code }}</p></div>@if($errors->any())<div class="border bg-red-50 p-2 text-red-700 mb-2">{{ $errors->first() }}</div>@endif<div class="sp-form-panel"><form method="POST" action="{{ route('store-panel.inventory.warehouses.update',$warehouse) }}">@include('store-panel::inventory.warehouses._form')</form></div></div>
@endsection
