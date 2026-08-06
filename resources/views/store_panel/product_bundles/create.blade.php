@extends('store-panel::layouts.app')

@section('content')
    @include('store-panel::product_bundles.partials.form', [
        'mode' => 'create',
        'bundle' => null,
        'categories' => $categories,
        'submitUrl' => route('store-panel.product-bundles.store'),
        'method' => 'POST',
    ])
@endsection
