@extends('store-panel::layouts.app')

@section('content')
@if(!$order->sale_id && $order->order_status !== 'cancelled')
<div class="mb-3 text-end"><a class="btn btn-primary" href="{{ route('store-panel.pos.index', ['ecommerce_order' => $order->id]) }}">Convert to POS Sale</a></div>
@elseif($order->sale_id)
<div class="mb-3 text-end"><a class="btn btn-success" href="{{ route('store-panel.sales.show', $order->sale_id) }}">View Sale</a></div>
@endif
@php
    $fmt = fn($n) => number_format((float) ($n ?? 0), 2);
    $pointRedeemed = (float) ($order->point_redeemed ?? 0);
    $pointDiscount = (float) ($order->point_discount_amount ?? 0);
@endphp
<div class="flex-1 overflow-auto bg-slate-50 p-4 lg:p-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('store-panel::ecommerce.partials.toast')
<div class="mx-auto max-w-[1500px] space-y-6">
    <div class="overflow-hidden rounded-[28px] border border-slate-200 bg-white shadow-sm">
        <div class="relative overflow-hidden bg-white p-6 lg:p-7">
            <div class="absolute -right-20 -top-20 h-56 w-56 rounded-full bg-teal-100/80 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <div class="text-xs font-black uppercase tracking-[.24em] text-teal-600">E-commerce Order</div>
                    <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">{{ $order->order_no }}</h1>
                    <div class="mt-3 flex flex-wrap gap-2 text-sm font-semibold text-slate-600">
                        <span class="rounded-xl border bg-white px-3 py-2">📅 {{ $order->order_date ? \Carbon\Carbon::parse($order->order_date)->format('d M Y') : '-' }}</span>
                        <span class="rounded-xl border bg-white px-3 py-2">🌐 {{ ucfirst($order->order_source ?? $order->order_channel ?? 'admin') }}</span>
                        <span class="rounded-xl border bg-white px-3 py-2">👤 {{ $order->customer_name }}</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a target="_blank" href="{{ route('store-panel.ecommerce.orders.print', $order) }}" class="inline-flex h-11 items-center rounded-xl bg-teal-600 px-4 text-sm font-black text-white hover:bg-teal-700">🖨 Print Invoice</a>
                    <a href="{{ route('store-panel.ecommerce.delivery_assignments.index', ['q' => $order->order_no]) }}" class="inline-flex h-11 items-center rounded-xl border bg-white px-4 text-sm font-black text-slate-700 hover:bg-slate-50">🚚 Delivery Assign</a>
                    <a href="{{ route('store-panel.ecommerce.orders.index') }}" class="inline-flex h-11 items-center rounded-xl border bg-white px-4 text-sm font-black text-slate-700 hover:bg-slate-50">← Back</a>
                </div>
            </div>
        </div>
        <div class="grid gap-4 border-t border-slate-200 bg-white p-5 md:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-2xl border bg-slate-50 p-4"><div class="text-xs font-black uppercase text-slate-500">Grand Total</div><div class="font-mono text-2xl font-black">{{ $fmt($order->total) }}</div></div>
            <div class="rounded-2xl border bg-slate-50 p-4"><div class="text-xs font-black uppercase text-slate-500">Paid</div><div class="font-mono text-2xl font-black text-emerald-700">{{ $fmt($order->paid_amount) }}</div></div>
            <div class="rounded-2xl border bg-slate-50 p-4"><div class="text-xs font-black uppercase text-slate-500">Due</div><div class="font-mono text-2xl font-black {{ $order->due_amount > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $fmt($order->due_amount) }}</div></div>
            <div class="rounded-2xl border bg-slate-50 p-4"><div class="text-xs font-black uppercase text-slate-500">Point Used</div><div class="font-mono text-2xl font-black text-teal-700">{{ number_format($pointRedeemed, 3) }}</div></div>
            <div class="rounded-2xl border bg-slate-50 p-4"><div class="text-xs font-black uppercase text-slate-500">Delivery</div><div class="font-black uppercase text-cyan-700">{{ $order->delivery_status ?? 'pending' }}</div></div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="xl:col-span-8 space-y-6">
            <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
                <div class="border-b p-5"><h2 class="text-xl font-black">Order Items</h2></div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50"><tr><th class="p-4 text-left">Product</th><th class="p-4 text-right">Qty</th><th class="p-4 text-right">Price</th><th class="p-4 text-right">Discount</th><th class="p-4 text-right">Total</th></tr></thead>
                        <tbody class="divide-y">
                        @forelse($order->items as $it)
                            <tr><td class="p-4 font-black">{{ $it->product_name }}<div class="text-xs font-mono text-slate-500">{{ $it->sku ?: 'No SKU' }}</div></td><td class="p-4 text-right font-mono">{{ rtrim(rtrim(number_format((float) $it->qty, 3), '0'), '.') }}</td><td class="p-4 text-right font-mono">{{ $fmt($it->unit_price) }}</td><td class="p-4 text-right font-mono text-red-600">{{ $fmt($it->discount ?? 0) }}</td><td class="p-4 text-right font-mono font-black">{{ $fmt($it->line_total ?? $it->total) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="p-8 text-center text-slate-500">No items found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="xl:col-span-4 space-y-6">
            <div class="rounded-2xl border bg-white p-5 shadow-sm">
                <h3 class="text-lg font-black">Customer / User</h3>
                <div class="mt-3 space-y-2 text-sm"><div><b>Name:</b> {{ $order->customer_name }}</div><div><b>Phone:</b> {{ $order->customer_phone }}</div><div><b>Email:</b> {{ $order->customer_email ?: '-' }}</div><div><b>User ID:</b> {{ $order->customer_id ?? $order->user_id ?? '-' }}</div></div>
            </div>
            <div class="rounded-2xl border bg-white p-5 shadow-sm">
                <h3 class="text-lg font-black">Totals</h3>
                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><span>Subtotal</span><b>{{ $fmt($order->subtotal ?? $order->sub_total) }}</b></div>
                    <div class="flex justify-between"><span>Discount</span><b>{{ $fmt($order->discount) }}</b></div>
                    <div class="flex justify-between"><span>VAT</span><b>{{ $fmt($order->vat) }}</b></div>
                    <div class="flex justify-between"><span>Shipping</span><b>{{ $fmt($order->shipping_charge) }}</b></div>
                    <div class="flex justify-between text-teal-700"><span>Point Wallet</span><b>-{{ $fmt($pointDiscount) }}</b></div>
                    <div class="flex justify-between border-t pt-2 text-lg font-black"><span>Total</span><b>{{ $fmt($order->total) }}</b></div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
