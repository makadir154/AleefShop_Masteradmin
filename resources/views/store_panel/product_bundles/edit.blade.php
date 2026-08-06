@extends('store-panel::layouts.app')

@section('content')
    @include('store-panel::product_bundles.partials.form', [
        'mode' => 'edit',
        'bundle' => $bundle,
        'categories' => $categories,
        'submitUrl' => route('store-panel.product-bundles.update', $bundle),
        'method' => 'PUT',
    ])
@endsection
