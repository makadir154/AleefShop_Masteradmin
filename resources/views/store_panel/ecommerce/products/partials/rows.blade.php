@forelse($items as $item)
<tr class="border-b hover:bg-gray-50">
    <td class="p-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
    <td class="p-3">
        <div class="flex items-center gap-3">
            @if($item->image_path)
                <img src="{{ $item->image_path }}" alt="{{ $item->name }}" class="h-12 w-12 object-cover border">
            @endif
            <div>
                <div class="font-bold">{{ $item->name }}</div>
                <div class="text-xs text-gray-500">SKU: {{ $item->sku ?: '-' }} · Barcode: {{ $item->barcode ?: '-' }}</div>
            </div>
        </div>
    </td>
    <td class="p-3">
        <div>{{ $item->category_name ?: '-' }}</div>
        <div class="text-xs text-gray-500">{{ $item->brand ?: '-' }}</div>
    </td>
    <td class="p-3 text-right font-mono">{{ number_format((float)($item->buy_price ?? 0), 2) }}</td>
    <td class="p-3 text-right font-mono font-bold">{{ number_format((float)($item->sell_price ?? 0), 2) }}</td>
    <td class="p-3 text-right font-mono {{ (float)($item->stock_qty ?? 0) <= 0 ? 'text-red-600' : '' }}">{{ number_format((float)($item->stock_qty ?? 0), 3) }}</td>
    <td class="p-3 text-right">
        <a href="{{ route('store-panel.products.edit', $item->id) }}" class="inline-flex px-3 py-2 border rounded">Edit</a>
    </td>
</tr>
@empty
<tr><td colspan="7" class="p-6 text-center text-gray-500">No products found.</td></tr>
@endforelse
