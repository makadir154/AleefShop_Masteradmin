@extends('store-panel::layouts.app')

@section('content')
<div class="p-4 lg:p-6 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold">Delivery Orders</h1>
            <p class="text-sm text-gray-500">Manage POS Home Delivery and Online / E-commerce Delivery from one queue.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('store-panel.pos.index') }}" class="px-4 py-2 rounded-lg border bg-white font-semibold">Open POS</a>
            <a href="{{ route('store-panel.delivery-men.index') }}" class="px-4 py-2 rounded-lg bg-[#107980] text-white font-semibold">Delivery Men</a>
        </div>
    </div>

    @if(session('success'))
        <div class="border border-emerald-200 bg-emerald-50 text-emerald-700 rounded-lg px-4 py-3">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border rounded-xl p-4"><div class="text-xs uppercase text-gray-500 font-bold">Pending / Ready</div><div class="text-2xl font-extrabold">{{ $summary['pending'] }}</div></div>
        <div class="bg-white border rounded-xl p-4"><div class="text-xs uppercase text-gray-500 font-bold">Out For Delivery</div><div class="text-2xl font-extrabold">{{ $summary['out_for_delivery'] }}</div></div>
        <div class="bg-white border rounded-xl p-4"><div class="text-xs uppercase text-gray-500 font-bold">Delivered</div><div class="text-2xl font-extrabold">{{ $summary['delivered'] }}</div></div>
        <div class="bg-white border rounded-xl p-4"><div class="text-xs uppercase text-gray-500 font-bold">Online Delivery</div><div class="text-2xl font-extrabold">{{ $summary['online'] }}</div></div>
    </div>

    <form method="GET" class="bg-white border rounded-xl p-3 grid grid-cols-1 md:grid-cols-5 gap-2">
        <input name="q" value="{{ $q }}" class="h-10 border rounded-lg px-3 md:col-span-2" placeholder="Invoice, customer, phone, address...">
        <select name="type" class="h-10 border rounded-lg px-3">
            <option value="">All Types</option>
            <option value="home_delivery" @selected($type === 'home_delivery')>Home Delivery</option>
            <option value="online_delivery" @selected($type === 'online_delivery')>Online / E-commerce</option>
        </select>
        <select name="status" class="h-10 border rounded-lg px-3">
            <option value="">All Status</option>
            @foreach(['pending'=>'Pending','ready'=>'Ready','out_for_delivery'=>'Out For Delivery','delivered'=>'Delivered','failed'=>'Failed','cancelled'=>'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="h-10 rounded-lg bg-[#107980] text-white font-bold">Search</button>
        <select name="delivery_man_id" class="h-10 border rounded-lg px-3 md:col-span-2" onchange="this.form.submit()">
            <option value="">All Delivery Men</option>
            @foreach($deliveryMen as $dm)
                <option value="{{ $dm->id }}" @selected((int)$deliveryManId === (int)$dm->id)>{{ $dm->full_name }}{{ $dm->phone ? ' - '.$dm->phone : '' }}</option>
            @endforeach
        </select>
    </form>

    <div class="bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[1200px]">
            <thead class="bg-gray-50 border-b">
                <tr>
                    <th class="text-left px-3 py-3">SL</th>
                    <th class="text-left px-3 py-3">Invoice / Type</th>
                    <th class="text-left px-3 py-3">Customer</th>
                    <th class="text-left px-3 py-3">Delivery Address</th>
                    <th class="text-right px-3 py-3">Total</th>
                    <th class="text-left px-3 py-3">Delivery Man</th>
                    <th class="text-left px-3 py-3">Status</th>
                    <th class="text-left px-3 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
            @forelse($deliveries as $sale)
                @php
                    $sl = ($deliveries->currentPage() - 1) * $deliveries->perPage() + $loop->iteration;
                    $name = $sale->delivery_customer_name ?: optional($sale->customer)->name ?: trim((optional($sale->customer)->f_name ?? '').' '.(optional($sale->customer)->l_name ?? '')) ?: 'Customer';
                @endphp
                <tr class="align-top">
                    <td class="px-3 py-3 font-mono font-bold">{{ $sl }}</td>
                    <td class="px-3 py-3"><div class="font-bold">{{ $sale->invoice_no }}</div><div class="text-xs text-gray-500">{{ $sale->order_type === 'online_delivery' ? 'Online / E-commerce' : 'Home Delivery' }} • {{ optional($sale->sold_at)->format('d-m-Y h:i A') ?: $sale->sale_date }}</div></td>
                    <td class="px-3 py-3"><div class="font-semibold">{{ $name }}</div><div class="text-xs text-gray-500">{{ $sale->delivery_phone ?: optional($sale->customer)->phone ?: '-' }}</div></td>
                    <td class="px-3 py-3 max-w-sm"><div>{{ $sale->delivery_address ?: '-' }}</div>@if($sale->delivery_area)<div class="text-xs text-gray-500">Area: {{ $sale->delivery_area }}</div>@endif @if($sale->delivery_note)<div class="text-xs text-gray-500">Note: {{ $sale->delivery_note }}</div>@endif</td>
                    <td class="px-3 py-3 text-right font-bold">{{ number_format((float)$sale->total, 2) }}</td>
                    <td class="px-3 py-3">
                        <form method="POST" action="{{ route('store-panel.delivery-orders.assign', $sale) }}" class="flex gap-1">
                            @csrf
                            <select name="delivery_man_id" class="h-9 border rounded px-2 min-w-[170px]">
                                <option value="">Unassigned</option>
                                @foreach($deliveryMen as $dm)
                                    <option value="{{ $dm->id }}" @selected((int)$sale->delivery_man_id === (int)$dm->id)>{{ $dm->full_name }}</option>
                                @endforeach
                            </select>
                            <button class="h-9 px-3 rounded bg-gray-100 border font-semibold">Save</button>
                        </form>
                    </td>
                    <td class="px-3 py-3"><span class="inline-flex px-2 py-1 rounded border bg-white font-semibold">{{ ucwords(str_replace('_',' ', $sale->delivery_status ?: 'pending')) }}</span></td>
                    <td class="px-3 py-3">
                        <form method="POST" action="{{ route('store-panel.delivery-orders.status', $sale) }}" class="flex gap-1">
                            @csrf
                            <select name="delivery_status" class="h-9 border rounded px-2">
                                @foreach(['pending'=>'Pending','ready'=>'Ready','out_for_delivery'=>'Out For Delivery','delivered'=>'Delivered','failed'=>'Failed','cancelled'=>'Cancelled'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($sale->delivery_status ?: 'pending') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button class="h-9 px-3 rounded bg-[#107980] text-white font-semibold">Update</button>
                            <a target="_blank" href="{{ route('store-panel.pos.sale.receipt', $sale) }}" class="h-9 px-3 rounded border bg-white inline-flex items-center">Receipt</a>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-gray-500">No delivery orders found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $deliveries->links() }}</div>
</div>
@endsection
