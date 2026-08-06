@extends('store-panel::layouts.app')

@section('content')
@php
    $money = fn($n) => number_format((float)($n ?? 0), 2);
@endphp
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">{{ $bundle->name }}</h1>
                <p class="text-gray-500">Code: <span class="font-mono">{{ $bundle->bundle_code }}</span> @if($bundle->barcode) • Barcode: {{ $bundle->barcode }} @endif</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('store-panel.product-bundles.index') }}" class="inline-flex items-center justify-center h-10 px-4 font-medium border-1 border-gray-200 hover:bg-gray-50">← Back</a>
                <a href="{{ route('store-panel.product-bundles.edit', $bundle) }}" class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800">Edit</a>
            </div>
        </div>

        <div class="border-1 border-gray-200 bg-white">
            <div class="p-6 flex flex-col lg:flex-row gap-6">
                <div class="w-full lg:w-[260px] shrink-0">
                    @if($bundle->image_path)
                        <img src="{{ asset($bundle->image_path) }}" class="w-full h-[220px] object-cover border-1 border-gray-200" alt="">
                    @else
                        <div class="w-full h-[220px] border-1 border-gray-200 bg-gray-50 flex items-center justify-center text-gray-500">No Image</div>
                    @endif
                </div>
                <div class="flex-1">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Real Price</div><div class="font-mono text-2xl font-black">{{ $money($bundle->actual_sell_price) }}</div></div>
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Bundle Sale Price</div><div class="font-mono text-2xl font-black text-green-700">{{ $money($bundle->sale_price) }}</div></div>
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Cost</div><div class="font-mono text-2xl font-black">{{ $money($bundle->buy_price) }}</div></div>
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Profit</div><div class="font-mono text-2xl font-black {{ $bundle->profit >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ $money($bundle->profit) }}</div></div>
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Discount</div><div class="font-mono text-xl font-black">{{ $money($bundle->discount_amount) }} <span class="text-sm text-gray-500">({{ $bundle->discount_percent }}%)</span></div></div>
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Available Bundle Stock</div><div class="font-mono text-xl font-black">{{ $bundle->available_stock }}</div></div>
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Earn Points</div><div class="font-mono text-xl font-black">{{ $bundle->total_coin }}</div></div>
                        <div class="border-1 border-gray-200 p-4"><div class="text-xs text-gray-500">Status</div><div class="font-semibold">{{ ucfirst($bundle->status) }}</div></div>
                    </div>
                    <div class="mt-4 border-1 border-gray-200 p-4">
                        <div class="text-xs text-gray-500">Description</div>
                        <div class="mt-1 whitespace-pre-line">{{ $bundle->description ?: '—' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-1 border-gray-200 bg-white">
            <div class="p-6 border-b border-gray-200"><h3 class="text-xl font-bold">Included Products</h3></div>
            <div class="p-6">
                <div class="border-1 border-gray-200 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-100 text-gray-900">
                            <tr>
                                <th class="px-4 py-3 font-bold">Product</th>
                                <th class="px-4 py-3 font-bold text-right">Qty</th>
                                <th class="px-4 py-3 font-bold text-right">Buy</th>
                                <th class="px-4 py-3 font-bold text-right">Sell</th>
                                <th class="px-4 py-3 font-bold text-right">Cost</th>
                                <th class="px-4 py-3 font-bold text-right">Real Price</th>
                                <th class="px-4 py-3 font-bold text-right">Point</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($bundle->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ optional($item->product)->name ?? 'Deleted product' }}</div>
                                        <div class="text-xs text-gray-500 font-mono">{{ optional($item->product)->sku }} @if(optional($item->product)->barcode) • {{ optional($item->product)->barcode }} @endif</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format((float)$item->qty, 3) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ $money($item->unit_buy_price) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ $money($item->unit_sell_price) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ $money($item->line_buy_total) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ $money($item->line_sell_total) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ $item->coin }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
