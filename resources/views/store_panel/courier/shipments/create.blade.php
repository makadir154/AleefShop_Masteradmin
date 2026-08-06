@extends('store-panel::layouts.app')

@section('content')
    @include('store-panel::courier.shipments.partials.form', [
        'shipment' => null,
        'mode' => 'create',
        'actionUrl' => route('store-panel.courier.shipments.store'),
        'method' => 'POST',
    ])
@endsection
