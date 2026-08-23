@forelse($items as $p)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3 font-medium">
            <div class="flex items-center gap-3">
                @if ($p->image_path)
                    <img src="{{ asset($p->image_path) }}" class="h-10 w-10 object-cover border border-gray-200"
                        alt="">
                @else
                    <div
                        class="h-10 w-10 border border-gray-200 bg-gray-50 flex items-center justify-center text-xs text-gray-500">
                        IMG
                    </div>
                @endif

                <div>
                    <div>{{ $p->name }}</div>
                    <div class="text-xs text-gray-500 font-mono">{{ $p->sku }}</div>
                </div>
            </div>
        </td>

        <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ $p->product_code ?? '-' }}</td>
        <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ $p->barcode ?? '-' }}</td>
        <td class="px-4 py-3">{{ $p->category_name ?? '-' }}</td>

        <td class="px-4 py-3">
            <span class="font-mono"
                data-current-price="{{ $p->id }}">{{ number_format((float) $p->sell_price, 2) }}</span>
        </td>

        <td class="px-4 py-3">
            <input type="number" step="0.01" min="0" value="{{ (float) $p->sell_price }}"
                data-price-input="{{ $p->id }}"
                class="h-10 w-36 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 font-mono">
        </td>

        <td class="px-4 py-3 text-right">
            <button data-save-one="{{ $p->id }}" class="h-10 px-3 bg-green-900 text-white hover:bg-gray-800">
                Save
            </button>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="px-4 py-6 text-center text-gray-500">No products found.</td>
    </tr>
@endforelse
