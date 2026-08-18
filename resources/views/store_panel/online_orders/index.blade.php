@extends('store-panel::layouts.app')
@section('title','Online Orders')
@section('content')
<div class="p-4 md:p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-black text-slate-900">Online Orders</h1><p class="text-sm text-slate-500">Website/app orders from the main <code>orders</code> table. Open an order in POS to convert it to a Store Panel sale.</p></div>
    </div>
    <form class="grid gap-2 rounded-xl border bg-white p-3 md:grid-cols-4">
        <input name="q" value="{{ $q }}" class="rounded-lg border px-3 py-2" placeholder="Order ID, phone, email, reference">
        <select name="status" class="rounded-lg border px-3 py-2"><option value="">All statuses</option>@foreach(['pending','confirmed','processing','handover','picked_up','delivered','canceled','refunded','failed'] as $st)<option value="{{ $st }}" @selected($status===$st)>{{ ucfirst(str_replace('_',' ',$st)) }}</option>@endforeach</select>
        <button class="rounded-lg bg-slate-900 px-4 py-2 font-bold text-white">Filter</button>
        <a href="{{ route('store-panel.online-orders.index') }}" class="rounded-lg border px-4 py-2 text-center font-bold">Reset</a>
    </form>
    <div class="overflow-x-auto rounded-xl border bg-white"><table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left"><tr><th class="p-3">Order</th><th class="p-3">Customer</th><th class="p-3">Status</th><th class="p-3 text-right">Amount</th><th class="p-3">Payment</th><th class="p-3 text-right">Action</th></tr></thead>
        <tbody>@forelse($orders as $order)
            @php($saleId=$converted[$order->id] ?? null)
            <tr class="border-t hover:bg-slate-50"><td class="p-3"><a class="font-black text-teal-700" href="{{ route('store-panel.online-orders.show',$order) }}">#{{ $order->id }}</a><div class="text-xs text-slate-500">{{ optional($order->created_at)->format('Y-m-d H:i:s') }}</div></td>
            <td class="p-3"><div class="font-bold">{{ trim(($order->customer?->f_name ?? '').' '.($order->customer?->l_name ?? '')) ?: 'Guest' }}</div><div class="text-xs text-slate-500">{{ $order->customer?->phone ?? '-' }}</div></td>
            <td class="p-3"><span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-black uppercase">{{ $order->order_status }}</span></td>
            <td class="p-3 text-right font-mono font-black">{{ number_format((float)$order->order_amount,2) }}</td><td class="p-3">{{ $order->payment_method ?? '-' }}<div class="text-xs text-slate-500">{{ $order->payment_status ?? '' }}</div></td>
            <td class="p-3 text-right whitespace-nowrap">@if($saleId)<a class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-black text-white" href="{{ route('store-panel.sales.show',$saleId) }}">Sold</a>@elseif(!in_array($order->order_status,['canceled','cancelled','refunded','failed']))<a class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-black text-white" href="{{ route('store-panel.online-orders.sale',$order) }}">Sale</a>@endif <a class="rounded-lg border px-3 py-2 text-xs font-black" href="{{ route('store-panel.online-orders.show',$order) }}">View</a></td></tr>
        @empty<tr><td colspan="6" class="p-8 text-center text-slate-500">No online orders found.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $orders->links() }}
</div>
@endsection
