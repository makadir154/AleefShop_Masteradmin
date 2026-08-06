@extends('store-panel::layouts.app')
@push('styles')
    <style>
        .c-card {
            background: #fff;
            border: 1px solid #d7dde5;
            border-radius: 10px;
            box-shadow: 0 8px 22px rgba(15, 23, 42, .04)
        }

        .c-title {
            font-size: 20px;
            font-weight: 800
        }

        .c-sub {
            font-size: 12px;
            font-weight: 600;
            color: #64748b
        }

        .c-label {
            font-size: 12px;
            font-weight: 800;
            color: #334155;
            margin-bottom: 4px;
            display: block
        }

        .c-in,
        .c-text {
            height: 34px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 0 9px;
            background: #fff;
            width: 100%;
            font-size: 13px
        }

        .c-text {
            height: 68px;
            padding: 8px
        }

        .c-btn {
            height: 34px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            padding: 0 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center
        }

        .c-btn-p {
            background: #111827;
            color: #fff;
            border-color: #111827
        }
    </style>
@endpush
@section('content')
    <div class="flex-1 overflow-auto bg-gray-100 p-4 lg:p-5 text-[13px] text-gray-900">
   
        <div class="mx-auto max-w-[1000px] space-y-4">
            <div class="c-card p-4 flex justify-between gap-3">
                <div>
                    <div class="c-title">Customer Received Shipment</div>
                    <div class="c-sub">Tracking: {{ $shipment->tracking_no }}</div>
                </div>
                <div class="flex gap-2">@include('store-panel::courier.partials.nav')<a class="c-btn"
                        href="{{ route('store-panel.courier.delivery.index') }}">Back</a></div>
            </div>
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="c-card p-4">
                    <div class="font-black mb-2">Shipment</div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <div class="c-sub">Receiver</div>
                            <div class="font-bold">{{ $shipment->receiver_name }}</div>
                            <div class="c-sub">{{ $shipment->receiver_phone }}</div>
                        </div>
                        <div>
                            <div class="c-sub">Destination</div>
                            <div class="font-bold">{{ $shipment->destinationBranch?->name ?? '-' }}</div>
                        </div>
                        <div class="col-span-2">
                            <div class="c-sub">Address</div>
                            <div>{{ $shipment->receiver_address }}</div>
                        </div>
                        <div>
                            <div class="c-sub">Due</div>
                            <div class="font-mono font-black">{{ number_format((float) $shipment->due_amount, 2) }}</div>
                        </div>
                        <div>
                            <div class="c-sub">Status</div>
                            <div class="font-bold">{{ ucwords(str_replace('_', ' ', $shipment->status)) }}</div>
                        </div>
                    </div>
                </div>
                <form method="POST" action="{{ route('store-panel.courier.delivery.complete', $shipment) }}"
                    class="c-card p-4 space-y-3">@csrf<div class="font-black">Proof of Delivery</div>
                    <div><label class="c-label">Received By *</label><input class="c-in" name="customer_received_by"
                            value="{{ old('customer_received_by', $shipment->receiver_name) }}" required></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="c-label">Receiver Phone</label><input class="c-in"
                                name="customer_received_phone"
                                value="{{ old('customer_received_phone', $shipment->receiver_phone) }}"></div>
                        <div><label class="c-label">Relation</label><input class="c-in" name="customer_receive_relation"
                                placeholder="Self / Family / Office"></div>
                    </div>
                    <div><label class="c-label">Delivered Date/Time *</label><input class="c-in" type="datetime-local"
                            name="delivered_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></div>
                    <div><label class="c-label">Note</label>
                        <textarea class="c-text" name="customer_receive_note" placeholder="Optional delivery note"></textarea>
                    </div><button class="c-btn c-btn-p w-full justify-center">Complete Delivery & Print Receipt</button>
                </form>
            </div>
        </div>
    </div>
@endsection
ই
