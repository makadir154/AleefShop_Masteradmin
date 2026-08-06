@extends('store-panel::layouts.app')

@section('content')
    @include('store-panel::courier.shipments.partials.form', [
        'shipment' => $shipment,
        'mode' => 'edit',
        'actionUrl' => route('store-panel.courier.shipments.update', $shipment),
        'method' => 'PUT',
    ])
@endsection
