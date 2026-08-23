@php
    $money = fn($n) => number_format((float)($n ?? 0), 2);
@endphp

@forelse($items as $bundle)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3">
            <div class="flex items-center gap-3">
                <div class="h-11 w-11 border-2 border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center">
                    @if($bundle->image_path)
                        <img src="{{ asset($bundle->image_path) }}" class="h-full w-full object-cover" alt="">
                    @else
                        <span class="text-xs font-bold text-gray-500">BND</span>
                    @endif
                </div>
                <div>
                    <div class="font-semibold text-gray-900">{{ $bundle->name }}</div>
                    <div class="text-xs text-gray-500 font-mono">{{ $bundle->bundle_code }} @if($bundle->barcode) • {{ $bundle->barcode }} @endif</div>
                    <div class="text-xs text-gray-500">{{ optional($bundle->category)->name ?: '-' }}</div>
                </div>
            </div>
        </td>
        <td class="px-4 py-3">
            <div class="font-mono font-semibold">{{ $bundle->items_count }}</div>
            <div class="text-xs text-gray-500">products</div>
        </td>
        <td class="px-4 py-3 text-right font-mono">{{ $money($bundle->actual_sell_price) }}</td>
        <td class="px-4 py-3 text-right font-mono font-bold text-green-700">{{ $money($bundle->sale_price) }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ $money($bundle->buy_price) }}</td>
        <td class="px-4 py-3 text-right">
            <div class="font-mono font-bold {{ $bundle->profit >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ $money($bundle->profit) }}</div>
            <div class="text-xs text-gray-500">{{ number_format($bundle->profit_percent, 2) }}%</div>
        </td>
        <td class="px-4 py-3 text-right font-mono font-semibold">{{ $bundle->available_stock }}</td>
        <td class="px-4 py-3 text-right font-mono">{{ $bundle->total_coin }}</td>
        <td class="px-4 py-3">
            @if($bundle->status === 'active')
                <span class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-green-100 text-green-800 border border-green-200">Active</span>
            @elseif($bundle->status === 'inactive')
                <span class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">Inactive</span>
            @else
                <span class="inline-flex px-2.5 py-0.5 text-xs font-semibold bg-yellow-100 text-yellow-800 border border-yellow-200">Draft</span>
            @endif
        </td>
        <td class="px-4 py-3 text-right">
            <div class="inline-flex gap-2 justify-end">
                <a href="{{ route('store-panel.product-bundles.show', $bundle) }}" class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">👁</a>
                <a href="{{ route('store-panel.product-bundles.edit', $bundle) }}" class="px-3 h-9 inline-flex items-center border-2 border-gray-200 hover:bg-gray-50">Edit</a>
                <button type="button" data-delete data-id="{{ $bundle->id }}" data-name="{{ e($bundle->name) }}" class="px-3 h-9 inline-flex items-center border-2 border-red-200 text-red-700 hover:bg-red-50">Delete</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="11" class="px-4 py-8 text-center text-gray-500">No bundles found.</td>
    </tr>
@endforelse
